@extends('layouts.eksekutif')

@section('title', 'Monitoring Kendala & Penundaan Proyek')
@section('page-title', 'Monitoring Kendala & Penundaan Proyek')
@section('breadcrumb', 'Kendala Proyek')

@section('content')
<div class="space-y-6">

    <!-- Description Card -->
    <div class="rounded-2xl bg-gradient-to-r from-[#0D47A1] via-[#1565C0] to-slate-900 p-6 sm:p-7 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 border border-blue-900/40">
        <div class="space-y-1">
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-white/20 text-white border border-white/20">
                    Pemantauan Eksekutif
                </span>
                <span class="text-xs text-blue-100">Pengendalian Mutu & Timeline Proyek</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black tracking-tight">Daftar Kendala & Penundaan Proyek</h2>
            <p class="text-xs sm:text-sm text-blue-100/90 max-w-2xl leading-relaxed">
                Informasi komprehensif mengenai kendala teknis, hambatan integrasi, atau permohonan penyesuaian target waktu pengerjaan yang diajukan oleh Tim Pengembang untuk ditindaklanjuti oleh Tim Teknis APTIKA.
            </p>
        </div>
        <div class="shrink-0 flex items-center gap-2 bg-white/10 backdrop-blur-xs px-4 py-3 rounded-xl border border-white/15">
            <span class="material-symbols-outlined text-amber-300 text-[28px]">pending_actions</span>
            <div>
                <div class="text-[10px] uppercase font-bold text-blue-200">Total Kendala Terdata</div>
                <div class="text-lg font-black text-white">{{ $counts['total'] }} Laporan</div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a href="{{ route('eksekutif.penundaan.index', ['status' => 'diajukan']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ $status === 'diajukan' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Menunggu Verifikasi</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'diajukan' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['diajukan'] }}</span>
        </a>
        <a href="{{ route('eksekutif.penundaan.index', ['status' => 'disetujui']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ $status === 'disetujui' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Telah Disetujui</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'disetujui' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['disetujui'] }}</span>
        </a>
        <a href="{{ route('eksekutif.penundaan.index', ['status' => 'ditolak']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ $status === 'ditolak' ? 'bg-slate-800 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Ditolak</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'ditolak' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['ditolak'] }}</span>
        </a>
        <a href="{{ route('eksekutif.penundaan.index', ['status' => 'semua']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ $status === 'semua' ? 'bg-[#0D47A1] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Semua Riwayat</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'semua' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['total'] }}</span>
        </a>
    </div>

    <!-- Data Table Card -->
    <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        @if ($penundaans->isEmpty())
            <div class="p-12 text-center">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-[30px]">task_alt</span>
                </div>
                <h4 class="text-sm font-bold text-slate-800">Tidak Ada Laporan Pada Kategori Ini</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">
                    Seluruh jadwal pengerjaan proyek berjalan sesuai rencana target awal.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-6">Proyek & Instansi</th>
                            <th class="py-3.5 px-6">Pengaju Permohonan</th>
                            <th class="py-3.5 px-6">Alasan Hambatan / Kendala</th>
                            <th class="py-3.5 px-6">Dokumen Lampiran</th>
                            <th class="py-3.5 px-6 text-center">Status Verifikasi</th>
                            <th class="py-3.5 px-6 text-right">Detail Proyek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($penundaans as $p)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-4 px-6">
                                    <a href="{{ route('eksekutif.project.show', $p->project) }}" class="font-bold text-slate-900 hover:text-[#0D47A1] transition block">
                                        {{ $p->project->nama_project ?? '-' }}
                                    </a>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        {{ $p->project->aplikasi->instansi->nama_instansi ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-xs">
                                    <div class="font-bold text-slate-800">{{ $p->pengaju->name ?? 'Lead Developer' }}</div>
                                    <div class="text-slate-400 font-mono text-[11px] mt-0.5">{{ $p->created_at->format('d M Y - H:i') }}</div>
                                </td>
                                <td class="py-4 px-6 max-w-xs">
                                    <div class="text-xs text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-100 leading-relaxed">
                                        {{ $p->alasan }}
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-xs whitespace-nowrap">
                                    @if ($p->file_surat)
                                        <a href="{{ asset('storage/' . $p->file_surat) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-[#0D47A1] hover:bg-blue-100 font-bold transition">
                                            <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                                            <span>Surat Kendala</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic">Tanpa Lampiran</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-center whitespace-nowrap">
                                    @if ($p->status === 'diajukan')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Menunggu Verifikasi APTIKA</span>
                                        </span>
                                    @elseif ($p->status === 'disetujui')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                            <span>Disetujui</span>
                                        </span>
                                    @elseif ($p->status === 'ditolak')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                            <span class="material-symbols-outlined text-[14px]">cancel</span>
                                            <span>Ditolak</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <a href="{{ route('eksekutif.project.show', $p->project) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                        <span>Lihat Proyek</span>
                                        <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($penundaans->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $penundaans->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
