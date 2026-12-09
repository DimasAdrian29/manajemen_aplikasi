<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\HostingAplikasi;
use App\Models\Instansi;
use App\Models\Layanan;
use App\Models\LayananWorkflow;
use App\Models\Pengajuan;
use App\Models\PengajuanFieldData;
use App\Models\Project;
use App\Models\User;
use App\Models\Workflow;
use Database\Seeders\LayananWorkflowSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicWorkflowFieldsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminAptika;

    protected User $adminPersandian;

    protected User $adminInfrastruktur;

    protected Instansi $instansi;

    protected Layanan $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed(PermissionSeeder::class);
        $this->seed(LayananWorkflowSeeder::class);

        $this->instansi = Instansi::create([
            'nama_instansi' => 'Dinas Komunikasi Informatika dan Statistik Riau',
            'email' => 'diskominfotik@riau.go.id',
            'no_telepon' => '0761-123456',
            'alamat' => 'Pekanbaru',
        ]);

        $this->adminAptika = User::factory()->create([
            'username' => 'aptika_tester',
            'email' => 'aptika@riau.go.id',
        ]);
        $this->adminAptika->assignRole('admin_aptika');

        $this->adminPersandian = User::factory()->create([
            'username' => 'persandian_tester',
            'email' => 'csirt@riau.go.id',
        ]);
        $this->adminPersandian->assignRole('admin_persandian');

        $this->adminInfrastruktur = User::factory()->create([
            'username' => 'infra_tester',
            'email' => 'infra@riau.go.id',
        ]);
        $this->adminInfrastruktur->assignRole('admin_infrastruktur');

        $this->layanan = Layanan::where('slug', 'pembangunan-aplikasi-baru')->firstOrFail();
    }

    /**
     * Helper untuk membuat project dengan status dan workflow tertentu.
     */
    protected function createProjectWithStatus(string $workflowSlug, string $projectStatus): array
    {
        $aplikasi = Aplikasi::create([
            'nama_aplikasi' => 'SIM Pelayanan Terpadu',
            'instansi_id' => $this->instansi->id,
            'status' => 'pengembangan',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-WF-'.strtoupper($workflowSlug),
            'instansi_id' => $this->instansi->id,
            'layanan_id' => $this->layanan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_aplikasi' => 'SIM Pelayanan Terpadu',
            'deskripsi_kebutuhan' => 'Kebutuhan sistem informasi pelayanan publik digital',
            'nama_pemohon' => 'Pejabat OPD',
            'no_hp_pemohon' => '081234567890',
            'jenis_pengajuan' => 'new_app',
            'status' => 'approved',
        ]);

        $layananWorkflow = LayananWorkflow::where('layanan_id', $this->layanan->id)
            ->whereHas('workflow', fn ($q) => $q->where('slug', $workflowSlug))
            ->firstOrFail();

        $project = Project::create([
            'pengajuan_id' => $pengajuan->id,
            'aplikasi_id' => $aplikasi->id,
            'nama_project' => 'Pengembangan SIM Pelayanan Terpadu',
            'tanggal_mulai' => now()->subDays(10),
            'tanggal_selesai' => now()->addDays(20),
            'status' => $projectStatus,
            'current_workflow_id' => $layananWorkflow->id,
            'progres_total' => 60,
        ]);

        return [$project, $pengajuan, $layananWorkflow];
    }

    public function test_master_workflow_detail_shows_dedicated_menu_connection_banner(): void
    {
        $wfFunctional = Workflow::where('slug', 'functional_testing')->firstOrFail();
        $response = $this->actingAs($this->adminAptika)->get(route('aptika.workflow.show', $wfFunctional));
        $response->assertOk();
        $response->assertSee('Terkoneksi ke Menu Uji Fungsional Aplikasi (APTIKA)');
        $response->assertSee(route('aptika.testing.index'));

        $wfSecurity = Workflow::where('slug', 'security_testing')->firstOrFail();
        $response = $this->actingAs($this->adminAptika)->get(route('aptika.workflow.show', $wfSecurity));
        $response->assertOk();
        $response->assertSee('Terkoneksi ke Menu Uji Keamanan Siber CSIRT (Persandian)');
        $response->assertSee(route('persandian.pengujian.index'));

        $wfDeployment = Workflow::where('slug', 'deployment')->firstOrFail();
        $response = $this->actingAs($this->adminAptika)->get(route('aptika.workflow.show', $wfDeployment));
        $response->assertOk();
        $response->assertSee('Terkoneksi ke Menu Deployment & Go-Live (Infrastruktur TIK)');
        $response->assertSee(route('infrastruktur.deployment.index'));
    }

    public function test_functional_testing_renders_dynamic_fields_from_master_workflow(): void
    {
        [$project] = $this->createProjectWithStatus('functional_testing', 'functional_testing');

        $response = $this->actingAs($this->adminAptika)->get(route('aptika.testing.create', ['project_id' => $project->id]));

        $response->assertOk();
        $response->assertSee('Berita Acara Uji Fungsional (BAUF)');
        $response->assertSee('Verifikasi Kesesuaian Kebutuhan Modul & Alur Bisnis (KAK)');
        $response->assertSee('Verifikasi Hak Akses & Pembatasan Role Pengguna');
        $response->assertSee('Verifikasi Validasi Formulir & Penanganan Error Sistem');
    }

    public function test_functional_testing_validates_required_dynamic_fields_when_status_is_lulus(): void
    {
        [$project] = $this->createProjectWithStatus('functional_testing', 'functional_testing');

        // Post dengan status 'lulus' tanpa mengisi dynamic fields wajib
        $response = $this->actingAs($this->adminAptika)->post(route('aptika.testing.store'), [
            'project_id' => $project->id,
            'tanggal_testing' => now()->toDateString(),
            'status_validasi' => 'lulus',
            'catatan_validasi' => 'Semua fitur berjalan dengan baik.',
        ]);

        $response->assertSessionHasErrors();

        // Cari ID field wajib BAUF dan checklist
        $wfFunctional = Workflow::where('slug', 'functional_testing')->with('fields')->firstOrFail();
        $fileField = $wfFunctional->fields->firstWhere('tipe', 'file_upload');
        $checkField = $wfFunctional->fields->firstWhere('tipe', 'checklist');

        // Pastikan pesan error spesifik muncul untuk field wajib
        $errors = session('errors')->toArray();
        $this->assertArrayHasKey("workflow_files.{$fileField->id}", $errors);
        $this->assertArrayHasKey("workflow_fields.{$checkField->id}", $errors);
    }

    public function test_functional_testing_persists_dynamic_fields_and_advances_pipeline(): void
    {
        [$project, $pengajuan] = $this->createProjectWithStatus('functional_testing', 'functional_testing');

        $wfFunctional = Workflow::where('slug', 'functional_testing')->with('fields')->firstOrFail();
        $fileField = $wfFunctional->fields->firstWhere('tipe', 'file_upload');
        $checkFields = $wfFunctional->fields->where('tipe', 'checklist');
        $textField = $wfFunctional->fields->firstWhere('tipe', 'text');

        $fieldsPayload = [];
        foreach ($checkFields as $cf) {
            $fieldsPayload[$cf->id] = '1';
        }
        if ($textField) {
            $fieldsPayload[$textField->id] = 'Catatan blackbox testing modul login dan transaksi.';
        }

        $filesPayload = [
            $fileField->id => UploadedFile::fake()->create('bauf_signed.pdf', 250, 'application/pdf'),
        ];

        $response = $this->actingAs($this->adminAptika)->post(route('aptika.testing.store'), [
            'project_id' => $project->id,
            'tanggal_testing' => now()->toDateString(),
            'status_validasi' => 'lulus',
            'catatan_validasi' => 'Uji fungsional seluruh modul dinyatakan LULUS.',
            'workflow_fields' => $fieldsPayload,
            'workflow_files' => $filesPayload,
        ]);

        $response->assertRedirect();
        $project->refresh();

        // Proyek seharusnya otomatis beralih ke tahap berikutnya: security_testing
        $this->assertEquals('security_testing', $project->status);

        // Pastikan field dinamis tersimpan di database
        $savedFile = PengajuanFieldData::where('workflow_field_id', $fileField->id)->first();
        $this->assertNotNull($savedFile);
        $this->assertNotNull($savedFile->file_path);
        Storage::disk('public')->assertExists($savedFile->file_path);

        $savedCheck = PengajuanFieldData::where('workflow_field_id', $checkFields->first()->id)->first();
        $this->assertNotNull($savedCheck);
        $this->assertEquals('1', $savedCheck->value);
    }

    public function test_security_testing_renders_dynamic_fields_and_validates_required_fields(): void
    {
        [$project] = $this->createProjectWithStatus('security_testing', 'security_testing');

        // Form create
        $response = $this->actingAs($this->adminPersandian)->get(route('persandian.pengujian.create', $project));
        $response->assertOk();
        $response->assertSee('Laporan Hasil Audit Penetrasi & Kerentanan (VAPT Report)');
        $response->assertSee('Verifikasi Mitigasi OWASP Top 10 (SQLi, XSS, CSRF, IDOR)');

        // Post gagal validasi field dinamis saat lulus
        $postFail = $this->actingAs($this->adminPersandian)->post(route('persandian.pengujian.store', $project), [
            'kategori_pengujian' => 'penetration_testing',
            'hasil' => 'lulus',
            'tingkat_risiko' => 'aman',
            'tanggal_uji' => now()->toDateString(),
            'nomor_surat' => 'SKLO/2026/001',
        ]);

        $postFail->assertSessionHasErrors();
        $wfSecurity = Workflow::where('slug', 'security_testing')->with('fields')->firstOrFail();
        $fileField = $wfSecurity->fields->firstWhere('tipe', 'file_upload');
        $errors = session('errors')->toArray();
        $this->assertArrayHasKey("workflow_files.{$fileField->id}", $errors);
    }

    public function test_security_testing_persists_dynamic_fields_and_advances_pipeline(): void
    {
        [$project] = $this->createProjectWithStatus('security_testing', 'security_testing');

        $wfSecurity = Workflow::where('slug', 'security_testing')->with('fields')->firstOrFail();
        $fileField = $wfSecurity->fields->firstWhere('label', 'Laporan Hasil Audit Penetrasi & Kerentanan (VAPT Report)');
        $checkFields = $wfSecurity->fields->where('tipe', 'checklist');
        $textField = $wfSecurity->fields->firstWhere('tipe', 'text');

        $fieldsPayload = [];
        foreach ($checkFields as $cf) {
            $fieldsPayload[$cf->id] = '1';
        }
        if ($textField) {
            $fieldsPayload[$textField->id] = 'Tidak ditemukan kerentanan level High atau Critical.';
        }

        $filesPayload = [
            $fileField->id => UploadedFile::fake()->create('laporan_vapt.pdf', 300, 'application/pdf'),
        ];

        $response = $this->actingAs($this->adminPersandian)->post(route('persandian.pengujian.store', $project), [
            'kategori_pengujian' => 'penetration_testing',
            'hasil' => 'lulus',
            'tingkat_risiko' => 'aman',
            'tanggal_uji' => now()->toDateString(),
            'nomor_surat' => 'SKLO/2026/001',
            'catatan_kerentanan' => 'Aman dari injeksi SQL dan XSS.',
            'rekomendasi' => 'Pertahankan pembaruan dependensi berkala.',
            'workflow_fields' => $fieldsPayload,
            'workflow_files' => $filesPayload,
        ]);

        $response->assertRedirect();
        $project->refresh();

        // Proyek seharusnya otomatis beralih ke tahap: deployment
        $this->assertEquals('deployment', $project->status);

        // Verifikasi file VAPT tersimpan
        $savedVapt = PengajuanFieldData::where('workflow_field_id', $fileField->id)->first();
        $this->assertNotNull($savedVapt);
        Storage::disk('public')->assertExists($savedVapt->file_path);

        // Verifikasi show pengujian keamanan menampilkan parameter dinamis readonly
        $pengujian = $project->pengujianKeamanan()->latest()->firstOrFail();
        $showResponse = $this->actingAs($this->adminPersandian)->get(route('persandian.pengujian.show', $pengujian));
        $showResponse->assertOk();
        $showResponse->assertSee('Laporan Hasil Audit Penetrasi & Kerentanan (VAPT Report)');
    }

    public function test_deployment_renders_dynamic_fields_and_validates_required_fields(): void
    {
        [$project] = $this->createProjectWithStatus('deployment', 'deployment');

        // Form create
        $response = $this->actingAs($this->adminInfrastruktur)->get(route('infrastruktur.deployment.create', $project));
        $response->assertOk();
        $response->assertSee('Berita Acara Alokasi Sumber Daya Server & Hosting');
        $response->assertSee('Verifikasi Konfigurasi DNS & Sub-Domain Resmi riau.go.id');

        // Post gagal validasi field dinamis
        $postFail = $this->actingAs($this->adminInfrastruktur)->post(route('infrastruktur.deployment.store', $project), [
            'nama_domain' => 'layanan.riau.go.id',
            'url_aplikasi' => 'https://layanan.riau.go.id',
            'ip_server' => '103.10.10.1',
            'nama_server' => 'VM-PROD-01',
            'jenis_hosting' => 'vps',
            'status_hosting' => 'aktif',
            'ssl_aktif' => true,
        ]);

        $postFail->assertSessionHasErrors();
        $wfDeployment = Workflow::where('slug', 'deployment')->with('fields')->firstOrFail();
        $fileField = $wfDeployment->fields->firstWhere('tipe', 'file_upload');
        $errors = session('errors')->toArray();
        $this->assertArrayHasKey("workflow_files.{$fileField->id}", $errors);
    }

    public function test_deployment_persists_dynamic_fields_creates_hosting_and_sets_live(): void
    {
        [$project] = $this->createProjectWithStatus('deployment', 'deployment');

        $wfDeployment = Workflow::where('slug', 'deployment')->with('fields')->firstOrFail();
        $fileField = $wfDeployment->fields->firstWhere('tipe', 'file_upload');
        $checkFields = $wfDeployment->fields->where('tipe', 'checklist');
        $textField = $wfDeployment->fields->firstWhere('tipe', 'text');

        $fieldsPayload = [];
        foreach ($checkFields as $cf) {
            $fieldsPayload[$cf->id] = '1';
        }
        if ($textField) {
            $fieldsPayload[$textField->id] = 'Server Ubuntu 24.04 LTS Nginx reverse proxy aktif.';
        }

        $filesPayload = [
            $fileField->id => UploadedFile::fake()->create('surat_alokasi_server.pdf', 200, 'application/pdf'),
        ];

        $response = $this->actingAs($this->adminInfrastruktur)->post(route('infrastruktur.deployment.store', $project), [
            'nama_domain' => 'layanan.riau.go.id',
            'url_aplikasi' => 'https://layanan.riau.go.id',
            'ip_server' => '103.10.10.1',
            'nama_server' => 'VM-PROD-01',
            'jenis_hosting' => 'vps',
            'status_hosting' => 'aktif',
            'ssl_aktif' => true,
            'ssl_kadaluarsa' => now()->addYear()->toDateString(),
            'tanggal_live' => now()->toDateString(),
            'workflow_fields' => $fieldsPayload,
            'workflow_files' => $filesPayload,
        ]);

        $response->assertRedirect();
        $project->refresh();

        // Status proyek menjadi live
        $this->assertEquals('live', $project->status);

        // Hosting record terbuat
        $hosting = HostingAplikasi::where('project_id', $project->id)->firstOrFail();
        $this->assertEquals('layanan.riau.go.id', $hosting->nama_domain);

        // Field dinamis tersimpan
        $savedFile = PengajuanFieldData::where('workflow_field_id', $fileField->id)->first();
        $this->assertNotNull($savedFile);
        Storage::disk('public')->assertExists($savedFile->file_path);

        // Detail hosting menampilkan readonly field dinamis
        $showHosting = $this->actingAs($this->adminInfrastruktur)->get(route('infrastruktur.hosting.show', $hosting));
        $showHosting->assertOk();
        $showHosting->assertSee('Berita Acara Alokasi Sumber Daya Server & Hosting');
        $showHosting->assertSee('Verifikasi Konfigurasi DNS & Sub-Domain Resmi riau.go.id');

        // Detail project di APTIKA menampilkan parameter dinamis dari alur uji fungsional / keamanan
        $showProject = $this->actingAs($this->adminAptika)->get(route('aptika.project.show', $project));
        $showProject->assertOk();
    }
}
