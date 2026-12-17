@extends('layout')

@section('title', 'Riwayat Notifikasi WhatsApp')

@section('main-content')
<div class="content-wrapper p-3 p-md-4">

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center mb-3 py-2 px-3 rounded-3" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning d-flex align-items-center mb-3 py-2 px-3 rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div>{{ session('warning') }}</div>
        </div>
    @endif

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="h3 fw-bold mb-1">Riwayat Notifikasi WhatsApp</h1>
            <p class="text-muted small mb-0">Log pengiriman laporan hafalan santri ke wali santri via Fonnte API</p>
        </div>
        <div>
            <a href="{{ route('admin.tahfidz-progress.rekap') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Ke Rekap Progress
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4 border-0 shadow-sm rounded-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.wa.riwayat') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Tanggal Kirim</label>
                    <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Jenis Pesan</label>
                    <select name="jenis" class="form-select form-select-sm">
                        <option value="">-- Semua Jenis --</option>
                        <option value="mingguan" {{ request('jenis') == 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                        <option value="semester" {{ request('jenis') == 'semester' ? 'selected' : '' }}>Semester</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Status Pengiriman</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        <option value="terkirim" {{ request('status') == 'terkirim' ? 'selected' : '' }}>Terkirim</option>
                        <option value="gagal" {{ request('status') == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.wa.riwayat') }}" class="btn btn-light btn-sm border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">No</th>
                            <th>Santri</th>
                            <th>No. WA Wali</th>
                            <th>Jenis Pesan</th>
                            <th>Status</th>
                            <th>Waktu Kirim</th>
                            <th>Pesan</th>
                            <th>Keterangan / Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $index => $log)
                            <tr>
                                <td class="ps-3 text-muted small">{{ $logs->firstItem() + $index }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $log->santri?->nama_lengkap ?? '-' }}</div>
                                    <small class="text-muted">NIS: {{ $log->santri?->no_induk ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="font-monospace small text-primary">{{ $log->no_wa_tujuan }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.72rem;">
                                        {{ $log->jenis_pesan }}
                                    </span>
                                </td>
                                <td>
                                    @if($log->status === 'terkirim')
                                        <span class="badge bg-success" style="font-size: 0.72rem;">Terkirim</span>
                                    @else
                                        <span class="badge bg-danger" style="font-size: 0.72rem;">Gagal</span>
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ $log->dikirim_pada ? $log->dikirim_pada->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalPesan{{ $log->id }}">
                                        Lihat Pesan
                                    </button>

                                    {{-- Modal Detail Pesan --}}
                                    <div class="modal fade" id="modalPesan{{ $log->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Detail Pesan WhatsApp</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-2 small text-muted">
                                                        <strong>Kepada:</strong> {{ $log->santri?->nama_lengkap }} ({{ $log->no_wa_tujuan }})
                                                    </div>
                                                    <pre class="bg-light p-3 rounded-2 text-dark small" style="white-space: pre-wrap; font-family: inherit;">{{ $log->pesan }}</pre>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small text-danger">
                                    {{ $log->catatan_error ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    Belum ada data riwayat notifikasi WhatsApp.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

