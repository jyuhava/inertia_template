<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi {{ $title }} - SIAKAD STIT Al-Wafi</title>
    <style>
        :root {
            --ink: #1c1917;
            --muted: #57534e;
            --line: #e7e5e4;
            --bg: #f5f5f4;
            --card: #ffffff;
            --green: #047857;
            --green-bg: #ecfdf5;
            --green-line: #a7f3d0;
            --red: #b91c1c;
            --red-bg: #fef2f2;
            --red-line: #fecaca;
            --brand: #0f172a;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: var(--bg);
            color: var(--ink);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 15px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .page {
            width: 100%;
            max-width: 680px;
            margin: 0 auto;
            padding: 28px 16px 40px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
        }
        .brand img {
            width: 56px;
            height: 56px;
            object-fit: contain;
            flex: 0 0 auto;
        }
        .brand-kicker {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .brand-name {
            font-size: 16px;
            font-weight: 800;
            line-height: 1.25;
            color: var(--brand);
        }
        .brand-sub {
            font-size: 12px;
            color: var(--muted);
            margin-top: 2px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(28, 25, 23, .06);
        }
        .card-head {
            padding: 22px 22px 18px;
            border-bottom: 1px solid var(--line);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            border: 1px solid transparent;
        }
        .badge svg { width: 15px; height: 15px; flex: 0 0 auto; }
        .badge-valid { background: var(--green-bg); color: var(--green); border-color: var(--green-line); }
        .badge-invalid { background: var(--red-bg); color: var(--red); border-color: var(--red-line); }
        .doc-title {
            margin: 14px 0 2px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -.01em;
            color: var(--brand);
        }
        .doc-id {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
            font-size: 12px;
            color: var(--muted);
            word-break: break-all;
        }
        .card-body { padding: 22px; }
        .notice {
            padding: 13px 15px;
            border-radius: 12px;
            border: 1px solid var(--red-line);
            background: var(--red-bg);
            color: #7f1d1d;
            font-size: 14px;
        }
        .notice strong { display: block; margin-bottom: 2px; color: var(--red); }
        .section-label {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--muted);
            margin: 0 0 10px;
        }
        .student {
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fafaf9;
            margin-bottom: 20px;
        }
        .student-name {
            font-size: 19px;
            font-weight: 800;
            line-height: 1.3;
            color: var(--brand);
            text-transform: uppercase;
        }
        .student-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 18px;
            margin-top: 6px;
            font-size: 13px;
            color: var(--muted);
        }
        .student-meta b { color: var(--ink); font-weight: 700; }
        .period {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 20px;
            margin-bottom: 18px;
            padding: 12px 14px;
            border: 1px dashed #d6d3d1;
            border-radius: 12px;
            font-size: 13px;
            color: var(--muted);
        }
        .period b { color: var(--ink); }
        .fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .field {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 12px 14px;
            background: #fff;
        }
        .field-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 4px;
        }
        .field-value {
            font-size: 16px;
            font-weight: 800;
            color: var(--brand);
            word-break: break-word;
        }
        .footer {
            border-top: 1px dashed #d6d3d1;
            margin-top: 22px;
            padding-top: 14px;
            font-size: 12px;
            color: var(--muted);
        }
        .footer p { margin: 0 0 6px; }
        .footer-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 4px 12px;
            color: #78716c;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
            font-size: 11px;
        }
        .back-link {
            display: inline-block;
            margin-top: 18px;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
            text-decoration: none;
        }
        .back-link:hover { color: var(--brand); }
        @media (max-width: 520px) {
            .page { padding-top: 18px; }
            .card-head, .card-body { padding-left: 16px; padding-right: 16px; }
            .doc-title { font-size: 19px; }
            .fields { grid-template-columns: 1fr; }
            .brand img { width: 46px; height: 46px; }
        }
        @media print {
            body { background: #fff; }
            .page { max-width: none; padding: 0; }
            .card { box-shadow: none; border-color: #d6d3d1; }
            .back-link { display: none; }
        }
    </style>
</head>
<body>
    <main class="page">
        <header class="brand">
            <img src="{{ asset('images/logo-stit-alwafi.png') }}" alt="Logo STIT Al-Wafi">
            <div>
                <div class="brand-kicker">Verifikasi Dokumen Digital</div>
                <div class="brand-name">SEKOLAH TINGGI ILMU TARBIYAH (STIT) AL-WAFI BOGOR</div>
                <div class="brand-sub">Sistem Informasi Akademik (SIAKAD)</div>
            </div>
        </header>

        <section class="card">
            <div class="card-head">
                @if ($valid)
                    <span class="badge badge-valid">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Dokumen Valid
                    </span>
                @else
                    <span class="badge badge-invalid">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        Dokumen Tidak Valid
                    </span>
                @endif
                <h1 class="doc-title">{{ $title }}</h1>
                <div class="doc-id">DOC-ID: {{ $docId }}</div>
            </div>

            <div class="card-body">
                @if (! $valid)
                    <div class="notice">
                        <strong>Verifikasi gagal</strong>
                        {{ $reason ?? 'Dokumen tidak dapat diverifikasi.' }}
                    </div>
                @else
                    <p class="section-label">Data Mahasiswa</p>
                    <div class="student">
                        <div class="student-name">{{ $student['nama'] }}</div>
                        <div class="student-meta">
                            <span>NIM: <b>{{ $student['nim'] }}</b></span>
                            <span>Program Studi: <b>{{ $student['prodi'] }}</b></span>
                        </div>
                    </div>

                    <div class="period">
                        <span>Semester: <b>{{ $period['semester'] }}</b></span>
                        <span>Tahun Akademik: <b>{{ $period['tahun_ajaran'] }}</b></span>
                        @if ($period['nama'] && $period['nama'] !== '-')
                            <span>Periode: <b>{{ $period['nama'] }}</b></span>
                        @endif
                    </div>

                    <p class="section-label">Ringkasan Dokumen</p>
                    <div class="fields">
                        @foreach ($fields as $field)
                            <div class="field">
                                <div class="field-label">{{ $field['label'] }}</div>
                                <div class="field-value">{{ $field['value'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="footer">
                        <p>Dokumen ini terverifikasi dan datanya sesuai dengan catatan akademik resmi SIAKAD STIT Al-Wafi Bogor.</p>
                        <div class="footer-meta">
                            <span>Diverifikasi: {{ $verifiedAt }}</span>
                            <span>Kode: {{ $code }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <a class="back-link" href="{{ url('/') }}">&larr; Kembali ke SIAKAD</a>
    </main>
</body>
</html>
