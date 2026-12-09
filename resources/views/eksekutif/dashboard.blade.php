@extends('layouts.eksekutif')

@section('title', 'Executive Dashboard')
@section('page-title', 'Executive Dashboard Pimpinan')
@section('breadcrumb', 'Overview')

@section('content')
<div class="space-y-8">

    <!-- Executive Welcome Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-[#0D47A1] via-[#1565C0] to-slate-900 p-6 sm:p-8 text-white shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6 border border-blue-900/40">
        <div class="space-y-2">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-white/20 text-white border border-white/20">
                    {{ $isKadis ? 'Level Pimpinan Tertinggi Daerah' : 'Level Pimpinan Bidang Teknis' }}
                </span>
                <span class="text-xs text-blue-100 font-medium">SIMBANGDA Provinsi Riau</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black tracking-tight">
                Selamat Datang, {{ auth()->user()->name }}
            </h2>
            <p class="text-xs sm:text-sm text-blue-100/90 max-w-2xl leading-relaxed">
                @if ($isKadis)
                    Ringkasan makro portofolio digital, kesiapan tata kelola SPBE, dan sebaran sistem aplikasi seluruh Perangkat Daerah Pemerintah Provinsi Riau.
                @else
                    Monitoring operasional pembangunan aplikasi daerah, pengawasan mutu teknis APTIKA, evaluasi CSIRT, serta capaian target transformasi digital.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('eksekutif.project.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition flex items-center gap-1.5 backdrop-blur-xs">
                <span class="material-symbols-outlined text-[18px]">account_tree</span>
                <span>Portofolio Proyek</span>
            </a>
            <a href="{{ route('eksekutif.laporan.index') }}" class="px-4 py-2.5 rounded-xl bg-white hover:bg-blue-50 text-[#0D47A1] text-xs font-extrabold shadow-sm transition flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">print</span>
                <span>Cetak Ringkasan Eksekutif</span>
            </a>
        </div>
    </div>

    <!-- 4 Metrik Kartu Eksekutif -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- Kartu 1: Total Aplikasi Daerah -->
        <div class="p-5 sm:p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-slate-300 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Aplikasi Daerah</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">apps</span>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $totalAplikasi }}</div>
                <div class="flex items-center gap-2 mt-1.5 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        {{ $aplikasiAktif }} Aktif
                    </span>
                    <span>&bull;</span>
                    <span class="text-amber-600 font-semibold">{{ $aplikasiPengembangan }} Dev</span>
                </div>
            </div>
        </div>

        <!-- Kartu 2: Proyek Pengembangan Aktif -->
        <div class="p-5 sm:p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-slate-300 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Proyek Berjalan</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">engineering</span>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $projectsBerjalan }}</div>
                <div class="flex items-center gap-2 mt-1.5 text-xs text-slate-500">
                    <span class="font-semibold text-indigo-700">Rerata Capaian: {{ $avgProgres }}%</span>
                </div>
            </div>
        </div>

        <!-- Kartu 3: Proyek Live / Operasi -->
        <div class="p-5 sm:p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-slate-300 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Telah Go-Live</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $projectsLive }}</div>
                <div class="flex items-center gap-2 mt-1.5 text-xs text-slate-500">
                    <span class="text-emerald-700 font-medium">Operasional Penuh di OPD</span>
                </div>
            </div>
        </div>

        <!-- Kartu 4: Status Proyek Tertunda -->
        <div class="p-5 sm:p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-slate-300 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Proyek Tertunda</span>
                <span class="w-9 h-9 rounded-xl {{ $projectsTertunda > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-50 text-slate-600' }} flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">pause_circle</span>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black {{ $projectsTertunda > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $projectsTertunda }}</div>
                <div class="flex items-center gap-2 mt-1.5 text-xs text-slate-500">
                    <span>Pengawasan & Evaluasi Teknis APTIKA</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Layout Dua Kolom: Sebaran Portofolio & Widget Pimpinan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Kolom Kiri: Sebaran OPD & Layanan Pendaftaran (2/3) -->
        <div class="lg:col-span-2 space-y-8">

            <!-- Sebaran Aplikasi per OPD (Top Instansi) - Vertical Bar Chart -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-6">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-amber-600">bar_chart</span>
                            <span>Sebaran Aplikasi Berdasarkan Perangkat Daerah (OPD)</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Peringkat volume kepemilikan dan integrasi aplikasi daerah tertinggi</p>
                    </div>
                    <a href="{{ route('eksekutif.project.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">
                        Lihat Seluruh Portofolio
                    </a>
                </div>

                <div class="mt-6 pt-2">
                    <div class="flex items-end justify-between gap-2 sm:gap-4 h-48 px-2 pb-2 border-b-2 border-slate-200">
                        @forelse ($sebaranOpd as $index => $opd)
                            @php
                                $barHeight = $maxOpdCount > 0 ? round(($opd->aplikasi_count / $maxOpdCount) * 100) : 0;
                                $persenTotal = $totalAplikasi > 0 ? round(($opd->aplikasi_count / $totalAplikasi) * 100, 1) : 0;
                                $shortName = $opd->singkatan ?: \Illuminate\Support\Str::limit($opd->nama_instansi, 12);
                            @endphp
                            <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default">
                                <!-- Nilai di Atas Kolom Bar -->
                                <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                    <span class="text-xs font-black text-slate-900 group-hover:text-amber-600 transition-colors">
                                        {{ $opd->aplikasi_count }}
                                    </span>
                                    <span class="text-[9px] font-semibold text-amber-700 bg-amber-50 px-1 rounded border border-amber-200/60 leading-tight">
                                        {{ $persenTotal }}%
                                    </span>
                                </div>

                                <!-- Batang Kolom Vertikal -->
                                <div class="w-full max-w-[42px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                    <div class="w-full rounded-t-lg bg-gradient-to-t from-amber-600 via-amber-500 to-amber-400 group-hover:from-amber-500 group-hover:to-amber-300 transition-all duration-500 shadow-xs"
                                         style="height: {{ max(8, $barHeight) }}%;"></div>
                                </div>

                                <!-- Label OPD di Bawah Batang -->
                                <div class="w-full text-center mt-2 flex flex-col items-center">
                                    <span class="text-[10px] font-bold text-slate-700 truncate w-full group-hover:text-amber-700 transition-colors" title="{{ $opd->nama_instansi }}">
                                        {{ $shortName }}
                                    </span>
                                    <span class="text-[9px] font-semibold text-slate-400">#{{ $index + 1 }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-xs text-slate-400 py-6 w-full">
                                Belum ada data instansi yang tercatat.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Jenis Layanan Pendaftaran - Vertical Bar Chart -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-indigo-600">align_vertical_bottom</span>
                            <span>Jenis Layanan Pendaftaran</span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Statistik volume permohonan layanan SPBE (konfigurasi dinamis APTIKA)</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $totalPengajuan }} Pengajuan
                    </span>
                </div>

                <div class="mt-6 pt-2">
                    <div class="flex items-end justify-between gap-3 sm:gap-6 h-48 px-2 pb-2 border-b-2 border-slate-200">
                        @forelse ($distribusiPengajuan as $itemLayanan)
                            @php
                                $height = $maxPengajuan > 0 ? round(($itemLayanan->pengajuans_count / $maxPengajuan) * 100) : 0;
                                $warna = $itemLayanan->warna ?? '#0D47A1';
                            @endphp
                            <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default max-w-[140px]">
                                <!-- Nilai di Atas Kolom Bar -->
                                <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                    <span class="text-xs font-black text-slate-900">
                                        {{ $itemLayanan->pengajuans_count }}
                                    </span>
                                    <span class="text-[9px] font-semibold text-slate-500 bg-slate-50 px-1 rounded border border-slate-200/60 leading-tight">
                                        {{ $itemLayanan->persentase }}%
                                    </span>
                                </div>

                                <!-- Batang Kolom Vertikal -->
                                <div class="w-full max-w-[46px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                    <div class="w-full rounded-t-lg transition-all duration-500 shadow-xs group-hover:brightness-110"
                                         style="height: {{ max(8, $height) }}%; background-color: {{ $warna }};"></div>
                                </div>

                                <!-- Label Layanan & Ikon di Bawah Batang -->
                                <div class="w-full text-center mt-2 flex flex-col items-center">
                                    <span class="material-symbols-outlined text-[16px] mb-0.5" style="color: {{ $warna }}">
                                        {{ $itemLayanan->ikon ?? 'label' }}
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-700 truncate w-full text-center" title="{{ $itemLayanan->nama }}">
                                        {{ \Illuminate\Support\Str::limit($itemLayanan->nama, 16) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-slate-400 w-full">
                                Belum ada konfigurasi jenis layanan pendaftaran.
                            </div>
                        @endforelse

                        @if ($pengajuanTanpaLayananCount > 0)
                            @php
                                $heightTanpaLayanan = $maxPengajuan > 0 ? round(($pengajuanTanpaLayananCount / $maxPengajuan) * 100) : 0;
                            @endphp
                            <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default max-w-[140px]">
                                <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                    <span class="text-xs font-black text-slate-900">
                                        {{ $pengajuanTanpaLayananCount }}
                                    </span>
                                    <span class="text-[9px] font-semibold text-slate-500 bg-slate-50 px-1 rounded border border-slate-200/60 leading-tight">
                                        {{ $persenPengajuanTanpaLayanan }}%
                                    </span>
                                </div>
                                <div class="w-full max-w-[46px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                    <div class="w-full rounded-t-lg bg-slate-400 group-hover:bg-slate-500 transition-all duration-500 shadow-xs"
                                         style="height: {{ max(8, $heightTanpaLayanan) }}%;"></div>
                                </div>
                                <div class="w-full text-center mt-2 flex flex-col items-center">
                                    <span class="material-symbols-outlined text-[16px] text-slate-400 mb-0.5">
                                        inventory_2
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-500 truncate w-full text-center" title="Data Inventaris Awal">
                                        Inventaris Awal
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Distribusi Layanan & Agenda Rapat (1/3) -->
        <div class="space-y-6">

            <!-- Sebaran Layanan SPBE - Vertical Bar Chart -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-blue-600">bar_chart</span>
                            <span>Sebaran Layanan SPBE</span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Kategori fungsional aplikasi daerah</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                        {{ $totalLayananApp }} Aplikasi
                    </span>
                </div>

                @php
                    $hPublik = $maxSpbe > 0 ? round(($layananPublikCount / $maxSpbe) * 100) : 0;
                    $hPemerintahan = $maxSpbe > 0 ? round(($layananPemerintahanCount / $maxSpbe) * 100) : 0;
                    $hLainnya = $maxSpbe > 0 ? round(($layananLainnyaCount / $maxSpbe) * 100) : 0;
                @endphp
                <div class="mt-6 pt-2">
                    <div class="flex items-end justify-around gap-2 sm:gap-3 h-48 px-1 pb-2 border-b-2 border-slate-200">
                        <!-- Kolom 1: Layanan Publik -->
                        <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default max-w-[80px]">
                            <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                <span class="text-xs font-black text-slate-900 group-hover:text-blue-600 transition-colors">
                                    {{ $layananPublikCount }}
                                </span>
                                <span class="text-[9px] font-semibold text-blue-700 bg-blue-50 px-1 rounded border border-blue-200/50 leading-tight">
                                    {{ $persenPublik }}%
                                </span>
                            </div>
                            <div class="w-full max-w-[42px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                <div class="w-full rounded-t-lg bg-gradient-to-t from-blue-600 to-blue-400 group-hover:from-blue-500 group-hover:to-blue-300 transition-all duration-500 shadow-xs"
                                     style="height: {{ max(8, $hPublik) }}%;"></div>
                            </div>
                            <div class="w-full text-center mt-2 flex flex-col items-center">
                                <span class="material-symbols-outlined text-[16px] text-blue-600 mb-0.5">public</span>
                                <span class="text-[10px] font-bold text-slate-700 truncate w-full text-center">Publik</span>
                            </div>
                        </div>

                        <!-- Kolom 2: Administrasi Pemerintahan -->
                        <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default max-w-[80px]">
                            <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                <span class="text-xs font-black text-slate-900 group-hover:text-purple-600 transition-colors">
                                    {{ $layananPemerintahanCount }}
                                </span>
                                <span class="text-[9px] font-semibold text-purple-700 bg-purple-50 px-1 rounded border border-purple-200/50 leading-tight">
                                    {{ $persenPemerintahan }}%
                                </span>
                            </div>
                            <div class="w-full max-w-[42px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                <div class="w-full rounded-t-lg bg-gradient-to-t from-purple-600 to-purple-400 group-hover:from-purple-500 group-hover:to-purple-300 transition-all duration-500 shadow-xs"
                                     style="height: {{ max(8, $hPemerintahan) }}%;"></div>
                            </div>
                            <div class="w-full text-center mt-2 flex flex-col items-center">
                                <span class="material-symbols-outlined text-[16px] text-purple-600 mb-0.5">account_balance</span>
                                <span class="text-[10px] font-bold text-slate-700 truncate w-full text-center">Pemerintah</span>
                            </div>
                        </div>

                        <!-- Kolom 3: Belum Terkategori -->
                        <div class="flex-1 flex flex-col items-center h-full justify-end group cursor-default max-w-[80px]">
                            <div class="flex flex-col items-center mb-1.5 transition-transform duration-200 group-hover:-translate-y-1">
                                <span class="text-xs font-black text-slate-900 group-hover:text-slate-600 transition-colors">
                                    {{ $layananLainnyaCount }}
                                </span>
                                <span class="text-[9px] font-semibold text-slate-600 bg-slate-50 px-1 rounded border border-slate-200/50 leading-tight">
                                    {{ $persenLainnya }}%
                                </span>
                            </div>
                            <div class="w-full max-w-[42px] bg-slate-100 rounded-t-xl overflow-hidden flex items-end h-32 p-0.5 shadow-inner">
                                <div class="w-full rounded-t-lg bg-gradient-to-t from-slate-500 to-slate-400 group-hover:from-slate-400 group-hover:to-slate-300 transition-all duration-500 shadow-xs"
                                     style="height: {{ max(8, $hLainnya) }}%;"></div>
                            </div>
                            <div class="w-full text-center mt-2 flex flex-col items-center">
                                <span class="material-symbols-outlined text-[16px] text-slate-400 mb-0.5">help_outline</span>
                                <span class="text-[10px] font-bold text-slate-500 truncate w-full text-center">Lainnya</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Agenda Rapat Koordinasi Mendatang -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-6">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-indigo-600">event_upcoming</span>
                        <span>Agenda Rapat Koordinasi</span>
                    </h3>
                </div>

                <div class="space-y-3 mt-4">
                    @forelse ($rapatMendatang as $rapat)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-900">{{ $rapat->nama_rapat }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[14px] text-indigo-600">schedule</span>
                                <span>{{ $rapat->waktu_rapat->format('d M Y - H:i') }} WIB</span>
                            </div>
                            <div class="text-[11px] text-slate-400 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[14px]">location_on</span>
                                <span>{{ $rapat->tempat_rapat ?? 'Ruang Rapat APTIKA' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-slate-400">
                            Belum ada jadwal rapat koordinasi terdekat.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
