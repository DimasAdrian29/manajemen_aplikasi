<?php

namespace App\Http\Controllers\Eksekutif;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use App\Models\Project;
use App\Services\EksporAplikasiService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    /**
     * Tampilkan katalog portofolio proyek pengembangan aplikasi daerah.
     */
    public function index(Request $request): View
    {
        $query = Project::with(['aplikasi.instansi', 'tim.user', 'hostingAplikasi']);

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama_project', 'like', "%{$search}%")
                    ->orWhereHas('aplikasi', function ($appQ) use ($search) {
                        $appQ->where('nama_aplikasi', 'like', "%{$search}%")
                            ->orWhere('deskripsi', 'like', "%{$search}%")
                            ->orWhereHas('instansi', function ($instQ) use ($search) {
                                $instQ->where('nama_instansi', 'like', "%{$search}%")
                                    ->orWhere('singkatan', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Filter Status Proyek / Siklus Hidup
        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'testing') {
                $query->whereIn('status', ['functional_testing', 'security_testing']);
            } else {
                $query->where('status', $status);
            }
        }

        // Filter Instansi OPD
        if ($request->filled('instansi_id')) {
            $query->whereHas('aplikasi', function ($q) use ($request) {
                $q->where('instansi_id', $request->input('instansi_id'));
            });
        }

        $perPage = 12;
        $projects = $query->orderByDesc('updated_at')->paginate($perPage)->withQueryString();
        $instansis = Instansi::orderBy('nama_instansi')->get();

        return view('eksekutif.project.index', compact('projects', 'instansis'));
    }

    /**
     * Tampilkan detail portofolio proyek dan audit kendali mutu eksekutif.
     */
    public function show(Project $project): View
    {
        $project->load([
            'aplikasi.instansi',
            'tim.user',
            'tahapan' => fn ($q) => $q->orderBy('urutan'),
            'dokumenPerancangan',
            'testingAplikasi.penguji',
            'pengujianKeamanan.tester',
            'hostingAplikasi',
            'penundaan.pengaju',
            'rapat' => fn ($q) => $q->latest()->take(5),
        ]);

        return view('eksekutif.project.show', compact('project'));
    }

    /**
     * Ekspor seluruh katalog dan portofolio aplikasi ke Excel (.xls) format resmi Diskominfotik Riau.
     */
    public function export(Request $request, EksporAplikasiService $exportService): StreamedResponse
    {
        $filters = $request->only(['search', 'status', 'instansi_id']);

        return $exportService->exportXls($filters);
    }
}
