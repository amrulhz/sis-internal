#!/usr/bin/env python3
"""
Restore per-table PostgreSQL 10 Odoo 10 SQL dumps into PostgreSQL 17.

Features:
- Quote-aware streaming SQL statement parser (handles multiline INSERTs safely)
- 3-phase execution: PRE-DATA (DDL) -> DATA (batched INSERT + setval) -> POST-DATA (PK/UNIQUE/INDEX/FK + ANALYZE)
- PostgreSQL 10 -> 17 compatibility cleanup (strips default_with_oids, OWNER TO, GRANT/REVOKE)
- Handles Odoo `INHERITS (public.ir_actions)` table creation ordering
- Creates placeholder `public.sis_md_keterangan` (IDs 1..13) missing from the dump
- Lean mode skips bloat chatter/metadata tables (~1.14 GB SQL / ~10.7M rows) while keeping all business data
"""

import argparse
import os
import re
import subprocess
import sys
import time

LEAN_SKIP_TABLES = {
    # Odoo chatter/metadata bloat
    "mail_followers",
    "mail_followers_mail_message_subtype_rel",
    "ir_model_data",
    "base_import_import",
    # mail_* / message_* tables referencing missing mail_message
    "mail_mail",
    "mail_mail_res_partner_rel",
    "mail_channel_partner",
    "mail_compose_message",
    "mail_message_mail_channel_rel",
    "mail_message_res_partner_needaction_rel",
    "mail_message_res_partner_rel",
    "mail_message_res_partner_starred_rel",
    "message_attachment_rel",
}

PLACEHOLDER_SIS_MD_KETERANGAN_DDL = """
CREATE TABLE public.sis_md_keterangan (
    id integer NOT NULL,
    name character varying,
    active boolean DEFAULT true
);
"""

PLACEHOLDER_SIS_MD_KETERANGAN_DATA = """
INSERT INTO public.sis_md_keterangan (id, name, active)
SELECT g, 'Keterangan Legacy #' || g, true FROM generate_series(1, 13) AS g;
"""

PLACEHOLDER_SIS_MD_KETERANGAN_PK = """
ALTER TABLE ONLY public.sis_md_keterangan
    ADD CONSTRAINT sis_md_keterangan_pkey PRIMARY KEY (id);
"""

FILE_RE = re.compile(r"^itbas-(.+)-\d{4}-\d{2}-\d{2}\.sql$")
FK_TARGET_RE = re.compile(r"REFERENCES\s+public\.([a-zA-Z0-9_]+)\s*\(")
INHERITS_RE = re.compile(r"INHERITS\s*\(\s*public\.([a-zA-Z0-9_]+)\s*\)")


def strip_leading_comments(stmt):
    """Strip leading blank lines and full-line SQL '--' comments."""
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
            # Skip full-line comments when outside a quoted string and statement buffer is empty
            if not in_quote and not buf and (not stripped or stripped.startswith("--")):
                continue

            i = 0
            n = len(line)
            stmt_start = 0
            while i < n:
                ch = line[i]
                if in_quote:
                    if in_escape_str and ch == "\\":
                        # Skip escaped character inside E'...'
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
                        # Inline SQL comment runs to end of line
                        rem = line[stmt_start:]
                        if buf or rem.strip():
                            buf.append(rem)
                        stmt_start = n
                        break
                    elif ch == "'":
                        # Detect PostgreSQL E'...' escape string literal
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
    """Drop PG10-only directives, ownership changes, and ACL statements."""
    upper = strip_leading_comments(stmt).upper()
    if upper.startswith("SET DEFAULT_WITH_OIDS"):
        return True
    if upper.startswith("GRANT ") or upper.startswith("REVOKE "):
        return True
    if upper.startswith("ALTER TABLE ") and re.search(r"\bOWNER\s+TO\b", upper):
        return True
    if upper.startswith("ALTER SEQUENCE ") and re.search(r"\bOWNER\s+TO\b", upper):
        return True
    return False


def classify_stmt(stmt):
    """Classify a SQL statement into phase bucket."""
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


def run_psql_script(db, sql_text, on_error_stop=True):
    cmd = ["psql", "-X", "-q", "-d", db]
    if on_error_stop:
        cmd.extend(["-v", "ON_ERROR_STOP=1"])
    proc = subprocess.run(
        cmd,
        input=sql_text.encode("utf-8"),
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if proc.returncode != 0:
        err = proc.stderr.decode("utf-8", errors="replace").strip()
        raise RuntimeError(f"psql failed (rc={proc.returncode}): {err}")


def recreate_database(db):
    print(f"[setup] Dropping & creating database '{db}' (UTF8)...")
    run_psql_script(
        "postgres",
        f"""
        SELECT pg_terminate_backend(pid)
        FROM pg_stat_activity
        WHERE datname = '{db}' AND pid <> pg_backend_pid();
        """,
        on_error_stop=True,
    )
    # DROP/CREATE DATABASE cannot run inside a transaction block
    subprocess.run(
        ["psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-d", "postgres", "-c", f'DROP DATABASE IF EXISTS "{db}";'],
        check=True,
    )
    subprocess.run(
        ["psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-d", "postgres", "-c", f'CREATE DATABASE "{db}" ENCODING \'UTF8\';'],
        check=True,
    )


def ensure_database_exists(db):
    proc = subprocess.run(
        ["psql", "-X", "-tAc", f"SELECT 1 FROM pg_database WHERE datname = '{db}';", "-d", "postgres"],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if proc.returncode != 0:
        raise RuntimeError(proc.stderr.decode("utf-8", errors="replace"))
    if proc.stdout.strip() != b"1":
        print(f"[setup] Creating database '{db}' (UTF8)...")
        subprocess.run(
            ["psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-d", "postgres", "-c", f'CREATE DATABASE "{db}" ENCODING \'UTF8\';'],
            check=True,
        )


def stream_data_for_file(db, tname, filepath, batch_size):
    """Stream INSERT statements in batched transactions and run setval afterward."""
    t0 = time.time()
    cmd = ["psql", "-X", "-q", "-v", "ON_ERROR_STOP=1", "-d", db]
    proc = subprocess.Popen(
        cmd,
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
        proc.stdin.write(b"SET client_encoding = 'UTF8';\nSET standard_conforming_strings = on;\nSET client_min_messages = warning;\n")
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
        out = proc.stdout.read()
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
        print(f"  [data] {tname:42s} | {row_count:10,d} rows | {elapsed:6.2f}s")
    return row_count, pk_uniq, indexes, fks


def extract_pre_ddl(filepath):
    """Extract only PRE-DATA DDL statements quickly by reading head (and checking inheritance)."""
    pre = []
    inherits_parent = None
    # Read first 256 KB to locate CREATE TABLE / SEQUENCE / COMMENT / SET DEFAULT;
    # fall back to full stream if file is small or CREATE TABLE isn't finished yet.
    sz = os.path.getsize(filepath)
    if sz <= 524288:
        for stmt in iter_sql_statements(filepath):
            if should_skip_stmt(stmt):
                continue
            kind = classify_stmt(stmt)
            if kind == "pre":
                if stmt.upper().startswith("CREATE TABLE "):
                    m = INHERITS_RE.search(stmt)
                    if m:
                        inherits_parent = m.group(1)
                pre.append(stmt)
    else:
        # For large files, PRE-DATA ends as soon as the first INSERT INTO appears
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


def main():
    ap = argparse.ArgumentParser(description="Restore Odoo 10 per-table SQL dumps into PostgreSQL 17.")
    ap.add_argument("--db", default="legacy_odoo", help="Target PostgreSQL database name")
    ap.add_argument(
        "--dump-dir",
        default="/Users/amrulhz/.gemini/antigravity/scratch/sis-lspp/legacy/db-dump",
        help="Directory containing itbas-<table>-YYYY-MM-DD.sql files",
    )
    ap.add_argument("--mode", choices=("lean", "full"), default="lean", help="lean skips chatter/metadata bloat")
    ap.add_argument("--drop-existing", action="store_true", help="Drop and recreate target database first")
    ap.add_argument("--batch-size", type=int, default=10000, help="INSERT statements per transaction")
    args = ap.parse_args()

    if not os.path.isdir(args.dump_dir):
        print(f"ERROR: dump dir not found: {args.dump_dir}", file=sys.stderr)
        sys.exit(1)

    t_start = time.time()
    all_files = []
    skipped_tables = []
    for fn in sorted(os.listdir(args.dump_dir)):
        if not fn.endswith(".sql"):
            continue
        m = FILE_RE.match(fn)
        if not m:
            continue
        tname = m.group(1)
        if args.mode == "lean" and tname in LEAN_SKIP_TABLES:
            skipped_tables.append(tname)
            continue
        all_files.append((tname, os.path.join(args.dump_dir, fn)))

    print(f"Mode: {args.mode} | Target DB: {args.db} | Files to load: {len(all_files)} | Skipped: {len(skipped_tables)}")
    if skipped_tables:
        print(f"Skipped tables: {', '.join(sorted(skipped_tables))}")

    if args.drop_existing:
        recreate_database(args.db)
    else:
        ensure_database_exists(args.db)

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

    # Ensure parents (e.g. ir_actions) are created before children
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
        PLACEHOLDER_SIS_MD_KETERANGAN_DDL.strip(),
    ]
    for tname in ordered:
        ddl_parts.extend(pre_map[tname])

    run_psql_script(args.db, "\n".join(ddl_parts) + "\n", on_error_stop=True)
    created_tables = set(ordered) | {"sis_md_keterangan"}
    print(f"Created {len(created_tables)} tables (incl. placeholder sis_md_keterangan) in {time.time() - p1_start:.2f}s")

    # PHASE 2: DATA (Batched INSERT + setval)
    p2_start = time.time()
    print("\n=== PHASE 2: DATA (INSERT + setval) ===")
    run_psql_script(args.db, PLACEHOLDER_SIS_MD_KETERANGAN_DATA.strip() + "\n", on_error_stop=True)

    total_rows = 13  # placeholder sis_md_keterangan
    all_pk_uniq = [PLACEHOLDER_SIS_MD_KETERANGAN_PK.strip()]
    all_indexes = []
    all_fks = []

    for tname, fp in all_files:
        rc, pk_u, idxs, fks = stream_data_for_file(args.db, tname, fp, args.batch_size)
        total_rows += rc
        all_pk_uniq.extend(pk_u)
        all_indexes.extend(idxs)
        for stmt in fks:
            all_fks.append((tname, stmt))

    print(f"Phase 2 complete: {total_rows:,} total rows loaded in {time.time() - p2_start:.2f}s")

    # PHASE 3: POST-DATA (PK, UNIQUE, INDEX, FK, ANALYZE)
    p3_start = time.time()
    print("\n=== PHASE 3: POST-DATA (PK/UNIQUE, INDEX, FK, ANALYZE) ===")

    # 3a. PK & UNIQUE constraints
    if all_pk_uniq:
        print(f"  Applying {len(all_pk_uniq)} PK/UNIQUE constraints...")
        run_psql_script(args.db, "SET client_min_messages = warning;\n" + "\n".join(all_pk_uniq) + "\n", on_error_stop=True)

    # 3b. Secondary indexes
    if all_indexes:
        print(f"  Creating {len(all_indexes)} indexes...")
        run_psql_script(args.db, "SET client_min_messages = warning;\n" + "\n".join(all_indexes) + "\n", on_error_stop=True)

    # 3c. Foreign keys (skip references to missing/skipped tables; report any FK errors explicitly)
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
            run_psql_script(args.db, "SET client_min_messages = warning;\n" + stmt + "\n", on_error_stop=True)
            applied_fks += 1
        except RuntimeError as e:
            failed_fks.append((src_table, target, str(e)))

    print(f"  Foreign keys applied: {applied_fks} | skipped (missing/lean target): {len(skipped_fks)} | failed: {len(failed_fks)}")
    if skipped_fks:
        by_target = {}
        for s, t in skipped_fks:
            by_target.setdefault(t, []).append(s)
        for t, srcs in sorted(by_target.items()):
            print(f"    skipped target '{t}' ({len(srcs)} FKs): {', '.join(sorted(set(srcs))[:8])}")
    if failed_fks:
        print("  FAILED FKs (data kept intact):")
        for s, t, err in failed_fks:
            print(f"    {s} -> {t}: {err[:250]}")

    # 3d. ANALYZE
    print("  Running ANALYZE...")
    run_psql_script(args.db, "ANALYZE;\n", on_error_stop=True)

    print(f"\nDONE in {time.time() - t_start:.2f}s (Phase 3: {time.time() - p3_start:.2f}s)")


if __name__ == "__main__":
    main()
