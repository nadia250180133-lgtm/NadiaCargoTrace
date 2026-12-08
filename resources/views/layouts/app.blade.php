<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operational Dashboard') — NadiaCargoTrace</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        navy: {
                            950: '#0A0F1D',
                            900: '#0F172A',
                            850: '#151F34',
                            800: '#1E293B',
                            700: '#334155',
                        },
                        status: {
                            delivered: '#10B981',
                            transit: '#2563EB',
                            delayed: '#F59E0B',
                            exception: '#EF4444',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Leaflet.js Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body { font-feature-settings: "cv02", "cv03", "cv04", "cv11"; }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; border-radius: 9999px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #475569; }
        .content-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .content-scrollbar::-webkit-scrollbar-track { background: #F1F5F9; }
        .content-scrollbar::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-[#F1F5F9] font-sans text-slate-800 antialiased overflow-x-hidden">

    @auth
    <div class="min-h-full flex">
        <!-- ========================================================================= -->
        <!-- A. SIDEBAR KIRI (Dark Navy Theme, Fixed) -->
        <!-- ========================================================================= -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-navy-900 border-r border-navy-800 text-slate-300 flex flex-col justify-between transition-transform duration-300 ease-in-out -translate-x-full md:translate-x-0">
            <!-- Top Section: Brand & Nav -->
            <div class="flex flex-col h-full overflow-hidden">
                <!-- Brand Header -->
                <div class="h-16 px-5 flex items-center justify-between border-b border-navy-800/80 bg-navy-950/40">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-400 flex items-center justify-center text-white shadow-lg shadow-blue-500/25 group-hover:scale-105 transition-transform duration-200">
                            <i class="fa-solid fa-boxes-stacked text-base"></i>
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center space-x-1.5">
                                <span class="text-base font-extrabold tracking-tight text-white">Nadia<span class="text-cyan-400">CargoTrace</span></span>
                            </div>
                            <span class="text-[10px] text-slate-400 font-medium tracking-wider uppercase">Global Visibility</span>
                        </div>
                    </a>

                    <!-- Mobile Close Button -->
                    <button id="close-sidebar-btn" class="md:hidden text-slate-400 hover:text-white p-1 rounded-lg">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Navigation Menu -->
                <div class="flex-1 px-3 py-4 space-y-1 overflow-y-auto custom-scrollbar">
                    <div class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Main Operations</div>

                    <!-- 1. Dashboard -->
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-chart-pie w-4 text-center {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <!-- 2. Shipments -->
                    <a href="{{ route('shipments.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('shipments.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-box w-4 text-center {{ request()->routeIs('shipments.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Shipments</span>
                    </a>

                    <!-- 3. Tracking -->
                    <a href="{{ route('tracking.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('tracking.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-location-crosshairs w-4 text-center {{ request()->routeIs('tracking.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Tracking</span>
                    </a>

                    <!-- 4. Exceptions -->
                    <a href="{{ route('exceptions.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('exceptions.*') ? 'bg-rose-600 text-white shadow-md shadow-rose-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <div class="flex items-center space-x-3">
                            <i class="fa-solid fa-triangle-exclamation w-4 text-center {{ request()->routeIs('exceptions.*') ? 'text-white' : 'text-rose-400' }}"></i>
                            <span>Exceptions</span>
                        </div>
                    </a>

                    <!-- 5. Carriers -->
                    <a href="{{ route('carriers.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('carriers.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-ship w-4 text-center {{ request()->routeIs('carriers.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Carriers</span>
                    </a>

                    <!-- 6. Reports -->
                    <a href="{{ route('reports.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-file-waveform w-4 text-center {{ request()->routeIs('reports.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Reports</span>
                    </a>

                    <div class="pt-4 px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Global Intelligence</div>

                    <!-- Currency FX -->
                    <a href="{{ route('currency-fx.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('currency-fx.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-coins w-4 text-center {{ request()->routeIs('currency-fx.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Currency FX</span>
                    </a>

                    <!-- Location Weather -->
                    <a href="{{ route('location-weather.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('location-weather.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-cloud-sun-rain w-4 text-center {{ request()->routeIs('location-weather.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Location Weather</span>
                    </a>

                    <!-- Freight News -->
                    <a href="{{ route('freight-news.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('freight-news.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-newspaper w-4 text-center {{ request()->routeIs('freight-news.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Freight News</span>
                    </a>

                    @if(Auth::user()->isAdmin())
                    <div class="pt-4 px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Security & Logs</div>

                    <!-- 7. Audit Logs (Hanya Admin) -->
                    <a href="{{ route('audit-logs.index') }}" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('audit-logs.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-400 hover:text-white hover:bg-navy-800' }}">
                        <i class="fa-solid fa-shield-halved w-4 text-center {{ request()->routeIs('audit-logs.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Audit Logs</span>
                    </a>
                    @endif
                </div>

                <!-- Bagian Bawah Sidebar: User Info & Log Out -->
                <div class="p-3 border-t border-navy-800/80 bg-navy-950/40">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center space-x-2 px-3 py-2.5 rounded-xl text-xs font-semibold text-rose-300 hover:text-white hover:bg-rose-500/20 border border-rose-500/20 transition-all duration-200">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Mobile Overlay Backdrop -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 backdrop-blur-sm hidden md:hidden"></div>

        <!-- ========================================================================= -->
        <!-- MAIN VIEWPORT CONTAINER -->
        <!-- ========================================================================= -->
        <div class="flex-1 flex flex-col md:ml-64 min-w-0 min-h-screen">

            <!-- ===================================================================== -->
            <!-- B. TOP HEADER BAR (Modern & Clean) -->
            <!-- ===================================================================== -->
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between shadow-xs">
                <!-- Left: Hamburger Mobile & Page Title -->
                <div class="flex items-center space-x-3">
                    <button id="open-sidebar-btn" class="md:hidden text-slate-600 hover:text-slate-900 p-2 rounded-lg hover:bg-slate-100 focus:outline-none">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <div>
                        <h1 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                            @yield('page_title', 'Operational Dashboard')
                        </h1>
                        <p class="hidden sm:block text-[11px] text-slate-400 font-medium">@yield('page_subtitle', 'Global Logistics Intelligence & Consignment Tracking')</p>
                    </div>
                </div>

                <!-- Center/Right: Search, Notifications, Profile -->
                <div class="flex items-center space-x-3 sm:space-x-4">
                    <!-- Global Search Bar -->
                    <form action="{{ route('shipments.index') }}" method="GET" class="hidden sm:block relative w-48 lg:w-64">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Quick Waybill / Shipment search..."
                            class="w-full pl-9 pr-3 py-1.5 rounded-xl text-xs bg-slate-100 hover:bg-slate-100/80 focus:bg-white border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none text-slate-700">
                    </form>

                    <!-- Notifications Dropdown -->
                    <div class="relative" id="notification-container">
                        <button id="notification-btn" class="relative p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition focus:outline-none">
                            <i class="fa-regular fa-bell text-base"></i>
                            @if(isset($unreadCount) && $unreadCount > 0)
                            <span class="absolute top-1 right-1 flex h-4 w-4">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex items-center justify-center rounded-full h-4 w-4 bg-rose-500 text-[9px] font-extrabold text-white">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            </span>
                            @endif
                        </button>

                        <!-- Notification Dropdown Menu -->
                        <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs font-bold text-slate-900">Notifications</span>
                                    @if(isset($unreadCount) && $unreadCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-600">{{ $unreadCount }} new</span>
                                    @endif
                                </div>
                                @if(isset($unreadCount) && $unreadCount > 0)
                                <form action="{{ route('notifications.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-blue-600 hover:text-blue-800">Mark all as read</button>
                                </form>
                                @endif
                            </div>

                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 custom-scrollbar">
                                @forelse($unreadNotifications ?? [] as $notif)
                                <div class="p-3.5 hover:bg-slate-50 transition flex items-start space-x-3 {{ !$notif->is_read ? 'bg-blue-50/40' : '' }}">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $notif->type === 'EXCEPTION' ? 'bg-rose-100 text-rose-600' : 'bg-blue-100 text-blue-600' }}">
                                        <i class="{{ $notif->type === 'EXCEPTION' ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-box-check' }} text-xs"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $notif->title }}</p>
                                        <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5">{{ $notif->message }}</p>
                                        <span class="text-[10px] text-slate-400 mt-1 block">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                                @empty
                                <div class="p-6 text-center text-slate-400">
                                    <i class="fa-regular fa-bell-slash text-2xl mb-1 text-slate-300"></i>
                                    <p class="text-xs">No new notifications</p>
                                </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="h-6 w-px bg-slate-200"></div>

                    <!-- User Profile & Dropdown -->
                    <div class="relative" id="profile-container">
                        <button id="profile-btn" class="flex items-center space-x-2.5 p-1 rounded-xl hover:bg-slate-100 transition focus:outline-none">
                            <!-- Initials Avatar -->
                            @php
                                $names = explode(' ', Auth::user()->name);
                                $initials = strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                            @endphp
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-slate-800 to-slate-900 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                {{ $initials }}
                            </div>

                            <div class="hidden sm:flex flex-col text-left">
                                <span class="text-xs font-bold text-slate-800 truncate max-w-[120px]">{{ Auth::user()->name }}</span>
                                <span class="text-[10px] font-semibold uppercase tracking-wider
                                    {{ Auth::user()->isAdmin() ? 'text-amber-600' : (Auth::user()->isOperator() ? 'text-emerald-600' : 'text-blue-600') }}">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>

                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 ml-0.5"></i>
                        </button>

                        <!-- Profile Dropdown Menu -->
                        <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase
                                    {{ Auth::user()->isAdmin() ? 'bg-amber-100 text-amber-800' : (Auth::user()->isOperator() ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800') }}">
                                    Role: {{ Auth::user()->role }}
                                </span>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                    <i class="fa-solid fa-chart-pie w-4 text-slate-400"></i>
                                    <span>Dashboard</span>
                                </a>
                                <a href="{{ route('shipments.index') }}" class="flex items-center space-x-2 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">
                                    <i class="fa-solid fa-box w-4 text-slate-400"></i>
                                    <span>My Shipments</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center space-x-2 px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 font-semibold">
                                        <i class="fa-solid fa-right-from-bracket w-4"></i>
                                        <span>Log Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Alerts / Flash Messages -->
            @if(session('success'))
            <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800"><i class="fa-solid fa-xmark"></i></button>
            </div>
            @endif

            @if(session('error'))
            <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-xs">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800"><i class="fa-solid fa-xmark"></i></button>
            </div>
            @endif

            <!-- Main Content Container -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="mt-auto py-4 px-6 border-t border-slate-200 bg-white/60 text-center text-xs text-slate-400">
                <p>&copy; 2026 <strong class="text-slate-600">NadiaCargoTrace</strong> &mdash; Global Shipment Visibility & Intelligent Logistics Tracking Platform.</p>
            </footer>
        </div>
    </div>
    @else
    <!-- Guest Layout (Login & Register) -->
    <div class="min-h-full">
        @yield('content')
    </div>
    @endauth

    <!-- JavaScript Interactive Handlers (Dropdowns & Mobile Sidebar) -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Mobile Sidebar Toggle
            const openBtn = document.getElementById('open-sidebar-btn');
            const closeBtn = document.getElementById('close-sidebar-btn');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            function toggleSidebar() {
                if (sidebar) {
                    sidebar.classList.toggle('-translate-x-full');
                    if (overlay) overlay.classList.toggle('hidden');
                }
            }

            if (openBtn) openBtn.addEventListener('click', toggleSidebar);
            if (closeBtn) closeBtn.addEventListener('click', toggleSidebar);
            if (overlay) overlay.addEventListener('click', toggleSidebar);

            // Dropdowns (Notification & Profile)
            const notifBtn = document.getElementById('notification-btn');
            const notifDropdown = document.getElementById('notification-dropdown');
            const profileBtn = document.getElementById('profile-btn');
            const profileDropdown = document.getElementById('profile-dropdown');

            if (notifBtn && notifDropdown) {
                notifBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('hidden');
                    if (profileDropdown) profileDropdown.classList.add('hidden');
                });
            }

            if (profileBtn && profileDropdown) {
                profileBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    profileDropdown.classList.toggle('hidden');
                    if (notifDropdown) notifDropdown.classList.add('hidden');
                });
            }

            // Close on click outside
            document.addEventListener('click', function () {
                if (notifDropdown) notifDropdown.classList.add('hidden');
                if (profileDropdown) profileDropdown.classList.add('hidden');
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
