<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\HostingAplikasi;
use App\Models\Instansi;
use App\Models\InventarisAplikasi;
use App\Models\Pengajuan;
use App\Models\PengajuanWorkflowData;
use App\Models\PengujianKeamanan;
use App\Models\Project;
use App\Models\TestingAplikasi;
use App\Models\TimProject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_mengisi_434_data_riil_46_opd_dan_workflow_lengkap(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(46, Instansi::count());
        $this->assertSame(46, User::role('opd')->count());

        $this->assertSame(434, InventarisAplikasi::count());
        $this->assertSame(434, Aplikasi::count());
        $this->assertSame(302, Aplikasi::where('status', 'aktif')->count());
        $this->assertSame(132, Aplikasi::where('status', 'nonaktif')->count());

        $this->assertSame(434, Pengajuan::count());
        $this->assertSame(434, Project::count());
        $this->assertSame(302, Project::where('status', 'live')->count());
        $this->assertSame(132, Project::where('status', 'inactive')->count());

        // Tidak ada aplikasi dummy/sampah lama tersisa
        $this->assertNull(Aplikasi::where('nama_aplikasi', 'Sistem test test')->first());
        $this->assertNull(Aplikasi::where('nama_aplikasi', 'e-Puskesmas Riau')->first());
        $this->assertNull(Pengajuan::where('nama_aplikasi', 'aaaaa')->first());
        $this->assertNull(User::where('username', 'ahmad_lead')->first());
        $this->assertNull(User::where('username', 'dimz')->first());

        // Tim teknis seluruh proyek menunjuk akun Tidak Terdata
        $tidakTerdata = User::where('username', 'tidak_terdata')->firstOrFail();
        $this->assertSame('Tidak Terdata', $tidakTerdata->name);
        $this->assertSame(434, TimProject::where('user_id', $tidakTerdata->id)->count());

        // Pengujian, keamanan, dan infrastruktur dilayani admin masing-masing
        $adminAptika = User::where('username', 'admin_aptika')->firstOrFail();
        $adminPersandian = User::where('username', 'admin_persandian')->firstOrFail();
        $adminInfra = User::where('username', 'admin_infrastruktur')->firstOrFail();

        $this->assertSame(434, TestingAplikasi::where('penguji_id', $adminAptika->id)->count());
        $this->assertSame(434, PengujianKeamanan::where('user_id', $adminPersandian->id)->count());
        $this->assertSame(434, HostingAplikasi::where('user_id', $adminInfra->id)->count());

        // Seluruh 6 tahap workflow untuk 434 aplikasi berstatus completed (434 * 6 = 2604)
        $this->assertSame(2604, PengajuanWorkflowData::where('status', 'completed')->count());

        // Cek dashboard eksekutif menampilkan angka real & monitoring workflow menampilkan Ketua Tim Tidak Terdata
        $kadis = User::where('username', 'kadis_kominfo')->firstOrFail();
        $this->actingAs($kadis)
            ->get(route('eksekutif.dashboard'))
            ->assertOk()
            ->assertSee('434')
            ->assertSee('302 Aktif');

        $sampleProject = Project::firstOrFail();
        $this->actingAs($kadis)
            ->get(route('workflow.monitoring.show', $sampleProject))
            ->assertOk()
            ->assertSee('Ketua Tim:')
            ->assertSee('Tidak Terdata');
    }
}
