<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'no_hp', 'jabatan', 'telegram_id', 'password', 'instansi_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke Instansi (untuk OPD)
     */
    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    /**
     * Relasi ke penugasan tim proyek
     */
    public function timProjects(): HasMany
    {
        return $this->hasMany(TimProject::class);
    }

    /**
     * Relasi ke rapat yang dibuat/diselenggarakan oleh user
     */
    public function rapatDibuat(): HasMany
    {
        return $this->hasMany(RapatProject::class, 'dibuat_oleh');
    }

    /**
     * Relasi ke daftar undangan rapat yang diterima user (model PesertaRapat)
     */
    public function undanganRapat(): HasMany
    {
        return $this->hasMany(PesertaRapat::class, 'user_id');
    }

    /**
     * Relasi langsung Many-to-Many ke RapatProject yang diikuti user
     */
    public function rapatDiikuti(): BelongsToMany
    {
        return $this->belongsToMany(RapatProject::class, 'peserta_rapat', 'user_id', 'rapat_project_id')
            ->withPivot('status_kehadiran', 'notifikasi_dikirim_at', 'reminder_dikirim_at')
            ->withTimestamps();
    }

    /**
     * Dapatkan URL route dashboard sesuai peran dan hak akses (RBAC Dinamis).
     */
    public function dashboardRoute(): string
    {
        $roleNames = $this->roles->pluck('name')->toArray();

        // 1. Prioritas Utama: Peran Bawaan Sistem
        if (in_array('superadmin', $roleNames, true)) {
            return route('superadmin.dashboard');
        }

        if (in_array('admin_aptika', $roleNames, true)) {
            return route('aptika.dashboard');
        }

        if (in_array('admin_infrastruktur', $roleNames, true)) {
            return route('infrastruktur.dashboard');
        }

        if (in_array('admin_persandian', $roleNames, true)) {
            return route('persandian.dashboard');
        }

        if (in_array('opd', $roleNames, true)) {
            return route('opd.dashboard');
        }

        if (in_array('kepala_bidang', $roleNames, true) || in_array('kepala_dinas', $roleNames, true)) {
            return route('eksekutif.dashboard');
        }

        if (in_array('ketua_tim', $roleNames, true) || in_array('anggota_tim', $roleNames, true)) {
            return route('tim.dashboard');
        }

        // 2. Evaluasi Dinamis Berdasarkan Hak Akses Aktif (Untuk Peran Kustom Baru)
        if ($this->can('eksekutif.dashboard.view')) {
            return route('eksekutif.dashboard');
        }

        if ($this->canAny(['pengajuan.review', 'testing.fungsional.view'])) {
            return route('aptika.dashboard');
        }

        if ($this->canAny(['infra.deployment.view', 'infra.hosting.view', 'infra.decommission.view'])) {
            return route('infrastruktur.dashboard');
        }

        if ($this->canAny(['security.audit.view', 'security.audit.create'])) {
            return route('persandian.dashboard');
        }

        if ($this->canAny(['project.update_progres', 'project.upload_dokumen', 'rapat.view'])) {
            return route('tim.dashboard');
        }

        if ($this->canAny(['pengajuan.create', 'pengajuan.view'])) {
            return route('opd.dashboard');
        }

        if ($this->canAny(['rbac.user.view', 'rbac.role.view', 'rbac.matrix.manage'])) {
            return route('superadmin.dashboard');
        }

        if ($this->can('master.instansi.view')) {
            return route('superadmin.instansi.index');
        }

        if ($this->can('project.view')) {
            return route('aptika.project.index');
        }

        if ($this->can('master.aplikasi.view')) {
            return route('opd.aplikasi.index');
        }

        return route('login');
    }

    /**
     * Dapatkan layout blade yang sesuai dengan peran user.
     */
    public function userLayout(): string
    {
        $roleNames = $this->roles->pluck('name')->toArray();

        if (in_array('superadmin', $roleNames, true)) {
            return 'layouts.admin';
        }
        if (in_array('admin_aptika', $roleNames, true)) {
            return 'layouts.aptika';
        }
        if (in_array('admin_infrastruktur', $roleNames, true)) {
            return 'layouts.infrastruktur';
        }
        if (in_array('admin_persandian', $roleNames, true)) {
            return 'layouts.persandian';
        }
        if (in_array('opd', $roleNames, true)) {
            return 'layouts.opd';
        }
        if (in_array('ketua_tim', $roleNames, true) || in_array('anggota_tim', $roleNames, true)) {
            return 'layouts.tim';
        }
        if (in_array('kepala_bidang', $roleNames, true) || in_array('kepala_dinas', $roleNames, true)) {
            return 'layouts.eksekutif';
        }

        return 'layouts.aptika';
    }

    /**
     * Hitung total antrean tugas alur kerja yang sedang menunggu tindakan dari user aktif.
     */
    public function pendingWorkflowTasksCount(): int
    {
        $userRoleIds = $this->roles->pluck('id')->toArray();
        $isSuperadmin = $this->hasRole('superadmin');

        $countPengajuan = 0;

        // 1. Antrean Berkas Permohonan Masuk
        if ($isSuperadmin || $this->hasRole('admin_aptika')) {
            $countPengajuan += Pengajuan::query()
                ->where(function ($q) {
                    $q->whereIn('status', ['submitted', 'under_review'])
                        ->orWhere(function ($approvedQ) {
                            $approvedQ->where('status', 'approved')
                                ->whereIn('jenis_pengajuan', ['new_app', 'app_development'])
                                ->doesntHave('project');
                        });
                })
                ->count();
        }

        if ($isSuperadmin || $this->hasRole('admin_infrastruktur')) {
            $countPengajuan += Pengajuan::query()
                ->where('status', 'approved')
                ->where(function ($q) {
                    $q->where('jenis_pengajuan', 'app_deactivation')
                        ->orWhereHas('layanan', fn ($l) => $l->where('slug', 'penonaktifan-aplikasi'));
                })
                ->whereHas('aplikasi', fn ($a) => $a->where('status', '!=', 'nonaktif'))
                ->count();
        }

        // 2. Antrean Tahapan Proyek Berjalan (Project Lifecycle)
        $projectQuery = Project::assignedToUserTasks($this);

        return $countPengajuan + $projectQuery->count();
    }

    /**
     * Dapatkan ringkasan daftar tugas alur kerja yang belum diselesaikan user aktif.
     *
     * @return array{total: int, items: array<int, array{judul: string, tahapan: string, url: string}>}
     */
    public function getPendingWorkflowTasksSummary(int $limit = 5): array
    {
        $userRoleIds = $this->roles->pluck('id')->toArray();
        $isSuperadmin = $this->hasRole('superadmin');

        $items = [];
        $totalPengajuan = 0;

        // 1. Antrean Berkas Permohonan Masuk
        if ($isSuperadmin || $this->hasRole('admin_aptika')) {
            $aptikaPengajuans = Pengajuan::with('instansi')
                ->where(function ($q) {
                    $q->whereIn('status', ['submitted', 'under_review'])
                        ->orWhere(function ($approvedQ) {
                            $approvedQ->where('status', 'approved')
                                ->whereIn('jenis_pengajuan', ['new_app', 'app_development'])
                                ->doesntHave('project');
                        });
                })
                ->latest()
                ->get();

            $totalPengajuan += $aptikaPengajuans->count();

            foreach ($aptikaPengajuans as $p) {
                if (count($items) < $limit) {
                    $labelTahapan = $p->status === 'approved' ? 'Inisiasi Proyek Baru' : 'Telaah Berkas Usulan';
                    $items[] = [
                        'judul' => $p->nama_aplikasi.($p->kode_pengajuan ? " ({$p->kode_pengajuan})" : ''),
                        'tahapan' => $labelTahapan,
                        'url' => route('aptika.pengajuan.show', $p),
                    ];
                }
            }
        }

        if ($isSuperadmin || $this->hasRole('admin_infrastruktur')) {
            $infraPengajuans = Pengajuan::with('instansi')
                ->where('status', 'approved')
                ->where(function ($q) {
                    $q->where('jenis_pengajuan', 'app_deactivation')
                        ->orWhereHas('layanan', fn ($l) => $l->where('slug', 'penonaktifan-aplikasi'));
                })
                ->whereHas('aplikasi', fn ($a) => $a->where('status', '!=', 'nonaktif'))
                ->latest()
                ->get();

            $totalPengajuan += $infraPengajuans->count();

            foreach ($infraPengajuans as $p) {
                if (count($items) < $limit) {
                    $items[] = [
                        'judul' => $p->nama_aplikasi.($p->kode_pengajuan ? " ({$p->kode_pengajuan})" : ''),
                        'tahapan' => 'Eksekusi Penonaktifan Server',
                        'url' => route('infrastruktur.penonaktifan.index'),
                    ];
                }
            }
        }

        // 2. Antrean Tahapan Proyek Berjalan (Project Lifecycle)
        $projectQuery = Project::with([
            'currentWorkflow.workflow',
            'aplikasi',
        ])->assignedToUserTasks($this);

        $totalProjects = $projectQuery->count();

        $activeProjects = $projectQuery->latest('updated_at')->take($limit)->get();
        foreach ($activeProjects as $proj) {
            if (count($items) < $limit) {
                $wfName = $proj->currentWorkflow?->workflow?->nama ?? ucfirst($proj->status);
                $items[] = [
                    'judul' => $proj->nama_project,
                    'tahapan' => $wfName,
                    'url' => route('workflow.task.show', $proj),
                ];
            }
        }

        return [
            'total' => $totalPengajuan + $totalProjects,
            'items' => $items,
        ];
    }
}
