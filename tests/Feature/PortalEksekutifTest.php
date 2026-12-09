<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\Instansi;
use App\Models\Pengajuan;
use App\Models\Penundaan;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\InventarisAplikasiSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PersonilTeknisSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalEksekutifTest extends TestCase
{
    use RefreshDatabase;

    protected User $kadis;

    protected User $kabid;

    protected User $adminAptika;

    protected User $opdUser;

    protected Instansi $instansi;

    protected Project $project;

    protected Penundaan $penundaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->instansi = Instansi::create([
            'nama_instansi' => 'Dinas Komunikasi, Informatika dan Statistik',
            'singkatan' => 'Diskominfotik',
            'alamat' => 'Pekanbaru',
        ]);

        // Kepala Dinas
        $this->kadis = User::factory()->create([
            'name' => 'Kepala Dinas Kominfo',
            'username' => 'kadis_test',
            'email' => 'kadis@test.com',
            'jabatan' => 'Kepala Dinas Kominfo Riau',
        ]);
        $this->kadis->assignRole('kepala_dinas');

        // Kepala Bidang
        $this->kabid = User::factory()->create([
            'name' => 'Kepala Bidang APTIKA',
            'username' => 'kabid_test',
            'email' => 'kabid@test.com',
            'jabatan' => 'Kepala Bidang Aptika',
        ]);
        $this->kabid->assignRole('kepala_bidang');

        // Admin APTIKA (Verifikator Teknis Proyek)
        $this->adminAptika = User::factory()->create([
            'name' => 'Admin APTIKA Test',
            'username' => 'aptika_tester',
            'email' => 'aptika_tester@test.com',
        ]);
        $this->adminAptika->assignRole('admin_aptika');

        // OPD User (Bukan Eksekutif)
        $this->opdUser = User::factory()->create([
            'name' => 'Staf OPD Biasa',
            'username' => 'opd_biasa',
            'email' => 'opd@test.com',
        ]);
        $this->opdUser->assignRole('opd');

        // Lead Developer
        $lead = User::factory()->create([
            'name' => 'Lead Dev',
            'username' => 'lead_dev',
            'email' => 'lead@test.com',
        ]);
        $lead->assignRole('ketua_tim');

        // Aplikasi & Pengajuan
        $aplikasi = Aplikasi::create([
            'instansi_id' => $this->instansi->id,
            'nama_aplikasi' => 'Portal Layanan Publik Riau',
            'deskripsi' => 'Aplikasi portal pengujian eksekutif',
            'status' => 'aktif',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-EKS-01',
            'aplikasi_id' => $aplikasi->id,
            'instansi_id' => $this->instansi->id,
            'jenis_pengajuan' => 'new_app',
            'nama_aplikasi' => 'Portal Layanan Publik Riau',
            'deskripsi_kebutuhan' => 'Kebutuhan pengujian portal eksekutif',
            'nama_pemohon' => 'Pemohon Eksekutif',
            'no_hp_pemohon' => '081234567890',
            'status' => 'approved',
        ]);

        $this->project = Project::create([
            'aplikasi_id' => $aplikasi->id,
            'pengajuan_id' => $pengajuan->id,
            'nama_project' => 'Pengembangan Portal Terpadu Riau',
            'tanggal_mulai' => now()->subDays(20)->toDateString(),
            'tanggal_selesai' => now()->addDays(40)->toDateString(),
            'status' => 'in_development',
            'progres_total' => 45,
        ]);

        // Permohonan Penundaan
        $this->penundaan = Penundaan::create([
            'project_id' => $this->project->id,
            'diajukan_oleh' => $lead->id,
            'alasan' => 'Menunggu penyediaan domain dan SSL dari Tim Infrastruktur',
            'status' => 'diajukan',
        ]);
    }

    public function test_kepala_dinas_dapat_mengakses_dashboard_dan_melihat_metrik_makro(): void
    {
        $response = $this->actingAs($this->kadis)->get(route('eksekutif.dashboard'));

        $response->assertOk();
        $response->assertSee('Portal Pimpinan Eksekutif');
        $response->assertSee('Selamat Datang, Kepala Dinas Kominfo');
        $response->assertSee('Level Pimpinan Tertinggi Daerah');
        $response->assertSee('Sebaran Layanan SPBE');
        $response->assertSee('Jenis Layanan Pendaftaran');
        $response->assertDontSee('Monitoring Proyek Pembangunan Terkini');
    }

    public function test_kepala_bidang_dapat_mengakses_dashboard_dan_melihat_grafik_layanan_tanpa_kendala(): void
    {
        $response = $this->actingAs($this->kabid)->get(route('eksekutif.dashboard'));

        $response->assertOk();
        $response->assertSee('Selamat Datang, Kepala Bidang APTIKA');
        $response->assertSee('Level Pimpinan Bidang Teknis');
        $response->assertSee('Sebaran Layanan SPBE');
        $response->assertSee('Jenis Layanan Pendaftaran');

        // Pastikan tabel monitoring proyek pembangunan terkini, kendala, dan alert disposisi tidak muncul bagi pimpinan
        $response->assertDontSee('Monitoring Proyek Pembangunan Terkini');
        $response->assertDontSee('Kendala Proyek Terkini');
        $response->assertDontSee('Tinjau Disposisi');
        $response->assertDontSee('Perhatian: Terdapat');
    }

    public function test_role_selain_eksekutif_ditolak_403_dari_portal_eksekutif(): void
    {
        $response = $this->actingAs($this->opdUser)->get(route('eksekutif.dashboard'));
        $response->assertForbidden();

        $responseProject = $this->actingAs($this->opdUser)->get(route('eksekutif.project.index'));
        $responseProject->assertForbidden();
    }

    public function test_eksekutif_dapat_melihat_portofolio_proyek_dan_detail_lembar_kerja(): void
    {
        $responseIndex = $this->actingAs($this->kabid)->get(route('eksekutif.project.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('Pengembangan Portal Terpadu Riau');

        $responseShow = $this->actingAs($this->kabid)->get(route('eksekutif.project.show', $this->project));
        $responseShow->assertOk();
        $responseShow->assertSee('Detail Lembar Kerja Eksekutif Proyek');
        $responseShow->assertSee('Pengembangan Portal Terpadu Riau');
        $responseShow->assertSee('45%');
    }

    public function test_eksekutif_ditolak_403_dari_menu_dan_halaman_kendala_penundaan(): void
    {
        // Kepala Bidang dan Kepala Dinas ditolak dari halaman kendala
        $responseKabid = $this->actingAs($this->kabid)->get(route('eksekutif.penundaan.index'));
        $responseKabid->assertForbidden();

        $responseKadis = $this->actingAs($this->kadis)->get(route('eksekutif.penundaan.index'));
        $responseKadis->assertForbidden();

        // Menu Kendala Proyek juga tidak muncul di layout pimpinan
        $responseDashboard = $this->actingAs($this->kabid)->get(route('eksekutif.dashboard'));
        $responseDashboard->assertDontSee('Kendala Proyek');

        // Admin APTIKA tetap dapat mengakses halaman kendala penundaan
        $responseAptika = $this->actingAs($this->adminAptika)->get(route('eksekutif.penundaan.index'));
        $responseAptika->assertOk();
        $responseAptika->assertSeeText('Daftar Kendala & Penundaan Proyek');
    }

    public function test_eksekutif_ditolak_403_jika_mencoba_menyetujui_atau_menolak_penundaan_proyek(): void
    {
        // Kepala Bidang tidak memiliki wewenang aksi
        $responseKabidApprove = $this->actingAs($this->kabid)
            ->post(route('aptika.penundaan.approve', $this->penundaan), [
                'tanggal_selesai_baru' => now()->addDays(30)->toDateString(),
            ]);
        $responseKabidApprove->assertForbidden();

        $responseKabidReject = $this->actingAs($this->kabid)
            ->post(route('aptika.penundaan.reject', $this->penundaan));
        $responseKabidReject->assertForbidden();

        // Kepala Dinas juga tidak memiliki wewenang aksi
        $responseKadisApprove = $this->actingAs($this->kadis)
            ->post(route('aptika.penundaan.approve', $this->penundaan));
        $responseKadisApprove->assertForbidden();
    }

    public function test_admin_aptika_dapat_menyetujui_permohonan_penundaan_proyek(): void
    {
        $targetBaru = now()->addDays(90)->toDateString();

        $responseApprove = $this->actingAs($this->adminAptika)
            ->post(route('aptika.penundaan.approve', $this->penundaan), [
                'tanggal_selesai_baru' => $targetBaru,
            ]);

        $responseApprove->assertRedirect();
        $responseApprove->assertSessionHas('success');

        $this->assertDatabaseHas('penundaan', [
            'id' => $this->penundaan->id,
            'status' => 'disetujui',
        ]);

        $this->assertDatabaseHas('project', [
            'id' => $this->project->id,
            'status' => 'delayed',
            'tanggal_selesai' => $targetBaru,
        ]);
    }

    public function test_admin_aptika_dapat_menolak_permohonan_penundaan_dan_mengembalikan_proyek_ke_in_development(): void
    {
        $responseReject = $this->actingAs($this->adminAptika)
            ->post(route('aptika.penundaan.reject', $this->penundaan));

        $responseReject->assertRedirect();
        $responseReject->assertSessionHas('success');

        $this->assertDatabaseHas('penundaan', [
            'id' => $this->penundaan->id,
            'status' => 'ditolak',
        ]);

        // Status proyek harus kembali ke in_development
        $this->assertDatabaseHas('project', [
            'id' => $this->project->id,
            'status' => 'in_development',
        ]);
    }

    public function test_eksekutif_dapat_melihat_katalog_aplikasi_dan_laporan_eksekutif(): void
    {
        // Akses route lama aplikasi.index mengarahkan ke project.index langsung (format grid)
        $responseRedirect = $this->actingAs($this->kadis)->get(route('eksekutif.aplikasi.index'));
        $responseRedirect->assertRedirect(route('eksekutif.project.index'));

        // Tampilan katalog grid portofolio aplikasi (murni grid, tanpa switcher atau tabel)
        $responseGrid = $this->actingAs($this->kadis)->get(route('eksekutif.project.index'));
        $responseGrid->assertOk();
        $responseGrid->assertSee('Pengembangan Portal Terpadu Riau');
        $responseGrid->assertSee('Capaian Progres');
        $responseGrid->assertDontSee('Tabel Portofolio');

        $responseLaporan = $this->actingAs($this->kadis)->get(route('eksekutif.laporan.index'));
        $responseLaporan->assertOk();
        $responseLaporan->assertSee('Laporan Ringkasan Eksekutif');
        $responseLaporan->assertSee('Dinas Komunikasi, Informatika dan Statistik');
        $responseLaporan->assertSee('Pengembangan Portal Terpadu Riau');
    }

    public function test_seluruh_aplikasi_dan_proyek_tersinkronisasi_dengan_pagination_di_portofolio(): void
    {
        $this->seed(InventarisAplikasiSeeder::class);

        // Seluruh aplikasi harus memiliki entitas proyek
        $this->assertEquals(Aplikasi::count(), Project::count());
        $this->assertGreaterThanOrEqual(76, Project::count());

        // Buka halaman portofolio aplikasi (grid default)
        $response = $this->actingAs($this->kadis)->get(route('eksekutif.project.index'));
        $response->assertOk();
        $response->assertSee('Menampilkan');
        $response->assertSee('total portofolio aplikasi daerah');
        $response->assertSee('Halaman 1 dari');

        // Buka halaman ke-2 dengan pagination
        $responsePage2 = $this->actingAs($this->kadis)->get(route('eksekutif.project.index', ['page' => 2]));
        $responsePage2->assertOk();
        $responsePage2->assertSee('Halaman 2 dari');
    }

    public function test_eksekutif_dapat_mengekspor_daftar_aplikasi_ke_format_xls_excel(): void
    {
        $this->seed(InventarisAplikasiSeeder::class);

        $response = $this->actingAs($this->kadis)->get(route('eksekutif.project.export'));

        $response->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type') ?? '');
        $this->assertStringContainsString('Daftar_Aplikasi_Pemprov_Riau_', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringContainsString('.xls', $response->headers->get('Content-Disposition') ?? '');

        // Tangkap isi konten streaming
        $content = $response->streamedContent();
        $this->assertStringContainsString('DAFTAR INVENTARISASI &amp; PORTOFOLIO SISTEM INFORMASI DAERAH', $content);
        $this->assertStringContainsString('Pengembang', $content);
        $this->assertStringContainsString('Programmer / Analis / PJ', $content);
        $this->assertStringContainsString('Tim Pengujian Keamanan', $content);
        $this->assertStringContainsString('Assessment', $content);
        $this->assertStringContainsString('#0D47A1', $content);
    }

    public function test_halaman_laporan_eksekutif_memiliki_fitur_ubah_nama_dan_nip_kadis(): void
    {
        $response = $this->actingAs($this->kadis)->get(route('eksekutif.laporan.index'));

        $response->assertOk();
        $response->assertSee('id="inputNamaPejabat"', false);
        $response->assertSee('id="inputNipPejabat"', false);
        $response->assertSee('id="displayNamaPejabat"', false);
        $response->assertSee('id="displayNipPejabat"', false);
        $response->assertSee('Ekspor Excel (.xls)');
    }

    public function test_non_eksekutif_tidak_dapat_mengekspor_portofolio_aplikasi(): void
    {
        $response = $this->actingAs($this->opdUser)->get(route('eksekutif.project.export'));

        $response->assertForbidden();
    }

    public function test_personil_teknis_riil_berhasil_diseed_dan_memiliki_role_yang_sesuai(): void
    {
        $this->seed(PersonilTeknisSeeder::class);

        $harisman = User::where('username', 'harisman')->first();
        $this->assertNotNull($harisman);
        $this->assertTrue($harisman->hasRole('admin_aptika'));

        $tiaraMulia = User::where('username', 'tiara_mulia')->first();
        $this->assertNotNull($tiaraMulia);
        $this->assertTrue($tiaraMulia->hasRole('admin_persandian'));

        $triJulian = User::where('username', 'tri_julian')->first();
        $this->assertNotNull($triJulian);
        $this->assertTrue($triJulian->hasRole('admin_infrastruktur'));

        $miskal = User::where('username', 'miskal_dev')->first();
        $this->assertNotNull($miskal);
        $this->assertTrue($miskal->hasRole('ketua_tim'));
        $this->assertTrue($miskal->hasRole('anggota_tim'));

        $hendra = User::where('username', 'hendra_lase')->first();
        $this->assertNotNull($hendra);
        $this->assertTrue($hendra->hasRole('anggota_tim'));

        $tidakTerdata = User::where('username', 'tidak_terdata')->first();
        $this->assertNotNull($tidakTerdata);
        $this->assertSame('Tidak Terdata', $tidakTerdata->name);
        $this->assertTrue($tidakTerdata->hasRole('ketua_tim'));
        $this->assertTrue($tidakTerdata->hasRole('anggota_tim'));
    }
}
