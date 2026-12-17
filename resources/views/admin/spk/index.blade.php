@extends('layout')

@section('title', 'SPK Pemilihan Santri Berprestasi (Fuzzy-SAW)')

@section('main-content')
<style>
    .spk-badge-rank {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-weight: 700;
        font-size: 0.85rem;
    }
    .rank-1 { background: #fef08a; color: #854d0e; border: 2px solid #eab308; }
    .rank-2 { background: #e2e8f0; color: #475569; border: 2px solid #94a3b8; }
    .rank-3 { background: #fed7aa; color: #9a3412; border: 2px solid #f97316; }
    .rank-other { background: #f1f5f9; color: #64748b; }

    .nav-tabs .nav-link {
        font-size: 0.84rem;
        font-weight: 600;
        color: #64748b;
        padding: 10px 18px;
        border: none;
        border-bottom: 2px solid transparent;
        background: transparent;
    }
    .nav-tabs .nav-link.active {
        color: #0284c7;
        border-bottom: 2px solid #0284c7;
        background: transparent;
    }

    .progress-bar-spk {
        height: 8px;
        border-radius: 4px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .progress-fill {
        height: 100%;
        border-radius: 4px;
    }

    [data-theme="dark"] .nav-tabs .nav-link { color: #94a3b8; }
    [data-theme="dark"] .nav-tabs .nav-link.active { color: #38bdf8; border-color: #38bdf8; }
    [data-theme="dark"] .progress-bar-spk { background: #334155; }
    [data-theme="dark"] .rank-other { background: #334155; color: #cbd5e1; }
</style>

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
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div class="page-header-left">
            <h1 class="h3 fw-bold mb-1">
                <i class="bi bi-award-fill text-warning me-2"></i>SPK Pemilihan Santri Berprestasi
            </h1>
            <p class="text-muted small mb-0">
                Penerapan Metode <strong>Fuzzy-SAW (Simple Additive Weighting)</strong> Berdasarkan 5 Kriteria Penilaian
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.spk.cetak', ['kelas_id' => $kelasId, 'filter_data' => $hanyaYangPunyaNilai ? 'has_data' : 'all']) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak Laporan SPK
            </a>
            <a href="{{ route('admin.wa.riwayat') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-clock-history me-1"></i> Log WA
            </a>
        </div>
    </div>

    {{-- Filter & Pengaturan Bobot Ringkas --}}
    <div class="card mb-4 border-0 shadow-sm rounded-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.spk.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" id="activeTabInput" value="{{ $activeTab }}">
                <div class="col-md-4">
                    <label class="form-label small text-muted mb-1">Filter Kelas</label>
                    <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted mb-1">Tampilkan Santri</label>
                    <select name="filter_data" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="has_data" {{ $hanyaYangPunyaNilai ? 'selected' : '' }}>Hanya yang Memiliki Nilai Terdata</option>
                        <option value="all" {{ !$hanyaYangPunyaNilai ? 'selected' : '' }}>Seluruh Santri Aktif (50 Santri)</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-arrow-repeat me-1"></i> Hitung Ulang
                    </button>
                    <a href="{{ route('admin.spk.index') }}" class="btn btn-light btn-sm border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <ul class="nav nav-tabs mb-3 border-bottom" id="spkTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'ranking' ? 'active' : '' }}" id="ranking-tab" data-bs-toggle="tab" data-bs-target="#tab-ranking" type="button" role="tab">
                <i class="bi bi-trophy me-1"></i> 1. Hasil Perangkingan (Nilai V)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'matriks-x' ? 'active' : '' }}" id="matriks-x-tab" data-bs-toggle="tab" data-bs-target="#tab-matriks-x" type="button" role="tab">
                <i class="bi bi-table me-1"></i> 2. Matriks Keputusan (X)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'matriks-r' ? 'active' : '' }}" id="matriks-r-tab" data-bs-toggle="tab" data-bs-target="#tab-matriks-r" type="button" role="tab">
                <i class="bi bi-calculator me-1"></i> 3. Matriks Ternormalisasi (R)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'bobot' ? 'active' : '' }}" id="bobot-tab" data-bs-toggle="tab" data-bs-target="#tab-bobot" type="button" role="tab">
                <i class="bi bi-sliders me-1"></i> 4. Bobot Kriteria & Rumus
            </button>
        </li>
    </ul>

    {{-- Tab Contents --}}
    <div class="tab-content" id="spkTabContent">

        {{-- TAB 1: PERANGKINGAN --}}
        <div class="tab-pane fade {{ $activeTab === 'ranking' ? 'show active' : '' }}" id="tab-ranking" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Peringkat Santri Berprestasi Berdasarkan Preferensi Fuzzy-SAW</h6>
                        <small class="text-muted">Total {{ count($ranking) }} alternatif santri dievaluasi</small>
                    </div>
                    <span class="badge bg-light text-dark border">Rumus: V = Σ (W_j × R_ij)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">Rank</th>
                                <th>Santri</th>
                                <th>Kelas</th>
                                <th class="text-center">Akademik (C1)</th>
                                <th class="text-center">Tahfidz (C2)</th>
                                <th class="text-center">Akhlak (C3)</th>
                                <th class="text-center">Ekskul (C4)</th>
                                <th class="text-center">
                                    Disiplin (C5)
                                    <small class="d-block text-muted fw-normal" style="font-size: 0.65rem;">Pelanggaran (Cost)</small>
                                </th>
                                <th class="text-center">Skor Akhir (V)</th>
                                <th>Kategori Prestasi</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ranking as $item)
                                <tr>
                                    <td class="text-center">
                                        @if($item['rank'] === 1)
                                            <span class="spk-badge-rank rank-1 shadow-sm">1</span>
                                        @elseif($item['rank'] === 2)
                                            <span class="spk-badge-rank rank-2 shadow-sm">2</span>
                                        @elseif($item['rank'] === 3)
                                            <span class="spk-badge-rank rank-3 shadow-sm">3</span>
                                        @else
                                            <span class="spk-badge-rank rank-other">{{ $item['rank'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item['nama_lengkap'] }}</div>
                                        <small class="text-muted">NIS: {{ $item['nis'] }}</small>
                                    </td>
                                    <td>
                                        <span class="text-secondary small">{{ $item['kelas'] }}</span>
                                    </td>
                                    <td class="text-center small">{{ number_format($item['x']['c1'], 1) }}</td>
                                    <td class="text-center small">{{ number_format($item['x']['c2'], 1) }}</td>
                                    <td class="text-center small">
                                        <span class="fw-semibold">{{ number_format($item['x']['c3'], 1) }}</span>
                                        <small class="d-block text-muted" style="font-size: 0.68rem;">{{ $item['x']['c3_predikat'] }}</small>
                                    </td>
                                    <td class="text-center small">{{ number_format($item['x']['c4'], 1) }}</td>
                                    <td class="text-center small">
                                        @if($item['x']['c5_kejadian'] > 0)
                                            <span class="text-danger fw-bold">{{ $item['x']['c5_kejadian'] }} poin</span>
                                            <small class="d-block text-muted" style="font-size: 0.68rem;">Cost: {{ $item['x']['c5'] }}</small>
                                        @else
                                            <span class="text-success fw-semibold">0 (Tertib)</span>
                                            <small class="d-block text-muted" style="font-size: 0.68rem;">Cost: {{ $item['x']['c5'] }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold fs-6 text-primary">{{ number_format($item['nilai_v'], 4) }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $item['badge_class'] }}" style="font-size: 0.72rem;">
                                            {{ $item['kategori'] }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" onclick="showTransparansi({{ $item['santri_id'] }})" title="Lihat Transparansi Keputusan">
                                                <i class="bi bi-info-circle me-1"></i> Detail
                                            </button>
                                            @if($item['no_wa_ortu'])
                                                <form method="POST" action="{{ route('admin.spk.kirim-wa') }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="santri_id" value="{{ $item['santri_id'] }}">
                                                    <input type="hidden" name="ranking" value="{{ $item['rank'] }}">
                                                    <input type="hidden" name="nilai_v" value="{{ number_format($item['nilai_v'], 4) }}">
                                                    <input type="hidden" name="kategori" value="{{ $item['kategori'] }}">
                                                    <button type="submit" class="btn btn-outline-success" onclick="return confirm('Kirim notifikasi pengumuman santri berprestasi via WhatsApp ke orang tua {{ addslashes($item['nama_lengkap']) }}?')" title="Kirim Pengumuman WA">
                                                        <i class="bi bi-whatsapp"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        Tidak ada data santri untuk kriteria yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 2: MATRIKS KEPUTUSAN X --}}
        <div class="tab-pane fade {{ $activeTab === 'matriks-x' ? 'show active' : '' }}" id="tab-matriks-x" role="tabpanel">
            <div class="alert alert-info border-0 rounded-3 mb-3 d-flex align-items-start gap-3" style="background:#eff6ff;">
                <i class="bi bi-info-circle-fill text-primary fs-4 flex-shrink-0 mt-1"></i>
                <div class="small">
                    <strong class="d-block text-primary mb-1">Penjelasan Matriks Keputusan (X):</strong>
                    Matriks Keputusan (X) adalah <strong>tabel data mentah (nilai riil)</strong> santri pada masing-masing dari 5 kriteria sebelum dilakukan proses standarisasi SAW:
                    <ul class="mb-1 ps-3 mt-1">
                        <li><strong>C1 (Akademik KMI)</strong>: Nilai rata-rata rapor KMI santri (Benefit).</li>
                        <li><strong>C2 (Tahfidz)</strong>: Nilai akumulasi setoran hafalan Al-Qur'an (Benefit).</li>
                        <li><strong>C3 (Akhlak Fuzzy)</strong>: Nilai hasil defuzzifikasi crisp segitiga dari evaluasi adab/akhlak (Benefit).</li>
                        <li><strong>C4 (Ekskul)</strong>: Rata-rata nilai ekstrakurikuler yang diikuti santri (<code>Total Nilai Ekskul ÷ Jumlah Ekskul Bernilai</code>). Nilai tertinggi di baris bawah (<code>Max</code>) otomatis mengambil skor rata-rata C4 tertinggi seluruh santri sebagai pembagi normalisasi.</li>
                        <li><strong>C5 (Pelanggaran/Absen)</strong>: Total poin pelanggaran &amp; ketidakhadiran (<code>Alfa + (4 - Skor Kedisiplinan)</code>) ditambah 1 agar pembagi Cost tidak nol (semakin kecil semakin baik).</li>
                    </ul>
                    <em>Baris bawah mencatat nilai Max (untuk kriteria Benefit) dan Min (untuk kriteria Cost) sebagai rujukan pembagi SAW.</em>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark">Matriks Keputusan (X) — Data Nilai Asli Santri</h6>
                    <small class="text-muted">C1 (Akademik, Benefit), C2 (Tahfidz, Benefit), C3 (Akhlak Fuzzy Crisp, Benefit), C4 (Ekskul, Benefit), C5 (Ketidakhadiran + 1, Cost)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 font-monospace small">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Alternatif (Santri)</th>
                                <th class="text-center">C1 (Akademik)</th>
                                <th class="text-center">C2 (Tahfidz)</th>
                                <th class="text-center">C3 (Akhlak Fuzzy)</th>
                                <th class="text-center">C4 (Ekskul)</th>
                                <th class="text-center">C5 (Cost: Kejadian+1)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($matriksX as $id => $row)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="font-sans fw-semibold">{{ $row['santri']->nama_lengkap }}</td>
                                    <td class="text-center">{{ number_format($row['c1'], 2) }}</td>
                                    <td class="text-center">{{ number_format($row['c2'], 2) }}</td>
                                    <td class="text-center">
                                        {{ number_format($row['c3'], 2) }}
                                        <span class="badge bg-light text-dark font-sans" style="font-size:0.65rem;">{{ $row['c3_segitiga'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        {{ number_format($row['c4'], 2) }}
                                        @if(($row['c4_diikuti'] ?? 0) > 0)
                                            <span class="badge bg-light text-dark font-sans" style="font-size:0.65rem;">{{ $row['c4_diikuti'] }} ekskul</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $row['c5'] }} ({{ $row['c5_kejadian'] }}+1)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Nilai Rujukan (Max / Min):</td>
                                <td class="text-center text-primary">Max = {{ number_format($maxMin['max_c1'] ?? 1, 2) }}</td>
                                <td class="text-center text-primary">Max = {{ number_format($maxMin['max_c2'] ?? 1, 2) }}</td>
                                <td class="text-center text-primary">Max = {{ number_format($maxMin['max_c3'] ?? 1, 2) }}</td>
                                <td class="text-center text-primary">Max = {{ number_format($maxMin['max_c4'] ?? 1, 2) }}</td>
                                <td class="text-center text-danger">Min = {{ $maxMin['min_c5'] ?? 1 }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 3: MATRIKS TERNORMALISASI R --}}
        <div class="tab-pane fade {{ $activeTab === 'matriks-r' ? 'show active' : '' }}" id="tab-matriks-r" role="tabpanel">
            <div class="alert alert-success border-0 rounded-3 mb-3 d-flex align-items-start gap-3" style="background:#f0fdf4;">
                <i class="bi bi-calculator-fill text-success fs-4 flex-shrink-0 mt-1"></i>
                <div class="small">
                    <strong class="d-block text-success mb-1">Penjelasan Matriks Ternormalisasi (R):</strong>
                    Matriks Ternormalisasi (R) adalah <strong>hasil transformasi seluruh nilai asli ke dalam skala baku 0 s/d 1</strong> agar adil ketika digabungkan:
                    <ul class="mb-1 ps-3 mt-1">
                        <li><strong>Kriteria Benefit (C1, C2, C3, C4)</strong>: Dihitung dengan rumus <code>r_ij = x_ij / max(x_j)</code> (nilai santri dibagi nilai tertinggi di kelas). Santri dengan nilai tertinggi mendapat skor 1,0000.</li>
                        <li><strong>Kriteria Cost (C5 Disiplin)</strong>: Dihitung dengan rumus <code>r_ij = min(x_j) / x_ij</code> (nilai absensi terendah dibagi nilai santri). Santri yang paling tertib/sedikit absen mendapat skor 1,0000.</li>
                    </ul>
                    <em>Nilai R ini selanjutnya dikalikan bobot W (20%, 35%, 35%, 5%, 5%) lalu dijumlahkan untuk menghasilkan skor preferensi akhir (V) pada Tab 1.</em>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark">Matriks Ternormalisasi (R)</h6>
                    <small class="text-muted">Benefit: r_ij = x_ij / max(x_j) | Cost: r_ij = min(x_j) / x_ij</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 font-monospace small">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Alternatif (Santri)</th>
                                <th class="text-center">R1 (Akademik)</th>
                                <th class="text-center">R2 (Tahfidz)</th>
                                <th class="text-center">R3 (Akhlak)</th>
                                <th class="text-center">R4 (Ekskul)</th>
                                <th class="text-center">R5 (Cost Disiplin)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($matriksR as $id => $row)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="font-sans fw-semibold">{{ $row['santri']->nama_lengkap }}</td>
                                    <td class="text-center">{{ number_format($row['r1'], 4) }}</td>
                                    <td class="text-center">{{ number_format($row['r2'], 4) }}</td>
                                    <td class="text-center">{{ number_format($row['r3'], 4) }}</td>
                                    <td class="text-center">{{ number_format($row['r4'], 4) }}</td>
                                    <td class="text-center">{{ number_format($row['r5'], 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 4: BOBOT & PARAMETER --}}
        <div class="tab-pane fade {{ $activeTab === 'bobot' ? 'show active' : '' }}" id="tab-bobot" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark">Konfigurasi Bobot & Atribut Kriteria SPK</h6>
                    <small class="text-muted">Sesuai Tabel 2.2 Proposal Skripsi PPTQ MMQ Pacitan</small>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.spk.index') }}">
                        <input type="hidden" name="tab" value="ranking">
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="hidden" name="filter_data" value="{{ $hanyaYangPunyaNilai ? 'has_data' : 'all' }}">

                        <div class="table-responsive mb-3">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Kriteria</th>
                                        <th>Tipe Atribut</th>
                                        <th>Metode / Skala</th>
                                        <th style="width: 160px;">Bobot (W)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>C1</strong></td>
                                        <td>Nilai Akademik (Raport KMI)</td>
                                        <td><span class="badge bg-success">Benefit</span></td>
                                        <td>Crisp (0 - 100)</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="1" name="w_c1" class="form-control" value="{{ $bobot['c1'] }}">
                                                <span class="input-group-text">{{ round($bobot['c1'] * 100) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>C2</strong></td>
                                        <td>Nilai Tahfidz (Hafalan Al-Qur'an)</td>
                                        <td><span class="badge bg-success">Benefit</span></td>
                                        <td>Crisp (0 - 100)</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="1" name="w_c2" class="form-control" value="{{ $bobot['c2'] }}">
                                                <span class="input-group-text">{{ round($bobot['c2'] * 100) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>C3</strong></td>
                                        <td>Akhlak / Perilaku (Buku Mutabaah)</td>
                                        <td><span class="badge bg-success">Benefit</span></td>
                                        <td>Fuzzy Segitiga Defuzzifikasi</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="1" name="w_c3" class="form-control" value="{{ $bobot['c3'] }}">
                                                <span class="input-group-text">{{ round($bobot['c3'] * 100) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>C4</strong></td>
                                        <td>Keaktifan Ekstrakurikuler</td>
                                        <td><span class="badge bg-success">Benefit</span></td>
                                        <td>Crisp (Rata-rata Nilai Ekskul)</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="1" name="w_c4" class="form-control" value="{{ $bobot['c4'] }}">
                                                <span class="input-group-text">{{ round($bobot['c4'] * 100) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>C5</strong></td>
                                        <td>Ketidakhadiran & Pelanggaran</td>
                                        <td><span class="badge bg-danger">Cost</span></td>
                                        <td>Cost (Kejadian + 1)</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="1" name="w_c5" class="form-control" value="{{ $bobot['c5'] }}">
                                                <span class="input-group-text">{{ round($bobot['c5'] * 100) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="4" class="text-end">Total Bobot (Σ W):</th>
                                        <th>
                                            <span class="badge bg-dark fs-6">{{ array_sum($bobot) * 100 }}%</span>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-save me-1"></i> Terapkan Simulasi Bobot
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>

</div>

{{-- MODAL TRANSPARANSI KEPUTUSAN (EXPLAINABLE DECISION) --}}
<div class="modal fade" id="modalTransparansi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="modalTransparansiNama">Transparansi Keputusan Santri</h6>
                    <small class="text-muted" id="modalTransparansiSub">Breakdown kontribusi kriteria terhadap skor akhir SPK</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border mb-3 py-2 px-3 rounded-3" id="modalTransparansiNarasi" style="font-size: 0.88rem; line-height: 1.5;">
                    <!-- Narasi otomatis dimuat disini -->
                </div>

                <h6 class="fw-bold mb-2 small text-uppercase text-muted" style="letter-spacing: 0.5px;">Rincian Kontribusi Kriteria (W_j × R_ij)</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm align-middle text-center small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kriteria</th>
                                <th>Tipe</th>
                                <th>Nilai Asli</th>
                                <th>Normalisasi (R)</th>
                                <th>Bobot (W)</th>
                                <th>Poin Kontribusi</th>
                                <th>Porsi Terhadap Nilai V</th>
                            </tr>
                        </thead>
                        <tbody id="modalTransparansiTabel">
                            <!-- Rows dimuat disini -->
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Total Nilai Preferensi Akhir (V):</span>
                    <span class="fw-bold fs-5 text-primary" id="modalTransparansiSkorV">0.0000</span>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function showTransparansi(santriId) {
        const modal = new bootstrap.Modal(document.getElementById('modalTransparansi'));
        
        fetch(`/admin/spk-fuzzy-saw/transparansi/${santriId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) return alert(data.message);

                const s = data.santri;
                document.getElementById('modalTransparansiNama').innerText = `${s.nama_lengkap} (Peringkat ${s.rank})`;
                document.getElementById('modalTransparansiSub').innerText = `Kelas: ${s.kelas} | NIS: ${s.nis} | Kategori: ${s.kategori}`;
                document.getElementById('modalTransparansiNarasi').innerHTML = `<i class="bi bi-lightbulb-fill text-warning me-1"></i> <strong>Penjelasan Keputusan:</strong> ${data.penjelasan}`;
                document.getElementById('modalTransparansiSkorV').innerText = Number(s.nilai_v).toFixed(4);

                const k = s.kontribusi;
                const r = s.r;
                const x = s.x;
                const b = data.bobot;
                const v = s.nilai_v > 0 ? s.nilai_v : 1;

                const rows = [
                    { nama: "C1: Nilai Akademik", tipe: "Benefit", asli: x.c1, r: r.r1, w: b.c1, k: k.c1 },
                    { nama: "C2: Nilai Tahfidz", tipe: "Benefit", asli: x.c2, r: r.r2, w: b.c2, k: k.c2 },
                    { nama: "C3: Akhlak Fuzzy", tipe: "Benefit", asli: `${x.c3} (${x.c3_predikat})`, r: r.r3, w: b.c3, k: k.c3 },
                    { nama: "C4: Ekstrakurikuler", tipe: "Benefit", asli: x.c4, r: r.r4, w: b.c4, k: k.c4 },
                    { nama: "C5: Ketidakhadiran & Disiplin", tipe: "Cost", asli: x.c5_kejadian > 0 ? `${x.c5_kejadian} poin (Cost: ${x.c5})` : `Tertib / 0 (Cost: ${x.c5})`, r: r.r5, w: b.c5, k: k.c5 },
                ];

                let tbodyHtml = '';
                rows.forEach(row => {
                    const pct = ((row.k / v) * 100).toFixed(1);
                    tbodyHtml += `
                        <tr>
                            <td class="text-start fw-semibold">${row.nama}</td>
                            <td><span class="badge ${row.tipe === 'Benefit' ? 'bg-success' : 'bg-danger'}">${row.tipe}</span></td>
                            <td>${row.asli}</td>
                            <td>${Number(row.r).toFixed(4)}</td>
                            <td>${(row.w * 100).toFixed(0)}%</td>
                            <td class="fw-bold text-primary">+${Number(row.k).toFixed(4)}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress-bar-spk flex-fill">
                                        <div class="progress-fill bg-primary" style="width: ${pct}%;"></div>
                                    </div>
                                    <span style="font-size: 0.75rem;">${pct}%</span>
                                </div>
                            </td>
                        </tr>
                    `;
                });

                document.getElementById('modalTransparansiTabel').innerHTML = tbodyHtml;
                modal.show();
            })
            .catch(err => {
                alert('Gagal mengambil detail transparansi keputusan: ' + err.message);
            });
    }

    // Preserve active tab on refresh / form submit
    document.querySelectorAll('#spkTab button[data-bs-toggle="tab"]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', function(e) {
            const tabId = e.target.id.replace('-tab', '');
            document.getElementById('activeTabInput').value = tabId;
        });
    });
</script>
@endsection

