@extends('layouts.eksekutif')

@section('title', 'Portofolio & Katalog Aplikasi Daerah')
@section('page-title', 'Portofolio & Pengawasan Aplikasi Daerah')
@section('breadcrumb', 'Portofolio Aplikasi')

@section('content')
<div class="space-y-6">

    <!-- Filter & Search Bar -->
    <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <form method="GET" action="{{ route('eksekutif.project.index') }}" class="flex flex-wrap items-center gap-3 flex-1">
            <div class="relative flex-1 min-w-[240px]">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama aplikasi, proyek, atau OPD..." class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]">
            </div>

            <select name="status" onchange="this.form.submit()" class="py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1] cursor-pointer">
                <option value="">Semua Status Siklus Hidup</option>
                <option value="in_development" {{ request('status') === 'in_development' ? 'selected' : '' }}>Tahap Pengembangan</option>
                <option value="testing" {{ in_array(request('status'), ['testing', 'functional_testing', 'security_testing']) ? 'selected' : '' }}>Uji QA / CSIRT</option>
                <option value="deployment" {{ request('status') === 'deployment' ? 'selected' : '' }}>Tahap Deployment</option>
                <option value="live" {{ request('status') === 'live' ? 'selected' : '' }}>Telah Go-Live</option>
                <option value="delayed" {{ request('status') === 'delayed' ? 'selected' : '' }}>Tertunda / Kendala</option>
            </select>

            <select name="instansi_id" onchange="this.form.submit()" class="py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1] cursor-pointer">
                <option value="">Semua Perangkat Daerah (OPD)</option>
                @foreach ($instansis as $inst)
                    <option value="{{ $inst->id }}" {{ request('instansi_id') == $inst->id ? 'selected' : '' }}>
                        {{ $inst->nama_instansi }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D47A1] text-white text-xs font-bold hover:bg-[#165eae] transition shadow-xs cursor-pointer">
                Filter
            </button>

            @if (request('search') || request('instansi_id') || request('status'))
                <a href="{{ route('eksekutif.project.index') }}" class="px-2 text-xs font-semibold text-slate-500 hover:text-slate-800">
                    Reset
                </a>
            @endif
        </form>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Tombol Ekspor Dokumen Resmi Diskominfotik (.xls) -->
            <a href="{{ route('eksekutif.project.export', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs cursor-pointer" title="Unduh data aplikasi format resmi Diskominfotik Riau (.xls rapi siap laporan)">
                <span class="material-symbols-outlined text-[16px]">table_view</span>
                <span>Ekspor Excel (.xls)</span>
            </a>
        </div>
    </div>

    <!-- Indikator Jumlah Data & Halaman -->
    <div class="flex items-center justify-between text-xs text-slate-500 px-1">
        <div>
            Menampilkan <span class="font-bold text-slate-800">{{ $projects->firstItem() ?? 0 }}</span> &ndash; <span class="font-bold text-slate-800">{{ $projects->lastItem() ?? 0 }}</span> dari <span class="font-bold text-[#0D47A1]">{{ $projects->total() }}</span> total portofolio aplikasi daerah
        </div>
        @if ($projects->hasPages())
            <div class="text-[11px] font-medium text-slate-400">
                Halaman {{ $projects->currentPage() }} dari {{ $projects->lastPage() }}
            </div>
        @endif
    </div>

    <!-- Tampilan Konten Utama (Tabel vs Grid) -->
    @if ($projects->isEmpty())
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-[30px]">folder_off</span>
            </div>
            <h4 class="text-sm font-bold text-slate-800">Tidak Ada Aplikasi / Proyek yang Sesuai</h4>
            <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">
                Silakan ubah kata kunci pencarian atau sesuaikan opsi filter perangkat daerah dan status.
            </p>
        </div>
    @else
        <!-- MODE GRID (Katalog Kartu Portofolio Aplikasi) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($projects as $proj)
                @php
                    $lead = $proj->tim->where('peran', 'ketua_tim')->first()?->user;
                    $domainUrl = $proj->hostingAplikasi?->nama_domain ?? $proj->aplikasi?->url_aplikasi;
                @endphp
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 flex flex-col justify-between hover:border-slate-300 transition">
                    <div>
                        <!-- Header Kartu: OPD & Status -->
                        <div class="flex items-start justify-between gap-3 mb-2.5">
                            <span class="text-[10px] font-bold tracking-wider uppercase text-slate-400 truncate max-w-[170px]" title="{{ $proj->aplikasi?->instansi?->nama_instansi ?? 'Pemerintah Provinsi Riau' }}">
                                {{ $proj->aplikasi?->instansi?->singkatan ?? ($proj->aplikasi?->instansi?->nama_instansi ?? 'OPD Riau') }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0
                                @if ($proj->status === 'live') bg-emerald-50 text-emerald-700 border border-emerald-200
                                @elseif ($proj->status === 'delayed') bg-rose-50 text-rose-700 border border-rose-200
                                @elseif ($proj->status === 'deployment') bg-cyan-50 text-cyan-700 border border-cyan-200
                                @elseif ($proj->status === 'security_testing') bg-purple-50 text-purple-700 border border-purple-200
                                @elseif ($proj->status === 'functional_testing') bg-teal-50 text-teal-700 border border-teal-200
                                @else bg-blue-50 text-blue-700 border border-blue-200
                                @endif">
                                {{ str_replace('_', ' ', $proj->status) }}
                            </span>
                        </div>

                        <!-- Nama Aplikasi & Deskripsi -->
                        <a href="{{ route('eksekutif.project.show', $proj) }}" class="text-sm font-bold text-slate-900 hover:text-[#0D47A1] leading-snug transition block">
                            {{ $proj->aplikasi?->nama_aplikasi ?? $proj->nama_project }}
                        </a>

                        @if ($proj->nama_project !== ($proj->aplikasi?->nama_aplikasi ?? ''))
                            <div class="text-[11px] text-slate-400 mt-0.5 truncate font-medium">
                                Proyek: {{ $proj->nama_project }}
                            </div>
                        @endif

                        <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                            {{ $proj->aplikasi?->deskripsi ?? 'Aplikasi pendukung layanan digital Pemerintah Provinsi Riau.' }}
                        </p>

                        <!-- Progres Bar -->
                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 mb-1">
                                <span>Capaian Progres</span>
                                <span class="{{ $proj->progres_total >= 100 ? 'text-emerald-700' : 'text-[#0D47A1]' }}">{{ $proj->progres_total }}%</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="h-1.5 rounded-full transition-all duration-300 {{ $proj->progres_total >= 100 ? 'bg-emerald-500' : ($proj->progres_total > 50 ? 'bg-[#0D47A1]' : 'bg-amber-500') }}" style="width: {{ $proj->progres_total }}%"></div>
                            </div>
                        </div>

                        <!-- Lead Developer & Domain Info -->
                        <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500">
                            <span class="truncate max-w-[160px]" title="Lead: {{ $lead->name ?? 'Belum Ditugaskan' }}">
                                PIC: <strong>{{ $lead->name ?? 'Belum Ditugaskan' }}</strong>
                            </span>
                            @if ($domainUrl)
                                <span class="font-mono text-emerald-700 text-[10px] font-bold truncate max-w-[120px]" title="{{ $domainUrl }}">
                                    {{ str_replace(['https://', 'http://'], '', $domainUrl) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Footer Kartu -->
                    <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-[10px] text-slate-400 font-mono">
                            Target: {{ $proj->tanggal_selesai ? $proj->tanggal_selesai->format('d M Y') : '-' }}
                        </span>

                        <a href="{{ route('eksekutif.project.show', $proj) }}" class="font-bold text-[#0D47A1] hover:text-[#165eae] flex items-center gap-1 transition">
                            <span>Lembar Kerja</span>
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($projects->hasPages())
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-xs">
                {{ $projects->links() }}
            </div>
        @endif
    @endif

</div>
@endsection
