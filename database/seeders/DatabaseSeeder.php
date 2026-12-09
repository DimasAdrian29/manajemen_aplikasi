<?php

namespace Database\Seeders;

use App\Models\Aplikasi;
use App\Models\Instansi;
use App\Models\MasterDokumenPengajuan;
use App\Models\Pengajuan;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with real Riau Provincial Government data.
     */
    public function run(): void
    {
        // =========================================================================
        // 1. Roles & Permissions (Spatie)
        // =========================================================================
        $this->call(PermissionSeeder::class);

        // =========================================================================
        // 2. Master 46 Instansi / Pengelola OPD Pemerintah Provinsi Riau + Akun OPD
        // =========================================================================
        $defaultPassword = Hash::make('password123');

        $daftarOpd = [
            ['nama' => 'Badan Kepegawaian Daerah', 'kode' => 'bkd', 'email' => 'bkd@riau.go.id'],
            ['nama' => 'Badan Kesatuan Bangsa dan Politik', 'kode' => 'kesbangpol', 'email' => 'kesbangpol@riau.go.id'],
            ['nama' => 'Badan Penanggulangan Bencana Daerah dan Pemadam Kebakaran', 'kode' => 'bpbd', 'email' => 'bpbd@riau.go.id'],
            ['nama' => 'Badan Pendapatan Daerah', 'kode' => 'bapenda', 'email' => 'bapenda@riau.go.id'],
            ['nama' => 'Badan Pengelola Keuangan dan Aset Daerah', 'kode' => 'bpkad', 'email' => 'bpkad@riau.go.id'],
            ['nama' => 'Badan Pengembangan Sumber Daya Manusia', 'kode' => 'bpsdm', 'email' => 'bpsdm@riau.go.id'],
            ['nama' => 'Badan Penghubung', 'kode' => 'banhub', 'email' => 'banhub@riau.go.id'],
            ['nama' => 'Badan Perencanaan Pembangunan Daerah', 'kode' => 'bappeda', 'email' => 'bappeda@riau.go.id'],
            ['nama' => 'Badan Riset dan Inovasi Daerah', 'kode' => 'brida', 'email' => 'brida@riau.go.id'],
            ['nama' => 'Biro Administrasi Pembangunan', 'kode' => 'biro_adpemb', 'email' => 'biroadpemb@riau.go.id'],
            ['nama' => 'Biro Administrasi Pimpinan', 'kode' => 'biro_adpim', 'email' => 'biroadpim@riau.go.id'],
            ['nama' => 'Biro Hukum', 'kode' => 'biro_hukum', 'email' => 'birohukum@riau.go.id'],
            ['nama' => 'Biro Kesejahteraan Rakyat', 'kode' => 'biro_kesra', 'email' => 'birokesra@riau.go.id'],
            ['nama' => 'Biro Organisasi', 'kode' => 'biro_organisasi', 'email' => 'biroorganisasi@riau.go.id'],
            ['nama' => 'Biro Pemerintahan dan Otonomi Daerah', 'kode' => 'biro_pemotda', 'email' => 'biropemotda@riau.go.id'],
            ['nama' => 'Biro Pengadaan Barang dan Jasa', 'kode' => 'biro_pbj', 'email' => 'biropbj@riau.go.id'],
            ['nama' => 'Biro Perekonomian', 'kode' => 'biro_ekonomi', 'email' => 'biroekonomi@riau.go.id'],
            ['nama' => 'Biro Umum', 'kode' => 'biro_umum', 'email' => 'biroumum@riau.go.id'],
            ['nama' => 'Dinas Energi dan Sumber Daya Mineral', 'kode' => 'esdm', 'email' => 'esdm@riau.go.id'],
            ['nama' => 'Dinas Kebudayaan', 'kode' => 'disbud', 'email' => 'disbud@riau.go.id'],
            ['nama' => 'Dinas Kelautan dan Perikanan', 'kode' => 'dkp', 'email' => 'dkp@riau.go.id'],
            ['nama' => 'Dinas Kepemudaan dan Olahraga', 'kode' => 'dispora', 'email' => 'dispora@riau.go.id'],
            ['nama' => 'Dinas Kesehatan', 'kode' => 'dinkes', 'email' => 'dinkes@riau.go.id'],
            [
                'nama' => 'Dinas Komunikasi, Informatika dan Statistik',
                'kode' => 'diskominfotik',
                'email' => 'diskominfo@riau.go.id',
                'no_telepon' => '0761-23456',
                'alamat' => 'Jl. Jend. Sudirman No. 460, Pekanbaru',
            ],
            ['nama' => 'Dinas Lingkungan Hidup dan Kehutanan', 'kode' => 'dlhk', 'email' => 'dlhk@riau.go.id'],
            ['nama' => 'Dinas Pangan, Tanaman Pangan dan Hortikultura', 'kode' => 'distanhor', 'email' => 'distanhor@riau.go.id'],
            ['nama' => 'Dinas Pariwisata', 'kode' => 'dispar', 'email' => 'dispar@riau.go.id'],
            ['nama' => 'Dinas Pekerjaan Umum, Penataan Ruang, Perumahan, Kawasan Permukiman dan Pertanahan', 'kode' => 'pupr', 'email' => 'puprpkpp@riau.go.id'],
            ['nama' => 'Dinas Pemberdayaan Masyarakat, Desa, Kependudukan dan Pencatatan Sipil', 'kode' => 'pmddukcapil', 'email' => 'pmddukcapil@riau.go.id'],
            ['nama' => 'Dinas Pemberdayaan Perempuan, Perlindungan Anak, Pengendalian Penduduk dan Keluarga Berencana', 'kode' => 'dpppappkb', 'email' => 'dpppappkb@riau.go.id'],
            ['nama' => 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu', 'kode' => 'dpmptsp', 'email' => 'dpmptsp@riau.go.id'],
            ['nama' => 'Dinas Pendidikan', 'kode' => 'disdik', 'email' => 'disdik@riau.go.id'],
            ['nama' => 'Dinas Perhubungan', 'kode' => 'dishub', 'email' => 'dishub@riau.go.id'],
            ['nama' => 'Dinas Perindustrian, Perdagangan, Koperasi, Usaha Kecil dan Menengah', 'kode' => 'disperindag', 'email' => 'disperindagkopukm@riau.go.id'],
            ['nama' => 'Dinas Perkebunan', 'kode' => 'disbun', 'email' => 'disbun@riau.go.id'],
            ['nama' => 'Dinas Perpustakaan dan Kearsipan', 'kode' => 'dipersip', 'email' => 'dipersip@riau.go.id'],
            ['nama' => 'Dinas Peternakan dan Kesehatan Hewan', 'kode' => 'dispkh', 'email' => 'dispkh@riau.go.id'],
            ['nama' => 'Dinas Sosial', 'kode' => 'dinsos', 'email' => 'dinsos@riau.go.id'],
            ['nama' => 'Dinas Tenaga Kerja dan Transmigrasi', 'kode' => 'disnakertrans', 'email' => 'disnakertrans@riau.go.id'],
            ['nama' => 'Inspektorat Provinsi Riau', 'kode' => 'inspektorat', 'email' => 'inspektorat@riau.go.id'],
            ['nama' => 'Lembaga Akreditasi Rumah Sakit Damar Husada Paripurna', 'kode' => 'larsdhp', 'email' => 'larsdhp@riau.go.id'],
            ['nama' => 'RS Jiwa Tampan', 'kode' => 'rsjtampan', 'email' => 'rsjiwatampan@riau.go.id'],
            ['nama' => 'RSUD Arifin Achmad', 'kode' => 'rsud', 'email' => 'rsud.arifinachmad@riau.go.id'],
            ['nama' => 'RSUD Petala Bumi', 'kode' => 'rsud_pb', 'email' => 'rsud.petalabumi@riau.go.id'],
            ['nama' => 'Satuan Polisi Pamong Praja', 'kode' => 'satpolpp', 'email' => 'satpolpp@riau.go.id'],
            ['nama' => 'Sekretariat DPRD', 'kode' => 'dprd', 'email' => 'dprd@riau.go.id'],
        ];

        $diskominfo = null;

        foreach ($daftarOpd as $opd) {
            $instansi = Instansi::firstOrCreate(
                ['nama_instansi' => $opd['nama']],
                [
                    'email' => $opd['email'],
                    'no_telepon' => $opd['no_telepon'] ?? null,
                    'alamat' => $opd['alamat'] ?? 'Pekanbaru, Provinsi Riau',
                ]
            );

            if ($opd['kode'] === 'diskominfotik') {
                $diskominfo = $instansi;
            }

            $emailSlug = str_replace('_', '.', $opd['kode']);
            $opdUser = User::firstOrCreate(
                ['username' => 'opd_'.$opd['kode']],
                [
                    'name' => 'Operator '.$opd['nama'],
                    'email' => 'opd.'.$emailSlug.'@riau.go.id',
                    'jabatan' => 'Operator Aplikasi '.$opd['nama'],
                    'password' => $defaultPassword,
                    'instansi_id' => $instansi->id,
                ]
            );
            $opdUser->syncRoles(['opd']);
        }

        // =========================================================================
        // 3. Pengguna Inti Sistem (Superadmin, Admin Bidang, Pimpinan Eksekutif)
        // =========================================================================
        $superadmin = User::firstOrCreate(
            ['username' => 'kaido'],
            [
                'name' => 'Kaido Superadministrator',
                'email' => 'kaido@admin.com',
                'no_hp' => '081200000001',
                'jabatan' => 'Superadministrator Sistem Utama',
                'password' => Hash::make('wanokuni123'),
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $superadmin->syncRoles(['superadmin']);

        $adminAptika = User::firstOrCreate(
            ['username' => 'admin_aptika'],
            [
                'name' => 'Admin Bidang APTIKA',
                'email' => 'aptika@riau.go.id',
                'no_hp' => '081200000002',
                'jabatan' => 'Administrator Bidang APTIKA',
                'password' => $defaultPassword,
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $adminAptika->syncRoles(['admin_aptika']);

        $adminInfrastruktur = User::firstOrCreate(
            ['username' => 'admin_infrastruktur'],
            [
                'name' => 'Admin Bidang Infrastruktur',
                'email' => 'infrastruktur@riau.go.id',
                'no_hp' => '081200000003',
                'jabatan' => 'Administrator Jaringan & Server TIK',
                'password' => $defaultPassword,
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $adminInfrastruktur->syncRoles(['admin_infrastruktur']);

        $adminPersandian = User::firstOrCreate(
            ['username' => 'admin_persandian'],
            [
                'name' => 'Admin Bidang Persandian (CSIRT)',
                'email' => 'persandian@riau.go.id',
                'no_hp' => '081200000004',
                'jabatan' => 'Administrator Keamanan Informasi / CSIRT',
                'password' => $defaultPassword,
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $adminPersandian->syncRoles(['admin_persandian']);

        $kabidAptika = User::firstOrCreate(
            ['username' => 'kabid_aptika'],
            [
                'name' => 'Kepala Bidang APTIKA',
                'email' => 'kabid.aptika@riau.go.id',
                'no_hp' => '081200000017',
                'jabatan' => 'Kepala Bidang Aptika',
                'password' => $defaultPassword,
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $kabidAptika->syncRoles(['kepala_bidang']);

        $kadisKominfo = User::firstOrCreate(
            ['username' => 'kadis_kominfo'],
            [
                'name' => 'Kepala Dinas Kominfo',
                'email' => 'kadin@riau.go.id',
                'no_hp' => '081200000018',
                'jabatan' => 'Kepala Dinas Kominfo Riau',
                'password' => $defaultPassword,
                'instansi_id' => $diskominfo?->id,
            ]
        );
        $kadisKominfo->syncRoles(['kepala_dinas']);

        // Hapus akun pengembang fiktif lama bila masih ada
        User::whereIn('username', [
            'ahmad_lead',
            'bambang_dev',
            'rian_dev',
            'siti_analyst',
            'doni_qa',
            'dimz',
        ])->delete();

        // Personil teknis riil Diskominfotik Riau + akun placeholder "Tidak Terdata"
        $this->call(PersonilTeknisSeeder::class);

        // =========================================================================
        // 4. Master Dokumen Regulasi SPBE & Pipeline Workflow Layanan
        // =========================================================================
        $masterDokumen = [
            [
                'nama_dokumen' => 'Surat Pengantar Kepala Dinas',
                'kode_dokumen' => 'surat_pengantar',
                'deskripsi' => 'Surat permohonan resmi bertandatangan Kepala Dinas / Pejabat Berwenang dan berstempel dinas resmi.',
                'wajib' => true,
                'berlaku_untuk' => 'semua',
                'format_diizinkan' => 'pdf',
                'max_size_kb' => 10240,
                'is_active' => true,
                'urutan' => 1,
            ],
            [
                'nama_dokumen' => 'Proposal Teknis / KAK (Kerangka Acuan Kerja)',
                'kode_dokumen' => 'proposal_teknis',
                'deskripsi' => 'Dokumen KAK memuat latar belakang, maksud & tujuan, ruang lingkup proses bisnis, serta arsitektur usulan aplikasi.',
                'wajib' => true,
                'berlaku_untuk' => 'new_app',
                'format_diizinkan' => 'pdf',
                'max_size_kb' => 15360,
                'is_active' => true,
                'urutan' => 2,
            ],
            [
                'nama_dokumen' => 'Surat Pernyataan Tanggung Jawab Mutlak (SPTJM)',
                'kode_dokumen' => 'sptjm',
                'deskripsi' => 'SPTJM kesiapan sumber daya manusia pengelola sistem, komitmen input data, dan pemeliharaan aplikasi.',
                'wajib' => true,
                'berlaku_untuk' => 'semua',
                'format_diizinkan' => 'pdf',
                'max_size_kb' => 5120,
                'is_active' => true,
                'urutan' => 3,
            ],
            [
                'nama_dokumen' => 'Kajian Urgensi & Evaluasi Sistem Berjalan',
                'kode_dokumen' => 'kajian_pengembangan',
                'deskripsi' => 'Dokumen evaluasi kelemahan fitur sistem eksisting dan rincian kebutuhan modul pembaruan yang diajukan.',
                'wajib' => true,
                'berlaku_untuk' => 'app_development',
                'format_diizinkan' => 'pdf',
                'max_size_kb' => 10240,
                'is_active' => true,
                'urutan' => 4,
            ],
            [
                'nama_dokumen' => 'Berita Acara Justifikasi Penonaktifan Aplikasi',
                'kode_dokumen' => 'rekomendasi_penonaktifan',
                'deskripsi' => 'Surat justifikasi penghentian operasional, integrasi/migrasi data ke sistem pengganti, dan penutupan domain.',
                'wajib' => true,
                'berlaku_untuk' => 'app_deactivation',
                'format_diizinkan' => 'pdf',
                'max_size_kb' => 10240,
                'is_active' => true,
                'urutan' => 5,
            ],
        ];

        foreach ($masterDokumen as $dok) {
            MasterDokumenPengajuan::firstOrCreate(['kode_dokumen' => $dok['kode_dokumen']], $dok);
        }

        $this->call(LayananWorkflowSeeder::class);

        // =========================================================================
        // 5. Bersihkan Data Aplikasi Dummy Lama & Input 434 Data Aplikasi Riil
        // =========================================================================
        $realData = json_decode((string) file_get_contents(database_path('seeders/data/inventaris_aplikasi_riau.json')), true) ?: [];
        $realNames = array_column($realData, 'nama_aplikasi');

        if (! empty($realNames)) {
            Aplikasi::whereNotIn('nama_aplikasi', $realNames)->delete();
            Pengajuan::whereNotIn('nama_aplikasi', $realNames)->delete();
            Project::whereDoesntHave('aplikasi')->delete();
        }

        $this->call(MonitoringAplikasiSeeder::class);

        // =========================================================================
        // 6. Sinkronisasi Data Pipeline Workflow Seluruh 434 Aplikasi Riil
        // =========================================================================
        LayananWorkflowSeeder::syncAllPengajuanWorkflows();
    }
}
