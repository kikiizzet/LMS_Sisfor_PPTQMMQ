@extends('layout')

@section('main-content')
<style>
    .card-clean-container {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .badge-juz {
        background: #e0f2fe;
        color: #0369a1;
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.8rem;
        display: inline-block;
    }
    .form-label-clean {
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 5px;
    }
    .form-select-clean {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.88rem;
        color: #1e293b;
        background-color: #ffffff;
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
        position: sticky;
        top: 0;
        z-index: 5;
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

    .table-scroll-top-wrapper {
        overflow-x: auto;
        overflow-y: hidden;
        height: 12px;
        background: #f1f5f9;
        border-bottom: 1px solid #e2e8f0;
    }
    .table-scroll-top-wrapper::-webkit-scrollbar,
    .table-responsive-pinned::-webkit-scrollbar {
        height: 8px;
        width: 8px;
    }
    .table-scroll-top-wrapper::-webkit-scrollbar-track,
    .table-responsive-pinned::-webkit-scrollbar-track {
        background: #f1f5f9;
    }
    .table-scroll-top-wrapper::-webkit-scrollbar-thumb,
    .table-responsive-pinned::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 4px;
    }
    .table-scroll-top-wrapper::-webkit-scrollbar-thumb:hover,
    .table-responsive-pinned::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }

    .table-responsive-pinned {
        max-height: 72vh;
        overflow-y: auto;
        overflow-x: auto;
    }

    [data-theme="dark"] .table-scroll-top-wrapper {
        background: #0f172a;
        border-color: #334155;
    }
    [data-theme="dark"] .table-scroll-top-wrapper::-webkit-scrollbar-track,
    [data-theme="dark"] .table-responsive-pinned::-webkit-scrollbar-track {
        background: #1e293b;
    }
    [data-theme="dark"] .table-scroll-top-wrapper::-webkit-scrollbar-thumb,
    [data-theme="dark"] .table-responsive-pinned::-webkit-scrollbar-thumb {
        background: #475569;
    }

    [data-theme="dark"] .card-clean-container {
        background: #1e293b;
        border-color: #334155;
    }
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

    @media print {
        #sidebar, .top-navbar, .no-print {
            display: none !important;
        }
        #content, .content-wrapper {
            padding: 0 !important;
            margin: 0 !important;
            background: #fff !important;
        }
        .card-clean-container {
            box-shadow: none !important;
            border: none !important;
        }
    }
</style>

<div class="content-wrapper">
    <div class="container-fluid px-4 py-4">

        {{-- Alerts --}}
        @if(session('success'))
            <div class="alert alert-success d-flex align-items-center mb-3 py-2 px-3 rounded-3 no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning d-flex align-items-center mb-3 py-2 px-3 rounded-3 no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>{{ session('warning') }}</div>
            </div>
        @endif

        <!-- Top Header -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 no-print">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Rekapitulasi Capaian Hafalan</h1>
                <p class="text-muted small mb-0">Laporan akumulasi capaian Ziyadah, Muraja'ah, dan rata-rata nilai mutu per santri</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-success btn-sm px-3 py-2 rounded-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBulkWaMingguan">
                    <i class="bi bi-whatsapp me-1"></i> Kirim WA Mingguan
                </button>
                <button type="button" class="btn btn-outline-success btn-sm px-3 py-2 rounded-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBulkWaSemester">
                    <i class="bi bi-whatsapp me-1"></i> Kirim WA Semester
                </button>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-2">
                    Cetak Laporan
                </button>
                <a href="{{ route('admin.tahfidz-progress.index') }}" class="btn btn-light border btn-sm px-3 py-2 rounded-2">
                    Kembali ke Harian
                </a>
                <a href="{{ route('admin.tahfidz-progress.create') }}" class="btn btn-primary btn-sm px-3 py-2 rounded-2 fw-semibold">
                    Tambah Setoran
                </a>
            </div>
        </div>

        <!-- Filter Kelas -->
        <div class="card-clean-container mb-4 no-print">
            <div class="p-3">
                <form method="GET" action="{{ route('admin.tahfidz-progress.rekap') }}" class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <label class="form-label-clean">Filter Kelas</label>
                        <select name="kelas_id" class="form-select form-select-clean" onchange="this.form.submit()">
                            <option value="">-- Semua Kelas --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Rekapitulasi -->
        <div class="card-clean-container">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Laporan Akumulasi Santri (Total {{ count($rekapData) }} Santri)</h6>
                    <small class="text-muted">Standar estimasi juz: 20 Halaman Ziyadah = 1 Juz Al-Qur'an (Mushaf Madinah)</small>
                </div>
                <div class="no-print">
                    <a href="{{ route('admin.wa.riwayat') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-clock-history me-1"></i> Riwayat WA
                    </a>
                </div>
            </div>

            <!-- Scrollbar Atas (Top Synchronized Scrollbar) -->
            <div class="table-scroll-top-wrapper no-print" id="tableScrollTopWrapper">
                <div id="tableScrollTopDummy" style="height: 1px;"></div>
            </div>

            <div class="table-responsive table-responsive-pinned" id="mainTableResponsive">
                <table class="table table-clean align-middle mb-0" id="mainTable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th>Santri</th>
                            <th>Kelas</th>
                            <th>No. WA Ortu</th>
                            <th class="text-center">Total Setoran</th>
                            <th class="text-center">Ziyadah (Hal)</th>
                            <th class="text-center">Muraja'ah (Hal)</th>
                            <th class="text-center">Estimasi Juz</th>
                            <th>Rata-rata Nilai Mutu</th>
                            <th>Setoran Terakhir</th>
                            <th class="text-center no-print" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapData as $index => $item)
                            <tr>
                                <td class="text-center text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $item->santri->nama_lengkap }}</div>
                                    <small class="text-muted">NIS: {{ $item->santri->no_induk }}</small>
                                </td>
                                <td>
                                    <span class="text-secondary small">{{ $item->santri->kelas->nama_kelas ?? '-' }}</span>
                                </td>
                                <td>
                                    @if($item->santri->no_wa_ortu)
                                        <span class="font-monospace small text-dark">{{ $item->santri->no_wa_ortu }}</span>
                                    @else
                                        <span class="badge bg-light text-danger border" style="font-size: 0.7rem;">Belum Ada</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="fw-medium text-dark">{{ $item->total_setoran }}x</span>
                                </td>
                                <td class="text-center fw-bold text-success">
                                    {{ number_format($item->total_halaman_ziyadah, 1) }}
                                </td>
                                <td class="text-center fw-bold text-primary">
                                    {{ number_format($item->total_halaman_murajaah, 1) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge-juz">
                                        {{ $item->estimasi_juz }} Juz
                                    </span>
                                </td>
                                <td>
                                    @if($item->total_setoran > 0)
                                        <div class="fw-bold {{ $item->rata_nilai >= 85 ? 'text-primary' : ($item->rata_nilai >= 75 ? 'text-success' : 'text-warning') }}">
                                            {{ number_format($item->rata_nilai, 1) }}
                                        </div>
                                        <div style="font-size: 0.72rem; color: #64748b;">
                                            Adab: {{ $item->rata_adab }} | Lcr: {{ $item->rata_kelancaran }} | Tjw: {{ $item->rata_tajwid }} | Fsh: {{ $item->rata_fashahah }}
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->setoran_terakhir)
                                        <div class="small fw-semibold text-dark">
                                            {{ $item->setoran_terakhir->surat_mulai ?? 'Juz ' . $item->setoran_terakhir->juz_mulai }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $item->setoran_terakhir->tanggal ? $item->setoran_terakhir->tanggal->translatedFormat('d M Y') : '-' }}
                                        </small>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-center no-print">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('admin.tahfidz-progress.create', ['santri_id' => $item->santri->id]) }}" class="btn btn-outline-primary" title="Input Setoran" style="font-size: 0.78rem;">
                                            Input
                                        </a>
                                        @if($item->santri->no_wa_ortu)
                                            <button type="button" class="btn btn-outline-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.78rem;">
                                                <i class="bi bi-whatsapp"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="font-size: 0.8rem;">
                                                <li>
                                                    <form method="POST" action="{{ route('admin.wa.kirim-mingguan') }}">
                                                        @csrf
                                                        <input type="hidden" name="santri_id" value="{{ $item->santri->id }}">
                                                        <button type="submit" class="dropdown-item py-2" onclick="return confirm('Kirim laporan mingguan santri ini via WhatsApp?')">
                                                            <i class="bi bi-send me-2 text-success"></i> Kirim WA Mingguan
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <a href="#" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#modalWaSingleSemester{{ $item->santri->id }}">
                                                        <i class="bi bi-journal-check me-2 text-primary"></i> Kirim WA Semester
                                                    </a>
                                                </li>
                                            </ul>

                                            {{-- Modal Single Santri Semester --}}
                                            <div class="modal fade" id="modalWaSingleSemester{{ $item->santri->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                                    <div class="modal-content">
                                                        <form method="POST" action="{{ route('admin.wa.kirim-semester') }}">
                                                            @csrf
                                                            <input type="hidden" name="santri_id" value="{{ $item->santri->id }}">
                                                            <div class="modal-header py-2">
                                                                <h6 class="modal-title fw-bold">Kirim WA Semester</h6>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body text-start">
                                                                <p class="small text-muted mb-2">Santri: <strong>{{ $item->santri->nama_lengkap }}</strong></p>
                                                                <div class="mb-2">
                                                                    <label class="form-label small fw-semibold">Semester</label>
                                                                    <select name="semester" class="form-select form-select-sm" required>
                                                                        <option value="1">Semester 1 (Ganjil)</option>
                                                                        <option value="2">Semester 2 (Genap)</option>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-2">
                                                                    <label class="form-label small fw-semibold">Tahun Pelajaran</label>
                                                                    <input type="text" name="tahun_pelajaran" value="{{ now()->year . '/' . (now()->year + 1) }}" class="form-control form-control-sm" required>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer py-2">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-success btn-sm">Kirim WA</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted small">
                                    Tidak ada data santri ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

{{-- Modal Bulk WA Mingguan --}}
<div class="modal fade" id="modalBulkWaMingguan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.wa.kirim-mingguan') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Kirim WA Mingguan (Massal)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Pesan akan dikirimkan ke nomor WhatsApp orang tua untuk semua santri yang memiliki nomor aktif.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Kelas</label>
                        <select name="kelas_id" class="form-select form-select-sm">
                            <option value="">-- Semua Kelas (Seluruh Santri Aktif) --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Mulai</label>
                            <input type="date" name="tgl_mulai" value="{{ now()->subDays(7)->format('Y-m-d') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Selesai</label>
                            <input type="date" name="tgl_selesai" value="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mulai proses pengiriman WA mingguan sekarang?')">
                        <i class="bi bi-send me-1"></i> Mulai Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Bulk WA Semester --}}
<div class="modal fade" id="modalBulkWaSemester" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.wa.kirim-semester') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Kirim WA Akhir Semester (Massal)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Laporan akumulasi capaian satu semester penuh (total juz, halaman, rata-rata nilai mutu) akan dikirimkan ke wali santri.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Kelas</label>
                        <select name="kelas_id" class="form-select form-select-sm">
                            <option value="">-- Semua Kelas (Seluruh Santri Aktif) --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Semester</label>
                            <select name="semester" class="form-select form-select-sm" required>
                                <option value="1">Semester 1 (Ganjil)</option>
                                <option value="2">Semester 2 (Genap)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tahun Pelajaran</label>
                            <input type="text" name="tahun_pelajaran" value="{{ now()->year . '/' . (now()->year + 1) }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mulai proses pengiriman WA semester sekarang?')">
                        <i class="bi bi-send me-1"></i> Mulai Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const topScroll = document.getElementById('tableScrollTopWrapper');
        const dummy = document.getElementById('tableScrollTopDummy');
        const mainTable = document.getElementById('mainTable');
        const tableContainer = document.getElementById('mainTableResponsive');

        if (topScroll && dummy && mainTable && tableContainer) {
            function syncWidth() {
                // Atur lebar dummy sama dengan lebar asli tabel
                dummy.style.width = mainTable.scrollWidth + 'px';
                // Jika tabel tidak overflow horizontal, sembunyikan scrollbar atas
                if (mainTable.scrollWidth <= tableContainer.clientWidth) {
                    topScroll.style.display = 'none';
                } else {
                    topScroll.style.display = 'block';
                }
            }

            syncWidth();
            window.addEventListener('resize', syncWidth);
            setTimeout(syncWidth, 300);

            let isSyncingTop = false;
            let isSyncingMain = false;

            topScroll.addEventListener('scroll', function() {
                if (!isSyncingTop) {
                    isSyncingMain = true;
                    tableContainer.scrollLeft = topScroll.scrollLeft;
                }
                isSyncingTop = false;
            });

            tableContainer.addEventListener('scroll', function() {
                if (!isSyncingMain) {
                    isSyncingTop = true;
                    topScroll.scrollLeft = tableContainer.scrollLeft;
                }
                isSyncingMain = false;
            });
        }
    });
</script>
@endsection
