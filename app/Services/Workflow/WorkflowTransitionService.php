<?php

namespace App\Services\Workflow;

use App\Http\Controllers\Workflow\WorkflowTaskController;
use App\Models\LayananWorkflow;
use App\Models\Pengajuan;
use App\Models\PengajuanWorkflowData;
use App\Models\Project;
use App\Models\User;
use App\Notifications\WorkflowTaskAssignedNotification;
use App\Notifications\WorkflowTaskCompletedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkflowTransitionService
{
    public function __construct(
        protected WorkflowFieldService $fieldService
    ) {}

    /**
     * Majukan proyek ke tahapan aktif berikutnya berdasarkan pipeline layanan.
     *
     * @param  array{fields?: array<int|string, mixed>, files?: array<int|string, mixed>}  $inputData
     */
    public function advance(Project $project, User $actor, ?string $catatan = null, array $inputData = []): ?LayananWorkflow
    {
        $completedWorkflowName = null;

        $nextLayananWorkflow = DB::transaction(function () use ($project, $actor, $catatan, $inputData, &$completedWorkflowName) {
            $project->loadMissing(['pengajuan.layanan', 'currentWorkflow.workflow', 'aplikasi']);

            $pengajuan = $project->pengajuan;
            $currentLayananWorkflow = $project->currentWorkflow;
            $completedWorkflowName = $currentLayananWorkflow?->workflow?->nama ?? ucfirst($project->status);
            $layananId = $pengajuan?->layanan_id ?? $currentLayananWorkflow?->layanan_id;

            // 1. Selesaikan tahapan saat ini pada tabel riwayat stepper
            if ($currentLayananWorkflow && $pengajuan) {
                $workflowData = PengajuanWorkflowData::firstOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'layanan_workflow_id' => $currentLayananWorkflow->id,
                    ],
                    [
                        'status' => 'in_progress',
                    ]
                );

                $workflowData->update([
                    'status' => 'completed',
                    'completed_by' => $actor->id,
                    'completed_at' => now(),
                    'catatan' => $catatan ?? $workflowData->catatan,
                ]);

                // Simpan field dinamis jika tersedia
                if (! empty($inputData)) {
                    $this->fieldService->saveFieldValues($workflowData, $inputData);
                }
            }

            // 2. Cari tahapan aktif berikutnya
            $currentUrutan = $currentLayananWorkflow?->urutan ?? 0;
            $nextLayananWorkflow = null;

            if ($layananId) {
                // Jika belum punya currentLayananWorkflow, cocokkan dengan status proyek saat ini
                if (! $currentLayananWorkflow) {
                    $currentLayananWorkflow = LayananWorkflow::where('layanan_id', $layananId)
                        ->whereHas('workflow', function ($q) use ($project) {
                            $q->where('slug', $project->status)
                                ->orWhere('slug', str_replace('_', '-', $project->status))
                                ->orWhere('slug', str_replace('-', '_', $project->status));
                        })->first();
                    $currentUrutan = $currentLayananWorkflow?->urutan ?? 0;
                }

                $nextLayananWorkflow = LayananWorkflow::with('workflow')
                    ->where('layanan_id', $layananId)
                    ->where('is_active', true)
                    ->where('urutan', '>', $currentUrutan)
                    ->orderBy('urutan', 'asc')
                    ->first();
            } else {
                // Fallback untuk data legacy / unit test tanpa relasi Layanan eksplisit
                $legacyNextStatus = match ($project->status) {
                    'initiated', 'in_development' => 'functional_testing',
                    'functional_testing' => 'security_testing',
                    'security_testing' => 'deployment',
                    'deployment' => 'live',
                    default => 'live',
                };

                $project->update([
                    'status' => $legacyNextStatus,
                    'progres_total' => match ($legacyNextStatus) {
                        'functional_testing' => max((int) $project->progres_total, 60),
                        'security_testing' => max((int) $project->progres_total, 75),
                        'deployment' => max((int) $project->progres_total, 90),
                        'live' => 100,
                        default => $project->progres_total,
                    },
                ]);

                if ($legacyNextStatus === 'live' && $project->aplikasi) {
                    $project->aplikasi->update(['status' => 'aktif']);
                }

                return null;
            }

            // 3. Hitung persentase progres dinamis
            $totalSteps = LayananWorkflow::where('layanan_id', $layananId)->where('is_active', true)->count();
            $completedSteps = $pengajuan ? PengajuanWorkflowData::where('pengajuan_id', $pengajuan->id)->where('status', 'completed')->count() : 1;
            $progresPersen = $totalSteps > 0 ? (int) round(($completedSteps / $totalSteps) * 100) : 100;

            // 4. Transisi ke step berikutnya atau tandai rampung (LIVE)
            if ($nextLayananWorkflow) {
                $targetStatus = $nextLayananWorkflow->workflow->target_project_status;

                $project->update([
                    'current_workflow_id' => $nextLayananWorkflow->id,
                    'status' => $targetStatus,
                    'progres_total' => max((int) $project->progres_total, $progresPersen),
                ]);

                if ($pengajuan) {
                    $nextWfData = PengajuanWorkflowData::firstOrCreate(
                        [
                            'pengajuan_id' => $pengajuan->id,
                            'layanan_workflow_id' => $nextLayananWorkflow->id,
                        ],
                        [
                            'status' => 'in_progress',
                        ]
                    );
                    $nextWfData->update(['status' => 'in_progress']);
                }

                return $nextLayananWorkflow;
            }

            // Jika tidak ada step berikutnya, proyek telah selesai seluruh siklus
            $project->update([
                'status' => 'live',
                'progres_total' => 100,
            ]);

            if ($project->aplikasi) {
                $project->aplikasi->update([
                    'status' => 'aktif',
                ]);
            }

            return null;
        });

        // Di luar database transaction: Kirim notifikasi Telegram & Portal secara aman
        $this->notifyTaskCompletionAndNextAssignment($project, $actor, $completedWorkflowName, $nextLayananWorkflow, $catatan);

        return $nextLayananWorkflow;
    }

    /**
     * Kembalikan proyek ke tahap revisi perbaikan (misal bug fungsional atau temuan audit keamanan).
     *
     * @param  array{fields?: array<int|string, mixed>, files?: array<int|string, UploadedFile>}  $dynamicInput
     */
    public function sendForRevision(Project $project, User $actor, string $catatan, string $targetStatus = 'in_development', array $dynamicInput = []): void
    {
        DB::transaction(function () use ($project, $actor, $catatan, $targetStatus, $dynamicInput) {
            $project->loadMissing(['pengajuan', 'currentWorkflow']);

            $project->update([
                'status' => $targetStatus,
            ]);

            if ($project->current_workflow_id && $project->pengajuan_id) {
                $wfData = PengajuanWorkflowData::updateOrCreate(
                    [
                        'pengajuan_id' => $project->pengajuan_id,
                        'layanan_workflow_id' => $project->current_workflow_id,
                    ],
                    [
                        'status' => 'rejected',
                        'catatan' => $catatan,
                        'completed_by' => $actor->id,
                    ]
                );

                if (! empty($dynamicInput['fields']) || ! empty($dynamicInput['files'])) {
                    $this->fieldService->saveFieldValues($wfData, $dynamicInput);
                }
            }
        });

        // Di luar database transaction: Kirim notifikasi Telegram & Portal
        $this->notifyRevisionAssignment($project, $actor, $catatan);
    }

    /**
     * Kirim notifikasi terima kasih ke aktor penyelesai tugas, dan notifikasi tugas baru ke penanggung jawab berikutnya.
     */
    protected function notifyTaskCompletionAndNextAssignment(
        Project $project,
        User $actor,
        ?string $completedWorkflowName,
        ?LayananWorkflow $nextLayananWorkflow,
        ?string $catatan = null
    ): void {
        // 1. Notifikasi terima kasih & rekap sisa tugas ke aktor yang baru saja menyelesaikan tugas
        $actorSummary = $actor->getPendingWorkflowTasksSummary();
        $actor->notify(new WorkflowTaskCompletedNotification(
            namaTahapanSelesai: $completedWorkflowName ?? 'Tahapan Alur Kerja',
            namaProyek: $project->nama_project,
            summaryTugasBelumSelesai: $actorSummary,
            projectId: $project->id,
        ));

        // 2. Notifikasi penugasan baru ke penerima tahapan berikutnya (jika ada step lanjutan)
        if ($nextLayananWorkflow) {
            $nextLayananWorkflow->loadMissing('workflow.role');
            $assignedUsers = $this->getAssignedUsersForWorkflow($project, $nextLayananWorkflow);
            $taskMeta = WorkflowTaskController::resolveTaskMeta($project);
            $namaTahapanBaru = $nextLayananWorkflow->workflow->nama;
            $namaInstansi = $project->aplikasi?->instansi?->nama_instansi
                ?? $project->pengajuan?->instansi?->nama_instansi
                ?? 'Pemerintah Provinsi Riau';

            foreach ($assignedUsers as $recipient) {
                $recipient->notify(new WorkflowTaskAssignedNotification(
                    judulTugas: 'Tugas Alur Kerja Baru Ditugaskan',
                    namaProyek: $project->nama_project,
                    instansi: $namaInstansi,
                    tahapan: $namaTahapanBaru,
                    catatan: $catatan,
                    urlTugas: $taskMeta['url'] ?? route('workflow.task.index'),
                    projectId: $project->id,
                ));
            }
        }
    }

    /**
     * Kirim notifikasi pengembalian revisi proyek ke tim pengembang dan konfirmasi ke aktor.
     */
    protected function notifyRevisionAssignment(Project $project, User $actor, string $catatan): void
    {
        // 1. Notifikasi terima kasih & sisa tugas ke aktor penguji/penelaah
        $actorSummary = $actor->getPendingWorkflowTasksSummary();
        $actor->notify(new WorkflowTaskCompletedNotification(
            namaTahapanSelesai: 'Review / Pengembalian Revisi Proyek',
            namaProyek: $project->nama_project,
            summaryTugasBelumSelesai: $actorSummary,
            projectId: $project->id,
        ));

        // 2. Notifikasi tugas revisi ke tim pengembang proyek
        $project->loadMissing(['tim.user', 'aplikasi.instansi']);
        $devUsers = $project->tim->pluck('user')->filter()->unique('id');
        $namaInstansi = $project->aplikasi?->instansi?->nama_instansi ?? 'Pemerintah Provinsi Riau';

        foreach ($devUsers as $recipient) {
            $recipient->notify(new WorkflowTaskAssignedNotification(
                judulTugas: 'Tugas Alur: Perbaikan / Revisi Proyek',
                namaProyek: $project->nama_project,
                instansi: $namaInstansi,
                tahapan: 'Perbaikan & Tindak Lanjut Temuan',
                catatan: $catatan,
                urlTugas: route('tim.project.show', $project),
                projectId: $project->id,
            ));
        }
    }

    /**
     * Tentukan daftar user yang menjadi penanggung jawab tahapan alur proyek tertentu.
     *
     * @return Collection<int, User>
     */
    public function getAssignedUsersForWorkflow(Project $project, LayananWorkflow $layananWorkflow): Collection
    {
        $workflow = $layananWorkflow->workflow;
        $role = $workflow?->role;

        if (! $role) {
            return collect();
        }

        // Jika tahapan ditugaskan ke Tim Pengembang (ketua_tim / anggota_tim)
        if (in_array($role->name, ['ketua_tim', 'anggota_tim'], true)) {
            $project->loadMissing('tim.user');
            $teamUsers = $project->tim->pluck('user')->filter();
            if ($teamUsers->isNotEmpty()) {
                return $teamUsers->unique('id');
            }

            return User::role($role->name)->get();
        }

        // Jika tahapan ditugaskan ke OPD pemohon
        if ($role->name === 'opd') {
            $project->loadMissing(['pengajuan.instansi.users', 'aplikasi.instansi.users']);
            $opdUsers = $project->pengajuan?->instansi?->users
                ?? $project->aplikasi?->instansi?->users
                ?? collect();

            if ($opdUsers->isNotEmpty()) {
                return $opdUsers->unique('id');
            }

            return User::role('opd')->get();
        }

        // Peran operasional lainnya (admin_aptika, admin_persandian, admin_infrastruktur)
        return User::role($role->name)->get();
    }

    /**
     * Inisialisasi daftar tahapan workflow untuk usulan pengajuan baru.
     */
    public function initializeForPengajuan(Pengajuan $pengajuan): void
    {
        if (! $pengajuan->layanan_id) {
            return;
        }

        $workflows = LayananWorkflow::where('layanan_id', $pengajuan->layanan_id)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->get();

        foreach ($workflows as $index => $lw) {
            PengajuanWorkflowData::firstOrCreate(
                [
                    'pengajuan_id' => $pengajuan->id,
                    'layanan_workflow_id' => $lw->id,
                ],
                [
                    'status' => $index === 0 ? 'in_progress' : 'pending',
                ]
            );
        }
    }
}
