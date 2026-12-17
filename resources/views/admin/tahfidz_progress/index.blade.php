@extends('layout')

@section('main-content')
<style>
    /* Styling Bersih & Minimalis */
    .content-wrapper {
        min-height: 100vh;
        padding-bottom: 50px;
    }

    /* Kartu Statistik Minimalis */
    .stat-card-clean {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        padding: 18px 20px;
        transition: border-color 0.2s ease;
    }
    .stat-card-clean:hover {
        border-color: #cbd5e1;
    }
    .stat-title {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .stat-number {
        font-size: 1.85rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .stat-unit {
        font-size: 0.85rem;
        font-weight: 500;
        color: #64748b;
        margin-left: 3px;
    }
    .stat-subtext {
        font-size: 0.75rem;
        color: #94a3b8;
        margin-top: 4px;
    }

    /* Container Kartu */
    .card-clean-container {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }

    /* Form Filter */
    .form-label-clean {
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 5px;
    }
    .form-control-clean, .form-select-clean {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.88rem;
        color: #1e293b;
        background-color: #ffffff;
    }
    .form-control-clean:focus, .form-select-clean:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
        outline: none;
    }

    /* Tabel Minimalis */
    .table-clean {
        margin-bottom: 0;
    }
    .table-clean thead th {
        background: #f8fafc;
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 16px;
        white-space: nowrap;
    }
    .table-clean tbody td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.88rem;
    }
    .table-clean tbody tr:hover {
        background-color: #f8fafc;
    }

    /* Badges Sederhana */
    .badge-plain {
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: 600;
        font-size: 0.72rem;
        display: inline-block;
    }
    .badge-ziyadah { background: #dcfce7; color: #166534; }
    .badge-murajaah { background: #e0f2fe; color: #0369a1; }
    .badge-ujian { background: #f3e8ff; color: #6b21a8; }

    .badge-mutu-mumtaz { background: #dcfce7; color: #166534; }
    .badge-mutu-jayyid-jiddan { background: #e0f2fe; color: #0369a1; }
    .badge-mutu-jayyid { background: #fef9c3; color: #854d0e; }
    .badge-mutu-maqbul { background: #fee2e2; color: #991b1b; }

    /* Skor Rincian */
    .skor-tag {
        font-size: 0.7rem;
        color: #475569;
        background: #f1f5f9;
        padding: 2px 6px;
        border-radius: 4px;
        display: inline-block;
    }

    /* Dark Mode */
    [data-theme="dark"] .stat-card-clean,
    [data-theme="dark"] .card-clean-container {
        background: #1e293b;
        border-color: #334155;
    }
    [data-theme="dark"] .stat-number { color: #f8fafc; }
    [data-theme="dark"] .form-control-clean,
    [data-theme="dark"] .form-select-clean {
        background: #0f172a;
        border-color: #334155;
        color: #f8fafc;
    }
    [data-theme="dark"] .table-clean thead th {
        background: #0f172a;
        color: #94a3b8;
        border-color: #334155;
    }
    [data-theme="dark"] .table-clean tbody td {
        border-color: #334155;
        color: #e2e8f0;
    }
    [data-theme="dark"] .skor-tag {
        background: #334155;
        color: #cbd5e1;
    }
</style>

<div class="content-wrapper">
    <div class="container-fluid px-4 py-4">

        <!-- Top Header -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Progress Hafalan Santri</h1>
                <p class="text-muted small mb-0">Catatan mutabaah setoran harian (Ziyadah, Muraja'ah, dan Ujian Juz)</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.tahfidz-progress.rekap') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-2">
                    Rekapitulasi Santri
                </a>
                <a href="{{ route('admin.tahfidz-progress.create') }}" class="btn btn-primary btn-sm px-3 py-2 rounded-2 fw-semibold">
                    Tambah Setoran
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-2 py-2 px-3 mb-3 small" style="background:#dcfce7; color:#166534;">
                {{ session('success') }}
            </div>
        @endif

        <!-- 4 Kartu Statistik Bersih (Tanpa Logo/Ikon Dekoratif) -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card-clean">
                    <div class="stat-title">Total Setoran Hari Ini</div>
                    <div class="stat-number">{{ $totalSetoranHariIni }}</div>
                    <div class="stat-subtext">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card-clean">
                    <div class="stat-title">Santri Menyetor</div>
                    <div class="stat-number">{{ $totalSantriHariIni }}<span class="stat-unit">santri</span></div>
                    <div class="stat-subtext">Aktif menyetor hari ini</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card-clean">
                    <div class="stat-title">Halaman Disetor</div>
                    <div class="stat-number">{{ number_format($totalHalamanHariIni, 1) }}<span class="stat-unit">halaman</span></div>
                    <div class="stat-subtext">Akumulasi halaman hari ini</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card-clean">
                    <div class="stat-title">Ziyadah / Muraja'ah</div>
                    <div class="stat-number">
                        <span class="text-success">{{ $totalZiyadahHariIni }}</span> <span style="font-weight:300; color:#94a3b8;">/</span> <span class="text-primary">{{ $totalMurajaahHariIni }}</span>
                    </div>
                    <div class="stat-subtext">Perbandingan jenis setoran</div>
                </div>
            </div>
        </div>

        <!-- Filter & Pencarian Sederhana -->
        <div class="card-clean-container mb-4">
            <div class="p-3">
                <form method="GET" action="{{ route('admin.tahfidz-progress.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label-clean">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-clean" onchange="this.form.submit()">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label-clean">Kelas</label>
                        <select name="kelas_id" class="form-select form-select-clean" onchange="this.form.submit()">
                            <option value="">-- Semua Kelas --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="form-label-clean">Jenis Setoran</label>
                        <select name="jenis_setoran" class="form-select form-select-clean" onchange="this.form.submit()">
                            <option value="">-- Semua --</option>
                            <option value="Ziyadah" {{ $jenisSetoran == 'Ziyadah' ? 'selected' : '' }}>Ziyadah</option>
                            <option value="Muraja'ah" {{ $jenisSetoran == "Muraja'ah" ? 'selected' : '' }}>Muraja'ah</option>
                            <option value="Ujian Juz" {{ $jenisSetoran == 'Ujian Juz' ? 'selected' : '' }}>Ujian Juz</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label-clean">Cari Santri</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-clean" placeholder="Nama atau NIS...">
                    </div>
                    <div class="col-12 col-md-1">
                        <button type="submit" class="btn btn-primary w-100 py-2 rounded-2 btn-sm fw-medium">
                            Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Catatan Setoran Rapi -->
        <div class="card-clean-container">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Data Setoran: {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</h6>
                    <small class="text-muted">Total {{ $progressList->total() }} catatan</small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-clean align-middle">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th>Santri</th>
                            <th>Kelas</th>
                            <th>Jenis</th>
                            <th>Materi Setoran</th>
                            <th class="text-center">Juz</th>
                            <th class="text-center">Halaman</th>
                            <th>Nilai Mutu</th>
                            <th>Pembimbing</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($progressList as $index => $item)
                            <tr>
                                <td class="text-center text-muted small">{{ $progressList->firstItem() + $index }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $item->santri->nama_lengkap ?? '-' }}</div>
                                    <small class="text-muted">NIS: {{ $item->santri->no_induk ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="text-secondary small">{{ $item->santri->kelas->nama_kelas ?? '-' }}</span>
                                </td>
                                <td>
                                    @if($item->jenis_setoran == 'Ziyadah')
                                        <span class="badge-plain badge-ziyadah">Ziyadah</span>
                                    @elseif($item->jenis_setoran == "Muraja'ah")
                                        <span class="badge-plain badge-murajaah">Muraja'ah</span>
                                    @else
                                        <span class="badge-plain badge-ujian">Ujian Juz</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        @if($item->surat_mulai)
                                            {{ $item->surat_mulai }} (Ayat {{ $item->ayat_mulai ?? 1 }})
                                            @if($item->surat_selesai && ($item->surat_selesai != $item->surat_mulai || $item->ayat_selesai != $item->ayat_mulai))
                                                s/d {{ $item->surat_selesai }} (Ayat {{ $item->ayat_selesai ?? '-' }})
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                    @if($item->keterangan)
                                        <small class="text-muted d-block mt-1" style="font-size: 0.76rem;">
                                            {{ $item->keterangan }}
                                        </small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($item->juz_mulai)
                                        <span class="fw-bold text-dark">Juz {{ $item->juz_mulai }}</span>
                                        @if($item->juz_selesai && $item->juz_selesai != $item->juz_mulai)
                                            - {{ $item->juz_selesai }}
                                        @endif
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-primary">{{ number_format($item->jumlah_halaman, 1) }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark">{{ number_format($item->nilai_rata_rata ?? 0, 1) }}</span>
                                        @if(str_contains($item->predikat_mutu, 'Mumtaz'))
                                            <span class="badge-plain badge-mutu-mumtaz">Mumtaz</span>
                                        @elseif(str_contains($item->predikat_mutu, 'Jayyid Jiddan'))
                                            <span class="badge-plain badge-mutu-jayyid-jiddan">J. Jiddan</span>
                                        @elseif(str_contains($item->predikat_mutu, 'Jayyid'))
                                            <span class="badge-plain badge-mutu-jayyid">Jayyid</span>
                                        @else
                                            <span class="badge-plain badge-mutu-maqbul">Maqbul</span>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="skor-tag">Adab: {{ $item->nilai_adab ?? 0 }}</span>
                                        <span class="skor-tag">Lcr: {{ $item->nilai_kelancaran ?? 0 }}</span>
                                        <span class="skor-tag">Tjw: {{ $item->nilai_tajwid ?? 0 }}</span>
                                        <span class="skor-tag">Fsh: {{ $item->nilai_fashahah ?? 0 }}</span>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-dark">{{ $item->guru->nama ?? 'Musyrif' }}</small>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('admin.tahfidz-progress.edit', $item->id) }}" class="btn btn-sm btn-light border px-2 py-1 text-dark" style="font-size: 0.78rem;">
                                            Edit
                                        </a>
                                        <form action="{{ route('admin.tahfidz-progress.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus catatan setoran ini?')" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border px-2 py-1 text-danger" style="font-size: 0.78rem;">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted small">
                                    Belum ada catatan setoran pada tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($progressList->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $progressList->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
