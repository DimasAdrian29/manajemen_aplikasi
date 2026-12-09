<?php

namespace App\Http\Controllers;

use App\Models\Aplikasi;
use App\Models\Instansi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicAplikasiController extends Controller
{
    /**
     * Tampilkan halaman direktori aplikasi publik di luar autentikasi.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $instansiId = $request->integer('instansi_id') ?: null;

        $rawStatus = (string) $request->query('status', '');
        $status = array_key_exists($rawStatus, Aplikasi::STATUS) ? $rawStatus : '';

        $rawJenisLayanan = (string) $request->query('jenis_layanan', '');
        $jenisLayanan = array_key_exists($rawJenisLayanan, Aplikasi::JENIS_LAYANAN) ? $rawJenisLayanan : '';

        $rawPlatform = (string) $request->query('platform', '');
        $platform = array_key_exists($rawPlatform, Aplikasi::PLATFORM) ? $rawPlatform : '';

        $aplikasis = Aplikasi::query()
            ->select([
                'id',
                'instansi_id',
                'pengembang',
                'nama_aplikasi',
                'deskripsi',
                'url_aplikasi',
                'status',
                'jenis_layanan',
                'platform',
                'created_at',
            ])
            ->with([
                'instansi:id,nama_instansi',
                'hostingAplikasi',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nama_aplikasi', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('pengembang', 'like', "%{$search}%")
                        ->orWhere('url_aplikasi', 'like', "%{$search}%")
                        ->orWhereHas('instansi', fn ($instansiQuery) => $instansiQuery->where('nama_instansi', 'like', "%{$search}%"))
                        ->orWhereHas('hostingAplikasi', function ($hostingQuery) use ($search): void {
                            $hostingQuery->where('nama_domain', 'like', "%{$search}%")
                                ->orWhere('url_aplikasi', 'like', "%{$search}%");
                        });
                });
            })
            ->when($instansiId, fn ($query) => $query->where('instansi_id', $instansiId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($jenisLayanan !== '', fn ($query) => $query->where('jenis_layanan', $jenisLayanan))
            ->when($platform !== '', function ($query) use ($platform): void {
                if (in_array($platform, ['web', 'mobile'], true)) {
                    $query->whereIn('platform', [$platform, 'web_mobile']);
                } else {
                    $query->where('platform', $platform);
                }
            })
            ->orderByRaw("CASE status WHEN 'aktif' THEN 1 WHEN 'pengembangan' THEN 2 ELSE 3 END")
            ->orderBy('nama_aplikasi')
            ->paginate(12)
            ->withQueryString();

        $instansis = Instansi::query()
            ->whereHas('aplikasi')
            ->orderBy('nama_instansi')
            ->get(['id', 'nama_instansi']);

        $ringkasan = [
            'total' => Aplikasi::count(),
            'aktif' => Aplikasi::where('status', 'aktif')->count(),
        ];

        $hasActiveFilter = $search !== '' || $instansiId !== null || $status !== '' || $jenisLayanan !== '' || $platform !== '';

        return view('public.aplikasi.index', compact(
            'aplikasis',
            'instansis',
            'ringkasan',
            'search',
            'instansiId',
            'status',
            'jenisLayanan',
            'platform',
            'hasActiveFilter'
        ));
    }
}
