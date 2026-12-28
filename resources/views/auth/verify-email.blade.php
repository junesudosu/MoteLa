<x-layout title="Verifikasi email">
    <div class="mx-auto max-w-md rounded-2xl bg-white p-7 text-center">
        <h1 class="font-['Fraunces',serif] text-2xl font-bold">Cek email Anda</h1>
        <p class="mt-3 text-slate-600">Kami mengirim link verifikasi ke <strong class="break-all">{{ auth()->user()->email }}</strong>. Klik link itu untuk mengaktifkan akun.</p>
        @if (session('message'))
            <p role="status" class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('message') }}</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button class="h-12 w-full rounded-lg bg-[#0e6ba8] font-semibold text-white hover:bg-[#0a557f]">Kirim ulang email</button>
        </form>
    </div>
</x-layout>