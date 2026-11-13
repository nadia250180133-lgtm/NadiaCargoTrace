<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — NadiaCargoTrace</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            500: '#0284c7',
                            600: '#0369a1',
                            700: '#075985',
                            800: '#0c4a6e',
                            900: '#082f49',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Leaflet.js Map CSS & JS (Slide 9 & 30) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Chart.js (Slide 10 & 14) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased min-h-screen flex flex-col">

    @auth
    <!-- TOP NAVIGATION BAR -->
    <header class="bg-brand-900 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-500 to-blue-600 flex items-center justify-center text-white shadow-lg">
                            <i class="fa-solid fa-ship text-lg"></i>
                        </div>
                        <div>
                            <span class="text-xl font-bold tracking-tight text-white group-hover:text-cyan-300 transition">Nadia<span class="text-cyan-400">CargoTrace</span></span>
                            <span class="hidden sm:inline-block text-xs bg-brand-800 text-cyan-200 px-2 py-0.5 rounded-full font-medium ml-2 border border-brand-700">Global Visibility</span>
                        </div>
                    </a>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center space-x-1">
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-brand-800 text-cyan-300' : 'text-slate-300 hover:text-white hover:bg-brand-800' }}">
                        <i class="fa-solid fa-chart-pie mr-1.5"></i> Dashboard
                    </a>
                    <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-brand-800 text-cyan-300' : 'text-slate-300 hover:text-white hover:bg-brand-800' }}">
                        <i class="fa-solid fa-box-open mr-1.5"></i> Shipments
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('audit-logs.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('audit-logs.*') ? 'bg-brand-800 text-cyan-300' : 'text-slate-300 hover:text-white hover:bg-brand-800' }}">
                        <i class="fa-solid fa-shield-halved mr-1.5"></i> Audit Logs
                    </a>
                    @endif
                </nav>

                <!-- User Profile & Action -->
                <div class="flex items-center space-x-4">
                    <!-- Role Badge -->
                    <span class="text-xs uppercase px-2.5 py-1 rounded-md font-semibold tracking-wider border
                        {{ Auth::user()->isAdmin() ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : (Auth::user()->isOperator() ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30') }}">
                        <i class="fa-solid fa-id-badge mr-1"></i>{{ Auth::user()->role }}
                    </span>

                    <span class="hidden sm:inline-block text-sm text-slate-200 font-medium">
                        {{ Auth::user()->name }}
                    </span>

                    <!-- Logout Form -->
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-rose-500/20 hover:bg-rose-600 text-rose-300 hover:text-white px-3 py-1.5 rounded-lg text-sm font-medium transition border border-rose-500/30 flex items-center space-x-1" title="Logout">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    @endauth

    <!-- MAIN BODY CONTENT -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Flash Alert Messages -->
        @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center space-x-3 shadow-sm">
            <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center space-x-3 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg"></i>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
        @endif

        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-sm text-slate-500">
        <div class="max-w-7xl mx-auto px-4">
            <p class="font-medium text-slate-700">NadiaCargoTrace &copy; {{ date('Y') }} — Global Shipment Visibility & Tracking Platform</p>
            <p class="text-xs text-slate-400 mt-1">UAS Web Programming 2 • Software Portfolio Architecture</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>