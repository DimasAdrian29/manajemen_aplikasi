<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Direktori Aplikasi Publik - SIMBANGDA Provinsi Riau</title>
    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "primary": "#0D47A1",
                        "primary-hover": "#165eae",
                    },
                    fontFamily: {
                        "sans": ["Plus Jakarta Sans", "sans-serif"]
                    }
                },
            },
        }
    </script>
    <style>
        html, body {
            overflow-x: hidden;
            overscroll-behavior-x: none;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
            line-height: 1;
        }
    </style>
</head>
<body class="bg-[#f4f6fa] text-slate-800 font-sans antialiased min-h-screen w-full overflow-x-hidden flex flex-col selection:bg-blue-100 selection:text-[#0D47A1]">

    <!-- Public Top Navigation -->
    <header class="w-full bg-white/95 backdrop-blur-xs border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3">
            <a href="{{ route('public.aplikasi.index') }}" class="flex-1 flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200/80 shadow-xs p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/kominfo-seeklogo.png') }}" alt="Logo Diskominfo Riau" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-base font-extrabold text-slate-900 tracking-tight block leading-tight">SIMBANGDA</span>
                    <span class="text-[11px] font-semibold text-[#0D47A1] block truncate">Direktori Aplikasi Publik &bull; Pemprov Riau</span>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ auth()->user()->dashboardRoute() }}" class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-[#0D47A1] hover:bg-[#165eae] text-white text-xs font-bold shadow-xs transition">
                        <span class="material-symbols-outlined text-[17px]">dashboard</span>
                        <span>Ke Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-[#0D47A1] hover:bg-[#165eae] text-white text-xs font-bold shadow-xs transition">
                        <span class="material-symbols-outlined text-[17px]">login</span>
                        <span>Masuk Aplikasi</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 max-w-7xl w-full min-w-0 mx-auto px-4 sm:px-6 lg:px-8 py-7 space-y-6">

        <!-- Hero Banner -->
        <section class="rounded-3xl bg-gradient-to-br from-[#081C44] via-[#0D47A1] to-[#165eae] text-white p-6 sm:p-8 shadow-sm relative overflow-hidden">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl min-w-0 space-y-2">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold tracking-wider uppercase text-blue-100">
                        <span class="material-symbols-outlined text-[14px]">public</span>
                        <span>Portal Informasi Layanan Digital</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        Katalog Aplikasi Pemerintah Provinsi Riau
                    </h1>
                    <p class="text-xs sm:text-sm text-blue-100/90 leading-relaxed">
                        Telusuri daftar aplikasi dan portal layanan resmi perangkat daerah Provinsi Riau beserta deskripsi fungsi dan tautan domain halamannya.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 shrink-0">
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-5 py-3.5 backdrop-blur-xs">
                        <div class="text-2xl font-extrabold leading-none">{{ $ringkasan['total'] }}</div>
                        <div class="text-[11px] font-semibold text-blue-100 mt-1.5">Total Aplikasi</div>
                    </div>
                    <div class="rounded-2xl bg-emerald-500/20 border border-emerald-300/30 px-5 py-3.5 backdrop-blur-xs">
                        <div class="text-2xl font-extrabold leading-none text-emerald-200">{{ $ringkasan['aktif'] }}</div>
                        <div class="text-[11px] font-semibold text-emerald-100 mt-1.5">Aplikasi Aktif</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Search & Filter Section -->
        <section class="w-full min-w-0 overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('public.aplikasi.index') }}" class="grid grid-cols-[minmax(0,1fr)] md:grid-cols-2 lg:grid-cols-12 gap-3">
                <div class="relative min-w-0 md:col-span-2 lg:col-span-4">
                    <label for="search" class="sr-only">Cari aplikasi</label>
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <span class="material-symbols-outlined text-[20px]">search</span>
                    </div>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, deskripsi, OPD, atau domain..."
                        class="block w-full min-w-0 pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]"
                    >
                </div>

                <div class="min-w-0 lg:col-span-3">
                    <label for="instansi_id" class="sr-only">Filter Perangkat Daerah</label>
                    <select
                        id="instansi_id"
                        name="instansi_id"
                        class="block w-full min-w-0 max-w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]"
                    >
                        <option value="">Semua Instansi / OPD</option>
                        @foreach ($instansis as $instansi)
                            <option value="{{ $instansi->id }}" @selected($instansiId === $instansi->id)>
                                {{ $instansi->nama_instansi }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 lg:col-span-2">
                    <label for="jenis_layanan" class="sr-only">Filter Jenis Layanan</label>
                    <select
                        id="jenis_layanan"
                        name="jenis_layanan"
                        class="block w-full min-w-0 max-w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]"
                    >
                        <option value="">Semua Jenis Layanan</option>
                        @foreach (\App\Models\Aplikasi::JENIS_LAYANAN as $value => $label)
                            <option value="{{ $value }}" @selected($jenisLayanan === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 lg:col-span-1">
                    <label for="platform" class="sr-only">Filter Platform</label>
                    <select
                        id="platform"
                        name="platform"
                        class="block w-full min-w-0 max-w-full px-2.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]"
                    >
                        <option value="">Platform</option>
                        @foreach (\App\Models\Aplikasi::PLATFORM as $value => $label)
                            <option value="{{ $value }}" @selected($platform === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 lg:col-span-2 flex items-center gap-2">
                    <label for="status" class="sr-only">Filter Status</label>
                    <select
                        id="status"
                        name="status"
                        class="block w-full min-w-0 max-w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D47A1]/20 focus:border-[#0D47A1]"
                    >
                        <option value="">Status</option>
                        @foreach (\App\Models\Aplikasi::STATUS as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 md:col-span-2 lg:col-span-12 flex flex-wrap items-center justify-between gap-3 pt-1">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-bold text-slate-800">{{ $aplikasis->total() }}</span> aplikasi
                        @if ($hasActiveFilter)
                            sesuai filter pencarian
                        @endif
                    </p>

                    <div class="flex items-center gap-2">
                        @if ($hasActiveFilter)
                            <a href="{{ route('public.aplikasi.index') }}" class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                                <span class="material-symbols-outlined text-[15px]">refresh</span>
                                <span>Reset</span>
                            </a>
                        @endif
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0D47A1] hover:bg-[#165eae] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">filter_alt</span>
                            <span>Cari &amp; Filter</span>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Applications Grid -->
        <section class="grid grid-cols-[minmax(0,1fr)] md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($aplikasis as $app)
                @php
                    $domainUrl = $app->publicDomainUrl();
                    $domainLabel = $app->publicDomainLabel();
                @endphp

                <article class="min-w-0 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs hover:border-blue-200 hover:shadow-md transition flex flex-col justify-between gap-4">
                    <div class="min-w-0 space-y-3">
                        <!-- Top Badges -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($app->jenisLayananLabel())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $app->jenis_layanan === 'publik' ? 'bg-blue-50 text-[#0D47A1] border border-blue-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                        <span>Layanan {{ $app->jenisLayananLabel() }}</span>
                                    </span>
                                @endif

                                @if ($app->platformLabel())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $app->platformLabel() }}
                                    </span>
                                @endif
                            </div>

                            @if ($app->status === 'aktif')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Aktif</span>
                                </span>
                            @elseif ($app->status === 'pengembangan')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Pengembangan</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    <span>Nonaktif</span>
                                </span>
                            @endif
                        </div>

                        <!-- Title & Instansi -->
                        <div>
                            <h2 class="text-base font-bold text-slate-900 leading-snug line-clamp-2" title="{{ $app->nama_aplikasi }}">
                                {{ $app->nama_aplikasi }}
                            </h2>
                            @if ($app->instansi)
                                <p class="text-[11px] font-semibold text-slate-500 mt-1 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">account_balance</span>
                                    <span class="truncate">{{ $app->instansi->nama_instansi }}</span>
                                </p>
                            @endif
                        </div>

                        <!-- Description -->
                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-4">
                            {{ $app->deskripsi ?: 'Aplikasi layanan digital di lingkungan Pemerintah Provinsi Riau.' }}
                        </p>
                    </div>

                    <!-- Domain Link & Page Action -->
                    <div class="pt-3.5 border-t border-slate-100 space-y-2.5">
                        @if ($domainUrl && $domainLabel)
                            <div class="flex items-center gap-1.5 text-xs text-slate-600 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200/70">
                                <span class="material-symbols-outlined text-[16px] text-[#0D47A1] shrink-0">language</span>
                                <a href="{{ $domainUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0D47A1] hover:underline truncate">
                                    {{ $domainLabel }}
                                </a>
                            </div>

                            <a href="{{ $domainUrl }}" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-blue-50 hover:bg-[#0D47A1] text-[#0D47A1] hover:text-white text-xs font-bold transition">
                                <span>Kunjungi Halaman Aplikasi</span>
                                <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                            </a>
                        @else
                            <div class="flex items-center justify-center gap-1.5 text-xs text-slate-400 bg-slate-50 px-3 py-2.5 rounded-xl border border-dashed border-slate-200">
                                <span class="material-symbols-outlined text-[16px]">link_off</span>
                                <span>Link domain belum dipublikasikan</span>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-3xl bg-white border border-slate-200/80 p-12 text-center">
                    <span class="material-symbols-outlined text-[44px] text-slate-300 block mb-2">search_off</span>
                    <h3 class="text-sm font-bold text-slate-700">Aplikasi tidak ditemukan</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Tidak ada aplikasi yang sesuai dengan kata kunci atau filter yang dipilih.
                    </p>
                    @if ($hasActiveFilter)
                        <a href="{{ route('public.aplikasi.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0D47A1] text-white text-xs font-bold">
                            <span class="material-symbols-outlined text-[16px]">refresh</span>
                            <span>Tampilkan Semua Aplikasi</span>
                        </a>
                    @endif
                </div>
            @endforelse
        </section>

        <!-- Pagination -->
        @if ($aplikasis->hasPages())
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                {{ $aplikasis->links() }}
            </div>
        @endif
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200/80 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} Dinas Komunikasi, Informatika dan Statistik Provinsi Riau &mdash; SIMBANGDA</span>
            <span>Direktori Informasi Layanan Aplikasi Daerah</span>
        </div>
    </footer>

</body>
</html>
