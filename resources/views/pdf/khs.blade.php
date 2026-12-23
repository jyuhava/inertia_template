<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>KHS {{ $mahasiswa->nim }}</title>
    <style>
        @page { margin: 12mm 15mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; }
        .kop { width: 100%; border-bottom: 3px solid #111; padding-bottom: 6px; }
        .kop td { vertical-align: middle; }
        .logo { width: 62px; }
        .kop-utama { font-size: 13px; font-weight: bold; letter-spacing: .3px; }
        .kop-sub { font-size: 10px; font-weight: bold; }
        .kop-kecil { font-size: 8px; color: #444; margin-top: 2px; }
        h1 { font-size: 12px; text-align: center; letter-spacing: 1.2px; margin: 10px 0 2px; text-transform: uppercase; text-decoration: underline; }
        .sub-judul { text-align: center; font-size: 9px; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        .bio { width: 100%; border: 1px solid #666; margin-bottom: 8px; border-collapse: collapse; }
        .bio td { padding: 2.5px 6px; font-size: 9px; }
        .bio .lbl { width: 78px; color: #444; }
        .bio .titik { width: 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.data th, table.data td { border: 1px solid #333; padding: 3px 4px; }
        table.data th { background: #e8e8e8; font-size: 8px; text-transform: uppercase; letter-spacing: .3px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .ringkas { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .ringkas td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        .ringkas .judul { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; border-bottom: 1px solid #bbb; padding-bottom: 2px; margin-bottom: 4px; }
        .baris { width: 100%; border-collapse: collapse; }
        .baris td { border: 0; padding: 1px 0; font-size: 8.5px; }
        .baris .r { text-align: right; }
        .nilai-akhir { font-size: 11px; font-weight: bold; }
        .ttd { width: 100%; margin-top: 18px; }
        .ttd td { width: 50%; text-align: center; font-size: 9px; vertical-align: top; }
        .ttd .space { height: 100px; }
        .ttd .nama { border-top: 1px solid #111; display: inline-block; padding-top: 2px; min-width: 165px; font-weight: bold; text-transform: uppercase; }
        .qr-wrap { margin: 4px 0 2px; }
        .qr { width: 72px; height: 72px; border: 1px solid #111; padding: 2px; background: #fff; }
        .qr-caption { font-family: "DejaVu Sans", sans-serif; font-size: 7px; color: #444; margin-bottom: 3px; }
        .legal { margin-top: 14px; border-top: 1px dashed #999; padding-top: 4px; font-size: 7.5px; color: #555; }
        .legal .kanan { float: right; font-family: monospace; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width:70px;">
                <img class="logo" alt="Logo STIT Al Wafi"
                     src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-stit-alwafi.png'))) }}">
            </td>
            <td style="text-align:center;">
                <div class="kop-sub">YAYASAN AL-SUDAIS INDONESIA</div>
                <div class="kop-utama">SEKOLAH TINGGI ILMU TARBIYAH (STIT) AL-WAFI BOGOR</div>
                <div class="kop-sub">
                    PROGRAM STUDI {{ strtoupper($mahasiswa->prodi?->nama_prodi ?? $mahasiswa->program_studi ?? '-') }} - JENJANG S1
                </div>
                <div class="kop-kecil">Jl. Raya Arco No.1 RT.02/RW.01, Ragamukti, Citayam, Tajur Halang, Bogor, Jawa Barat</div>
                <div class="kop-kecil">Website: www.alwafi.ac.id | Email: info@alwafi.ac.id</div>
            </td>
            <td style="width:70px;"></td>
        </tr>
    </table>

    <h1>Kartu Hasil Studi (KHS)</h1>
    <div class="sub-judul">
        Semester {{ strtoupper($periodeKrs->semester?->nama_semester ?? '-') }}
        Tahun Akademik {{ $periodeKrs->tahunAjaran?->nama_tahun_ajaran ?? '-' }}
    </div>

    <table class="bio">
        <tr>
            <td class="lbl">Nama Mahasiswa</td><td class="titik">:</td><td><b>{{ strtoupper($mahasiswa->nama_lengkap) }}</b></td>
            <td class="lbl">Semester</td><td class="titik">:</td><td>{{ $periodeKrs->semester?->nama_semester ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">NIM</td><td class="titik">:</td><td>{{ $mahasiswa->nim }}</td>
            <td class="lbl">Tahun Ajaran</td><td class="titik">:</td><td>{{ $periodeKrs->tahunAjaran?->nama_tahun_ajaran ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa->prodi?->nama_prodi ?? $mahasiswa->program_studi }}</td>
            <td class="lbl">Angkatan</td><td class="titik">:</td><td>{{ $mahasiswa->angkatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Jenjang Studi</td><td class="titik">:</td><td>Strata Satu (S1)</td>
            <td class="lbl">Status</td><td class="titik">:</td><td>Aktif</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:22px;">No</th>
                <th style="width:62px;">Kode MK</th>
                <th>Nama Mata Kuliah</th>
                <th style="width:30px;">SKS (K)</th>
                <th style="width:42px;">Nilai Angka</th>
                <th style="width:38px;">Nilai Huruf</th>
                <th style="width:38px;">Bobot (B)</th>
                <th style="width:42px;">Mutu (K x B)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($krs as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ $item['kode_mata_kuliah'] }}</td>
                    <td>{{ $item['nama_mata_kuliah'] }}</td>
                    <td class="center">{{ $item['sks'] }}</td>
                    <td class="center">{{ $item['nilai_angka'] ?? '-' }}</td>
                    <td class="center"><b>{{ $item['nilai_huruf'] }}</b></td>
                    <td class="center">{{ number_format((float) $item['bobot'], 2) }}</td>
                    <td class="center">{{ number_format((float) $item['mutu'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">Tidak ada data mata kuliah pada semester ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="right"><b>Jumlah (Total)</b></td>
                <td class="center"><b>{{ $totalSks }}</b></td>
                <td colspan="3" class="center">-</td>
                <td class="center"><b>{{ number_format((float) $totalMutu, 2) }}</b></td>
            </tr>
        </tfoot>
    </table>

    <table class="ringkas">
        <tr>
            <td style="width:34%;">
                <div class="judul">Rangkuman Capaian Akademik</div>
                <table class="baris">
                    <tr><td>Total SKS Diambil</td><td class="r"><b>{{ $totalSks }} SKS</b></td></tr>
                    <tr><td>Total Bobot Mutu</td><td class="r"><b>{{ number_format((float) $totalMutu, 2) }}</b></td></tr>
                    <tr><td>Indeks Prestasi Semester (IPS)</td><td class="r nilai-akhir">{{ number_format((float) $ips, 2) }}</td></tr>
                    <tr><td>Indeks Prestasi Kumulatif (IPK)</td><td class="r nilai-akhir">{{ number_format((float) $ipk, 2) }}</td></tr>
                    <tr><td>Beban Maks. SKS Semester Depan</td><td class="r"><b>{{ $maxSksNextSemester }} SKS</b></td></tr>
                </table>
            </td>
            <td>
                <div class="judul">Standar Penilaian Akademik</div>
                <table class="baris">
                    <tr><td>A : 85 - 100</td><td class="r">4.00</td><td>&nbsp;&nbsp;C+ : 60 - 64</td><td class="r">2.30</td></tr>
                    <tr><td>A- : 80 - 84</td><td class="r">3.70</td><td>&nbsp;&nbsp;C : 55 - 59</td><td class="r">2.00</td></tr>
                    <tr><td>B+ : 75 - 79</td><td class="r">3.30</td><td>&nbsp;&nbsp;C- : 50 - 54</td><td class="r">1.70</td></tr>
                    <tr><td>B : 70 - 74</td><td class="r">3.00</td><td>&nbsp;&nbsp;D : 40 - 49</td><td class="r">1.00</td></tr>
                    <tr><td>B- : 65 - 69</td><td class="r">2.70</td><td>&nbsp;&nbsp;E : 0 - 39</td><td class="r">0.00</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <div>Mahasiswa,</div>
                <div class="space"></div>
                <span class="nama">{{ $mahasiswa->nama_lengkap }}</span><br>
                NIM: {{ $mahasiswa->nim }}
            </td>
            <td>
                <div>Bogor, {{ $tanggalCetak }}</div>
                <div>Ketua Program Studi / Bagian Akademik,</div>
                <div class="qr-wrap">
                    <img class="qr" alt="QR Verifikasi KHS STIT Al-Wafi" src="{{ $qrDataUri }}">
                </div>
                <div class="qr-caption">Dokumen Terverifikasi Digital</div>
                <span class="nama">Bagian Akademik STIT Al-Wafi</span><br>
                NIDN / NIP. 2108198501
            </td>
        </tr>
    </table>

    <div class="legal">
        * Dokumen ini sah dan diterbitkan secara resmi melalui Sistem Informasi Akademik STIT Al-Wafi Bogor.
        <span class="kanan">DOC-ID: {{ $docId }}</span>
    </div>
</body>
</html>
