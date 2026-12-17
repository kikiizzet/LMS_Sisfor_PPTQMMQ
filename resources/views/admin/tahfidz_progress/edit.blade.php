@extends('layout')

@section('main-content')
<style>
    .card-main {
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .form-label {
        font-weight: 600;
        font-size: 0.85rem;
        color: #334155;
        margin-bottom: 6px;
    }
    .form-control, .form-select {
        border-radius: 10px;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
    }
    .form-control:focus, .form-select:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
    .box-nilai-komponen {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
    }
</style>

<div class="content-wrapper">
    <div class="container-fluid px-4 py-4" style="max-width: 950px;">

        <!-- Header -->
        <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Edit Setoran Hafalan</h1>
                <p class="text-muted small mb-0">Ubah catatan setoran: {{ $progress->santri->nama_lengkap ?? '-' }}</p>
            </div>
            <a href="{{ route('admin.tahfidz-progress.index', ['tanggal' => $progress->tanggal ? $progress->tanggal->toDateString() : '']) }}" class="btn btn-outline-secondary px-3 py-2 rounded-3">
                Kembali ke Daftar
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-3 p-3 mb-4" style="background:#fee2e2; color:#991b1b;">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card card-main">
            <div class="card-body p-4 p-md-5">
                <form method="POST" action="{{ route('admin.tahfidz-progress.update', $progress->id) }}">
                    @csrf
                    @method('PUT')

                    <!-- Baris 1: Santri & Tanggal -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label">Santri <span class="text-danger">*</span></label>
                            <select name="santri_id" class="form-select select-searchable" required>
                                @foreach($santris as $s)
                                    <option value="{{ $s->id }}" {{ (old('santri_id', $progress->santri_id) == $s->id) ? 'selected' : '' }}>
                                        {{ $s->nama_lengkap }} (NIS: {{ $s->no_induk }} | Kelas: {{ $s->kelas->nama_kelas ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label">Tanggal Setoran <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', $progress->tanggal ? $progress->tanggal->toDateString() : '') }}" class="form-control" required>
                        </div>
                    </div>

                    <!-- Baris 2: Pembimbing & Jenis Setoran -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label">Guru / Musyrif Pembimbing</label>
                            <select name="guru_id" class="form-select">
                                <option value="">-- Pilih Pembimbing (Opsional) --</option>
                                @foreach($gurus as $g)
                                    <option value="{{ $g->id }}" {{ old('guru_id', $progress->guru_id) == $g->id ? 'selected' : '' }}>{{ $g->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label">Jenis Setoran <span class="text-danger">*</span></label>
                            <select name="jenis_setoran" class="form-select" required>
                                <option value="Ziyadah" {{ old('jenis_setoran', $progress->jenis_setoran) == 'Ziyadah' ? 'selected' : '' }}>Ziyadah (Hafalan Baru)</option>
                                <option value="Muraja'ah" {{ old('jenis_setoran', $progress->jenis_setoran) == "Muraja'ah" ? 'selected' : '' }}>Muraja'ah (Pengulangan)</option>
                                <option value="Ujian Juz" {{ old('jenis_setoran', $progress->jenis_setoran) == 'Ujian Juz' ? 'selected' : '' }}>Ujian Tasmi' Juz</option>
                            </select>
                        </div>
                    </div>

                    <hr class="my-4 text-muted">

                    <!-- Baris 3: Juz & Halaman -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">Juz Mulai</label>
                            <input type="number" name="juz_mulai" min="1" max="30" value="{{ old('juz_mulai', $progress->juz_mulai) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Juz Selesai</label>
                            <input type="number" name="juz_selesai" min="1" max="30" value="{{ old('juz_selesai', $progress->juz_selesai) }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Jumlah Halaman <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" min="0.5" max="604" name="jumlah_halaman" value="{{ old('jumlah_halaman', $progress->jumlah_halaman) }}" class="form-control" required>
                        </div>
                    </div>

                    <!-- Baris 4: Rincian Surat & Ayat Mulai -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Surat Mulai</label>
                            <select name="surat_mulai" class="form-select select-searchable">
                                <option value="">-- Pilih Surat --</option>
                                @foreach($daftarSurat as $nomor => $namaSurat)
                                    <option value="{{ $namaSurat }}" {{ old('surat_mulai', $progress->surat_mulai) == $namaSurat ? 'selected' : '' }}>
                                        {{ $nomor }}. {{ $namaSurat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Ayat Mulai</label>
                            <input type="number" min="1" name="ayat_mulai" value="{{ old('ayat_mulai', $progress->ayat_mulai) }}" class="form-control">
                        </div>
                    </div>

                    <!-- Baris 5: Rincian Surat & Ayat Selesai -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Surat Selesai (Opsional)</label>
                            <select name="surat_selesai" class="form-select select-searchable">
                                <option value="">-- Sama dengan Surat Mulai --</option>
                                @foreach($daftarSurat as $nomor => $namaSurat)
                                    <option value="{{ $namaSurat }}" {{ old('surat_selesai', $progress->surat_selesai) == $namaSurat ? 'selected' : '' }}>
                                        {{ $nomor }}. {{ $namaSurat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Ayat Selesai</label>
                            <input type="number" min="1" name="ayat_selesai" value="{{ old('ayat_selesai', $progress->ayat_selesai) }}" class="form-control">
                        </div>
                    </div>

                    <!-- Baris Khusus: Penilaian Mutu Setoran (Adab, Lancar, Tajwid, Fashahah) -->
                    <div class="box-nilai-komponen mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0 text-dark">
                                Penilaian Mutu Setoran (Skala 1 - 100)
                            </h6>
                            <span class="badge bg-light text-primary border px-3 py-2" id="preview_hasil" style="font-size: 0.85rem;">
                                Rata-rata: <strong>{{ number_format($progress->nilai_rata_rata ?? 85, 1) }}</strong> ({{ $progress->predikat_mutu ?? 'Jayyid Jiddan (B)' }})
                            </span>
                        </div>
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label text-center d-block mb-1">Adab</label>
                                <input type="number" name="nilai_adab" id="nilai_adab" min="1" max="100" value="{{ old('nilai_adab', $progress->nilai_adab ?? 85) }}" class="form-control text-center fw-bold text-success fs-5 input-nilai-mutu" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label text-center d-block mb-1">Lancar</label>
                                <input type="number" name="nilai_kelancaran" id="nilai_kelancaran" min="1" max="100" value="{{ old('nilai_kelancaran', $progress->nilai_kelancaran ?? 85) }}" class="form-control text-center fw-bold text-success fs-5 input-nilai-mutu" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label text-center d-block mb-1">Tajwid</label>
                                <input type="number" name="nilai_tajwid" id="nilai_tajwid" min="1" max="100" value="{{ old('nilai_tajwid', $progress->nilai_tajwid ?? 85) }}" class="form-control text-center fw-bold text-success fs-5 input-nilai-mutu" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label text-center d-block mb-1">Fashahah</label>
                                <input type="number" name="nilai_fashahah" id="nilai_fashahah" min="1" max="100" value="{{ old('nilai_fashahah', $progress->nilai_fashahah ?? 85) }}" class="form-control text-center fw-bold text-success fs-5 input-nilai-mutu" required>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 6: Catatan / Keterangan Pembimbing -->
                    <div class="mb-4">
                        <label class="form-label">Catatan Mutabaah / Evaluasi Tajwid & Makhraj</label>
                        <textarea name="keterangan" rows="3" class="form-control">{{ old('keterangan', $progress->keterangan) }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2">
                        <a href="{{ route('admin.tahfidz-progress.index') }}" class="btn btn-light border px-4 py-2">
                            Batal
                        </a>
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                            Perbarui Data Setoran
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const adab = document.getElementById('nilai_adab');
        const lancar = document.getElementById('nilai_kelancaran');
        const tajwid = document.getElementById('nilai_tajwid');
        const fashahah = document.getElementById('nilai_fashahah');
        const preview = document.getElementById('preview_hasil');

        function hitungPreview() {
            const vAdab = parseFloat(adab.value) || 0;
            const vLancar = parseFloat(lancar.value) || 0;
            const vTajwid = parseFloat(tajwid.value) || 0;
            const vFashahah = parseFloat(fashahah.value) || 0;

            const rata = ((vAdab + vLancar + vTajwid + vFashahah) / 4).toFixed(1);
            let predikat = 'Maqbul (D)';
            let warna = 'text-danger';

            if (rata >= 90) {
                predikat = 'Mumtaz (A)';
                warna = 'text-success';
            } else if (rata >= 80) {
                predikat = 'Jayyid Jiddan (B)';
                warna = 'text-primary';
            } else if (rata >= 70) {
                predikat = 'Jayyid (C)';
                warna = 'text-warning';
            }

            preview.innerHTML = `Rata-rata: <strong class="${warna}">${rata}</strong> (${predikat})`;
        }

        [adab, lancar, tajwid, fashahah].forEach(input => {
            input.addEventListener('input', hitungPreview);
        });

        hitungPreview();
    });
</script>
@endsection
