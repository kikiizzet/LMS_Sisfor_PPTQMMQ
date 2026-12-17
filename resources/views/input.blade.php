@extends('layout')

@section('main-content')
<style>
   
    /* Styling tambahan agar input musyrif readonly terlihat seperti teks biasa */
    .input-musyrif-field:focus {
        box-shadow: none;
        outline: none;
    }

    :root {
        --primary-gold: #c5a059;
        --primary-green: #2d5a27;
        --soft-gold: #f4ece1;
        --soft-green: #e9f0e8;
        --primary-gradient: linear-gradient(135deg, #2d5a27 0%, #1e3d1a 100%);
        --accent-blue: #0061ff;
    }

    .content-wrapper {
        background: #f8fafc;
        min-height: 100vh;
        width: 100%;
    }

    /* Status Pill Animation */
    .status-pill {
        background: var(--soft-green);
        color: var(--primary-green);
        padding: 6px 16px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(45, 90, 39, 0.1);
    }

    .dot-pulse {
        width: 8px;
        height: 8px;
        background: var(--primary-green);
        border-radius: 50%;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(45, 90, 39, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(45, 90, 39, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(45, 90, 39, 0); }
    }

    /* Musyrif Chips */
    .musyrif-chip {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 6px 6px 6px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        user-select: none;
    }

    .musyrif-chip:hover {
        border-color: var(--primary-gold);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(197, 160, 89, 0.1);
    }

    .musyrif-chip.active {
        background: var(--soft-gold);
        border-color: var(--primary-gold);
        box-shadow: 0 4px 15px rgba(197, 160, 89, 0.15);
    }

    .musyrif-chip.active .btn-nama {
        color: var(--primary-gold) !important;
        font-weight: 800;
    }

    [data-theme="dark"] .musyrif-chip {
        background: #1e293b !important;
        border-color: #334155 !important;
    }

    [data-theme="dark"] .musyrif-chip .btn-nama {
        color: #e2e8f0 !important;
    }
    
    [data-theme="dark"] .musyrif-chip.active {
        background: rgba(197, 160, 89, 0.15) !important;
        border-color: var(--primary-gold) !important;
    }

    .chip-actions {
        display: flex;
        gap: 4px;
        padding-left: 8px;
        border-left: 1px solid #e2e8f0;
    }

    .card-main {
        border: none;
        border-radius: 24px;
        background: var(--glass-bg);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
    }

    /* Score Inputs */
    .score-input {
        background-color: var(--soft-green); 
        border: 1px solid #e2e8f0; 
        border-radius: 8px; 
        transition: all 0.2s ease;
        font-weight: 800;
        width: 48px !important;
        min-width: 48px;
        height: 34px;
        box-sizing: border-box;
    }

    .score-input:focus {
        background-color: white; 
        border-color: var(--primary-gold); 
        box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.1); 
    }

    [data-theme="dark"] .score-input {
        background-color: #334155 !important;
        color: #e2e8f0 !important;
        border-color: #475569 !important;
    }

    /* Fixed visibility for Musyrif and Average */
    .musyrif-text-fix { color: var(--accent-blue); }
    [data-theme="dark"] .musyrif-text-fix { color: #38bdf8 !important; }

    .average-score { color: #1e293b; }
    [data-theme="dark"] .average-score { color: #f1f5f9 !important; }
    
    /* Table Typography */
    .table-premium thead th {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #8e9aaf;
        padding: 15px 10px;
        background: #fcfdfe;
    }

    /* Predicate Badges */
    .badge-mumtaz { background: #dcfce7 !important; color: #166534 !important; }
    .badge-jayyid-jiddan { background: #dbeafe !important; color: #1e40af !important; }
    .badge-jayyid { background: #fef9c3 !important; color: #854d0e !important; }
    .badge-maqbul { background: #ffedd5 !important; color: #9a3412 !important; }
    .badge-dhaif { background: #fee2e2 !important; color: #991b1b !important; }

    .rating-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 8px;
        min-width: 80px;
        border: 1px solid #f1f5f9;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    [data-theme="dark"] .rating-box {
        background: #1e293b !important;
        border-color: #334155 !important;
    }

    .search-input-wrapper {
        background: #f1f5f9;
        border-radius: 8px;
        padding: 0 10px;
        display: flex;
        align-items: center;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }

    [data-theme="dark"] .search-input-wrapper {
        background: #1e293b !important;
        border-color: #334155 !important;
    }

    .search-input-wrapper:focus-within {
        background: white;
        border-color: var(--primary-gold);
        box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.1);
    }

    .input-musyrif-field:focus {
        box-shadow: none;
        outline: none;
    }

    /* Button Styling */
    .btn-save-data {
        background: var(--primary-green);
        color: white;
        border: none;
        border-radius: 12px;
        padding: 12px 30px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-save-data:hover {
        background: #1e3d1a;
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        color: white;
    }

    .btn-save-data:hover {
        background: #0f172a;
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        color: white;
    }

    .btn-reset {
        color: #64748b;
        font-weight: 600;
        text-decoration: none;
    }
</style>

<div class="content-wrapper py-3 py-lg-5">
    <div class="container-fluid px-3 px-lg-4">
        
        <div class="row mb-4 align-items-center text-center text-md-start">
            <div class="col-md-7 mb-3 mb-md-0">
                <h2 class="fw-bold text-dark mb-1 d-flex align-items-center justify-content-center justify-content-md-start gap-2" style="font-size: clamp(1.2rem, 4vw, 2.2rem);">
                    <i class="bi bi-journal-plus text-primary"></i> Entry Nilai Tahfidz
                </h2>
                <p class="text-muted mb-0 small opacity-75">Sistem Laporan Capaian Progres Santri MMQ</p>
            </div>
           

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-3 mb-4" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

       <div class="row mb-5">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 p-2">
            <div class="card-body p-2 p-md-4">
                    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between mb-4 px-2 gap-3">
                        <div class="d-flex align-items-center bg-light px-3 py-2 rounded-pill">
                            <i class="bi bi-people-fill text-primary me-2 small"></i>
                            <span class="fw-bold text-dark" style="font-size: 0.75rem; letter-spacing: 0.5px;">PILIH USTADZ PENGAMPU (DARI DATA GURU)</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3" id="musyrifContainer">
                    @forelse ($musyrif_list as $musyrif)
                        <div class="musyrif-chip {{ $loop->first ? 'active' : '' }}" 
                             id="item-{{ $musyrif->id }}" 
                             onclick="pilihMusyrif(this)"
                             data-id="{{ $musyrif->id }}">
                            <span class="btn-nama text-dark small"><i class="fas fa-user-tie me-1 text-muted"></i>{{ $musyrif->nama }}</span>
                            <span class="badge bg-light text-muted">{{ count($santriByMusyrif->get($musyrif->id, [])) }} santri</span>
                        </div>
                    @empty
                        <div id="no-data" class="ps-2 text-muted small">Belum ada daftar guru aktif. Silakan tambahkan di menu Data Guru.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
        <form action="/simpan-nilai" method="POST">
            @csrf
            <div id="hiddenSantriRows"></div>
            <div class="card card-main overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-premium align-middle mb-0">
                        <thead>
                            <tr class="text-nowrap">
                                <th class="ps-3" width="50">No</th>
                                <th width="200">Santri</th>
                                <th class="text-center" width="70">Adab</th>
                                <th class="text-center" width="70">Lancar</th>
                                <th class="text-center" width="70">Tajwid</th>
                                <th class="text-center" width="70">Fashahah</th>
                                <th class="text-center d-none d-sm-table-cell" width="90">Rata</th>
                                <th class="pe-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody id="santriRows"></tbody>
                        <template id="santriRowTemplate">
                            <tr class="santri-row">
                                <td class="ps-3 text-center">
                                    <span class="row-number text-muted fw-bold" style="font-size: 0.7rem;"></span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column justify-content-center">
                                        <input type="hidden" name="santri[__INDEX__][santri_id]" class="input-santri-id">
                                        <div class="fw-semibold" style="font-size: 0.85rem;" data-santri-name></div>
                                        <small class="text-muted mb-1" data-santri-class></small>
                                        <div class="d-flex align-items-center ps-1">
                                            <i class="bi bi-person-fill me-1" style="font-size: 0.7rem; color: var(--accent-blue);"></i>
                                            <input type="hidden" name="santri[__INDEX__][guru_id]" class="input-guru-id">
                                            <input type="text"
                                                class="input-musyrif-field border-0 p-0 fw-bold musyrif-text-fix"
                                                value=""
                                                readonly 
                                                style="background: transparent; outline: none; width: 100%; font-size: 0.7rem;">
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" name="santri[__INDEX__][adab]" class="form-control score-input score-nilai px-1" min="1" max="100" style="font-size: 0.9rem;">
                                </td>
                                <td>
                                    <input type="number" name="santri[__INDEX__][kelancaran]" class="form-control score-input score-nilai px-1" min="1" max="100" style="font-size: 0.9rem;">
                                </td>
                                <td>
                                    <input type="number" name="santri[__INDEX__][tajwid]" class="form-control score-input score-nilai px-1" min="1" max="100" style="font-size: 0.9rem;">
                                </td>
                                <td>
                                    <input type="number" name="santri[__INDEX__][fashahah]" class="form-control score-input score-nilai px-1" min="1" max="100" style="font-size: 0.9rem;">
                                </td>
                                <td class="text-center d-none d-sm-table-cell">
                                    <div class="rating-box d-flex flex-column align-items-center">
                                        <span class="average-score fw-bold" style="font-size: 0.9rem;">-</span>
                                        <span class="badge border rounded-pill predicate-badge bg-light text-muted" style="font-size: 0.5rem; letter-spacing: 0.3px;">...</span>
                                    </div>
                                </td>
                                <td class="pe-3">
                                    <input type="text" name="santri[__INDEX__][catatan]"
                                        class="form-control form-control-sm border-0 bg-light px-3" 
                                        placeholder="Ketik catatan di sini..." style="font-size: 0.75rem; border-radius: 8px;">
                                </td>
                            </tr>
                        </template>
                    </table>
                </div>

                <div class="card-footer bg-white border-top-0 p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="reset" class="btn btn-reset small">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> RESET FORM
                        </button>
                        <button type="submit" class="btn btn-save-data shadow-sm">
                            <i class="bi bi-cloud-arrow-up me-2"></i> SIMPAN KE DATABASE
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- DATALIST UNTUK AUTOCOMPLETE NAMA SANTRI -->
<datalist id="santriList">
    @foreach($santri_list as $s)
        <option value="{{ $s->nama_santri }}" 
            data-musyrif="{{ $s->musyrif }}"
            data-adab="{{ $s->adab }}"
            data-kelancaran="{{ $s->kelancaran }}"
            data-tajwid="{{ $s->tajwid }}"
            data-fashahah="{{ $s->fashahah }}"
            data-catatan="{{ $s->catatan }}">
    @endforeach
</datalist>

<script>
    const santriByMusyrif = @json($santriByMusyrif);
    const oldSantriRows = @json(old('santri', []));
    const rowTemplate = document.getElementById('santriRowTemplate');
    const santriDrafts = {};

    function getRowIndex(teacherId, rowIndex) {
        let offset = 0;
        for (const [id, students] of Object.entries(santriByMusyrif)) {
            if (String(id) === String(teacherId)) return offset + rowIndex;
            offset += students.length;
        }
        return rowIndex;
    }

    function saveCurrentDraft() {
        const activeChip = document.querySelector('.musyrif-chip.active');
        const rows = Array.from(document.querySelectorAll('.santri-row'));
        if (!activeChip || rows.length === 0) return;

        const teacherId = activeChip.dataset.id;
        santriDrafts[teacherId] = rows.map(row => ({
            studentId: row.querySelector('.input-santri-id').value,
            scores: Array.from(row.querySelectorAll('.score-nilai')).map(input => input.value),
            note: row.querySelector('input[name*="[catatan]"]').value,
        }));
    }

    function restoreOldDrafts() {
        Object.entries(oldSantriRows).forEach(([globalIndex, data]) => {
            if (!data || typeof data !== 'object') return;

            const teacherId = String(data.guru_id || '');
            const students = santriByMusyrif[teacherId] || [];
            if (!data.santri_id || students.length === 0) return;

            const rowIndex = Number(globalIndex) - getRowIndex(teacherId, 0);
            if (rowIndex < 0 || rowIndex >= students.length) return;
            if (String(students[rowIndex].id) !== String(data.santri_id)) return;

            if (!santriDrafts[teacherId]) {
                santriDrafts[teacherId] = Array.from({ length: students.length }, () => ({
                    studentId: '',
                    scores: ['', '', '', ''],
                    note: '',
                }));
            }
            santriDrafts[teacherId][rowIndex] = {
                studentId: String(students[rowIndex].id),
                scores: [data.adab || '', data.kelancaran || '', data.tajwid || '', data.fashahah || ''],
                note: data.catatan || '',
            };
        });
    }

    function syncHiddenDraftInputs(activeTeacherId) {
        const container = document.getElementById('hiddenSantriRows');
        container.innerHTML = '';

        Object.entries(santriDrafts).forEach(([teacherId, rows]) => {
            if (String(teacherId) === String(activeTeacherId)) return;

            rows.forEach((draft, rowIndex) => {
                if (!draft.studentId) return;

                const index = getRowIndex(teacherId, rowIndex);
                const values = {
                    santri_id: draft.studentId,
                    guru_id: teacherId,
                    adab: draft.scores[0],
                    kelancaran: draft.scores[1],
                    tajwid: draft.scores[2],
                    fashahah: draft.scores[3],
                    catatan: draft.note,
                };
                Object.entries(values).forEach(([field, value]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `santri[${index}][${field}]`;
                    input.value = value;
                    container.appendChild(input);
                });
            });
        });
    }

    function pilihMusyrif(element) {
        saveCurrentDraft();
        document.querySelectorAll('.musyrif-chip').forEach(chip => chip.classList.remove('active'));
        element.classList.add('active');

        const teacherId = element.dataset.id;
        const teacherName = element.querySelector('.btn-nama').textContent.trim();
        const students = santriByMusyrif[teacherId] || [];
        const tbody = document.getElementById('santriRows');
        tbody.innerHTML = '';

        students.forEach((student, index) => {
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            row.querySelector('.row-number').textContent = `#${index + 1}`;
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/__INDEX__/g, getRowIndex(teacherId, index));
            });
            row.querySelector('.input-guru-id').value = teacherId;
            row.querySelector('.input-musyrif-field').value = teacherName;
            row.dataset.studentId = student.id;
            row.querySelector('[data-santri-name]').textContent = student.name;
            row.querySelector('[data-santri-class]').textContent = `Kelas: ${student.class}`;

            const previousRecord = Array.from(document.querySelectorAll('#santriList option'))
                .find(option => option.value === student.name);
            if (previousRecord) {
                row.querySelectorAll('.score-nilai').forEach((input, scoreIndex) => {
                    input.value = previousRecord.dataset[['adab', 'kelancaran', 'tajwid', 'fashahah'][scoreIndex]] || '';
                });
                row.querySelector('input[name*="[catatan]"]').value = previousRecord.dataset.catatan || '';
            }

            const draft = santriDrafts[teacherId] && santriDrafts[teacherId][index];
            if (draft) {
                row.querySelectorAll('.score-nilai').forEach((input, scoreIndex) => {
                    input.value = draft.scores[scoreIndex] || '';
                });
                row.querySelector('input[name*="[catatan]"]').value = draft.note || '';
            }

            tbody.appendChild(row);
            updateRowSubmission(row);
            hitungRataRata(row);
        });

        syncHiddenDraftInputs(teacherId);
    }

    function updateRowSubmission(row) {
        const scores = Array.from(row.querySelectorAll('.score-nilai'));
        const hasScores = scores.some(input => input.value !== '');
        row.querySelector('.input-santri-id').value = hasScores ? row.dataset.studentId : '';
        scores.forEach(input => {
            input.required = hasScores;
        });
    }

    function hitungRataRata(row) {
        const scores = Array.from(row.querySelectorAll('.score-nilai'));
        const values = scores.map(input => parseFloat(input.value)).filter(value => !Number.isNaN(value));
        const average = row.querySelector('.average-score');
        const predicate = row.querySelector('.predicate-badge');

        if (values.length === 0) {
            average.textContent = '-';
            predicate.textContent = 'Menunggu';
            predicate.className = 'badge bg-light text-muted border rounded-pill predicate-badge';
            return;
        }

        const score = values.reduce((sum, value) => sum + value, 0) / 4;
        average.textContent = score.toFixed(1);
        if (score >= 90) {
            predicate.textContent = 'Mumtaz';
            predicate.className = 'badge rounded-pill predicate-badge badge-mumtaz';
        } else if (score >= 80) {
            predicate.textContent = 'Jayyid Jiddan';
            predicate.className = 'badge rounded-pill predicate-badge badge-jayyid-jiddan';
        } else if (score >= 70) {
            predicate.textContent = 'Jayyid';
            predicate.className = 'badge rounded-pill predicate-badge badge-jayyid';
        } else if (score >= 60) {
            predicate.textContent = 'Maqbul';
            predicate.className = 'badge rounded-pill predicate-badge badge-maqbul';
        } else {
            predicate.textContent = 'Dhaif';
            predicate.className = 'badge rounded-pill predicate-badge badge-dhaif';
        }
    }

    document.addEventListener('input', function(event) {
        if (event.target.classList.contains('score-nilai')) {
            const row = event.target.closest('.santri-row');
            updateRowSubmission(row);
            hitungRataRata(row);
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        restoreOldDrafts();
        const firstTeacher = document.querySelector('.musyrif-chip');
        if (firstTeacher) {
            pilihMusyrif(firstTeacher);
        }

        const form = document.querySelector('form[action="/simpan-nilai"]');
        form.addEventListener('reset', function() {
            const activeChip = document.querySelector('.musyrif-chip.active');
            setTimeout(function() {
                Object.keys(santriDrafts).forEach(teacherId => delete santriDrafts[teacherId]);
                if (activeChip) pilihMusyrif(activeChip);
            }, 0);
        });

        form.addEventListener('submit', function(event) {
            saveCurrentDraft();

            for (const [teacherId, rows] of Object.entries(santriDrafts)) {
                for (let rowIndex = 0; rowIndex < rows.length; rowIndex++) {
                    const draft = rows[rowIndex];
                    if (!draft.studentId) continue;

                    const invalidScoreIndex = draft.scores.findIndex(value => {
                        const score = Number(value);
                        return value === '' || !Number.isFinite(score) || score < 1 || score > 100;
                    });
                    if (invalidScoreIndex === -1) continue;

                    event.preventDefault();
                    const chip = document.querySelector(`.musyrif-chip[data-id="${teacherId}"]`);
                    pilihMusyrif(chip);
                    const scoreField = document.querySelectorAll('.score-nilai')[invalidScoreIndex];
                    scoreField.focus();
                    scoreField.reportValidity();
                    return;
                }
            }
        });
    });
</script>
@endsection