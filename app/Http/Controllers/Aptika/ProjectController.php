<?php

namespace App\Http\Controllers\Aptika;

use App\Http\Controllers\Controller;
use App\Models\Aplikasi;
use App\Models\DokumenPerancangan;
use App\Models\Pengajuan;
use App\Models\Penundaan;
use App\Models\Project;
use App\Models\TimProject;
use App\Models\User;
use App\Models\Workflow;
use App\Notifications\WorkflowTaskAssignedNotification;
use App\Notifications\WorkflowTaskCompletedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Tampilkan daftar seluruh proyek pengembangan aplikasi.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $projects = Project::with(['aplikasi.instansi', 'pengajuan', 'tim.user'])
            ->when($search, function ($query, $search) {
                $query->where('nama_project', 'like', "%{$search}%")
                    ->orWhereHas('aplikasi', function ($q) use ($search) {
                        $q->where('nama_aplikasi', 'like', "%{$search}%")
                            ->orWhereHas('instansi', function ($iq) use ($search) {
                                $iq->where('nama_instansi', 'like', "%{$search}%");
                            });
                    });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('aptika.project.index', compact('projects', 'search', 'status'));
    }

    /**
     * Formulir inisiasi proyek baru dari permohonan yang telah disetujui.
     */
    public function create(Request $request): View
    {
        $selectedPengajuanId = $request->query('pengajuan_id');

        // Pengajuan disetujui yang belum memiliki proyek
        $pengajuans = Pengajuan::where('status', 'approved')
            ->whereDoesntHave('project')
            ->with(['instansi', 'aplikasi'])
            ->latest()
            ->get();

        $selectedPengajuan = null;
        if ($selectedPengajuanId) {
            $selectedPengajuan = Pengajuan::with(['instansi', 'aplikasi'])->find($selectedPengajuanId);
        }

        $developers = User::role(['ketua_tim', 'anggota_tim'])->orderBy('name')->get();
        $ketuaTims = $developers;
        $anggotaTims = $developers;

        return view('aptika.project.create', compact('pengajuans', 'selectedPengajuan', 'developers', 'ketuaTims', 'anggotaTims'));
    }

    /**
     * Simpan inisiasi proyek dan susunan tim pengembang.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'pengajuan_id' => ['required', 'exists:pengajuan,id'],
            'nama_project' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'ketua_tim_id' => ['required', 'exists:users,id'],
            'anggota_tim_ids' => ['nullable', 'array'],
            'anggota_tim_ids.*' => ['exists:users,id'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Target tanggal selesai tidak boleh lebih awal dari tanggal mulai proyek.',
        ]);

        $result = DB::transaction(function () use ($request) {
            $pengajuan = Pengajuan::with(['instansi', 'aplikasi'])->findOrFail($request->pengajuan_id);

            // Pastikan aplikasi terdaftar di tabel master aplikasi
            $aplikasi = $pengajuan->aplikasi;
            if (! $aplikasi) {
                $aplikasi = Aplikasi::create([
                    'instansi_id' => $pengajuan->instansi_id,
                    'nama_aplikasi' => $pengajuan->nama_aplikasi ?? $request->nama_project,
                    'deskripsi' => $pengajuan->deskripsi_kebutuhan,
                    'status' => 'pengembangan',
                ]);
                $pengajuan->update(['aplikasi_id' => $aplikasi->id]);
            } else {
                $aplikasi->update(['status' => 'pengembangan']);
            }

            $devWorkflow = $pengajuan->layanan?->workflows()
                ->whereHas('workflow', function ($q) {
                    $q->whereIn('slug', ['in_development', 'pengerjaan', 'pelaksanaan', 'pengembangan']);
                })->first();

            if (! $devWorkflow) {
                // Ambil tahapan alur yang sedang in_progress atau tahapan pertama setelah tahapan telaah
                $activeStep = $pengajuan->workflowData()
                    ->where('status', 'in_progress')
                    ->first();

                if ($activeStep) {
                    $devWorkflow = $activeStep->layananWorkflow;
                } else {
                    $devWorkflow = $pengajuan->layanan?->workflows()
                        ->where('is_active', true)
                        ->where('urutan', '>=', 2)
                        ->orderBy('urutan')
                        ->first() ?? $pengajuan->layanan?->workflows()->orderBy('urutan')->first();
                }
            }

            // Buat Project
            $project = Project::create([
                'pengajuan_id' => $pengajuan->id,
                'aplikasi_id' => $aplikasi->id,
                'nama_project' => $request->nama_project,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'status' => 'initiated',
                'current_workflow_id' => $devWorkflow?->id,
                'progres_total' => 0,
            ]);

            if ($devWorkflow) {
                $pengajuan->workflowData()
                    ->where('layanan_workflow_id', $devWorkflow->id)
                    ->update(['status' => 'in_progress']);
            }

            // Assign Ketua Tim
            TimProject::create([
                'project_id' => $project->id,
                'user_id' => $request->ketua_tim_id,
                'peran' => 'ketua_tim',
            ]);

            $assignedUserIds = [(int) $request->ketua_tim_id];

            // Assign Anggota Tim
            $members = $request->input('anggota_tim_ids', []);
            foreach ($members as $memberId) {
                if ($memberId != $request->ketua_tim_id) {
                    TimProject::create([
                        'project_id' => $project->id,
                        'user_id' => $memberId,
                        'peran' => 'anggota',
                    ]);
                    $assignedUserIds[] = (int) $memberId;
                }
            }

            return [
                'project' => $project,
                'pengajuan' => $pengajuan,
                'assigned_user_ids' => array_unique($assignedUserIds),
            ];
        });

        $project = $result['project'];
        $pengajuan = $result['pengajuan'];
        $assignedUserIds = $result['assigned_user_ids'];

        // Di luar DB::transaction: Kirim notifikasi Telegram & Portal secara aman
        $actor = auth()->user();
        if ($actor) {
            $actorSummary = $actor->getPendingWorkflowTasksSummary();
            $actor->notify(new WorkflowTaskCompletedNotification(
                namaTahapanSelesai: 'Inisiasi Proyek & Penentuan Tim',
                namaProyek: $project->nama_project,
                summaryTugasBelumSelesai: $actorSummary,
                projectId: $project->id,
            ));
        }

        $assignedUsers = User::whereIn('id', $assignedUserIds)->get();
        $namaInstansi = $project->aplikasi?->instansi?->nama_instansi
            ?? $pengajuan->instansi?->nama_instansi
            ?? 'Pemerintah Provinsi Riau';

        foreach ($assignedUsers as $teamUser) {
            $teamUser->notify(new WorkflowTaskAssignedNotification(
                judulTugas: 'Penugasan Proyek Pengembangan Baru',
                namaProyek: $project->nama_project,
                instansi: $namaInstansi,
                tahapan: 'Inisiasi & Pengerjaan Pengembangan',
                catatan: 'Anda ditugaskan dalam tim pengembang untuk proyek ini. Silakan mulai rancangan teknis dan koordinasi tim.',
                urlTugas: route('tim.project.show', $project),
                projectId: $project->id,
            ));
        }

        return redirect()->route('aptika.project.show', $project)
            ->with('success', "Proyek '{$project->nama_project}' berhasil diinisiasi dengan tim pengembang yang telah ditentukan.");
    }

    /**
     * Tampilkan detail proyek, susunan tim, pengujian, dokumen perancangan, dan riwayat rapat.
     */
    public function show(Project $project): View
    {
        $project->load([
            'aplikasi.instansi',
            'pengajuan.dokumen.masterDokumen',
            'pengajuan.workflowData.fieldData.workflowField.masterDokumen',
            'tim.user',
            'dokumenPerancangan' => function ($q) {
                $q->with('penilai')->latest();
            },
            'testingAplikasi.penguji',
            'pengujianKeamanan.tester',
            'rapat.peserta.user',
            'hostingAplikasi',
            'penundaan.pengaju',
        ]);

        $developers = User::role(['ketua_tim', 'anggota_tim'])->orderBy('name')->get();

        $functionalWorkflow = Workflow::where('slug', 'functional_testing')
            ->with(['fields' => fn ($q) => $q->orderBy('urutan')->with('masterDokumen')])
            ->first();

        $securityWorkflow = Workflow::where('slug', 'security_testing')
            ->with(['fields' => fn ($q) => $q->orderBy('urutan')->with('masterDokumen')])
            ->first();

        $functionalWorkflowData = $project->pengajuan?->workflowData
            ?->firstWhere('layananWorkflow.workflow.slug', 'functional_testing');

        $securityWorkflowData = $project->pengajuan?->workflowData
            ?->firstWhere('layananWorkflow.workflow.slug', 'security_testing');

        return view('aptika.project.show', compact(
            'project',
            'developers',
            'functionalWorkflow',
            'securityWorkflow',
            'functionalWorkflowData',
            'securityWorkflowData'
        ));
    }

    /**
     * Telaah dokumen perancangan (SRS, ERD, Wireframe, dll.) yang diunggah oleh Ketua Tim.
     */
    public function reviewDokumen(Request $request, Project $project, DokumenPerancangan $dokumen): RedirectResponse
    {
        if ($dokumen->project_id !== $project->id) {
            abort(404, 'Dokumen perancangan tidak terkait dengan proyek ini.');
        }

        $request->validate([
            'status' => ['required', 'in:disetujui,ditolak,menunggu_review'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $dokumen->update([
            'status' => $request->input('status'),
            'catatan' => $request->input('catatan'),
            'dinilai_oleh' => auth()->id(),
            'tanggal_penilaian' => now(),
        ]);

        return back()->with('success', 'Status telaah Dokumen '.strtoupper($dokumen->jenis_dokumen).' berhasil diperbarui menjadi '.str_replace('_', ' ', $dokumen->status).'.');
    }

    /**
     * Perbarui status siklus hidup proyek (misal maju ke Uji Fungsional / Keamanan).
     */
    public function updateStatus(Request $request, Project $project): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'max:100'],
            'progres_total' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $newStatus = $request->input('status');
        $data = ['status' => $newStatus];
        if ($request->filled('progres_total')) {
            $data['progres_total'] = $request->input('progres_total');
        }

        // Cari layanan workflow yang cocok dengan status (slug)
        $layananWorkflow = $project->pengajuan?->layanan?->workflows()
            ->whereHas('workflow', function ($q) use ($newStatus) {
                $q->where('slug', $newStatus)
                    ->orWhere('slug', str_replace('_', '-', $newStatus))
                    ->orWhere('slug', str_replace('-', '_', $newStatus));
            })->first();

        if ($layananWorkflow) {
            $data['current_workflow_id'] = $layananWorkflow->id;

            // Update pengajuan workflow data
            $project->pengajuan->workflowData()
                ->where('layanan_workflow_id', $layananWorkflow->id)
                ->update(['status' => 'in_progress']);

            // Selesaikan step-step sebelumnya jika ada
            $project->pengajuan->workflowData()
                ->whereHas('layananWorkflow', function ($q) use ($layananWorkflow) {
                    $q->where('urutan', '<', $layananWorkflow->urutan);
                })
                ->where('status', '!=', 'completed')
                ->update([
                    'status' => 'completed',
                    'completed_by' => auth()->id(),
                    'completed_at' => now(),
                ]);
        }

        $project->update($data);

        return back()->with('success', "Status proyek {$project->nama_project} berhasil diubah ke: ".ucfirst(str_replace('_', ' ', $project->status)));
    }

    /**
     * Perbarui susunan tim pengembang proyek (ganti ketua tim atau ubah anggota).
     */
    public function updateTim(Request $request, Project $project): RedirectResponse
    {
        $request->validate([
            'ketua_tim_id' => ['required', 'exists:users,id'],
            'anggota_tim_ids' => ['nullable', 'array'],
            'anggota_tim_ids.*' => ['exists:users,id'],
        ]);

        DB::transaction(function () use ($request, $project) {
            // Hapus penugasan tim sebelumnya untuk proyek ini
            $project->tim()->delete();

            // Simpan Ketua Tim
            TimProject::create([
                'project_id' => $project->id,
                'user_id' => $request->ketua_tim_id,
                'peran' => 'ketua_tim',
            ]);

            // Simpan Anggota Tim (kecuali jika terpilih sebagai ketua tim)
            $members = $request->input('anggota_tim_ids', []);
            foreach ($members as $memberId) {
                if ($memberId != $request->ketua_tim_id) {
                    TimProject::create([
                        'project_id' => $project->id,
                        'user_id' => $memberId,
                        'peran' => 'anggota',
                    ]);
                }
            }
        });

        return back()->with('success', "Susunan tim pengembang untuk proyek '{$project->nama_project}' berhasil diperbarui.");
    }

    /**
     * Setujui permohonan penundaan target waktu proyek oleh Admin APTIKA.
     */
    public function approvePenundaan(Request $request, Penundaan $penundaan): RedirectResponse
    {
        if ($penundaan->status !== 'diajukan') {
            return back()->with('error', 'Permohonan penundaan ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'tanggal_selesai_baru' => ['nullable', 'date', 'after:today'],
        ]);

        DB::transaction(function () use ($request, $penundaan) {
            $penundaan->update([
                'status' => 'disetujui',
            ]);

            $project = $penundaan->project;
            $updateData = ['status' => 'delayed'];

            if ($request->filled('tanggal_selesai_baru')) {
                $updateData['tanggal_selesai'] = $request->input('tanggal_selesai_baru');
            }

            $project->update($updateData);
        });

        return back()->with('success', "Permohonan penundaan untuk proyek '{$penundaan->project->nama_project}' berhasil disetujui.");
    }

    /**
     * Tolak permohonan penundaan target waktu proyek oleh Admin APTIKA.
     */
    public function rejectPenundaan(Request $request, Penundaan $penundaan): RedirectResponse
    {
        if ($penundaan->status !== 'diajukan') {
            return back()->with('error', 'Permohonan penundaan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($penundaan) {
            $penundaan->update([
                'status' => 'ditolak',
            ]);

            // Kembalikan status proyek ke in_development agar tim melanjutkan pengerjaan
            $penundaan->project->update([
                'status' => 'in_development',
            ]);
        });

        return back()->with('success', "Permohonan penundaan untuk proyek '{$penundaan->project->nama_project}' telah ditolak. Status proyek dikembalikan ke pengembangan aktif.");
    }
}
