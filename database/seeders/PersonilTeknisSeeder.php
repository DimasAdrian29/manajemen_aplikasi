<?php

namespace Database\Seeders;

use App\Models\Instansi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Seeder untuk mendaftarkan akun personil teknis riil Diskominfotik Provinsi Riau
 * beserta akun tim teknis "Tidak Terdata" untuk aplikasi yang belum memiliki catatan programmer.
 */
class PersonilTeknisSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'ketua_tim', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'anggota_tim', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin_aptika', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin_persandian', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin_infrastruktur', 'guard_name' => 'web']);

        $diskominfo = Instansi::where('nama_instansi', 'like', '%Komunikasi%')->first();
        $diskominfoId = $diskominfo?->id;
        $defaultPassword = Hash::make('password123');

        $personil = [
            // =========================================================================
            // 0. Akun Placeholder Tim Teknis (Untuk Aplikasi Tanpa Data Programmer)
            // =========================================================================
            [
                'username' => 'tidak_terdata',
                'name' => 'Tidak Terdata',
                'email' => 'tidak.terdata@riau.go.id',
                'jabatan' => 'Tim Teknis Tidak Terdata',
                'roles' => ['ketua_tim', 'anggota_tim'],
            ],
            // =========================================================================
            // 1. Pengelola ADM & Uji Aplikasi (Admin APTIKA)
            // =========================================================================
            [
                'username' => 'harisman',
                'name' => 'Harisman, S.Kom',
                'email' => 'harisman@riau.go.id',
                'jabatan' => 'Pengelola Administrasi & Tata Kelola Aplikasi',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'siti_amelia',
                'name' => 'Siti Amelia Apriyanti, S.S.T',
                'email' => 'siti.amelia@riau.go.id',
                'jabatan' => 'Pengelola Administrasi Aplikasi APTIKA',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'eka_rahmadianingsih',
                'name' => 'Eka Rahmadianingsih, S.S.T',
                'email' => 'eka.rahmadianingsih@riau.go.id',
                'jabatan' => 'Pengelola Administrasi & Verifikator APTIKA',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'martha_sari',
                'name' => 'Martha Sari, S.Kom',
                'email' => 'martha.sari@riau.go.id',
                'jabatan' => 'Tim Pengujian Fungsional Aplikasi',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'gilang_ramadhan',
                'name' => 'Gilang Ramadhan',
                'email' => 'gilang.ramadhan@riau.go.id',
                'jabatan' => 'Pengelola Administrasi Layanan Digital',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'wakhid_primadi',
                'name' => 'Wakhid Primadi, S.Kom',
                'email' => 'wakhid.primadi@riau.go.id',
                'jabatan' => 'Pengelola ADM Aplikasi APTIKA',
                'roles' => ['admin_aptika'],
            ],
            [
                'username' => 'desri_murdianto',
                'name' => 'Muhammad Desri Murdianto, S.Kom',
                'email' => 'desri.murdianto@riau.go.id',
                'jabatan' => 'Pengelola ADM Aplikasi APTIKA',
                'roles' => ['admin_aptika'],
            ],

            // =========================================================================
            // 2. Tim Pengujian Keamanan Siber (Admin Persandian / CSIRT)
            // =========================================================================
            [
                'username' => 'tiara_mulia',
                'name' => 'Tiara Mulia Putri, S.Kom',
                'email' => 'tiara.mulia@riau.go.id',
                'jabatan' => 'Tim Pengujian Keamanan Siber (CSIRT)',
                'roles' => ['admin_persandian'],
            ],
            [
                'username' => 'debie_nahelda',
                'name' => 'Debie Nahelda, S.E',
                'email' => 'debie.nahelda@riau.go.id',
                'jabatan' => 'Analis Tata Kelola Keamanan Informasi (CSIRT)',
                'roles' => ['admin_persandian'],
            ],

            // =========================================================================
            // 3. Tim Pengujian Infrastruktur, Server & Hosting (Admin Infrastruktur)
            // =========================================================================
            [
                'username' => 'tri_julian',
                'name' => 'Tri Julian Indra, S.Kom',
                'email' => 'tri.julian@riau.go.id',
                'jabatan' => 'Tim Pengujian Infrastruktur & Server TIK',
                'roles' => ['admin_infrastruktur'],
            ],
            [
                'username' => 'riady_hanafi',
                'name' => 'Riady Hanafi, S.T',
                'email' => 'riady.hanafi@riau.go.id',
                'jabatan' => 'Administrator Infrastruktur Cloud & Jaringan',
                'roles' => ['admin_infrastruktur'],
            ],

            // =========================================================================
            // 4. Programmer, Analis & Penanggung Jawab (Tim Pengembang)
            // =========================================================================
            [
                'username' => 'miskal_dev',
                'name' => 'Miskal, S.Kom',
                'email' => 'miskal@riau.go.id',
                'jabatan' => 'Ketua Tim Teknis / Fullstack Developer',
                'roles' => ['ketua_tim', 'anggota_tim'],
            ],
            [
                'username' => 'hendra_lase',
                'name' => 'Hendra K. R. Lase, S.T',
                'email' => 'hendra.lase@riau.go.id',
                'jabatan' => 'Senior Programmer / Analis Sistem',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'fakhrurazi_dev',
                'name' => 'Fakhrurazi, S.T',
                'email' => 'fakhrurazi@riau.go.id',
                'jabatan' => 'Software Engineer / Programmer',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'aulia_rahman',
                'name' => 'Aulia Rahman, S.S.T',
                'email' => 'aulia.rahman@riau.go.id',
                'jabatan' => 'Programmer & Analis Spasial',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'pandu_eka',
                'name' => 'Pandu Eka Saputra, S.Kom',
                'email' => 'pandu.eka@riau.go.id',
                'jabatan' => 'Programmer Web & Database',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'salahuddin_dev',
                'name' => 'Mhd Salahuddin Al Arif, S.T',
                'email' => 'salahuddin@riau.go.id',
                'jabatan' => 'Analis Sistem Informasi & Programmer',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'gilang_rizal',
                'name' => 'Gilang Rizal Anugerah, S.S.T',
                'email' => 'gilang.rizal@riau.go.id',
                'jabatan' => 'Programmer Aplikasi Daerah',
                'roles' => ['anggota_tim'],
            ],
            [
                'username' => 'anggi_novendra',
                'name' => 'Anggi Novendra, S.T',
                'email' => 'anggi.novendra@riau.go.id',
                'jabatan' => 'Programmer & Quality Assurance',
                'roles' => ['anggota_tim'],
            ],
        ];

        foreach ($personil as $p) {
            $roles = $p['roles'];
            unset($p['roles']);

            $user = User::firstOrCreate(
                ['username' => $p['username']],
                array_merge($p, [
                    'password' => $defaultPassword,
                    'instansi_id' => $diskominfoId,
                ])
            );

            $user->syncRoles($roles);
        }
    }
}
