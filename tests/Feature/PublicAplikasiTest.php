<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\HostingAplikasi;
use App\Models\Instansi;
use App\Models\Pengajuan;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\InventarisAplikasiSeeder;
use Database\Seeders\MonitoringAplikasiSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAplikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tanpa_login_dapat_mengakses_halaman_katalog_aplikasi_publik(): void
    {
        $instansi = Instansi::create([
            'nama_instansi' => 'Badan Pendapatan Daerah Provinsi Riau',
        ]);

        Aplikasi::create([
            'instansi_id' => $instansi->id,
            'nama_aplikasi' => 'e-Samsat Riau',
            'deskripsi' => 'Layanan pembayaran pajak kendaraan bermotor terpadu.',
            'url_aplikasi' => 'esamsat.riau.go.id',
            'status' => 'aktif',
            'jenis_layanan' => 'publik',
            'platform' => 'web',
        ]);

        $response = $this->get(route('public.aplikasi.index'));

        $response->assertOk();
        $response->assertSee('Katalog Aplikasi Pemerintah Provinsi Riau');
        $response->assertSee('e-Samsat Riau');
        $response->assertSee('Layanan pembayaran pajak kendaraan bermotor terpadu.');
        $response->assertSee('https://esamsat.riau.go.id', false);
        $response->assertSee('esamsat.riau.go.id');
        $response->assertSee('Masuk Aplikasi');
    }

    public function test_halaman_login_dan_register_menampilkan_tautan_ke_katalog_publik(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('public.aplikasi.index'), false)
            ->assertSee('Lihat Direktori Aplikasi Publik');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('public.aplikasi.index'), false)
            ->assertSee('Lihat Direktori Aplikasi Publik');
    }

    public function test_pengguna_terautentikasi_tetap_dapat_mengakses_halaman_publik(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('opd');

        $response = $this->actingAs($user)->get(route('public.aplikasi.index'));

        $response->assertOk();
        $response->assertSee('Ke Dashboard');
        $response->assertDontSee('Masuk Aplikasi');
    }

    public function test_pencarian_dan_kombinasi_filter_instansi_jenis_layanan_platform_status(): void
    {
        $dinkes = Instansi::create(['nama_instansi' => 'Dinas Kesehatan Provinsi Riau']);
        $bapenda = Instansi::create(['nama_instansi' => 'Badan Pendapatan Daerah']);

        Aplikasi::create([
            'instansi_id' => $dinkes->id,
            'nama_aplikasi' => 'SI-Gawat Darurat 119',
            'deskripsi' => 'Sistem tanggap darurat medis dan ambulans.',
            'url_aplikasi' => 'https://sigawat.riau.go.id',
            'status' => 'aktif',
            'jenis_layanan' => 'publik',
            'platform' => 'mobile',
        ]);

        Aplikasi::create([
            'instansi_id' => $dinkes->id,
            'nama_aplikasi' => 'Internal Kepegawaian Dinkes',
            'deskripsi' => 'Aplikasi internal manajemen SDM kesehatan.',
            'url_aplikasi' => 'https://sdm-dinkes.riau.go.id',
            'status' => 'aktif',
            'jenis_layanan' => 'pemerintahan',
            'platform' => 'web',
        ]);

        Aplikasi::create([
            'instansi_id' => $bapenda->id,
            'nama_aplikasi' => 'SIMPAD Lama',
            'deskripsi' => 'Aplikasi desktop pajak lama.',
            'url_aplikasi' => 'http://simpad-old.riau.go.id',
            'status' => 'nonaktif',
            'jenis_layanan' => 'pemerintahan',
            'platform' => 'desktop',
        ]);

        // Filter jenis_layanan + platform + instansi + search harus konsisten tergabung (AND)
        $response = $this->get(route('public.aplikasi.index', [
            'search' => 'ambulans',
            'instansi_id' => $dinkes->id,
            'jenis_layanan' => 'publik',
            'platform' => 'mobile',
            'status' => 'aktif',
        ]));

        $response->assertOk();
        $response->assertSee('SI-Gawat Darurat 119');
        $response->assertDontSee('Internal Kepegawaian Dinkes');
        $response->assertDontSee('SIMPAD Lama');

        // Filter jenis_layanan pemerintahan tanpa search
        $govResponse = $this->get(route('public.aplikasi.index', [
            'jenis_layanan' => 'pemerintahan',
            'platform' => 'desktop',
        ]));

        $govResponse->assertOk();
        $govResponse->assertSee('SIMPAD Lama');
        $govResponse->assertDontSee('SI-Gawat Darurat 119');
        $govResponse->assertDontSee('Internal Kepegawaian Dinkes');
    }

    public function test_paginasi_berjalan_dan_mempertahankan_parameter_filter(): void
    {
        $instansi = Instansi::create(['nama_instansi' => 'Diskominfo Riau']);

        for ($i = 1; $i <= 15; $i++) {
            Aplikasi::create([
                'instansi_id' => $instansi->id,
                'nama_aplikasi' => 'Aplikasi Portal '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'deskripsi' => 'Deskripsi layanan digital publik ke-'.$i,
                'url_aplikasi' => "https://portal{$i}.riau.go.id",
                'status' => 'aktif',
                'jenis_layanan' => 'publik',
                'platform' => 'web',
            ]);
        }

        $pageOne = $this->get(route('public.aplikasi.index', [
            'jenis_layanan' => 'publik',
        ]));

        $pageOne->assertOk();
        $pageOne->assertSee('Aplikasi Portal 01');
        $pageOne->assertSee('Aplikasi Portal 12');
        $pageOne->assertDontSee('Aplikasi Portal 13');
        $pageOne->assertSee('jenis_layanan=publik', false);

        $pageTwo = $this->get(route('public.aplikasi.index', [
            'jenis_layanan' => 'publik',
            'page' => 2,
        ]));

        $pageTwo->assertOk();
        $pageTwo->assertSee('Aplikasi Portal 13');
        $pageTwo->assertSee('Aplikasi Portal 15');
        $pageTwo->assertDontSee('Aplikasi Portal 01');
    }

    public function test_halaman_publik_menolak_skema_url_berbahaya_dan_tidak_membocorkan_data_server(): void
    {
        $instansi = Instansi::create(['nama_instansi' => 'Dinas Pendidikan Riau']);

        $app = Aplikasi::create([
            'instansi_id' => $instansi->id,
            'nama_aplikasi' => 'Portal Sekolah Aman',
            'deskripsi' => 'Portal informasi sekolah negeri.',
            'url_aplikasi' => 'javascript:alert(1)',
            'status' => 'aktif',
            'jenis_layanan' => 'publik',
            'platform' => 'web',
        ]);

        $appHosting = Aplikasi::create([
            'instansi_id' => $instansi->id,
            'nama_aplikasi' => 'PPDB Riau',
            'deskripsi' => 'Pendaftaran siswa baru online.',
            'url_aplikasi' => null,
            'status' => 'aktif',
            'jenis_layanan' => 'publik',
            'platform' => 'web',
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'REG-PUB-001',
            'instansi_id' => $instansi->id,
            'aplikasi_id' => $appHosting->id,
            'jenis_pengajuan' => 'new_app',
            'nama_aplikasi' => $appHosting->nama_aplikasi,
            'deskripsi_kebutuhan' => 'Kebutuhan internal PPDB',
            'nama_pemohon' => 'Admin Disdik',
            'no_hp_pemohon' => '081299998888',
            'status' => 'approved',
        ]);

        $project = Project::create([
            'pengajuan_id' => $pengajuan->id,
            'aplikasi_id' => $appHosting->id,
            'nama_project' => 'Proyek PPDB',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'status' => 'live',
            'progres_total' => 100,
        ]);

        $user = User::factory()->create();
        HostingAplikasi::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'nama_domain' => 'ppdb.riau.go.id',
            'url_aplikasi' => 'https://ppdb.riau.go.id',
            'ip_server' => '10.99.88.77',
            'nama_server' => 'SRV-SECRET-01',
            'status_hosting' => 'aktif',
        ]);

        $response = $this->get(route('public.aplikasi.index'));

        $response->assertOk();
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertSee('Link domain belum dipublikasikan');
        $response->assertSee('https://ppdb.riau.go.id', false);
        // Pastikan metadata infrastruktur/pemohon internal tidak bocor ke halaman publik
        $response->assertDontSee('10.99.88.77');
        $response->assertDontSee('SRV-SECRET-01');
        $response->assertDontSee('081299998888');
    }

    public function test_sinkronisasi_inventaris_aplikasi_tersedia_di_filter_publik(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(MonitoringAplikasiSeeder::class);
        $this->seed(InventarisAplikasiSeeder::class);

        $response = $this->get(route('public.aplikasi.index', [
            'jenis_layanan' => 'pemerintahan',
            'search' => 'Assessment',
        ]));

        $response->assertOk();
        $response->assertSee('Assessment');
        $response->assertSee('assessment.riau.go.id');

        // Filter platform Web maupun Mobile harus menyertakan aplikasi Web & Mobile (mis. Sipelanduk)
        $this->get(route('public.aplikasi.index', [
            'platform' => 'mobile',
            'search' => 'Sipelanduk',
        ]))->assertOk()->assertSee('Sipelanduk');

        $this->get(route('public.aplikasi.index', [
            'platform' => 'web_mobile',
            'search' => 'Sipelanduk',
        ]))->assertOk()->assertSee('Sipelanduk')->assertSee('Web &amp; Mobile', false);
    }
}
