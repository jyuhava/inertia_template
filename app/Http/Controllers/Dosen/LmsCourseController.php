<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\LmsCourse;
use App\Models\PeriodeKrs;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LmsCourseController extends Controller
{
    public function index()
    {
        $dosen = auth()->user()->dosen;
        if (! $dosen) {
            return redirect('/')->with('error', 'Data dosen tidak ditemukan.');
        }

        $dosenId = $dosen->id;
        $periodeAktif = PeriodeKrs::aktif()->first();

        // Get schedules for this dosen, with their LMS course if it exists
        $schedules = JadwalKuliah::where('dosen_id', $dosenId)
            ->with(['mataKuliah.prodi', 'lmsCourse'])
            //->whereHas('semester.tahunAjaran', function($q) {
            //  $q->where('status', 'aktif');
            //})
            ->get()
            ->map(function ($jadwal) use ($periodeAktif) {
                $query = Krs::where('jadwal_kuliah_id', $jadwal->id)
                    ->whereIn('status', ['diambil', 'disetujui']);

                if ($periodeAktif) {
                    $query->where('periode_krs_id', $periodeAktif->id);
                }

                $jadwal->jumlah_mahasiswa_aktual = $query->count();

                return $jadwal;
            });

        return Inertia::render('Dosen/Lms/Index', [
            'schedules' => $schedules
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'jadwal_kuliah_id' => 'required|exists:jadwal_kuliahs,id'
        ]);

        // Ensure Dosen owns this schedule
        $dosen = auth()->user()->dosen;
        if (! $dosen) {
            return redirect('/')->with('error', 'Data dosen tidak ditemukan.');
        }

        $schedule = JadwalKuliah::where('id', $request->jadwal_kuliah_id)
            ->where('dosen_id', $dosen->id)
            ->firstOrFail();

        $course = LmsCourse::firstOrCreate(
            ['jadwal_kuliah_id' => $schedule->id],
            ['description' => 'Selamat datang di kursus ini.']
        );

        return redirect()->route('dosen.lms.show', $course->id);
    }

    public function show(LmsCourse $lmsCourse)
    {
        // Authorization check
        $dosen = auth()->user()->dosen;
        if (! $dosen || $lmsCourse->jadwalKuliah?->dosen_id !== $dosen->id) {
            abort(403);
        }

        $lmsCourse->load([
            'jadwalKuliah.mataKuliah',
            'jadwalKuliah.dosen',
            'chapters.materials',
            'chapters.assignments',
            'chapters.forums' => function ($query) {
                $query->withCount('threads');
            },
        ]);

        return Inertia::render('Dosen/Lms/Show', [
            'course' => $lmsCourse
        ]);
    }
}
