@extends('layouts.app')

@section('title', 'Amar Laundry - Daftar Akun Pelanggan')

@section('content')
<div class="max-w-md w-full mx-auto px-6 py-10">
    <div class="bg-white text-gray-900 rounded-3xl p-8 shadow-2xl border-4 border-teal-700/20">
        <div class="text-center mb-6">
            <span class="bg-teal-100 text-teal-800 text-xs font-semibold px-3 py-1 rounded-full">Registrasi Pelanggan</span>
            <h2 class="text-2xl font-extrabold mt-3 text-gray-900">Buat Akun Baru</h2>
            <p class="text-xs text-gray-500 mt-1">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.</p>
        </div>

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.process') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-[#0f8281] outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-[#0f8281] outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">No. WhatsApp</label>
                <input type="tel" name="whatsapp" value="{{ old('whatsapp') }}" required placeholder="0812xxxxxxxx" class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-[#0f8281] outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kata Sandi</label>
                <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-[#0f8281] outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-[#0f8281] outline-none text-sm">
            </div>

            <button type="submit" class="w-full bg-[#ffc72c] hover:bg-yellow-400 text-gray-900 font-extrabold py-3.5 rounded-xl shadow-lg transition">
                Daftar Sekarang
            </button>
        </form>

        <div class="mt-6 text-center text-xs text-gray-500">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-teal-600 font-bold hover:underline">Masuk di sini</a>.
        </div>
    </div>
</div>
@endsection