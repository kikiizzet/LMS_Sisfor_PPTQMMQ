@extends('layout')

@section('main-content')
<style>
    .content-wrapper { background: #f8fafc; min-height: 100vh; width: 100%; }
    .assignment-card { border: 0; border-radius: 20px; box-shadow: 0 12px 30px rgba(15, 23, 42, .05); }
    .teacher-summary { border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; }
    .assignment-table th { color: #64748b; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; }
    .assignment-table td, .assignment-table th { padding: .85rem 1rem; vertical-align: middle; }
</style>

<div class="content-wrapper">
    <div class="container-lg mt-4 mb-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1"><i class="bi bi-person-check text-primary me-2"></i>Pengampu Tahfidz</h1>
                <p class="text-muted mb-0">Atur ustadz pengampu untuk setiap santri aktif. Perubahan ini langsung digunakan pada form input nilai Tahfidz.</p>
            </div>
            <a href="{{ route('admin.santri.index') }}" class="btn btn-light border rounded-3">
                <i class="bi bi-arrow-left me-1"></i> Data Santri
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger rounded-3">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @if(session('success'))
            <div class="alert alert-success rounded-3">{{ session('success') }}</div>
        @endif

        <div class="row g-3 mb-4">
            @foreach($guruList as $guru)
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="teacher-summary p-3 h-100">
                        <div class="small text-muted text-truncate">{{ $guru->nama }}</div>
                        <div class="fw-bold fs-5">{{ $santris->where('guru_id', $guru->id)->count() }} <span class="fs-6 fw-normal text-muted">santri</span></div>
                    </div>
                </div>
            @endforeach
            <div class="col-6 col-md-4 col-xl-3">
                <div class="teacher-summary p-3 h-100 border-warning-subtle">
                    <div class="small text-muted">Belum ditentukan</div>
                    <div class="fw-bold fs-5">{{ $santris->whereNull('guru_id')->count() }} <span class="fs-6 fw-normal text-muted">santri</span></div>
                </div>
            </div>
        </div>

        <form action="{{ route('admin.santri.assignments.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card assignment-card">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-column flex-md-row gap-3 justify-content-between mb-3">
                        <input type="search" id="santriSearch" class="form-control" placeholder="Cari nama, nomor induk, atau kelas..." style="max-width: 420px;">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Simpan Penugasan
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table assignment-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Santri</th>
                                    <th>No. Induk</th>
                                    <th>Kelas</th>
                                    <th style="min-width: 230px;">Ustadz Pengampu</th>
                                </tr>
                            </thead>
                            <tbody id="assignmentRows">
                                @forelse($santris as $santri)
                                    <tr data-search="{{ \Illuminate\Support\Str::lower($santri->nama_lengkap.' '.$santri->no_induk.' '.($santri->kelas->nama_kelas ?? '')) }}">
                                        <td class="fw-semibold">{{ $santri->nama_lengkap }}</td>
                                        <td>{{ $santri->no_induk }}</td>
                                        <td>{{ $santri->kelas->nama_kelas ?? '-' }}</td>
                                        <td>
                                            <select name="assignments[{{ $santri->id }}]" class="form-select">
                                                <option value="">-- Belum ditentukan --</option>
                                                @foreach($guruList as $guru)
                                                    <option value="{{ $guru->id }}" {{ (string) old('assignments.'.$santri->id, $santri->guru_id) === (string) $guru->id ? 'selected' : '' }}>{{ $guru->nama }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">Belum ada santri aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div id="noSearchResults" class="text-center text-muted py-4 d-none">Santri tidak ditemukan.</div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('santriSearch').addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        let visibleCount = 0;
        document.querySelectorAll('#assignmentRows tr[data-search]').forEach(function (row) {
            const visible = row.dataset.search.includes(query);
            row.classList.toggle('d-none', !visible);
            if (visible) visibleCount++;
        });
        document.getElementById('noSearchResults').classList.toggle('d-none', visibleCount > 0);
    });
</script>
@endsection
