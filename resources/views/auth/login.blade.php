@extends('layouts.app')

@section('title', 'Login Portal')

@section('content')
<div class="min-h-screen bg-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-800/20 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-br from-navy-950 via-navy-900 to-navy-850 p-8 text-center text-white relative">
            <div class="w-16 h-16 bg-gradient-to-tr from-blue-600 to-cyan-400 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg shadow-blue-500/30">
                <i class="fa-solid fa-boxes-stacked text-2xl text-white"></i>
            </div>
            <h2 class="text-2xl font-black tracking-tight">Nadia<span class="text-cyan-400">CargoTrace</span></h2>
            <p class="text-xs text-slate-400 mt-1">Global Shipment Visibility & Intelligent Logistics Tracking</p>
        </div>

        <div class="p-8">
            <!-- Form Login -->
            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-regular fa-envelope"></i>
                        </span>
                        <input type="email" name="email" id="email" required value="{{ old('email') }}"
                            placeholder="admin@cargotrace.com"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')
                    <p class="text-rose-500 text-xs mt-1.5 flex items-center"><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" id="password" required
                            placeholder="••••••••"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition shadow-lg shadow-blue-600/30 text-xs flex items-center justify-center space-x-2">
                    <span>Masuk ke Dashboard</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <!-- Quick Demo Credentials Picker -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider text-center mb-2.5">
                    <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Quick Demo Role Accounts
                </p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="fillCredentials('admin@cargotrace.com', 'password')"
                        class="p-2 text-xs font-semibold rounded-xl bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 transition text-center">
                        <i class="fa-solid fa-shield text-amber-600 block mb-0.5"></i> Admin
                    </button>
                    <button type="button" onclick="fillCredentials('sarah@cargotrace.com', 'password')"
                        class="p-2 text-xs font-semibold rounded-xl bg-emerald-50 text-emerald-800 hover:bg-emerald-100 border border-emerald-200 transition text-center">
                        <i class="fa-solid fa-user-gear text-emerald-600 block mb-0.5"></i> Operator
                    </button>
                    <button type="button" onclick="fillCredentials('procurement@globalind.com', 'password')"
                        class="p-2 text-xs font-semibold rounded-xl bg-cyan-50 text-cyan-800 hover:bg-cyan-100 border border-cyan-200 transition text-center">
                        <i class="fa-solid fa-building text-cyan-600 block mb-0.5"></i> Customer
                    </button>
                </div>
                <p class="text-[10px] text-slate-400 text-center mt-2">Klik tombol di atas untuk mengisi akun simulasi otomatis (Password: <code>password</code>).</p>
            </div>

            <!-- Link Register -->
            <div class="mt-5 text-center text-xs text-slate-500">
                Pendaftaran akun Customer?
                <a href="{{ route('register') }}" class="font-bold text-blue-600 hover:text-blue-800 ml-1">Register Client</a>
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
