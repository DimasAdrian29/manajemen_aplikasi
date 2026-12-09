<?php

namespace App\Http\Controllers\Eksekutif;

use App\Http\Controllers\Controller;
use App\Models\Aplikasi;
use App\Models\Instansi;
use App\Models\InventarisAplikasi;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Penundaan;
use App\Models\Project;
use App\Models\RapatProject;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor eksekutif pimpinan (Kadis & Kabid).
     */
    public function index(): View
    {
        $user = auth()->user();
        $isKadis = $user->hasRole('kepala_dinas');
        $isKabid = $user->hasRole('kepala_bidang');

        // Statistik Makro Aplikasi Daerah
        $totalAplikasi = Aplikasi::count();
        $aplikasiAktif = Aplikasi::where('status', 'aktif')->count();
        $aplikasiPengembangan = Aplikasi::where('status', 'pengembangan')->count();
        $aplikasiNonaktif = Aplikasi::where('status', 'nonaktif')->count();

        // Statistik Portofolio Proyek
        $totalProjects = Project::count();
        $projectsBerjalan = Project::whereIn('status', [
            'in_development',
            'functional_testing',
            'security_testing',
            'deployment',
        ])->count();
        $projectsLive = Project::where('status', 'live')->count();
        $projectsTertunda = Project::where('status', 'delayed')->count();

        // Rata-rata Progres Proyek Aktif
        $avgProgres = (int) round(Project::whereIn('status', [
            'in_development',
            'functional_testing',
            'security_testing',
            'deployment',
        ])->avg('progres_total') ?? 0);

        // Permohonan Penundaan Terdaftar (hanya hitungan statistik, tanpa alur aksi pimpinan)
        $penundaanPendingCount = Penundaan::where('status', 'diajukan')->count();

        // Grafik A: Distribusi Aplikasi Berdasarkan Jenis Layanan (Inventaris)
        $layananPublikCount = InventarisAplikasi::where('jenis_layanan', 'publik')->count();
        $layananPemerintahanCount = InventarisAplikasi::where('jenis_layanan', 'pemerintahan')->count();
        $layananLainnyaCount = InventarisAplikasi::where(function ($q) {
            $q->whereNull('jenis_layanan')
                ->orWhereNotIn('jenis_layanan', ['publik', 'pemerintahan']);
        })->count();
        $totalLayananApp = $layananPublikCount + $layananPemerintahanCount + $layananLainnyaCount;
        $persenPublik = $totalLayananApp > 0 ? round(($layananPublikCount / $totalLayananApp) * 100, 1) : 0;
        $persenPemerintahan = $totalLayananApp > 0 ? round(($layananPemerintahanCount / $totalLayananApp) * 100, 1) : 0;
        $persenLainnya = $totalLayananApp > 0 ? round(($layananLainnyaCount / $totalLayananApp) * 100, 1) : 0;
        $maxSpbe = max($layananPublikCount, $layananPemerintahanCount, $layananLainnyaCount, 1);

        // Grafik B: Distribusi Pengajuan Berdasarkan Jenis Layanan Pendaftaran (Dinamis sesuai custom APTIKA)
        $distribusiPengajuan = Layanan::withCount('pengajuans')
            ->orderBy('urutan')
            ->get();
        $pengajuanTanpaLayananCount = Pengajuan::whereNull('layanan_id')->count();
        $totalPengajuan = Pengajuan::count();
        $maxPengajuan = max((int) ($distribusiPengajuan->max('pengajuans_count') ?? 0), $pengajuanTanpaLayananCount, 1);

        $distribusiPengajuan->each(function ($item) use ($totalPengajuan) {
            $item->persentase = $totalPengajuan > 0 ? round(($item->pengajuans_count / $totalPengajuan) * 100, 1) : 0;
        });
        $persenPengajuanTanpaLayanan = $totalPengajuan > 0 ? round(($pengajuanTanpaLayananCount / $totalPengajuan) * 100, 1) : 0;

        // Sebaran Aplikasi per OPD (Top 6 Instansi)
        $sebaranOpd = Instansi::withCount('aplikasi')
            ->orderByDesc('aplikasi_count')
            ->take(6)
            ->get();
        $maxOpdCount = (int) ($sebaranOpd->max('aplikasi_count') ?: 1);

        // Agenda Rapat Koordinasi Mendatang
        $rapatMendatang = RapatProject::with(['project.aplikasi'])
            ->where('waktu_rapat', '>=', now()->subHours(2))
            ->orderBy('waktu_rapat')
            ->take(4)
            ->get();

        return view('eksekutif.dashboard', compact(
            'isKadis',
            'isKabid',
            'totalAplikasi',
            'aplikasiAktif',
            'aplikasiPengembangan',
            'aplikasiNonaktif',
            'totalProjects',
            'projectsBerjalan',
            'projectsLive',
            'projectsTertunda',
            'avgProgres',
            'penundaanPendingCount',
            'layananPublikCount',
            'layananPemerintahanCount',
            'layananLainnyaCount',
            'totalLayananApp',
            'persenPublik',
            'persenPemerintahan',
            'persenLainnya',
            'maxSpbe',
            'distribusiPengajuan',
            'pengajuanTanpaLayananCount',
            'totalPengajuan',
            'persenPengajuanTanpaLayanan',
            'maxPengajuan',
            'sebaranOpd',
            'maxOpdCount',
            'rapatMendatang'
        ));
    }
}
