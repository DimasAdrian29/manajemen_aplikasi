<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\Instansi;
use App\Models\Layanan;
use App\Models\LayananWorkflow;
use App\Models\Pengajuan;
use App\Models\Project;
use App\Models\TimProject;
use App\Models\User;
use App\Models\Workflow;
use App\Notifications\WorkflowTaskAssignedNotification;
use App\Notifications\WorkflowTaskCompletedNotification;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkflowTaskNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminAptika;

    protected User $adminPersandian;

    protected User $adminInfrastruktur;

    protected User $ketuaTim;

    protected User $userOpd;

    protected Instansi $instansi;

    protected Layanan $layanan;

    protected LayananWorkflow $lwDev;

    protected LayananWorkflow $lwTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->instansi = Instansi::create([
            'nama_instansi' => 'Dinas Kesehatan Riau',
            'email' => 'dinkes@riau.go.id',
            'no_telepon' => '0761-998877',
            'alamat' => 'Pekanbaru',
        ]);

        $this->adminAptika = User::factory()->create([
            'username' => 'aptika_officer',
            'name' => 'Aptika Officer',
            'email' => 'aptika_officer@riau.go.id',
            'telegram_id' => '111222333',
        ]);
        $this->adminAptika->assignRole('admin_aptika');

        $this->adminPersandian = User::factory()->create([
            'username' => 'persandian_officer',
            'name' => 'Persandian Officer',
            'email' => 'persandian_officer@riau.go.id',
            'telegram_id' => '222333444',
        ]);
        $this->adminPersandian->assignRole('admin_persandian');

        $this->adminInfrastruktur = User::factory()->create([
            'username' => 'infra_officer',
            'name' => 'Infra Officer',
            'email' => 'infra_officer@riau.go.id',
            'telegram_id' => '333444555',
        ]);
        $this->adminInfrastruktur->assignRole('admin_infrastruktur');

        $this->ketuaTim = User::factory()->create([
            'username' => 'dev_lead',
            'name' => 'Dev Lead',
            'email' => 'dev_lead@riau.go.id',
            'telegram_id' => '444555666',
        ]);
        $this->ketuaTim->assignRole('ketua_tim');

        $this->userOpd = User::factory()->create([
            'username' => 'opd_staff',
            'name' => 'OPD Staff',
            'email' => 'opd@riau.go.id',
            'instansi_id' => $this->instansi->id,
            'telegram_id' => '555666777',
        ]);
        $this->userOpd->assignRole('opd');

        $this->layanan = Layanan::create([
            'nama' => 'Pembangunan Sistem Baru',
            'slug' => 'pembangunan-sistem-baru',
            'deskripsi' => 'Layanan pembangunan',
            'urutan' => 1,
            'is_active' => true,
        ]);

        $roleKetua = Role::where('name', 'ketua_tim')->first();
        $roleAptika = Role::where('name', 'admin_aptika')->first();

        $wf1 = Workflow::create([
            'nama' => 'Pengerjaan Tim Pengembang',
            'slug' => 'in_development',
            'target_project_status' => 'in_development',
            'role_id' => $roleKetua->id,
        ]);

        $wf2 = Workflow::create([
            'nama' => 'Uji Fungsional Aplikasi',
            'slug' => 'functional_testing',
            'target_project_status' => 'functional_testing',
            'role_id' => $roleAptika->id,
        ]);

        $this->lwDev = LayananWorkflow::create([
            'layanan_id' => $this->layanan->id,
            'workflow_id' => $wf1->id,
            'urutan' => 1,
            'is_active' => true,
        ]);

        $this->lwTest = LayananWorkflow::create([
            'layanan_id' => $this->layanan->id,
            'workflow_id' => $wf2->id,
            'urutan' => 2,
            'is_active' => true,
        ]);
    }

    public function test_advancing_workflow_notifies_completer_and_next_assigned_role(): void
    {
        Notification::fake();

        $aplikasi = Aplikasi::create([
            'nama_aplikasi' => 'SIM RSUD Madani',
            'instansi_id' => $this->instansi->id,
            'status' => 'pengembangan',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-WF-001',
            'instansi_id' => $this->instansi->id,
            'layanan_id' => $this->layanan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_aplikasi' => 'SIM RSUD Madani',
            'deskripsi_kebutuhan' => 'Kebutuhan modul rawat jalan dan rekam medis',
            'nama_pemohon' => 'dr. Rudi',
            'no_hp_pemohon' => '081122334455',
            'status' => 'approved',
        ]);

        $project = Project::create([
            'pengajuan_id' => $pengajuan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_project' => 'Pengembangan SIM RSUD Madani',
            'status' => 'in_development',
            'current_workflow_id' => $this->lwDev->id,
            'progres_total' => 20,
        ]);

        TimProject::create([
            'project_id' => $project->id,
            'user_id' => $this->ketuaTim->id,
            'peran' => 'ketua_tim',
        ]);

        // Ketua tim menyelesaikan tahapan lewat workflow task advance
        $response = $this->actingAs($this->ketuaTim)->post(route('workflow.task.advance', $project), [
            'catatan' => 'Modul registrasi pasien telah selesai diimplementasikan.',
        ]);

        $response->assertRedirect(route('workflow.task.index'));

        // 1. Notifikasi terima kasih & rekap sisa tugas terkirim ke Ketua Tim
        Notification::assertSentTo($this->ketuaTim, WorkflowTaskCompletedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->ketuaTim);

            return $notif->namaTahapanSelesai === 'Pengerjaan Tim Pengembang'
                && $notif->namaProyek === 'Pengembangan SIM RSUD Madani'
                && str_contains($msg, 'Terima Kasih! Tugas Berhasil Diselesaikan')
                && str_contains($msg, 'Pengerjaan Tim Pengembang');
        });

        // 2. Notifikasi penugasan baru terkirim ke penanggung jawab berikutnya (Admin APTIKA)
        Notification::assertSentTo($this->adminAptika, WorkflowTaskAssignedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->adminAptika);

            return $notif->namaProyek === 'Pengembangan SIM RSUD Madani'
                && $notif->tahapan === 'Uji Fungsional Aplikasi'
                && str_contains($msg, 'Tugas Alur Kerja Baru Ditugaskan')
                && str_contains($msg, 'Dinas Kesehatan Riau');
        });
    }

    public function test_sending_project_for_revision_notifies_completer_and_developers(): void
    {
        Notification::fake();

        $aplikasi = Aplikasi::create([
            'nama_aplikasi' => 'E-Disposisi',
            'instansi_id' => $this->instansi->id,
            'status' => 'pengembangan',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-WF-002',
            'instansi_id' => $this->instansi->id,
            'layanan_id' => $this->layanan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_aplikasi' => 'E-Disposisi',
            'deskripsi_kebutuhan' => 'Kebutuhan sistem disposisi persuratan',
            'nama_pemohon' => 'Sekretariat',
            'no_hp_pemohon' => '081122334466',
            'status' => 'approved',
        ]);

        $project = Project::create([
            'pengajuan_id' => $pengajuan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_project' => 'Pengembangan E-Disposisi',
            'status' => 'functional_testing',
            'current_workflow_id' => $this->lwTest->id,
            'progres_total' => 60,
        ]);

        TimProject::create([
            'project_id' => $project->id,
            'user_id' => $this->ketuaTim->id,
            'peran' => 'ketua_tim',
        ]);

        // Admin APTIKA mengembalikan proyek untuk perbaikan bug
        $response = $this->actingAs($this->adminAptika)->post(route('workflow.task.revision', $project), [
            'catatan_revisi' => 'Terdapat bug pada alur disposisi hierarkis bertingkat.',
        ]);

        $response->assertRedirect(route('workflow.task.index'));

        // 1. Notifikasi terima kasih & rekap terkirim ke Admin APTIKA
        Notification::assertSentTo($this->adminAptika, WorkflowTaskCompletedNotification::class, function ($notif) {
            return $notif->namaTahapanSelesai === 'Review / Pengembalian Revisi Proyek'
                && $notif->namaProyek === 'Pengembangan E-Disposisi';
        });

        // 2. Notifikasi tugas revisi terkirim ke Tim Pengembang
        Notification::assertSentTo($this->ketuaTim, WorkflowTaskAssignedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->ketuaTim);

            return $notif->namaProyek === 'Pengembangan E-Disposisi'
                && $notif->tahapan === 'Perbaikan & Tindak Lanjut Temuan'
                && str_contains($msg, 'Terdapat bug pada alur disposisi');
        });
    }

    public function test_aptika_project_initiation_notifies_completer_and_assigned_team(): void
    {
        Notification::fake();

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-INIT-003',
            'instansi_id' => $this->instansi->id,
            'layanan_id' => $this->layanan->id,
            'nama_aplikasi' => 'Portal Layanan Kesehatan',
            'deskripsi_kebutuhan' => 'Kebutuhan faskes terintegrasi',
            'nama_pemohon' => 'Kabid Yankes',
            'no_hp_pemohon' => '081199887766',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->adminAptika)->post(route('aptika.project.store'), [
            'pengajuan_id' => $pengajuan->id,
            'nama_project' => 'Proyek Portal Faskes',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
            'ketua_tim_id' => $this->ketuaTim->id,
        ]);

        $response->assertRedirect();

        // 1. Inisiasi tugas selesai untuk admin APTIKA
        Notification::assertSentTo($this->adminAptika, WorkflowTaskCompletedNotification::class, function ($notif) {
            return $notif->namaTahapanSelesai === 'Inisiasi Proyek & Penentuan Tim'
                && $notif->namaProyek === 'Proyek Portal Faskes';
        });

        // 2. Tim Pengembang ditugaskan ke proyek baru
        Notification::assertSentTo($this->ketuaTim, WorkflowTaskAssignedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->ketuaTim);

            return $notif->namaProyek === 'Proyek Portal Faskes'
                && str_contains($msg, 'Penugasan Proyek Pengembangan Baru')
                && str_contains($msg, 'Dinas Kesehatan Riau');
        });
    }

    public function test_opd_pengajuan_submission_notifies_opd_and_admin_aptika(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->userOpd)->post(route('opd.pengajuan.store'), [
            'layanan_id' => $this->layanan->id,
            'nama_aplikasi' => 'Aplikasi SIP-Dinkes',
            'deskripsi_kebutuhan' => 'Sistem informasi terintegrasi',
            'nama_pemohon' => 'Staf Perencanaan',
            'no_hp_pemohon' => '081234567899',
            'jenis_pengajuan' => 'new_app',
        ]);

        $response->assertRedirect();

        // 1. OPD penyelesai usulan menerima konfirmasi penyelesaian tugas pengajuan
        Notification::assertSentTo($this->userOpd, WorkflowTaskCompletedNotification::class, function ($notif) {
            return $notif->namaTahapanSelesai === 'Pengajuan Permohonan Layanan'
                && $notif->namaProyek === 'Aplikasi SIP-Dinkes';
        });

        // 2. Admin APTIKA menerima notifikasi tugas telaah usulan baru masuk
        Notification::assertSentTo($this->adminAptika, WorkflowTaskAssignedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->adminAptika);

            return $notif->namaProyek === 'Aplikasi SIP-Dinkes'
                && str_contains($msg, 'Telaah &amp; Verifikasi Dokumen Usulan')
                && str_contains($msg, 'Dinas Kesehatan Riau');
        });
    }

    public function test_aptika_pengajuan_review_deactivation_notifies_infrastructure(): void
    {
        Notification::fake();

        $aplikasi = Aplikasi::create([
            'nama_aplikasi' => 'Aplikasi Nonaktif Lama',
            'instansi_id' => $this->instansi->id,
            'status' => 'aktif',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-DEACT-004',
            'instansi_id' => $this->instansi->id,
            'layanan_id' => $this->layanan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_aplikasi' => 'Aplikasi Nonaktif Lama',
            'deskripsi_kebutuhan' => 'Sudah tidak terpakai',
            'nama_pemohon' => 'Admin OPD',
            'no_hp_pemohon' => '081234567811',
            'jenis_pengajuan' => 'app_deactivation',
            'status' => 'submitted',
        ]);

        // Admin APTIKA menyetujui penonaktifan
        $response = $this->actingAs($this->adminAptika)->patch(route('aptika.pengajuan.review', $pengajuan), [
            'status' => 'approved',
            'catatan_penilaian' => 'Disetujui untuk ditutup dan dibersihkan dari server.',
        ]);

        $response->assertRedirect();

        // 1. Admin APTIKA menerima konfirmasi telaah selesai
        Notification::assertSentTo($this->adminAptika, WorkflowTaskCompletedNotification::class, function ($notif) {
            return $notif->namaTahapanSelesai === 'Telaah & Verifikasi Berkas Permohonan'
                && $notif->namaProyek === 'Aplikasi Nonaktif Lama';
        });

        // 2. Admin Infrastruktur menerima penugasan penonaktifan server
        Notification::assertSentTo($this->adminInfrastruktur, WorkflowTaskAssignedNotification::class, function ($notif) {
            $msg = $notif->toTelegram($this->adminInfrastruktur);

            return $notif->namaProyek === 'Aplikasi Nonaktif Lama'
                && str_contains($msg, 'Eksekusi Penonaktifan Aplikasi &amp; Server');
        });
    }
}
