<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Sertifikat — SIS LSPP</title>
    <style>
        :root { color-scheme: light; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.5;
        }
        .wrap { max-width: 720px; margin: 40px auto; padding: 0 16px; }
        .card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .header {
            background: #0f172a;
            color: #f8fafc;
            padding: 24px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .brand { font-size: 13px; letter-spacing: 0.08em; text-transform: uppercase; color: #94a3b8; }
        .title { margin: 4px 0 0; font-size: 20px; font-weight: 700; }
        .badge {
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .badge-released { background: #dcfce7; color: #166534; }
        .badge-expired { background: #fef3c7; color: #92400e; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .badge-draft { background: #e2e8f0; color: #334155; }
        .body { padding: 28px; }
        .grid { display: grid; grid-template-columns: 1fr 168px; gap: 24px; align-items: start; }
        dl { margin: 0; display: grid; grid-template-columns: 180px 1fr; row-gap: 12px; column-gap: 12px; }
        dt { font-size: 13px; color: #64748b; }
        dd { margin: 0; font-size: 14px; font-weight: 600; color: #0f172a; word-break: break-word; }
        .qr-box {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            background: #f8fafc;
        }
        .qr-box svg { width: 140px; height: 140px; display: block; margin: 0 auto; }
        .qr-caption { font-size: 11px; color: #64748b; margin-top: 8px; }
        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 14px 28px;
            font-size: 12px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        @media (max-width: 640px) {
            .grid { grid-template-columns: 1fr; }
            dl { grid-template-columns: 1fr; row-gap: 4px; }
            dd { margin-bottom: 10px; }
        }
    </style>
</head>
<body>
    @php
        $status = $certificate['status'] ?? 'draft';
        $badgeClass = match ($status) {
            'released' => 'badge-released',
            'expired' => 'badge-expired',
            'cancelled' => 'badge-cancelled',
            default => 'badge-draft',
        };
        $badgeLabel = match ($status) {
            'released' => 'VALID / DITERBITKAN',
            'expired' => 'KADALUARSA',
            'cancelled' => 'DIBATALKAN',
            default => strtoupper($status),
        };
    @endphp
    <div class="wrap">
        <div class="card">
            <div class="header">
                <div>
                    <div class="brand">Lembaga Sertifikasi Profesi Perbankan (LSPP)</div>
                    <h1 class="title">Verifikasi Sertifikat</h1>
                </div>
                <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
            </div>
            <div class="body">
                <div class="grid">
                    <dl>
                        <dt>Nomor Sertifikat</dt>
                        <dd>{{ $certificate['code'] ?: '-' }}</dd>

                        <dt>Nomor Registrasi</dt>
                        <dd>{{ $certificate['reg_number'] ?: '-' }}</dd>

                        <dt>Nama Pemegang</dt>
                        <dd>{{ $certificate['holder_name'] ?: '-' }}</dd>

                        <dt>NIA</dt>
                        <dd>{{ $certificate['holder_nia'] ?: '-' }}</dd>

                        <dt>Institusi</dt>
                        <dd>{{ $certificate['institution'] ?: '-' }}</dd>

                        <dt>Bidang Uji</dt>
                        <dd>{{ $certificate['field_of_test'] ?: '-' }}</dd>

                        <dt>Skema Sertifikasi</dt>
                        <dd>{{ $certificate['certification_scheme'] ?: '-' }}</dd>

                        <dt>Jenis Sertifikat</dt>
                        <dd>{{ ucfirst((string) ($certificate['certificate_type'] ?: '-')) }}</dd>

                        <dt>Tanggal Ujian</dt>
                        <dd>{{ $certificate['exam_at'] ? \Illuminate\Support\Carbon::parse($certificate['exam_at'])->format('d M Y') : '-' }}</dd>

                        <dt>Berlaku Sampai</dt>
                        <dd>{{ $certificate['expires_at'] ? \Illuminate\Support\Carbon::parse($certificate['expires_at'])->format('d M Y') : '-' }}</dd>
                    </dl>
                    <div class="qr-box">
                        {!! $qrSvg !!}
                        <div class="qr-caption">Pindai untuk verifikasi ulang</div>
                    </div>
                </div>
            </div>
            <div class="footer">
                <span>Token: {{ $certificate['verification_token'] }}</span>
                <span>SIS LSPP — Halaman Verifikasi Publik</span>
            </div>
        </div>
    </div>
</body>
</html>
