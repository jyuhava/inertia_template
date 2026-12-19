<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>KHS {{ $mahasiswa->nim }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #111; }
        .header { width: 100%; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 12px; }
        .header td { vertical-align: middle; }
        .logo { width: 64px; }
        .instansi { font-size: 14px; font-weight: bold; letter-spacing: .5px; }
        .alamat { font-size: 9px; color: #555; margin-top: 2px; }
        h1 { font-size: 13px; text-align: center; letter-spacing: 1.5px; margin: 14px 0 10px; text-transform: uppercase; }
        .info { width: 100%; margin-bottom: 10px; }
        .info td { padding: 2px 0; font-size: 10.5px; }
        .info .label { width: 84px; color: #555; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #999; padding: 4px 5px; }
        table.data th { background: #eee; font-size: 9px; text-transform: uppercase; letter-spacing: .4px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .ringkas { width: 100%; margin-top: 10px; border-collapse: collapse; }
        .ringkas td { width: 25%; border: 1px solid #999; padding: 6px; text-align: center; }
        .ringkas .label { font-size: 8.5px; color: #555; text-transform: uppercase; letter-spacing: .5px; display: block; }
        .ringkas .value { font-size: 14px; font-weight: bold; }
        .ttd { width: 100%; margin-top: 26px; }
        .ttd td { width: 50%; text-align: center; font-size: 10px; }
        .ttd .space { height: 52px; }
        .ttd .nama { border-top: 1px solid #111; display: inline-block; padding-top: 3px; min-width: 170px; }
        .muted { color: #666; font-size: 9px; text-align: left !important; vertical-align: bottom; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width:70px;">
                <img class="logo" alt="Logo STIT Al Wafi"
                     src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-stit-alwafi.png'))) }}">
            </td>
            <td>
                <div class="instansi">SEKOLAH TINGGI ILMU TARBIYAH AL WAFI</div>
                <div class="alamat">Bogor, Jawa Barat &middot; Sistem Informasi Akademik (SIAKAD)</div>
            </td>
        </tr>
    </table>

    <h1>Kartu Hasil Studi (KHS)</h1>

    <table class="info">
        <tr>
            <td class="label">Nama</td><td>: {{ $mahasiswa->nama_lengkap }}</td>
            <td class="label">Semester</td><td>: {{ $periodeKrs->semester?->nama_semester ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td><td>: {{ $mahasiswa->nim }}</td>
            <td class="label">Tahun Ajaran</td><td>: {{ $periodeKrs->tahunAjaran?->nama_tahun_ajaran ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td><td>: {{ $mahasiswa->prodi?->nama_prodi ?? $mahasiswa->program_studi }}</td>
            <td class="label">Periode</td><td>: {{ $periodeKrs->nama_periode ?? '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:70px;">Kode</th>
                <th>Mata Kuliah</th>
                <th style="width:34px;">SKS</th>
                <th style="width:48px;">Angka</th>
                <th style="width:42px;">Huruf</th>
                <th style="width:42px;">Bobot</th>
                <th style="width:46px;">Mutu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($krs as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $item['kode_mata_kuliah'] }}</td>
                    <td>{{ $item['nama_mata_kuliah'] }}</td>
                    <td class="center">{{ $item['sks'] }}</td>
                    <td class="center">{{ $item['nilai_angka'] ?? '-' }}</td>
                    <td class="center">{{ $item['nilai_huruf'] }}</td>
                    <td class="center">{{ number_format((float) $item['bobot'], 2) }}</td>
                    <td class="center">{{ number_format((float) $item['mutu'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">Belum ada mata kuliah yang disetujui pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="right">Total</td>
                <td class="center">{{ $totalSks }}</td>
                <td colspan="3"></td>
                <td class="center">{{ number_format((float) $totalMutu, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="ringkas">
        <tr>
            <td><span class="label">Total SKS</span><span class="value">{{ $totalSks }}</span></td>
            <td><span class="label">Total Mutu</span><span class="value">{{ number_format((float) $totalMutu, 2) }}</span></td>
            <td><span class="label">IPS</span><span class="value">{{ number_format((float) $ips, 2) }}</span></td>
            <td><span class="label">IPK</span><span class="value">{{ number_format((float) $ipk, 2) }}</span></td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td class="muted">Dicetak pada {{ $tanggalCetak }}</td>
            <td>
                Bogor, {{ $tanggalCetak }}<br>
                Bagian Akademik
                <div class="space"></div>
                <span class="nama">(...................................)</span>
            </td>
        </tr>
    </table>
</body>
</html>
