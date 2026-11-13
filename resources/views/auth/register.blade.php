@extends('layouts.app')

@section('title', 'Pendaftaran Customer')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-brand-900 to-brand-800 p-8 text-center text-white">
            <h2 class="text-2xl font-bold tracking-tight">Daftar Akun Customer</h2>
            <p class="text-xs text-slate-300 mt-1">Dapatkan visibilitas penuh pelacakan kargo global Anda</p>
        </div>

        <div class="p-8">
            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Nama Lengkap / Perusahaan</label>
                    <input type="text" name="name" id="name" required value="{{ old('name') }}"
                        placeholder="PT Mitra Ekspor Global"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition @error('name') border-rose-500 @enderror">
                    @error('name')
                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Email Bisnis</label>
                    <input type="email" name="email" id="email" required value="{{ old('email') }}"
                        placeholder="logistik@mitraekspor.com"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition @error('email') border-rose-500 @enderror">
                    @error('email')
                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                        placeholder="+6281234567890"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Password (Minimal 8 Karakter)</label>
                    <input type="password" name="password" id="password" required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition @error('password') border-rose-500 @enderror">
                    @error('password')
                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none transition">
                </div>

                <button type="submit" class="w-full bg-brand-700 hover:bg-brand-800 text-white font-semibold py-3 rounded-xl transition shadow-lg shadow-brand-700/20 text-sm mt-2">
                    Daftar Sebagai Customer
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-500">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700 ml-1">Masuk di sini</a>
            </div>
        </div>
    </div>
</div>
@endsection