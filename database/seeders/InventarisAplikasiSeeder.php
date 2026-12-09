<?php

namespace Database\Seeders;

use App\Models\Aplikasi;
use App\Models\HostingAplikasi;
use App\Models\Instansi;
use App\Models\InventarisAplikasi;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PengujianKeamanan;
use App\Models\Project;
use App\Models\TestingAplikasi;
use App\Models\TimProject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Data riil Katalog & Inventaris Aplikasi Pemerintah Provinsi Riau
 * (434 aplikasi dari data resmi Excel/CSV Diskominfotik Provinsi Riau).
 */
class InventarisAplikasiSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $instansiCache = [];

    public function run(): void
    {
        $rows = $this->loadData();
        $validNomor = array_column($rows, 'nomor_registrasi');

        DB::transaction(function () use ($rows, $validNomor): void {
            // Hapus catatan inventaris lama yang tidak ada di dataset riil saat ini
            InventarisAplikasi::whereNull('nomor_registrasi')
                ->orWhereNotIn('nomor_registrasi', $validNomor)
                ->delete();

            $adminAptika = User::where('username', 'admin_aptika')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_aptika'))->first();
            $adminPersandian = User::where('username', 'admin_persandian')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_persandian'))->first();
            $adminInfrastruktur = User::where('username', 'admin_infrastruktur')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_infrastruktur'))->first();

            // Preload instansi & data eksisting untuk menghindari N+1 query
            $this->instansiCache = [];
            foreach (Instansi::orderBy('id')->get(['id', 'nama_instansi']) as $inst) {
                $this->instansiCache[$inst->nama_instansi] ??= $inst->id;
            }
            $existingInv = InventarisAplikasi::pluck('id', 'nomor_registrasi')->all();
            $existingApp = Aplikasi::all()->keyBy(fn (Aplikasi $a) => $a->instansi_id.'|'.$a->nama_aplikasi);

            $now = now();
            $penggantiMap = [];
            $invToInsert = [];
            $appToInsert = [];

            foreach ($rows as $row) {
                $pengganti = $row['pengganti'] ?? null;
                unset($row['pengganti']);

                $instansiId = $this->instansiId($row['opd']);
                unset($row['opd']);

                $row['instansi_id'] = $instansiId;
                $row['programmer'] = 'Tidak Terdata';
                $row['tim_pengujian_aplikasi'] = $adminAptika?->name ?? 'Admin APTIKA';
                $row['tim_pengujian_keamanan'] = $adminPersandian?->name ?? 'Admin Persandian';
                $row['tim_pengujian_infrastruktur'] = $adminInfrastruktur?->name ?? 'Admin Infrastruktur';
                $row['status_pengembangan'] = 'sudah_selesai';

                if ($pengganti) {
                    $penggantiMap[$row['nomor_registrasi']] = $pengganti;
                }

                if (! isset($existingInv[$row['nomor_registrasi']])) {
                    $invToInsert[] = array_merge($row, [
                        'ada_self_assessment' => false,
                        'ada_surat_keputusan' => false,
                        'ada_manual_book' => false,
                        'ada_bast' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $inventaris = InventarisAplikasi::find($existingInv[$row['nomor_registrasi']]);
                    $inventaris?->update($row);
                }

                $appKey = $instansiId.'|'.$row['nama_aplikasi'];
                $appPayload = [
                    'instansi_id' => $instansiId,
                    'pengembang' => $row['pengembang'] ?? null,
                    'nama_aplikasi' => $row['nama_aplikasi'],
                    'deskripsi' => $row['deskripsi'] ?: $row['fungsi_menu'] ?: 'Aplikasi layanan Pemerintah Provinsi Riau',
                    'url_aplikasi' => $row['url'] ?? null,
                    'status' => in_array($row['status'], ['tidak_aktif', 'diganti'], true) ? 'nonaktif' : 'aktif',
                    'jenis_layanan' => $row['jenis_layanan'] ?? null,
                    'platform' => $row['platform'] ?? null,
                ];

                if (! $existingApp->has($appKey)) {
                    $appToInsert[] = array_merge($appPayload, [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $existingApp->get($appKey)->update($appPayload);
                }
            }

            foreach (array_chunk($invToInsert, 200) as $chunk) {
                InventarisAplikasi::insert($chunk);
            }

            foreach (array_chunk($appToInsert, 200) as $chunk) {
                Aplikasi::insert($chunk);
            }

            if (! empty($penggantiMap)) {
                $idByNomor = InventarisAplikasi::pluck('id', 'nomor_registrasi')->all();
                $grouped = [];

                foreach ($penggantiMap as $nomorLama => $nomorPengganti) {
                    $penggantiId = $idByNomor[$nomorPengganti] ?? null;
                    $lamaId = $idByNomor[$nomorLama] ?? null;
                    if ($penggantiId && $lamaId) {
                        $grouped[$penggantiId][] = $lamaId;
                    }
                }

                foreach ($grouped as $penggantiId => $lamaIds) {
                    InventarisAplikasi::whereIn('id', $lamaIds)->update([
                        'aplikasi_pengganti_id' => $penggantiId,
                    ]);
                }
            }

            // Selaraskan seluruh aplikasi agar mengikuti siklus penuh workflow layanan pembangunan aplikasi
            $this->syncAllAplikasiToProjects($adminAptika, $adminPersandian, $adminInfrastruktur);
        });
    }

    /**
     * Selaraskan seluruh aplikasi agar mengikuti workflow layanan pembangunan aplikasi:
     * Pengajuan OPD -> Telaah & Uji Fungsional (Admin APTIKA) -> Tim Teknis (Tidak Terdata)
     * -> Uji Keamanan (Admin Persandian) -> Hosting/Deployment (Admin Infrastruktur).
     */
    private function syncAllAplikasiToProjects(
        ?User $adminAptika = null,
        ?User $adminPersandian = null,
        ?User $adminInfrastruktur = null
    ): void {
        $appsWithoutProject = Aplikasi::with(['instansi', 'project'])
            ->whereDoesntHave('project')
            ->get();

        if ($appsWithoutProject->isEmpty()) {
            return;
        }

        $tidakTerdataUser = $this->resolveTidakTerdataUser();
        $layananBaru = Layanan::with(['workflows' => fn ($q) => $q->where('is_active', true)->orderBy('urutan')])
            ->where('slug', 'pembangunan-aplikasi-baru')
            ->first();
        $lastWorkflowId = $layananBaru?->workflows?->last()?->id;

        $opdUsersByInstansi = User::whereHas('roles', fn ($q) => $q->where('name', 'opd'))
            ->whereNotNull('instansi_id')
            ->get()
            ->keyBy('instansi_id');

        $inventarisByKey = InventarisAplikasi::all()
            ->keyBy(fn (InventarisAplikasi $inv) => $inv->instansi_id.'|'.$inv->nama_aplikasi);

        $appIds = $appsWithoutProject->pluck('id')->all();
        $existingPengajuanByAppId = Pengajuan::whereIn('aplikasi_id', $appIds)
            ->pluck('id', 'aplikasi_id')
            ->all();
        $usedKodePengajuan = Pengajuan::pluck('kode_pengajuan')->flip()->all();

        $now = now();
        $tglSelesaiDefault = $now->toDateString();
        $tglMulaiDefault = $now->copy()->subMonths(6)->toDateString();
        $pengajuanToInsert = [];

        foreach ($appsWithoutProject as $app) {
            if (isset($existingPengajuanByAppId[$app->id])) {
                continue;
            }

            $inventaris = $inventarisByKey->get($app->instansi_id.'|'.$app->nama_aplikasi);
            $opdUser = $opdUsersByInstansi->get($app->instansi_id);
            $kodeSuffix = $inventaris?->nomor_registrasi
                ? str_pad((string) $inventaris->nomor_registrasi, 4, '0', STR_PAD_LEFT)
                : 'APP-'.str_pad((string) $app->id, 4, '0', STR_PAD_LEFT);
            $kodePengajuan = 'REG-'.$kodeSuffix.'-RIAU';
            if (isset($usedKodePengajuan[$kodePengajuan])) {
                $kodePengajuan = 'REG-APP-'.str_pad((string) $app->id, 4, '0', STR_PAD_LEFT).'-RIAU';
            }
            $usedKodePengajuan[$kodePengajuan] = true;

            $pengajuanToInsert[] = [
                'kode_pengajuan' => $kodePengajuan,
                'instansi_id' => $app->instansi_id,
                'aplikasi_id' => $app->id,
                'layanan_id' => $layananBaru?->id,
                'jenis_pengajuan' => 'new_app',
                'nama_aplikasi' => $app->nama_aplikasi,
                'deskripsi_kebutuhan' => $app->deskripsi ?? ('Pembangunan dan operasional aplikasi '.$app->nama_aplikasi),
                'nama_pemohon' => $opdUser?->name ?? ($app->instansi?->nama_instansi ?? 'Perangkat Daerah Provinsi Riau'),
                'no_hp_pemohon' => $opdUser?->no_hp ?? '0761-000000',
                'status' => 'approved',
                'dinilai_oleh' => $adminAptika?->id,
                'catatan_penilaian' => 'Telaah kelayakan disetujui oleh Admin APTIKA.',
                'tanggal_penilaian' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($pengajuanToInsert, 200) as $chunk) {
            Pengajuan::insert($chunk);
        }

        $pengajuanIdByAppId = Pengajuan::whereIn('aplikasi_id', $appIds)
            ->pluck('id', 'aplikasi_id')
            ->all();

        $projectsToInsert = [];
        foreach ($appsWithoutProject as $app) {
            $pengajuanId = $pengajuanIdByAppId[$app->id] ?? null;
            if (! $pengajuanId) {
                continue;
            }

            $inventaris = $inventarisByKey->get($app->instansi_id.'|'.$app->nama_aplikasi);
            $projStatus = $app->status === 'nonaktif' ? 'inactive' : 'live';
            $tglSelesai = $inventaris?->tanggal_pemberlakuan ? $inventaris->tanggal_pemberlakuan->toDateString() : $tglSelesaiDefault;
            $tglMulai = $inventaris?->tanggal_pemberlakuan
                ? $inventaris->tanggal_pemberlakuan->copy()->subMonths(4)->toDateString()
                : $tglMulaiDefault;

            $projectsToInsert[] = [
                'pengajuan_id' => $pengajuanId,
                'aplikasi_id' => $app->id,
                'nama_project' => $app->nama_aplikasi,
                'tanggal_mulai' => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'progres_total' => 100,
                'status' => $projStatus,
                'current_workflow_id' => $lastWorkflowId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($projectsToInsert, 200) as $chunk) {
            Project::insert($chunk);
        }

        $projectIdByAppId = Project::whereIn('aplikasi_id', $appIds)
            ->pluck('id', 'aplikasi_id')
            ->all();

        $timToInsert = [];
        $testingToInsert = [];
        $keamananToInsert = [];
        $hostingToInsert = [];

        foreach ($appsWithoutProject as $app) {
            $projectId = $projectIdByAppId[$app->id] ?? null;
            if (! $projectId) {
                continue;
            }

            $inventaris = $inventarisByKey->get($app->instansi_id.'|'.$app->nama_aplikasi);
            $projStatus = $app->status === 'nonaktif' ? 'inactive' : 'live';
            $tglSelesai = $inventaris?->tanggal_pemberlakuan ? $inventaris->tanggal_pemberlakuan->toDateString() : $tglSelesaiDefault;

            if ($tidakTerdataUser) {
                $timToInsert[] = [
                    'project_id' => $projectId,
                    'user_id' => $tidakTerdataUser->id,
                    'peran' => 'ketua_tim',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($adminAptika) {
                $testingToInsert[] = [
                    'project_id' => $projectId,
                    'penguji_id' => $adminAptika->id,
                    'keterangan' => 'Pengujian fungsional aplikasi '.$app->nama_aplikasi.' dilayani oleh Admin APTIKA.',
                    'tanggal_testing' => $tglSelesai,
                    'status_validasi' => 'lulus',
                    'catatan_validasi' => 'Seluruh modul fungsional dinyatakan layak dan sesuai kebutuhan.',
                    'tanggal_validasi' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($adminPersandian) {
                $keamananToInsert[] = [
                    'project_id' => $projectId,
                    'user_id' => $adminPersandian->id,
                    'kategori_pengujian' => 'penetration_testing',
                    'hasil' => 'lulus',
                    'tingkat_risiko' => 'aman',
                    'keterangan' => 'Pengujian keamanan informasi (CSIRT) dilayani oleh Admin Persandian.',
                    'rekomendasi' => 'Aplikasi memenuhi standar kelaikan keamanan operasional.',
                    'tanggal_uji' => $tglSelesai,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($adminInfrastruktur) {
                $domainLabel = $app->publicDomainLabel();
                $domainUrl = $app->publicDomainUrl();

                $hostingToInsert[] = [
                    'project_id' => $projectId,
                    'user_id' => $adminInfrastruktur->id,
                    'nama_domain' => $domainLabel,
                    'url_aplikasi' => $domainUrl,
                    'ip_server' => null,
                    'nama_server' => $inventaris?->is_aplikasi_pemprov
                        ? 'Infrastruktur Pemprov Riau'
                        : 'Infrastruktur Eksternal / Non-Pemprov',
                    'jenis_hosting' => $inventaris?->konektivitas === 'offline' ? 'on_premise' : 'cloud',
                    'ssl_aktif' => (bool) $domainUrl,
                    'tanggal_live' => $tglSelesai,
                    'status_hosting' => $projStatus === 'inactive' ? 'nonaktif' : 'aktif',
                    'keterangan' => 'Pengelolaan infrastruktur dan hosting dilayani oleh Admin Infrastruktur.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($timToInsert, 200) as $chunk) {
            TimProject::insert($chunk);
        }
        foreach (array_chunk($testingToInsert, 200) as $chunk) {
            TestingAplikasi::insert($chunk);
        }
        foreach (array_chunk($keamananToInsert, 200) as $chunk) {
            PengujianKeamanan::insert($chunk);
        }
        foreach (array_chunk($hostingToInsert, 200) as $chunk) {
            HostingAplikasi::insert($chunk);
        }
    }

    /**
     * Dapatkan atau buat akun placeholder "Tidak Terdata" untuk tim teknis.
     */
    private function resolveTidakTerdataUser(): ?User
    {
        $user = User::where('username', 'tidak_terdata')->first();

        if ($user) {
            return $user;
        }

        if (! Role::where('name', 'ketua_tim')->exists()) {
            return User::whereHas('roles', fn ($q) => $q->whereIn('name', ['ketua_tim', 'anggota_tim']))->first();
        }

        Role::firstOrCreate(['name' => 'anggota_tim', 'guard_name' => 'web']);

        $user = User::create([
            'name' => 'Tidak Terdata',
            'username' => 'tidak_terdata',
            'email' => 'tidak.terdata@riau.go.id',
            'jabatan' => 'Tim Teknis Tidak Terdata',
            'password' => Hash::make('password123'),
        ]);

        $user->syncRoles(['ketua_tim', 'anggota_tim']);

        return $user;
    }

    /**
     * Cocokkan nama OPD dengan master instansi (termasuk varian berakhiran "Provinsi Riau"), buat jika belum ada.
     */
    private function instansiId(string $nama): int
    {
        if (isset($this->instansiCache[$nama])) {
            return $this->instansiCache[$nama];
        }

        $foundId = $this->instansiCache["{$nama} Provinsi Riau"]
            ?? Instansi::where('nama_instansi', $nama)->value('id')
            ?? Instansi::where('nama_instansi', "{$nama} Provinsi Riau")->value('id')
            ?? Instansi::create(['nama_instansi' => $nama])->id;

        return $this->instansiCache[$nama] = $foundId;
    }

    /**
     * Muat dataset riil 434 aplikasi dari berkas JSON terstruktur.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadData(): array
    {
        $path = __DIR__.'/data/inventaris_aplikasi_riau.json';
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
