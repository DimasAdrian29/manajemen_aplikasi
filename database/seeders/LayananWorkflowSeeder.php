<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\LayananWorkflow;
use App\Models\MasterDokumenPengajuan;
use App\Models\Pengajuan;
use App\Models\PengajuanFieldData;
use App\Models\PengajuanWorkflowData;
use App\Models\Project;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowField;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class LayananWorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Master Workflows (Tahapan Siklus Hidup)
        $workflows = [
            [
                'nama' => 'Pengajuan Berkas OPD',
                'slug' => 'pengajuan-berkas',
                'deskripsi' => 'Pengisian formulir usulan, kebutuhan sistem, dan kelengkapan berkas persyaratan SPBE oleh OPD pemohon.',
                'ikon' => 'upload_file',
            ],
            [
                'nama' => 'Telaah Kelayakan APTIKA',
                'slug' => 'telaah-kelayakan',
                'deskripsi' => 'Pemeriksaan kelayakan teknis, arsitektur data SPBE, dan persetujuan usulan oleh Tim Telaah Bidang APTIKA.',
                'ikon' => 'fact_check',
            ],
            [
                'nama' => 'Inisiasi & Pengerjaan Proyek',
                'slug' => 'in_development',
                'deskripsi' => 'Pembentukan tim pengembang internal, perancangan SRS/ERD, dan pelaksanaan sprint coding aplikasi.',
                'ikon' => 'engineering',
            ],
            [
                'nama' => 'Uji Fungsional Aplikasi',
                'slug' => 'functional_testing',
                'deskripsi' => 'Pengujian fungsionalitas fitur, pengujian skenario pengguna (Blackbox Testing), dan Berita Acara Uji Fungsional.',
                'ikon' => 'checklist',
            ],
            [
                'nama' => 'Uji Keamanan Siber (CSIRT)',
                'slug' => 'security_testing',
                'deskripsi' => 'Audit kerentanan keamanan informasi, Penetration Testing (VAPT), dan penerbitan rekomendasi keamanan oleh Persandian.',
                'ikon' => 'security',
            ],
            [
                'nama' => 'Deployment & Go-Live',
                'slug' => 'deployment',
                'deskripsi' => 'Alokasi infrastruktur server/VM hosting, konfigurasi domain resmi riau.go.id, dan publikasi sistem ke katalog daerah.',
                'ikon' => 'rocket_launch',
            ],
            [
                'nama' => 'Decommissioning Server',
                'slug' => 'decommissioning',
                'deskripsi' => 'Pencadangan arsip data final, penutupan akses server hosting, dan pelepasan domain riau.go.id.',
                'ikon' => 'power_settings_new',
            ],
        ];

        $roleMap = [
            'pengajuan-berkas' => Role::where('name', 'opd')->value('id'),
            'telaah-kelayakan' => Role::where('name', 'admin_aptika')->value('id'),
            'in_development' => Role::where('name', 'ketua_tim')->value('id'),
            'functional_testing' => Role::where('name', 'admin_aptika')->value('id'),
            'security_testing' => Role::where('name', 'admin_persandian')->value('id'),
            'deployment' => Role::where('name', 'admin_infrastruktur')->value('id'),
            'decommissioning' => Role::where('name', 'admin_infrastruktur')->value('id'),
        ];

        $createdWorkflows = [];
        foreach ($workflows as $wf) {
            $wf['role_id'] = $roleMap[$wf['slug']] ?? null;
            $workflowModel = Workflow::firstOrCreate(['slug' => $wf['slug']], $wf);
            $workflowModel->update(['role_id' => $wf['role_id']]);
            $createdWorkflows[$wf['slug']] = $workflowModel;
        }

        // 2. Master Layanan
        $layanans = [
            [
                'nama' => 'Pembangunan Aplikasi Baru',
                'slug' => 'pembangunan-aplikasi-baru',
                'deskripsi' => 'Ajukan usulan pengembangan sistem informasi atau aplikasi baru untuk menunjang tugas pokok fungsi instansi Anda.',
                'ikon' => 'add_to_photos',
                'warna' => '#10B981',
                'memerlukan_aplikasi_eksisting' => false,
                'is_active' => true,
                'urutan' => 1,
                'workflows' => [
                    'pengajuan-berkas',
                    'telaah-kelayakan',
                    'in_development',
                    'functional_testing',
                    'security_testing',
                    'deployment',
                ],
            ],
            [
                'nama' => 'Pengembangan Aplikasi Eksisting',
                'slug' => 'pengembangan-aplikasi-eksisting',
                'deskripsi' => 'Permintaan pembaruan modul, integrasi interoperabilitas antar-layanan, atau perbaikan alur pada aplikasi yang sudah ada.',
                'ikon' => 'published_with_changes',
                'warna' => '#0D47A1',
                'memerlukan_aplikasi_eksisting' => true,
                'is_active' => true,
                'urutan' => 2,
                'workflows' => [
                    'pengajuan-berkas',
                    'telaah-kelayakan',
                    'in_development',
                    'functional_testing',
                    'security_testing',
                    'deployment',
                ],
            ],
            [
                'nama' => 'Penonaktifan Aplikasi',
                'slug' => 'penonaktifan-aplikasi',
                'deskripsi' => 'Pengajuan penghentian operasional, pencabutan domain sub-pemprov, atau migrasi data ke aplikasi terpadu nasional/provinsi.',
                'ikon' => 'power_settings_new',
                'warna' => '#F59E0B',
                'memerlukan_aplikasi_eksisting' => true,
                'is_active' => true,
                'urutan' => 3,
                'workflows' => [
                    'pengajuan-berkas',
                    'telaah-kelayakan',
                    'decommissioning',
                ],
            ],
        ];

        $createdLayanans = [];
        foreach ($layanans as $layananData) {
            $wfSlugs = $layananData['workflows'];
            unset($layananData['workflows']);

            $layanan = Layanan::firstOrCreate(['slug' => $layananData['slug']], $layananData);
            $layanan->update($layananData);
            $createdLayanans[$layanan->slug] = $layanan;

            // Hubungkan Layanan dengan Workflow sesuai urutan prioritas
            $urutan = 1;
            foreach ($wfSlugs as $slug) {
                if (isset($createdWorkflows[$slug])) {
                    LayananWorkflow::firstOrCreate(
                        [
                            'layanan_id' => $layanan->id,
                            'workflow_id' => $createdWorkflows[$slug]->id,
                        ],
                        [
                            'urutan' => $urutan++,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // 3. Konfigurasi Field Input pada Workflow 'Pengajuan Berkas OPD'
        $wfPengajuan = $createdWorkflows['pengajuan-berkas'];
        if ($wfPengajuan && $wfPengajuan->fields()->count() === 0) {
            $docProposal = MasterDokumenPengajuan::where('kode_dokumen', 'proposal_teknis')->first();
            $docSptjm = MasterDokumenPengajuan::where('kode_dokumen', 'sptjm')->first();
            $docSurat = MasterDokumenPengajuan::where('kode_dokumen', 'surat_pengantar')->first();

            $fields = [
                [
                    'label' => 'Proposal Teknis / KAK (Kerangka Acuan Kerja)',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => $docProposal?->id,
                    'wajib' => true,
                    'keterangan' => 'Memuat latar belakang, ruang lingkup proses bisnis, dan kebutuhan modul aplikasi.',
                    'urutan' => 1,
                ],
                [
                    'label' => 'Surat Pernyataan Tanggung Jawab Mutlak (SPTJM)',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => $docSptjm?->id,
                    'wajib' => true,
                    'keterangan' => 'Komitmen ketersediaan sumber daya manusia dan pemeliharaan aplikasi.',
                    'urutan' => 2,
                ],
                [
                    'label' => 'Surat Pengantar Kepala Dinas',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => $docSurat?->id,
                    'wajib' => false,
                    'keterangan' => 'Surat permohonan resmi bertandatangan Kepala Dinas / Kepala Badan.',
                    'urutan' => 3,
                ],
                [
                    'label' => 'Pakta Kepatuhan Arsitektur SPBE & Integrasi Data',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Instansi pemohon menjamin kesiapan integrasi data sesuai standar Satu Data Indonesia & SPBE Provinsi Riau.',
                    'urutan' => 4,
                ],
            ];

            foreach ($fields as $fieldData) {
                WorkflowField::create(array_merge($fieldData, ['workflow_id' => $wfPengajuan->id]));
            }
        }

        // 3b. Konfigurasi Field Input pada Workflow 'Uji Fungsional Aplikasi'
        $wfFunctional = $createdWorkflows['functional_testing'] ?? Workflow::where('slug', 'functional_testing')->first();
        if ($wfFunctional && $wfFunctional->fields()->count() === 0) {
            $fieldsFunctional = [
                [
                    'label' => 'Berita Acara Uji Fungsional (BAUF)',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Unggah dokumen Berita Acara Uji Fungsional resmi yang ditandatangani penguji dan OPD.',
                    'urutan' => 1,
                ],
                [
                    'label' => 'Verifikasi Kesesuaian Kebutuhan Modul & Alur Bisnis (KAK)',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Seluruh modul inti dan alur proses bisnis telah diuji dan berfungsi sesuai Kerangka Acuan Kerja.',
                    'urutan' => 2,
                ],
                [
                    'label' => 'Verifikasi Hak Akses & Pembatasan Role Pengguna',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Otorisasi hak akses tiap peran (RBAC) berjalan dengan benar tanpa kebocoran akses.',
                    'urutan' => 3,
                ],
                [
                    'label' => 'Verifikasi Validasi Formulir & Penanganan Error Sistem',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Validasi input form telah teruji dan pesan kesalahan ditampilkan dengan baik kepada pengguna.',
                    'urutan' => 4,
                ],
                [
                    'label' => 'Pengujian Kinerja Responsif & Kompatibilitas Perangkat',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => false,
                    'keterangan' => 'Tampilan responsif pada browser desktop maupun mobile dengan waktu muat halaman wajar.',
                    'urutan' => 5,
                ],
                [
                    'label' => 'Rincian Skenario Blackbox Testing & Catatan Penguji',
                    'tipe' => 'text',
                    'master_dokumen_id' => null,
                    'wajib' => false,
                    'keterangan' => 'Catat skenario uji yang dieksekusi atau rekomendasi perbaikan minor.',
                    'urutan' => 6,
                ],
            ];

            foreach ($fieldsFunctional as $fieldData) {
                WorkflowField::create(array_merge($fieldData, ['workflow_id' => $wfFunctional->id]));
            }
        }

        // 3c. Konfigurasi Field Input pada Workflow 'Uji Keamanan Siber (CSIRT)'
        $wfSecurity = $createdWorkflows['security_testing'] ?? Workflow::where('slug', 'security_testing')->first();
        if ($wfSecurity && $wfSecurity->fields()->count() === 0) {
            $fieldsSecurity = [
                [
                    'label' => 'Laporan Hasil Audit Penetrasi & Kerentanan (VAPT Report)',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Laporan teknis komprehensif pengujian penetrasi dan pemindaian kerentanan dari CSIRT Riau.',
                    'urutan' => 1,
                ],
                [
                    'label' => 'Surat Kelaikan Keamanan Operasi (SKLO)',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => null,
                    'wajib' => false,
                    'keterangan' => 'Surat rekomendasi resmi kelaikan keamanan sistem informasi yang diterbitkan Bidang Persandian.',
                    'urutan' => 2,
                ],
                [
                    'label' => 'Verifikasi Mitigasi OWASP Top 10 (SQLi, XSS, CSRF, IDOR)',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Aplikasi bebas dari celah kritis OWASP Top 10 seperti SQL Injection, Cross-Site Scripting, dan IDOR.',
                    'urutan' => 3,
                ],
                [
                    'label' => 'Verifikasi Enkripsi Data Sensitif & Protokol TLS/HTTPS',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Komunikasi data menggunakan enkripsi HTTPS/TLS dan password di-hash dengan algoritma aman (Argon2id/Bcrypt).',
                    'urutan' => 4,
                ],
                [
                    'label' => 'Verifikasi Keamanan Autentikasi, Sesi, & Proteksi Brute-Force',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Session fixation, rate limiting, dan pembatasan percobaan login telah diterapkan.',
                    'urutan' => 5,
                ],
                [
                    'label' => 'Rincian Temuan Kerentanan & Saran Mitigasi Pengembang',
                    'tipe' => 'text',
                    'master_dokumen_id' => null,
                    'wajib' => false,
                    'keterangan' => 'Rincian parameter rentan dan langkah perbaikan teknis untuk tim pengembang.',
                    'urutan' => 6,
                ],
            ];

            foreach ($fieldsSecurity as $fieldData) {
                WorkflowField::create(array_merge($fieldData, ['workflow_id' => $wfSecurity->id]));
            }
        }

        // 3d. Konfigurasi Field Input pada Workflow 'Deployment & Go-Live'
        $wfDeployment = $createdWorkflows['deployment'] ?? Workflow::where('slug', 'deployment')->first();
        if ($wfDeployment && $wfDeployment->fields()->count() === 0) {
            $fieldsDeployment = [
                [
                    'label' => 'Berita Acara Alokasi Sumber Daya Server & Hosting',
                    'tipe' => 'file_upload',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Dokumen serah terima alokasi server hosting, virtual machine, atau kontainer produksi.',
                    'urutan' => 1,
                ],
                [
                    'label' => 'Verifikasi Alokasi Virtual Machine / Kontainer & Resource Sizing',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Spesifikasi CPU core, RAM, dan disk storage telah dialokasikan sesuai estimasi beban.',
                    'urutan' => 2,
                ],
                [
                    'label' => 'Verifikasi Konfigurasi DNS & Sub-Domain Resmi riau.go.id',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Rekod A dan CNAME sub-domain daerah telah aktif dan mengarah ke IP server yang benar.',
                    'urutan' => 3,
                ],
                [
                    'label' => 'Verifikasi Firewall, Reverse Proxy, & Port Whitelisting',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Port publik hanya terbuka untuk 80/443; port database dan SSH diproteksi ketat.',
                    'urutan' => 4,
                ],
                [
                    'label' => 'Verifikasi Konfigurasi Sertifikat SSL/TLS & Auto-Renew',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Sertifikat SSL terpasang valid, auto-redirect HTTP ke HTTPS, dan pembaharuan otomatis aktif.',
                    'urutan' => 5,
                ],
                [
                    'label' => 'Verifikasi Jadwal Pencadangan Otomatis (Database & File Backup)',
                    'tipe' => 'checklist',
                    'master_dokumen_id' => null,
                    'wajib' => true,
                    'keterangan' => 'Cron job backup harian/mingguan database dan media penyimpanan telah dikonfigurasi.',
                    'urutan' => 6,
                ],
                [
                    'label' => 'Catatan Teknis Lingkungan Server & Environment Produksi',
                    'tipe' => 'text',
                    'master_dokumen_id' => null,
                    'wajib' => false,
                    'keterangan' => 'Catat versi runtime PHP/NodeJS, database socket, atau catatan khusus deployment.',
                    'urutan' => 7,
                ],
            ];

            foreach ($fieldsDeployment as $fieldData) {
                WorkflowField::create(array_merge($fieldData, ['workflow_id' => $wfDeployment->id]));
            }
        }

        // 4. Sinkronisasi Seluruh Pengajuan, Workflow Pipeline Data & Field Data
        self::syncAllPengajuanWorkflows();
    }

    /**
     * Sinkronisasi data pengajuan lama/baru ke alur pipeline workflow dinamis secara efisien.
     */
    public static function syncAllPengajuanWorkflows(): void
    {
        DB::transaction(function (): void {
            $layananBaru = Layanan::where('slug', 'pembangunan-aplikasi-baru')->value('id');
            $layananPengembangan = Layanan::where('slug', 'pengembangan-aplikasi-eksisting')->value('id');
            $layananPenonaktifan = Layanan::where('slug', 'penonaktifan-aplikasi')->value('id');

            if ($layananBaru) {
                Pengajuan::where('jenis_pengajuan', 'new_app')->whereNull('layanan_id')->update(['layanan_id' => $layananBaru]);
            }
            if ($layananPengembangan) {
                Pengajuan::where('jenis_pengajuan', 'app_development')->whereNull('layanan_id')->update(['layanan_id' => $layananPengembangan]);
            }
            if ($layananPenonaktifan) {
                Pengajuan::where('jenis_pengajuan', 'app_deactivation')->whereNull('layanan_id')->update(['layanan_id' => $layananPenonaktifan]);
            }

            $adminAptikaId = User::where('username', 'admin_aptika')->value('id')
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_aptika'))->value('id');
            $adminPersandianId = User::where('username', 'admin_persandian')->value('id')
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_persandian'))->value('id');
            $adminInfrastrukturId = User::where('username', 'admin_infrastruktur')->value('id')
                ?? User::whereHas('roles', fn ($q) => $q->where('name', 'admin_infrastruktur'))->value('id');
            $tidakTerdataId = User::where('username', 'tidak_terdata')->value('id');

            $opdUserByInstansi = User::whereHas('roles', fn ($q) => $q->where('name', 'opd'))
                ->whereNotNull('instansi_id')
                ->pluck('id', 'instansi_id');

            $pengajuans = Pengajuan::with([
                'layanan.workflows.workflow.fields',
                'project.tim',
                'project.testingAplikasi',
                'project.pengujianKeamanan',
                'project.hostingAplikasi',
                'dokumen',
                'workflowData',
            ])->get();

            $now = now();
            $pwToInsert = [];
            $fieldPlans = [];
            $projectWorkflowUpdates = [];

            foreach ($pengajuans as $pengajuan) {
                if (! $pengajuan->layanan) {
                    continue;
                }

                $workflows = $pengajuan->layanan->workflows->sortBy('urutan')->values();
                $existingPwByLw = $pengajuan->workflowData->keyBy('layanan_workflow_id');

                $activeSlug = match ($pengajuan->status) {
                    'draft' => 'pengajuan-berkas',
                    'submitted' => 'telaah-kelayakan',
                    'under_review' => 'telaah-kelayakan',
                    'rejected' => 'telaah-kelayakan',
                    'approved' => match (true) {
                        $pengajuan->layanan->slug === 'penonaktifan-aplikasi' => 'decommissioning',
                        ! $pengajuan->project => 'in_development',
                        in_array($pengajuan->project->status, ['live', 'inactive'], true) => 'live',
                        $pengajuan->project->status === 'deployment' => 'deployment',
                        $pengajuan->project->status === 'security_testing' => 'security_testing',
                        $pengajuan->project->status === 'functional_testing' => 'functional_testing',
                        default => 'in_development',
                    },
                    default => 'pengajuan-berkas',
                };

                $targetIndex = null;
                foreach ($workflows as $idx => $lw) {
                    if ($lw->workflow->slug === $activeSlug) {
                        $targetIndex = $idx;
                        break;
                    }
                }

                $project = $pengajuan->project;

                foreach ($workflows as $idx => $lw) {
                    if ($pengajuan->status === 'draft') {
                        $stepStatus = ($idx === 0) ? 'in_progress' : 'pending';
                    } elseif ($pengajuan->status === 'rejected') {
                        if ($idx === 0) {
                            $stepStatus = 'completed';
                        } elseif ($idx === 1) {
                            $stepStatus = 'rejected';
                        } else {
                            $stepStatus = 'pending';
                        }
                    } elseif ($activeSlug === 'live') {
                        $stepStatus = 'completed';
                    } elseif ($targetIndex !== null) {
                        if ($idx < $targetIndex) {
                            $stepStatus = 'completed';
                        } elseif ($idx === $targetIndex) {
                            $stepStatus = ($pengajuan->status === 'submitted') ? 'pending' : 'in_progress';
                        } else {
                            $stepStatus = 'pending';
                        }
                    } else {
                        $stepStatus = ($idx === 0) ? 'completed' : 'pending';
                    }

                    $completedBy = null;
                    $completedAt = null;
                    $catatan = null;
                    $wfSlug = $lw->workflow->slug;

                    if ($stepStatus === 'completed') {
                        $completedAt = $pengajuan->created_at?->copy()->addDays($idx * 2) ?? $now;
                        $completedBy = match ($wfSlug) {
                            'pengajuan-berkas' => $opdUserByInstansi[$pengajuan->instansi_id] ?? null,
                            'telaah-kelayakan' => $pengajuan->dinilai_oleh ?? $adminAptikaId,
                            'in_development' => $project?->tim->first()?->user_id ?? $tidakTerdataId,
                            'functional_testing' => $project?->testingAplikasi->first()?->penguji_id ?? $adminAptikaId,
                            'security_testing' => $project?->pengujianKeamanan->first()?->user_id ?? $adminPersandianId,
                            'deployment', 'decommissioning' => $project?->hostingAplikasi?->user_id ?? $adminInfrastrukturId,
                            default => null,
                        };
                        if ($wfSlug === 'telaah-kelayakan') {
                            $catatan = $pengajuan->catatan_penilaian;
                        }
                    } elseif ($stepStatus === 'rejected') {
                        $completedBy = $pengajuan->dinilai_oleh ?? $adminAptikaId;
                        $completedAt = $pengajuan->tanggal_penilaian ?? $now;
                        $catatan = $pengajuan->catatan_penilaian;
                    }

                    $existingPw = $existingPwByLw->get($lw->id);
                    if ($existingPw) {
                        $existingPw->update([
                            'status' => $stepStatus,
                            'completed_by' => $completedBy,
                            'completed_at' => $completedAt,
                            'catatan' => $catatan,
                        ]);
                    } else {
                        $pwToInsert[] = [
                            'pengajuan_id' => $pengajuan->id,
                            'layanan_workflow_id' => $lw->id,
                            'status' => $stepStatus,
                            'completed_by' => $completedBy,
                            'completed_at' => $completedAt,
                            'catatan' => $catatan,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach ($lw->workflow->fields as $field) {
                        $val = null;
                        $filePath = null;
                        $namaAsli = null;
                        $ukuranFile = null;

                        if ($field->tipe === 'checklist') {
                            $val = ($pengajuan->status !== 'draft') ? '1' : null;
                        } elseif ($field->tipe === 'file_upload' && $field->master_dokumen_id) {
                            $dok = $pengajuan->dokumen->firstWhere('master_dokumen_id', $field->master_dokumen_id);
                            if ($dok) {
                                $filePath = $dok->file_path;
                                $namaAsli = $dok->nama_file_asli;
                                $ukuranFile = $dok->ukuran_file;
                                $val = $dok->file_path;
                            }
                        }

                        if ($val || $filePath) {
                            $fieldPlans[] = [
                                'pengajuan_id' => $pengajuan->id,
                                'layanan_workflow_id' => $lw->id,
                                'workflow_field_id' => $field->id,
                                'value' => $val,
                                'file_path' => $filePath,
                                'nama_file_asli' => $namaAsli,
                                'ukuran_file' => $ukuranFile,
                            ];
                        }
                    }
                }

                if ($project && ! $project->current_workflow_id) {
                    $activeLw = $workflows->firstWhere('workflow.slug', $activeSlug);
                    if (! $activeLw && $activeSlug === 'live') {
                        $activeLw = $workflows->last();
                    }
                    if ($activeLw) {
                        $projectWorkflowUpdates[$activeLw->id][] = $project->id;
                    }
                }
            }

            foreach (array_chunk($pwToInsert, 500) as $chunk) {
                PengajuanWorkflowData::insert($chunk);
            }

            if (! empty($fieldPlans)) {
                $pengajuanIds = $pengajuans->pluck('id')->all();
                $pwIdByComposite = PengajuanWorkflowData::whereIn('pengajuan_id', $pengajuanIds)
                    ->get(['id', 'pengajuan_id', 'layanan_workflow_id'])
                    ->keyBy(fn ($pw) => $pw->pengajuan_id.'|'.$pw->layanan_workflow_id);

                $existingFieldKeys = PengajuanFieldData::whereIn('pengajuan_workflow_data_id', $pwIdByComposite->pluck('id')->all())
                    ->get(['pengajuan_workflow_data_id', 'workflow_field_id'])
                    ->mapWithKeys(fn ($fd) => [$fd->pengajuan_workflow_data_id.'|'.$fd->workflow_field_id => true])
                    ->all();

                $fieldToInsert = [];
                foreach ($fieldPlans as $plan) {
                    $pw = $pwIdByComposite->get($plan['pengajuan_id'].'|'.$plan['layanan_workflow_id']);
                    if (! $pw) {
                        continue;
                    }

                    $fKey = $pw->id.'|'.$plan['workflow_field_id'];
                    if (! isset($existingFieldKeys[$fKey])) {
                        $existingFieldKeys[$fKey] = true;
                        $fieldToInsert[] = [
                            'pengajuan_workflow_data_id' => $pw->id,
                            'workflow_field_id' => $plan['workflow_field_id'],
                            'value' => $plan['value'],
                            'file_path' => $plan['file_path'],
                            'nama_file_asli' => $plan['nama_file_asli'],
                            'ukuran_file' => $plan['ukuran_file'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                foreach (array_chunk($fieldToInsert, 500) as $chunk) {
                    PengajuanFieldData::insert($chunk);
                }
            }

            foreach ($projectWorkflowUpdates as $activeLwId => $projIds) {
                foreach (array_chunk($projIds, 500) as $chunk) {
                    Project::whereIn('id', $chunk)->update(['current_workflow_id' => $activeLwId]);
                }
            }
        });
    }
}
