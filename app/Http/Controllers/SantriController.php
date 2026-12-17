<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Kelas;
use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $query = Santri::with('kelas');
        
        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }
        
        if ($request->filled('search')) {
            $query->where('nama_lengkap', 'like', '%' . $request->search . '%')
                  ->orWhere('no_induk', 'like', '%' . $request->search . '%');
        }

        $santris = $query->latest()->paginate(20);
        $kelasList = Kelas::all();

        return view('admin.santri.index', compact('santris', 'kelasList'));
    }

    public function create()
    {
        $kelasList = Kelas::all();
        $guruList = Guru::where('is_active', true)->orderBy('nama')->get();
        return view('admin.santri.create', compact('kelasList', 'guruList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'no_induk' => 'required|string|max:50|unique:santris',
            'nisn' => 'nullable|string|max:50',
            'no_wa_ortu' => 'nullable|string|max:25',
            'kelas_id' => 'required|exists:kelas,id',
            'guru_id' => ['nullable', 'integer', Rule::exists('gurus', 'id')->where('is_active', true)],
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'status' => 'required|in:Aktif,Lulus,Pindah',
        ]);

        Santri::create($validated);

        return redirect()->route('admin.santri.index')->with('success', 'Data Santri berhasil ditambahkan.');
    }

    public function edit(Santri $santri)
    {
        $kelasList = Kelas::all();
        $guruList = Guru::where('is_active', true)->orderBy('nama')->get();
        return view('admin.santri.edit', compact('santri', 'kelasList', 'guruList'));
    }

    public function update(Request $request, Santri $santri)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'no_induk' => 'required|string|max:50|unique:santris,no_induk,' . $santri->id,
            'nisn' => 'nullable|string|max:50',
            'no_wa_ortu' => 'nullable|string|max:25',
            'kelas_id' => 'required|exists:kelas,id',
            'guru_id' => ['nullable', 'integer', Rule::exists('gurus', 'id')->where('is_active', true)],
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'status' => 'required|in:Aktif,Lulus,Pindah',
        ]);

        $santri->update($validated);

        return redirect()->route('admin.santri.index')->with('success', 'Data Santri berhasil diperbarui.');
    }

    public function assignments()
    {
        $santris = Santri::with(['kelas', 'guru'])
            ->where('status', 'Aktif')
            ->orderBy('nama_lengkap')
            ->get();
        $guruList = Guru::where('is_active', true)->orderBy('nama')->get();

        return view('admin.santri.assignments', compact('santris', 'guruList'));
    }

    public function updateAssignments(Request $request)
    {
        $validated = $request->validate([
            'assignments' => 'required|array',
            'assignments.*' => [
                'nullable',
                'integer',
                Rule::exists('gurus', 'id')->where('is_active', true),
            ],
        ]);

        $activeStudentIds = Santri::where('status', 'Aktif')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $submittedStudentIds = array_map('intval', array_keys($validated['assignments']));
        if (array_diff($activeStudentIds, $submittedStudentIds) || array_diff($submittedStudentIds, $activeStudentIds)) {
            return back()->withErrors([
                'assignments' => 'Daftar santri aktif berubah. Muat ulang halaman sebelum menyimpan penugasan.',
            ]);
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated['assignments'] as $studentId => $teacherId) {
                Santri::where('id', $studentId)
                    ->where('status', 'Aktif')
                    ->update(['guru_id' => $teacherId]);
            }
        });

        return redirect()->route('admin.santri.assignments')->with('success', 'Penugasan ustadz Tahfidz berhasil diperbarui.');
    }

    public function destroy(Santri $santri)
    {
        try {
            $santri->delete();
            return redirect()->route('admin.santri.index')->with('success', 'Data Santri berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.santri.index')->with('error', 'Gagal menghapus data santri, mungkin ada relasi yang terkait.');
        }
    }
}
