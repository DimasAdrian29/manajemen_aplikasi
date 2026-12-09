<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'pengajuan_id',
    'aplikasi_id',
    'nama_project',
    'tanggal_mulai',
    'tanggal_selesai',
    'progres_total',
    'status',
    'current_workflow_id',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $table = 'project';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'progres_total' => 'integer',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function aplikasi(): BelongsTo
    {
        return $this->belongsTo(Aplikasi::class);
    }

    public function tim(): HasMany
    {
        return $this->hasMany(TimProject::class);
    }

    public function dokumenPerancangan(): HasMany
    {
        return $this->hasMany(DokumenPerancangan::class);
    }

    public function pengujianKeamanan(): HasMany
    {
        return $this->hasMany(PengujianKeamanan::class);
    }

    public function testingAplikasi(): HasMany
    {
        return $this->hasMany(TestingAplikasi::class);
    }

    public function hostingAplikasi(): HasOne
    {
        return $this->hasOne(HostingAplikasi::class);
    }

    public function penundaan(): HasMany
    {
        return $this->hasMany(Penundaan::class);
    }

    public function tahapan(): HasMany
    {
        return $this->hasMany(TahapanProject::class);
    }

    public function rapat(): HasMany
    {
        return $this->hasMany(RapatProject::class);
    }

    public function currentWorkflow(): BelongsTo
    {
        return $this->belongsTo(LayananWorkflow::class, 'current_workflow_id');
    }

    /**
     * Scope proyek yang memerlukan tindakan/antrean tugas aktif sesuai peran dan penugasan pengguna.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeAssignedToUserTasks(Builder $query, User $user): Builder
    {
        $query->whereNotNull('current_workflow_id')
            ->where('status', '!=', 'live');

        if ($user->hasRole('superadmin')) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            // 1. Tim Pengembang (ketua_tim / anggota_tim):
            // WAJIB terdaftar sebagai personil pada proyek tersebut!
            if ($user->hasRole('ketua_tim') || $user->hasRole('anggota_tim')) {
                $q->orWhere(function (Builder $devQ) use ($user) {
                    $devQ->whereHas('tim', fn ($t) => $t->where('user_id', $user->id))
                        ->where(function (Builder $statusQ) {
                            $statusQ->whereHas('currentWorkflow.workflow.role', function ($rQ) {
                                $rQ->whereIn('name', ['ketua_tim', 'anggota_tim']);
                            })
                                ->orWhereIn('status', ['initiated', 'in_development']);
                        });
                });
            }

            // 2. OPD: Proyek yang memerlukan aksi dari OPD terkait dan milik instansinya
            if ($user->hasRole('opd') && $user->instansi_id) {
                $q->orWhere(function (Builder $opdQ) use ($user) {
                    $opdQ->whereHas('currentWorkflow.workflow.role', fn ($rQ) => $rQ->where('name', 'opd'))
                        ->where(function (Builder $instQ) use ($user) {
                            $instQ->whereHas('aplikasi', fn ($a) => $a->where('instansi_id', $user->instansi_id))
                                ->orWhereHas('pengajuan', fn ($p) => $p->where('instansi_id', $user->instansi_id));
                        });
                });
            }

            // 3. Verifikator Teknis / Admin Dinas (admin_aptika, admin_persandian, admin_infrastruktur)
            $adminRoles = array_intersect($user->roles->pluck('name')->toArray(), [
                'admin_aptika',
                'admin_persandian',
                'admin_infrastruktur',
            ]);

            if (! empty($adminRoles)) {
                $q->orWhere(function (Builder $adminQ) use ($adminRoles) {
                    $adminQ->whereHas('currentWorkflow.workflow.role', function ($rQ) use ($adminRoles) {
                        $rQ->whereIn('name', $adminRoles);
                    });
                });
            }
        });
    }
}
