<?php

namespace App\Http\Controllers\Aptika;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestingAplikasi;
use App\Models\Workflow;
use App\Services\Workflow\WorkflowTransitionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TestingController extends Controller
{
    /**
     * Tampilkan riwayat dan daftar uji fungsional aplikasi.
     */
    public function index(Request $request): View
    {
        $statusValidasi = $request->query('status_validasi');

        $testings = TestingAplikasi::with(['project.aplikasi.instansi', 'penguji'])
            ->when($statusValidasi, function ($query, $statusValidasi) {
                $query->where('status_validasi', $statusValidasi);
            })
            ->latest('tanggal_testing')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        // Proyek yang siap atau sedang dalam tahap uji fungsional
        $readyProjects = Project::with(['aplikasi.instansi', 'tim.user'])
            ->whereIn('status', ['in_development', 'functional_testing'])
            ->get();

        return view('aptika.testing.index', compact('testings', 'readyProjects', 'statusValidasi'));
    }

    public function __construct(
        protected WorkflowTransitionService $workflowService
    ) {}

    /**
     * Form input hasil uji fungsional untuk proyek tertentu.
     */
    public function create(Request $request): View
    {
        $selectedProjectId = $request->query('project_id');

        $projects = Project::with(['aplikasi.instansi', 'currentWorkflow.workflow.fields', 'pengajuan'])
            ->whereIn('status', ['in_development', 'functional_testing', 'security_testing', 'initiated'])
            ->get();

        $selectedProject = null;
        $workflowData = null;

        if ($selectedProjectId) {
            $selectedProject = Project::with([
                'aplikasi.instansi',
                'currentWorkflow.workflow.fields',
                'pengajuan.workflowData.fieldData.workflowField',
            ])->find($selectedProjectId);

            if ($selectedProject?->pengajuan) {
                $workflowData = $selectedProject->pengajuan->workflowData
                    ->firstWhere('layananWorkflow.workflow.slug', 'functional_testing')
                    ?? $selectedProject->pengajuan->workflowData->firstWhere('layanan_workflow_id', $selectedProject->current_workflow_id);
            }
        }

        $functionalWorkflow = Workflow::where('slug', 'functional_testing')
            ->with(['fields' => fn ($q) => $q->orderBy('urutan')->with('masterDokumen')])
            ->first();

        return view('aptika.testing.create', compact('projects', 'selectedProject', 'functionalWorkflow', 'workflowData'));
    }

    /**
     * Simpan hasil audit & uji fungsional aplikasi, lalu perbarui status proyek.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'project_id' => ['required', 'exists:project,id'],
            'tanggal_testing' => ['required', 'date'],
            'status_validasi' => ['required', 'in:lulus,tidak_lulus,perbaikan'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'catatan_validasi' => ['nullable', 'string', 'max:2000'],
            'file_hasil' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip,rar,xlsx', 'max:15360'],
        ]);

        $project = Project::with(['currentWorkflow.workflow', 'pengajuan.workflowData.fieldData'])->findOrFail($request->project_id);
        $functionalWorkflow = Workflow::where('slug', 'functional_testing')->with('fields')->first();

        // Validasi field wajib dari Master Workflow jika status validasi adalah 'lulus'
        if ($functionalWorkflow && $request->input('status_validasi') === 'lulus') {
            $dynamicRules = [];
            $dynamicMessages = [];

            $existingFieldIds = collect();
            if ($project->pengajuan) {
                $existingWfData = $project->pengajuan->workflowData
                    ->firstWhere('layananWorkflow.workflow_id', $functionalWorkflow->id);
                if ($existingWfData) {
                    $existingFieldIds = $existingWfData->fieldData
                        ->whereNotNull('file_path')
                        ->pluck('workflow_field_id');
                }
            }

            foreach ($functionalWorkflow->fields as $field) {
                if ($field->wajib) {
                    if ($field->tipe === 'file_upload') {
                        if (! $existingFieldIds->contains($field->id) && ! $request->hasFile("workflow_files.{$field->id}")) {
                            $dynamicRules["workflow_files.{$field->id}"] = ['required', 'file', 'max:20480'];
                            $dynamicMessages["workflow_files.{$field->id}.required"] = "Berkas persyaratan '{$field->label}' wajib diunggah.";
                        }
                    } else {
                        $dynamicRules["workflow_fields.{$field->id}"] = ['required'];
                        $dynamicMessages["workflow_fields.{$field->id}.required"] = "Parameter evaluasi '{$field->label}' wajib diisi atau dicentang.";
                    }
                }
            }

            if (! empty($dynamicRules)) {
                $request->validate($dynamicRules, $dynamicMessages);
            }
        }

        return DB::transaction(function () use ($request, $project) {
            $filePath = null;
            if ($request->hasFile('file_hasil')) {
                $file = $request->file('file_hasil');
                $filename = 'uji_fungsional_'.time().'.'.$file->getClientOriginalExtension();
                $filePath = $file->storeAs("testing/project_{$project->id}", $filename, 'public');
            }

            $testing = TestingAplikasi::create([
                'project_id' => $project->id,
                'penguji_id' => auth()->id(),
                'file_hasil' => $filePath,
                'keterangan' => $request->input('keterangan'),
                'tanggal_testing' => $request->input('tanggal_testing'),
                'status_validasi' => $request->input('status_validasi'),
                'catatan_validasi' => $request->input('catatan_validasi'),
                'tanggal_validasi' => Carbon::now(),
            ]);

            $dynamicInput = [
                'fields' => $request->input('workflow_fields', []),
                'files' => $request->file('workflow_files', []),
            ];

            // Alur Transisi Dinamis Proyek Berdasarkan Pipeline Layanan
            if ($request->input('status_validasi') === 'lulus') {
                $nextWorkflow = $this->workflowService->advance(
                    $project,
                    auth()->user(),
                    $request->input('catatan_validasi') ?: 'Uji Fungsional LULUS.',
                    $dynamicInput
                );

                if ($nextWorkflow) {
                    $msg = "Uji Fungsional LULUS! Proyek {$project->nama_project} otomatis diteruskan ke tahap: {$nextWorkflow->workflow->nama}.";
                } else {
                    $msg = "Uji Fungsional LULUS! Seluruh tahapan alur proyek {$project->nama_project} telah selesai (LIVE).";
                }
            } elseif ($request->input('status_validasi') === 'perbaikan') {
                $this->workflowService->sendForRevision(
                    $project,
                    auth()->user(),
                    $request->input('catatan_validasi') ?: 'Perbaikan diperlukan dari hasil uji fungsional.',
                    'in_development',
                    $dynamicInput
                );
                $msg = "Catatan perbaikan telah disimpan. Proyek {$project->nama_project} dikembalikan ke Tim Pengembang untuk revisi modul.";
            } else {
                $this->workflowService->sendForRevision(
                    $project,
                    auth()->user(),
                    $request->input('catatan_validasi') ?: 'Uji fungsional tidak lulus.',
                    'in_development',
                    $dynamicInput
                );
                $msg = "Hasil uji tidak lulus telah dicatat pada proyek {$project->nama_project}.";
            }

            return redirect()->route('aptika.testing.index')->with('success', $msg);
        });
    }
}
