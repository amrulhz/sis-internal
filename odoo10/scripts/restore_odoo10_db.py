#!/usr/bin/env python3
"""
Restore per-table PostgreSQL 10 Odoo 10 SQL dumps into a Dockerized PostgreSQL 10 container.

Features:
- Streams SQL directly from host dump directory via `docker exec -i <container> psql` (no extra disk copy)
- 4-phase execution:
    1. PRE-DATA (DDL for all tables, incl. missing `mail_message` and `sis_md_keterangan`)
    2. DATA (batched INSERT + setval; skips row data only for chatter/bloat tables while keeping ir_model_data & ir_ui_view intact)
    3. POST-DATA (PK/UNIQUE, INDEX, FK, ANALYZE)
    4. SANITIZE (disable crons/mail/WA, reset administrator password, freeze localhost base URL, clear stale web asset attachments)
- Self-contained quote-aware SQL statement parser
- Handles Odoo `INHERITS (public.ir_actions)` table creation ordering
"""

import argparse
import os
import re
import subprocess
import sys
import time

# Tables whose DDL/PK/indexes/FKs are created so Odoo 10 ORM works,
# but whose INSERT data is skipped (~820 MB saved + avoids FK errors to missing mail_message rows).
# CRITICAL: ir_model_data and ir_ui_view MUST remain loaded!
EMPTY_DATA_TABLES = {
    "mail_followers",
    "mail_followers_mail_message_subtype_rel",
    "mail_mail",
    "mail_mail_res_partner_rel",
    "mail_channel_partner",
    "mail_compose_message",
    "mail_compose_message_res_partner_rel",
    "mail_message_mail_channel_rel",
    "mail_message_res_partner_needaction_rel",
    "mail_message_res_partner_rel",
    "mail_message_res_partner_starred_rel",
    "message_attachment_rel",
    "base_import_import",
}

MISSING_MAIL_MESSAGE_DDL = """
CREATE SEQUENCE public.mail_message_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

CREATE TABLE public.mail_message (
    id integer NOT NULL DEFAULT nextval('public.mail_message_id_seq'::regclass),
    create_uid integer,
    create_date timestamp without time zone,
    write_uid integer,
    write_date timestamp without time zone,
    subject character varying,
    date timestamp without time zone,
    body text,
    parent_id integer,
    model character varying,
    res_id integer,
    record_name character varying,
    message_type character varying NOT NULL,
    subtype_id integer,
    email_from character varying,
    author_id integer,
    no_auto_thread boolean,
    message_id character varying,
    reply_to character varying,
    mail_server_id integer
);

ALTER SEQUENCE public.mail_message_id_seq OWNED BY public.mail_message.id;
"""

MISSING_MAIL_MESSAGE_PK = """
ALTER TABLE ONLY public.mail_message
    ADD CONSTRAINT mail_message_pkey PRIMARY KEY (id);
"""

MISSING_SIS_MD_KETERANGAN_DDL = """
CREATE SEQUENCE public.sis_md_keterangan_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

CREATE TABLE public.sis_md_keterangan (
    id integer NOT NULL DEFAULT nextval('public.sis_md_keterangan_id_seq'::regclass),
    create_uid integer,
    create_date timestamp without time zone,
    write_uid integer,
    write_date timestamp without time zone,
    message_last_post timestamp without time zone,
    name character varying,
    active boolean DEFAULT true
);

ALTER SEQUENCE public.sis_md_keterangan_id_seq OWNED BY public.sis_md_keterangan.id;
"""

MISSING_SIS_MD_KETERANGAN_DATA = """
INSERT INTO public.sis_md_keterangan (id, create_uid, create_date, write_uid, write_date, name, active)
SELECT g, 1, now() AT TIME ZONE 'UTC', 1, now() AT TIME ZONE 'UTC', 'Keterangan Legacy #' || g, true
FROM generate_series(1, 13) AS g;
SELECT pg_catalog.setval('public.sis_md_keterangan_id_seq', 13, true);
"""

MISSING_SIS_MD_KETERANGAN_PK = """
ALTER TABLE ONLY public.sis_md_keterangan
    ADD CONSTRAINT sis_md_keterangan_pkey PRIMARY KEY (id);
"""

FILE_RE = re.compile(r"^itbas-(.+)-\d{4}-\d{2}-\d{2}\.sql$")
FK_TARGET_RE = re.compile(r"REFERENCES\s+public\.([a-zA-Z0-9_]+)\s*\(")
INHERITS_RE = re.compile(r"INHERITS\s*\(\s*public\.([a-zA-Z0-9_]+)\s*\)")


def strip_leading_comments(stmt):
    lines = stmt.splitlines()
    idx = 0
    while idx < len(lines):
        ls = lines[idx].strip()
        if not ls or ls.startswith("--"):
            idx += 1
        else:
            break
    return "\n".join(lines[idx:]).strip()


def iter_sql_statements(filepath):
    """Stream complete SQL statements respecting single-quoted and E'...' strings."""
    buf = []
    in_quote = False
    in_escape_str = False
    with open(filepath, "r", encoding="utf-8", errors="replace") as f:
        for line in f:
            stripped = line.lstrip()
            if not in_quote and not buf and (not stripped or stripped.startswith("--")):
                continue

            i = 0
            n = len(line)
            stmt_start = 0
            while i < n:
                ch = line[i]
                if in_quote:
                    if in_escape_str and ch == "\\":
                        i += 2
                        continue
                    if ch == "'":
                        if i + 1 < n and line[i + 1] == "'":
                            i += 2
                            continue
                        in_quote = False
                        in_escape_str = False
                    i += 1
                else:
                    if ch == "-" and i + 1 < n and line[i + 1] == "-":
                        rem = line[stmt_start:]
                        if buf or rem.strip():
                            buf.append(rem)
                        stmt_start = n
                        break
                    elif ch == "'":
                        is_esc = False
                        if i > 0 and line[i - 1] in ("E", "e"):
                            if i == 1 or not (line[i - 2].isalnum() or line[i - 2] == "_"):
                                is_esc = True
                        in_quote = True
                        in_escape_str = is_esc
                        i += 1
                    elif ch == ";":
                        buf.append(line[stmt_start : i + 1])
                        stmt = strip_leading_comments("".join(buf))
                        buf = []
                        if stmt:
                            yield stmt
                        i += 1
                        stmt_start = i
                    else:
                        i += 1
            if stmt_start < n:
                rem = line[stmt_start:]
                if in_quote or buf or rem.strip():
                    buf.append(rem)

    leftover = strip_leading_comments("".join(buf))
    if leftover:
        yield leftover


def should_skip_stmt(stmt):
    upper = strip_leading_comments(stmt).upper()
    if upper.startswith("GRANT ") or upper.startswith("REVOKE "):
        return True
    if upper.startswith("ALTER TABLE ") and re.search(r"\bOWNER\s+TO\b", upper):
        return True
    if upper.startswith("ALTER SEQUENCE ") and re.search(r"\bOWNER\s+TO\b", upper):
        return True
    return False


def classify_stmt(stmt):
    upper = strip_leading_comments(stmt).upper()
    if upper.startswith("SET ") or upper.startswith("SELECT PG_CATALOG.SET_CONFIG("):
        return "session"
    if upper.startswith("INSERT INTO "):
        return "data"
    if upper.startswith("SELECT PG_CATALOG.SETVAL("):
        return "setval"
    if upper.startswith("CREATE TABLE ") or upper.startswith("CREATE SEQUENCE ") or upper.startswith("COMMENT ON "):
        return "pre"
    if upper.startswith("ALTER SEQUENCE "):
        return "pre"
    if upper.startswith("ALTER TABLE "):
        if re.search(r"\bADD\s+CONSTRAINT\b", upper):
            if re.search(r"\bFOREIGN\s+KEY\b", upper):
                return "fk"
            return "pk_uniq"
        return "pre"
    if upper.startswith("CREATE INDEX ") or upper.startswith("CREATE UNIQUE INDEX "):
        return "index"
    return "pre"


def psql_cmd(container, user, db, on_error_stop=True):
    cmd = ["docker", "exec", "-i", container, "psql", "-X", "-q", "-U", user, "-d", db]
    if on_error_stop:
        cmd.extend(["-v", "ON_ERROR_STOP=1"])
    return cmd


def run_psql_script(container, user, db, sql_text, on_error_stop=True):
    proc = subprocess.run(
        psql_cmd(container, user, db, on_error_stop=on_error_stop),
        input=sql_text.encode("utf-8"),
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if proc.returncode != 0:
        err = proc.stderr.decode("utf-8", errors="replace").strip()
        raise RuntimeError(f"psql failed (rc={proc.returncode}): {err}")


def recreate_database(container, user, db):
    print(f"[setup] Dropping & creating database '{db}' (UTF8) in container '{container}'...")
    run_psql_script(
        container,
        user,
        "postgres",
        f"""
        SELECT pg_terminate_backend(pid)
        FROM pg_stat_activity
        WHERE datname = '{db}' AND pid <> pg_backend_pid();
        """,
        on_error_stop=True,
    )
    subprocess.run(
        ["docker", "exec", container, "psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-U", user, "-d", "postgres", "-c", f'DROP DATABASE IF EXISTS "{db}";'],
        check=True,
    )
    subprocess.run(
        ["docker", "exec", container, "psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-U", user, "-d", "postgres", "-c", f'CREATE DATABASE "{db}" ENCODING \'UTF8\' TEMPLATE template0;'],
        check=True,
    )


def ensure_database_exists(container, user, db):
    proc = subprocess.run(
        ["docker", "exec", container, "psql", "-X", "-tAc", f"SELECT 1 FROM pg_database WHERE datname = '{db}';", "-U", user, "-d", "postgres"],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if proc.returncode != 0:
        raise RuntimeError(proc.stderr.decode("utf-8", errors="replace"))
    if proc.stdout.strip() != b"1":
        print(f"[setup] Creating database '{db}' (UTF8)...")
        subprocess.run(
            ["docker", "exec", container, "psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-U", user, "-d", "postgres", "-c", f'CREATE DATABASE "{db}" ENCODING \'UTF8\' TEMPLATE template0;'],
            check=True,
        )


def extract_pre_ddl(filepath):
    pre = []
    inherits_parent = None
    for stmt in iter_sql_statements(filepath):
        if should_skip_stmt(stmt):
            continue
        kind = classify_stmt(stmt)
        if kind == "data":
            break
        if kind == "pre":
            if stmt.upper().startswith("CREATE TABLE "):
                m = INHERITS_RE.search(stmt)
                if m:
                    inherits_parent = m.group(1)
            pre.append(stmt)
    return pre, inherits_parent


def scan_constraints_only(filepath):
    pk_uniq = []
    indexes = []
    fks = []
    for stmt in iter_sql_statements(filepath):
        if should_skip_stmt(stmt):
            continue
        kind = classify_stmt(stmt)
        if kind == "pk_uniq":
            pk_uniq.append(stmt)
        elif kind == "index":
            indexes.append(stmt)
        elif kind == "fk":
            fks.append(stmt)
    return pk_uniq, indexes, fks


def stream_data_for_file(container, user, db, tname, filepath, batch_size):
    t0 = time.time()
    proc = subprocess.Popen(
        psql_cmd(container, user, db, on_error_stop=True),
        stdin=subprocess.PIPE,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )

    row_count = 0
    in_tx = False
    batch_count = 0
    setvals = []
    pk_uniq = []
    indexes = []
    fks = []

    def begin_tx():
        nonlocal in_tx, batch_count
        proc.stdin.write(b"BEGIN;\nSET LOCAL synchronous_commit = off;\n")
        in_tx = True
        batch_count = 0

    def commit_tx():
        nonlocal in_tx, batch_count
        if in_tx:
            proc.stdin.write(b"COMMIT;\n")
            in_tx = False
            batch_count = 0

    try:
        proc.stdin.write(
            b"SET client_encoding = 'UTF8';\n"
            b"SET standard_conforming_strings = on;\n"
            b"SET client_min_messages = warning;\n"
        )
        for stmt in iter_sql_statements(filepath):
            if should_skip_stmt(stmt):
                continue
            kind = classify_stmt(stmt)
            if kind == "data":
                if not in_tx:
                    begin_tx()
                proc.stdin.write(stmt.encode("utf-8"))
                proc.stdin.write(b"\n")
                row_count += 1
                batch_count += 1
                if batch_count >= batch_size:
                    commit_tx()
            elif kind == "setval":
                setvals.append(stmt)
            elif kind == "pk_uniq":
                pk_uniq.append(stmt)
            elif kind == "index":
                indexes.append(stmt)
            elif kind == "fk":
                fks.append(stmt)
        commit_tx()
        for sv in setvals:
            proc.stdin.write(sv.encode("utf-8"))
            proc.stdin.write(b"\n")
        proc.stdin.close()
        proc.stdout.read()
        err = proc.stderr.read()
        proc.wait()
    except Exception:
        try:
            proc.kill()
        except Exception:
            pass
        raise

    if proc.returncode != 0:
        err_txt = err.decode("utf-8", errors="replace").strip()
        raise RuntimeError(f"Data load failed for table '{tname}' (rc={proc.returncode}): {err_txt[:1000]}")

    elapsed = time.time() - t0
    if row_count >= 1000 or elapsed >= 0.5:
        print(f"  [data] {tname:45s} | {row_count:10,d} rows | {elapsed:6.2f}s")
    return row_count, pk_uniq, indexes, fks


def main():
    script_dir = os.path.dirname(os.path.abspath(__file__))
    default_dump_dir = os.path.abspath(os.path.join(script_dir, "..", "..", "legacy", "db-dump"))

    ap = argparse.ArgumentParser(description="Restore Odoo 10 SQL dumps into PostgreSQL 10 Docker container.")
    ap.add_argument("--container", default="sis_lspp_odoo10_db", help="Postgres 10 container name")
    ap.add_argument("--user", default="odoo", help="Postgres user")
    ap.add_argument("--db", default="sis_lspp_odoo10", help="Target database name")
    ap.add_argument("--dump-dir", default=default_dump_dir, help="Directory with itbas-<table>-YYYY-MM-DD.sql files")
    ap.add_argument("--drop-existing", action="store_true", help="Drop and recreate target database first")
    ap.add_argument("--batch-size", type=int, default=10000, help="INSERT statements per transaction")
    args = ap.parse_args()

    if not os.path.isdir(args.dump_dir):
        print(f"ERROR: dump dir not found: {args.dump_dir}", file=sys.stderr)
        sys.exit(1)

    t_start = time.time()
    all_files = []
    for fn in sorted(os.listdir(args.dump_dir)):
        if not fn.endswith(".sql"):
            continue
        m = FILE_RE.match(fn)
        if not m:
            continue
        tname = m.group(1)
        all_files.append((tname, os.path.join(args.dump_dir, fn)))

    print(f"Container: {args.container} | DB: {args.db} | Files: {len(all_files)} | Empty-data tables: {len(EMPTY_DATA_TABLES)}")

    if args.drop_existing:
        recreate_database(args.container, args.user, args.db)
    else:
        ensure_database_exists(args.container, args.user, args.db)

    # PHASE 1: PRE-DATA (DDL)
    p1_start = time.time()
    print("\n=== PHASE 1: PRE-DATA (DDL) ===")
    pre_map = {}
    inherits_map = {}
    for tname, fp in all_files:
        pre_stmts, parent = extract_pre_ddl(fp)
        pre_map[tname] = pre_stmts
        if parent:
            inherits_map[tname] = parent

    ordered = []
    seen = set()

    def add_table(t):
        if t in seen or t not in pre_map:
            return
        parent = inherits_map.get(t)
        if parent and parent in pre_map:
            add_table(parent)
        seen.add(t)
        ordered.append(t)

    for tname, _ in all_files:
        add_table(tname)

    ddl_parts = [
        "SET client_encoding = 'UTF8';",
        "SET standard_conforming_strings = on;",
        "SET check_function_bodies = false;",
        "SET xmloption = content;",
        "SET client_min_messages = warning;",
        "SET row_security = off;",
        MISSING_MAIL_MESSAGE_DDL.strip(),
        MISSING_SIS_MD_KETERANGAN_DDL.strip(),
    ]
    for tname in ordered:
        ddl_parts.extend(pre_map[tname])

    run_psql_script(args.container, args.user, args.db, "\n".join(ddl_parts) + "\n", on_error_stop=True)
    created_tables = set(ordered) | {"mail_message", "sis_md_keterangan"}
    print(f"Created {len(created_tables)} tables (incl. mail_message & sis_md_keterangan) in {time.time() - p1_start:.2f}s")

    # PHASE 2: DATA
    p2_start = time.time()
    print("\n=== PHASE 2: DATA (INSERT + setval) ===")
    run_psql_script(args.container, args.user, args.db, MISSING_SIS_MD_KETERANGAN_DATA.strip() + "\n", on_error_stop=True)

    total_rows = 13
    all_pk_uniq = [
        MISSING_MAIL_MESSAGE_PK.strip(),
        MISSING_SIS_MD_KETERANGAN_PK.strip(),
    ]
    all_indexes = []
    all_fks = []

    for tname, fp in all_files:
        if tname in EMPTY_DATA_TABLES:
            pk_u, idxs, fks = scan_constraints_only(fp)
            print(f"  [skip-data] {tname:40s} (DDL + constraints kept)")
        else:
            rc, pk_u, idxs, fks = stream_data_for_file(args.container, args.user, args.db, tname, fp, args.batch_size)
            total_rows += rc
        all_pk_uniq.extend(pk_u)
        all_indexes.extend(idxs)
        for stmt in fks:
            all_fks.append((tname, stmt))

    print(f"Phase 2 complete: {total_rows:,} total rows loaded in {time.time() - p2_start:.2f}s")

    # PHASE 3: POST-DATA (PK, UNIQUE, INDEX, FK, ANALYZE)
    p3_start = time.time()
    print("\n=== PHASE 3: POST-DATA (PK/UNIQUE, INDEX, FK, ANALYZE) ===")
    if all_pk_uniq:
        print(f"  Applying {len(all_pk_uniq)} PK/UNIQUE constraints...")
        run_psql_script(
            args.container,
            args.user,
            args.db,
            "SET client_min_messages = warning;\n" + "\n".join(all_pk_uniq) + "\n",
            on_error_stop=True,
        )

    if all_indexes:
        print(f"  Creating {len(all_indexes)} indexes...")
        run_psql_script(
            args.container,
            args.user,
            args.db,
            "SET client_min_messages = warning;\n" + "\n".join(all_indexes) + "\n",
            on_error_stop=True,
        )

    applied_fks = 0
    skipped_fks = []
    failed_fks = []
    for src_table, stmt in all_fks:
        m = FK_TARGET_RE.search(stmt)
        target = m.group(1) if m else None
        if target and target not in created_tables:
            skipped_fks.append((src_table, target))
            continue
        try:
            run_psql_script(
                args.container,
                args.user,
                args.db,
                "SET client_min_messages = warning;\n" + stmt + "\n",
                on_error_stop=True,
            )
            applied_fks += 1
        except RuntimeError as e:
            failed_fks.append((src_table, target, str(e)))

    print(f"  Foreign keys applied: {applied_fks} | skipped: {len(skipped_fks)} | failed: {len(failed_fks)}")
    if failed_fks:
        print("  FAILED FKs (data kept intact):")
        for s, t, err in failed_fks[:20]:
            print(f"    {s} -> {t}: {err[:250]}")

    print("  Running ANALYZE...")
    run_psql_script(args.container, args.user, args.db, "ANALYZE;\n", on_error_stop=True)
    print(f"Phase 3 complete in {time.time() - p3_start:.2f}s")

    # PHASE 4: LOCAL SAFETY SANITIZATION
    print("\n=== PHASE 4: LOCAL SAFETY SANITIZATION ===")
    sanitize_sql = """
    UPDATE ir_cron SET active = false;
    UPDATE ir_mail_server SET active = false;
    UPDATE fetchmail_server SET active = false;
    UPDATE res_users SET active = true, password = 'admin123', password_crypt = NULL WHERE id = 1;
    DELETE FROM ir_attachment WHERE url LIKE '%assets%' AND (mimetype IN ('text/css', 'application/javascript') OR name LIKE '%assets%' OR name LIKE '%.less');
    INSERT INTO ir_config_parameter (key, value, create_uid, create_date, write_uid, write_date)
    VALUES ('web.base.url', 'http://127.0.0.1:8069', 1, now() AT TIME ZONE 'UTC', 1, now() AT TIME ZONE 'UTC')
    ON CONFLICT (key) DO UPDATE SET value = 'http://127.0.0.1:8069', write_uid = 1, write_date = now() AT TIME ZONE 'UTC';
    INSERT INTO ir_config_parameter (key, value, create_uid, create_date, write_uid, write_date)
    VALUES ('web.base.url.freeze', 'True', 1, now() AT TIME ZONE 'UTC', 1, now() AT TIME ZONE 'UTC')
    ON CONFLICT (key) DO UPDATE SET value = 'True', write_uid = 1, write_date = now() AT TIME ZONE 'UTC';
    DO $$
    BEGIN
        IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'pts_whatsapp_integration') THEN
            UPDATE pts_whatsapp_integration SET active = false, app_id = NULL, app_key = NULL;
        END IF;
    END $$;
    """
    run_psql_script(args.container, args.user, args.db, sanitize_sql, on_error_stop=True)
    print("  Disabled crons, mail servers, fetchmail, WhatsApp integration; reset admin login (administrator / admin123); cleared stale asset attachments.")
    print(f"\nALL DONE in {time.time() - t_start:.2f}s")


if __name__ == "__main__":
    main()
