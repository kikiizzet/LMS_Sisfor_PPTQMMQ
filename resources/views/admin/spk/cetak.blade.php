<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil SPK Santri Berprestasi - PPTQ MMQ Pacitan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            color: #1e293b;
            margin: 20mm;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h2 { margin: 0; font-size: 16pt; text-transform: uppercase; }
        .header h3 { margin: 4px 0; font-size: 13pt; font-weight: normal; }
        .header p { margin: 2px 0; font-size: 9pt; color: #475569; }
        .meta-info { margin-bottom: 15px; font-size: 10pt; }
        .meta-info table td { padding: 3px 6px; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 9.5pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #000;
            padding: 6px 8px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .ttd-wrapper {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        .ttd-box {
            text-align: center;
            width: 200px;
        }
        .ttd-space { height: 70px; }
        @media print {
            body { margin: 10mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">
            🖨️ Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h2>Pondok Pesantren Tahfidzul Qur'an</h2>
        <h2>Makkah Madinatul Qur'an (PPTQ MMQ) Pacitan</h2>
        <p>Dusun Barong Wetan, Desa Candi, Kec. Pringkuku, Kab. Pacitan, Jawa Timur</p>
        <h3 style="margin-top: 10px; font-weight: bold;">BERITA ACARA & LAPORAN PENETAPAN SANTRI BERPRESTASI</h3>
        <p>Berdasarkan Metode Sistem Pendukung Keputusan Fuzzy-SAW (Simple Additive Weighting)</p>
    </div>

    <div class="meta-info">
        <table>
            <tr>
                <td style="width: 130px;">Filter Kelas</td>
                <td>: {{ $kelas ? $kelas->nama_kelas : 'Seluruh Kelas' }}</td>
            </tr>
            <tr>
                <td>Tanggal Penetapan</td>
                <td>: {{ $tanggal->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td>Bobot Kriteria</td>
                <td>: Akademik (20%), Tahfidz (35%), Akhlak (35%), Ekskul (5%), Ketidakhadiran (5%)</td>
            </tr>
        </table>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 35px;">Rank</th>
                <th>Nama Santri</th>
                <th>NIS</th>
                <th>Kelas</th>
                <th>Akademik (C1)</th>
                <th>Tahfidz (C2)</th>
                <th>Akhlak (C3)</th>
                <th>Ekskul (C4)</th>
                <th>Alfa (C5)</th>
                <th>Skor V</th>
                <th>Kategori Penetapan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ranking as $item)
                <tr>
                    <td class="text-center fw-bold">{{ $item['rank'] }}</td>
                    <td class="fw-bold">{{ $item['nama_lengkap'] }}</td>
                    <td class="text-center">{{ $item['nis'] }}</td>
                    <td class="text-center">{{ $item['kelas'] }}</td>
                    <td class="text-center">{{ number_format($item['x']['c1'], 1) }}</td>
                    <td class="text-center">{{ number_format($item['x']['c2'], 1) }}</td>
                    <td class="text-center">{{ number_format($item['x']['c3'], 1) }}</td>
                    <td class="text-center">{{ number_format($item['x']['c4'], 1) }}</td>
                    <td class="text-center">{{ $item['x']['c5_kejadian'] }}x</td>
                    <td class="text-center fw-bold">{{ number_format($item['nilai_v'], 4) }}</td>
                    <td>{{ $item['kategori'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-wrapper">
        <div class="ttd-box">
            Mengetahui,<br>
            <strong>Kepala PPTQ MMQ Pacitan</strong>
            <div class="ttd-space"></div>
            <strong><u>Ustadz Pengasuh, S.Pd.I</u></strong>
        </div>
        <div class="ttd-box">
            Pacitan, {{ $tanggal->translatedFormat('d F Y') }}<br>
            <strong>Pengelola SPK / Musyrif</strong>
            <div class="ttd-space"></div>
            <strong><u>Muhammad Syauqi I.S.</u></strong>
        </div>
    </div>

</body>
</html>

