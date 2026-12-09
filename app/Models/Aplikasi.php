<?php

namespace App\Models;

use Database\Factories\AplikasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable(['instansi_id', 'pengembang', 'nama_aplikasi', 'deskripsi', 'url_aplikasi', 'status', 'jenis_layanan', 'platform'])]
class Aplikasi extends Model
{
    /** @use HasFactory<AplikasiFactory> */
    use HasFactory;

    public const STATUS = [
        'aktif' => 'Aktif',
        'pengembangan' => 'Pengembangan',
        'nonaktif' => 'Nonaktif',
    ];

    public const JENIS_LAYANAN = [
        'publik' => 'Publik',
        'pemerintahan' => 'Pemerintahan',
    ];

    public const PLATFORM = [
        'web' => 'Web',
        'mobile' => 'Mobile',
        'desktop' => 'Desktop',
        'web_mobile' => 'Web & Mobile',
    ];

    protected $table = 'aplikasi';

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class)->latestOfMany();
    }

    public function hostingAplikasi(): HasOneThrough
    {
        return $this->hasOneThrough(HostingAplikasi::class, Project::class);
    }

    /**
     * Sinkronkan entitas aplikasi publik dari catatan inventaris aplikasi daerah.
     */
    public static function sinkronDariInventaris(
        InventarisAplikasi $inventaris,
        ?string $namaLama = null,
        ?int $instansiLamaId = null
    ): ?self {
        if (! $inventaris->instansi_id) {
            return null;
        }

        $lookupNama = $namaLama ?? $inventaris->nama_aplikasi;
        $lookupInstansi = $instansiLamaId ?? $inventaris->instansi_id;

        $aplikasi = self::where('nama_aplikasi', $lookupNama)
            ->where('instansi_id', $lookupInstansi)
            ->first() ?? new self;

        $aplikasi->fill([
            'instansi_id' => $inventaris->instansi_id,
            'pengembang' => $inventaris->pengembang ?? $aplikasi->pengembang,
            'nama_aplikasi' => $inventaris->nama_aplikasi,
            'deskripsi' => $inventaris->deskripsi ?: $inventaris->fungsi_menu ?: ($aplikasi->deskripsi ?: 'Aplikasi layanan Pemerintah Provinsi Riau'),
            'url_aplikasi' => $inventaris->url ?: $aplikasi->url_aplikasi,
            'status' => match ($inventaris->status) {
                'tidak_aktif', 'diganti' => 'nonaktif',
                default => $inventaris->status_pengembangan === 'on_progress' ? 'pengembangan' : 'aktif',
            },
            'jenis_layanan' => $inventaris->jenis_layanan ?? $aplikasi->jenis_layanan,
            'platform' => $inventaris->platform ?? $aplikasi->platform,
        ]);

        $aplikasi->save();

        return $aplikasi;
    }

    /**
     * Kembalikan tautan domain aman berskema http/https atau null bila tidak valid/belum tersedia.
     */
    public function publicDomainUrl(): ?string
    {
        $raw = trim((string) ($this->url_aplikasi ?: $this->hostingAplikasi?->url_aplikasi ?: $this->hostingAplikasi?->nama_domain));

        if ($raw === '') {
            return null;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $raw) === 1 && preg_match('/^https?:\/\//i', $raw) !== 1) {
            return null;
        }

        $normalized = preg_match('/^https?:\/\//i', $raw) === 1 ? $raw : 'https://'.$raw;
        $parsed = parse_url($normalized);

        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        if (! in_array(strtolower((string) ($parsed['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }

        return $normalized;
    }

    /**
     * Kembalikan label ringkas host/domain untuk ditampilkan di antarmuka publik.
     */
    public function publicDomainLabel(): ?string
    {
        $url = $this->publicDomainUrl();

        if ($url === null) {
            return null;
        }

        $parsed = parse_url($url);
        $host = (string) ($parsed['host'] ?? '');
        $path = rtrim((string) ($parsed['path'] ?? ''), '/');

        return $host !== '' ? $host.$path : null;
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function jenisLayananLabel(): ?string
    {
        return $this->jenis_layanan ? (self::JENIS_LAYANAN[$this->jenis_layanan] ?? ucfirst($this->jenis_layanan)) : null;
    }

    public function platformLabel(): ?string
    {
        return $this->platform ? (self::PLATFORM[$this->platform] ?? ucfirst($this->platform)) : null;
    }
}
