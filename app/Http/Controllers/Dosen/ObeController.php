<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KelasKuliah;
use App\Models\ObeAssessment;
use App\Models\ObeCpmk;
use App\Services\ObeValidationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ObeController extends Controller
{
    /**
     * Halaman OBE dosen: daftar kelas yang diampu dan detail kelas terpilih.
     */
    public function index(Request $request, ObeValidationService $validation)
    {
        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        $classes = $dosen->kelasKuliahs()
            ->wherePivot('status', 'aktif')
            ->with(['mataKuliah:id,kode_mata_kuliah,nama_mata_kuliah', 'semester:id,nama_semester'])
            ->orderByDesc('kelas_kuliahs.id')
            ->get();

        $selected = null;
        $cpmks = collect();
        $assessments = collect();

        if ($request->filled('kelas_kuliah_id')) {
            $selected = KelasKuliah::with(['mataKuliah', 'kurikulum', 'semester'])
                ->findOrFail($request->integer('kelas_kuliah_id'));
            $validation->assertDosenCanReadClass($dosen, $selected);

            $cpmks = ObeCpmk::with(['subCpmks', 'cpls'])
                ->where('mata_kuliah_id', $selected->mata_kuliah_id)
                ->where('kurikulum_id', $selected->kurikulum_id)
                ->orderBy('sequence')
                ->get();
            $assessments = ObeAssessment::with('mappings')->where('kelas_kuliah_id', $selected->id)->get();
        }

        return Inertia::render('Dosen/Obe/Index', [
            'kelasKuliah' => $classes,
            'selectedClass' => $selected,
            'cpmks' => $cpmks,
            'achievements' => $assessments,
            'filters' => $request->only('kelas_kuliah_id'),
        ]);
    }

    public function class(KelasKuliah $kelasKuliah, ObeValidationService $validation)
    {
        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();
        $validation->assertDosenCanReadClass($dosen, $kelasKuliah);

        return Inertia::render('Dosen/Obe/Class', [
            'kelasKuliah' => $kelasKuliah->load('mataKuliah', 'kurikulum'),
            'cpmks' => ObeCpmk::with(['subCpmks', 'cpls'])->where('mata_kuliah_id', $kelasKuliah->mata_kuliah_id)->where('kurikulum_id', $kelasKuliah->kurikulum_id)->orderBy('sequence')->get(),
            'assessments' => ObeAssessment::with('mappings')->where('kelas_kuliah_id', $kelasKuliah->id)->get(),
        ]);
    }
}
