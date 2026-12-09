<?php

namespace App\Http\Controllers\Aptika;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Notifications\WorkflowTaskAssignedNotification;
use App\Notifications\WorkflowTaskCompletedNotification;
use App\Services\Workflow\WorkflowFieldService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    /**
     * Tampilkan daftar seluruh usulan pengajuan dari semua OPD.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $jenis = $request->query('jenis');
        $layananId = $request->query('layanan_id');
        $instansiId = $request->query('instansi_id');

        $instansis = Instansi::orderBy('nama_instansi')->get();
        $layanans = Layanan::where('is_active', true)->orderBy('urutan')->get();

        $pengajuans = Pengajuan::with(['layanan', 'instansi', 'aplikasi', 'dokumen.masterDokumen', 'penilai'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode_pengajuan', 'like', "%{$search}%")
                        ->orWhere('nama_aplikasi', 'like', "%{$search}%")
                        ->orWhere('nama_pemohon', 'like', "%{$search}%")
                        ->orWhereHas('instansi', function ($iq) use ($search) {
                            $iq->where('nama_instansi', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($jenis, function ($query, $jenis) {
                $query->where('jenis_pengajuan', $jenis);
            })
            ->when($layananId, function ($query, $layananId) {
                $query->where('layanan_id', $layananId);
            })
            ->when($instansiId, function ($query, $instansiId) {
                $query->where('instansi_id', $instansiId);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('aptika.pengajuan.index', compact('pengajuans', 'instansis', 'layanans', 'search', 'status', 'jenis', 'layananId', 'instansiId'));
    }

    /**
     * Tampilkan detail permohonan untuk telaah dokumen, alur workflow, & persetujuan.
     */
    public function show(Pengajuan $pengajuan): View
    {
        $pengajuan->load([
            'layanan.workflows.workflow',
            'instansi',
            'aplikasi',
            'dokumen.masterDokumen',
            'penilai',
            'project.tim.user',
            'workflowData' => function ($q) {
                $q->with(['layananWorkflow.workflow', 'fieldData.workflowField', 'completedBy']);
            },
        ]);

        return view('aptika.pengajuan.show', compact('pengajuan'));
    }

    /**
     * Proses telaah: Mulai Telaah, Setujui, atau Tolak Permohonan.
     */
    public function review(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:under_review,approved,rejected'],
            'catatan_penilaian' => ['nullable', 'string', 'max:2000', 'required_if:status,rejected'],
        ], [
            'catatan_penilaian.required_if' => 'Alasan penolakan / catatan telaah wajib diisi jika permohonan ditolak.',
        ]);

        $pengajuan->update([
            'status' => $request->input('status'),
            'catatan_penilaian' => $request->input('catatan_penilaian'),
            'dinilai_oleh' => auth()->id(),
            'tanggal_penilaian' => Carbon::now(),
        ]);

        // Majukan status tahapan workflow Telaah Kelayakan jika ada (cocokkan slug atau urutan ke-2 alur layanan)
        $telaahStep = $pengajuan->workflowData()
            ->whereHas('layananWorkflow.workflow', function ($q) {
                $q->whereIn('slug', ['telaah-kelayakan', 'telaah', 'verifikasi', 'review-teknis'])
                    ->orWhere('slug', 'like', '%telaah%')
                    ->orWhere('slug', 'like', '%verifikasi%');
            })->first()
            ?? $pengajuan->workflowData()
                ->whereHas('layananWorkflow', function ($q) {
                    $q->where('urutan', 2);
                })->first();

        if ($telaahStep) {
            // Simpan formulir dinamis jika ada
            if ($request->filled('workflow_fields') || $request->hasFile('workflow_files')) {
                app(WorkflowFieldService::class)->saveFieldValues($telaahStep, [
                    'fields' => $request->input('workflow_fields', []),
                    'files' => $request->file('workflow_files', []),
                ]);
            }

            if ($request->input('status') === 'approved') {
                $telaahStep->update([
                    'status' => 'completed',
                    'completed_by' => auth()->id(),
                    'completed_at' => Carbon::now(),
                    'catatan' => $request->input('catatan_penilaian'),
                ]);

                // Set step berikutnya menjadi in_progress
                $nextStep = $pengajuan->workflowData()
                    ->where('id', '>', $telaahStep->id)
                    ->orderBy('id')
                    ->first();
                if ($nextStep) {
                    $nextStep->update(['status' => 'in_progress']);
                }
            } elseif ($request->input('status') === 'rejected') {
                $telaahStep->update([
                    'status' => 'rejected',
                    'completed_by' => auth()->id(),
                    'completed_at' => Carbon::now(),
                    'catatan' => $request->input('catatan_penilaian'),
                ]);
            } elseif ($request->input('status') === 'under_review') {
                $telaahStep->update([
                    'status' => 'in_progress',
                ]);
            }
        }

        $statusLabel = match ($request->input('status')) {
            'under_review' => 'telah diubah ke tahap Dalam Telaah Teknis',
            'approved' => 'berhasil Disetujui. Anda sekarang dapat menginisiasi proyek pengembangan.',
            'rejected' => 'telah Ditolak dengan catatan perbaikan.',
            default => 'berhasil diperbarui.',
        };

        // Kirim notifikasi Telegram & Portal jika telaah selesai (approved / rejected)
        if (in_array($request->input('status'), ['approved', 'rejected'], true)) {
            $actor = auth()->user();
            if ($actor) {
                $actorSummary = $actor->getPendingWorkflowTasksSummary();
                $actor->notify(new WorkflowTaskCompletedNotification(
                    namaTahapanSelesai: 'Telaah & Verifikasi Berkas Permohonan',
                    namaProyek: $pengajuan->nama_aplikasi ?? $pengajuan->kode_pengajuan,
                    summaryTugasBelumSelesai: $actorSummary,
                    projectId: $pengajuan->project?->id,
                ));
            }

            if ($request->input('status') === 'approved' && ($pengajuan->jenis_pengajuan === 'app_deactivation' || $pengajuan->layanan?->slug === 'penonaktifan-aplikasi')) {
                $infraUsers = User::role('admin_infrastruktur')->get();
                $namaInstansi = $pengajuan->instansi?->nama_instansi ?? 'OPD Pemohon';
                foreach ($infraUsers as $infraUser) {
                    $infraUser->notify(new WorkflowTaskAssignedNotification(
                        judulTugas: 'Tugas Alur: Eksekusi Penonaktifan Aplikasi & Server',
                        namaProyek: $pengajuan->nama_aplikasi ?? $pengajuan->kode_pengajuan,
                        instansi: $namaInstansi,
                        tahapan: 'Penonaktifan Server & Database',
                        catatan: $request->input('catatan_penilaian') ?: 'Permohonan penonaktifan telah disetujui APTIKA. Silakan lakukan decommissioning infrastruktur.',
                        urlTugas: route('infrastruktur.penonaktifan.index'),
                        projectId: null,
                    ));
                }
            } elseif ($request->input('status') === 'rejected') {
                $opdUsers = $pengajuan->instansi?->users ?? collect();
                $namaInstansi = $pengajuan->instansi?->nama_instansi ?? 'OPD Pemohon';
                foreach ($opdUsers as $opdUser) {
                    $opdUser->notify(new WorkflowTaskAssignedNotification(
                        judulTugas: 'Permohonan Ditolak / Perlu Perbaikan',
                        namaProyek: $pengajuan->nama_aplikasi ?? $pengajuan->kode_pengajuan,
                        instansi: $namaInstansi,
                        tahapan: 'Revisi Berkas Permohonan',
                        catatan: $request->input('catatan_penilaian'),
                        urlTugas: route('opd.pengajuan.show', $pengajuan),
                        projectId: null,
                    ));
                }
            }
        }

        if ($request->input('status') === 'approved') {
            return redirect()->route('aptika.project.create', ['pengajuan_id' => $pengajuan->id])
                ->with('success', "Permohonan {$pengajuan->kode_pengajuan} disetujui! Lanjutkan penentuan tim dan inisiasi proyek.");
        }

        return redirect()->route('aptika.pengajuan.show', $pengajuan)
            ->with('success', "Status permohonan {$pengajuan->kode_pengajuan} {$statusLabel}");
    }
}
