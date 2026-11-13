@extends('layouts.app')

@section('title', 'Login Portal')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-brand-900 to-brand-800 p-8 text-center text-white relative">
            <div class="w-16 h-16 bg-white/10 rounded-2xl flex items-center justify-center mx-auto mb-3 backdrop-blur-sm border border-white/20 shadow-inner">
                <i class="fa-solid fa-ship text-3xl text-cyan-400"></i>
            </div>
            <h2 class="text-2xl font-bold tracking-tight">Nadia<span class="text-cyan-400">CargoTrace</span></h2>
            <p class="text-xs text-slate-300 mt-1">Global Shipment Visibility & Tracking Portal</p>
        </div>

        <div class="p-8">
            <!-- Form Login -->
            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-regular fa-envelope"></i>
                        </span>
                        <input type="email" name="email" id="email" required value="{{ old('email') }}"
                            placeholder="nama@cargotrace.com"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')
                    <p class="text-rose-500 text-xs mt-1.5 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" id="password" required
                            placeholder="••••••••"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-brand-700 hover:bg-brand-800 text-white font-semibold py-3 rounded-xl transition shadow-lg shadow-brand-700/20 text-sm flex items-center justify-center space-x-2">
                    <span>Masuk ke Sistem</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <!-- Quick Demo Credentials Picker (Slide 20 - Nilai Plus Portofolio) -->
            <div class="mt-8 pt-6 border-t border-slate-100">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider text-center mb-3">
                    <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Quick Demo Role Login
                </p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="fillCredentials('admin@cargotrace.com', 'password123')"
                        class="p-2 text-xs font-medium rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 transition text-center">
                        <i class="fa-solid fa-shield text-amber-600 block mb-0.5"></i> Admin
                    </button>
                    <button type="button" onclick="fillCredentials('operator@cargotrace.com', 'password123')"
                        class="p-2 text-xs font-medium rounded-lg bg-emerald-50 text-emerald-800 hover:bg-emerald-100 border border-emerald-200 transition text-center">
                        <i class="fa-solid fa-user-gear text-emerald-600 block mb-0.5"></i> Operator
                    </button>
                    <button type="button" onclick="fillCredentials('customer@cargotrace.com', 'password123')"
                        class="p-2 text-xs font-medium rounded-lg bg-cyan-50 text-cyan-800 hover:bg-cyan-100 border border-cyan-200 transition text-center">
                        <i class="fa-solid fa-user text-cyan-600 block mb-0.5"></i> Customer
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 text-center mt-2">Klik tombol di atas untuk mengisi akun demonstrasi secara instan.</p>
            </div>

            <!-- Link Register -->
            <div class="mt-6 text-center text-xs text-slate-500">
                Belum punya akun Customer?
                <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700 ml-1">Daftar sekarang</a>
            </div>
        </div>
    </div>
</div>

<script>
    function fillCredentials(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endsection