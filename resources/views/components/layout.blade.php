@props(['title' => 'Dashboard'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-['DM_Sans',sans-serif] text-[#12263a] antialiased">
    <header class="bg-[#12263a] text-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4">
            <a href="/dashboard" class="font-['Fraunces',serif] text-xl font-bold">{{ config('app.name') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-white/30 px-4 py-2 text-sm font-semibold hover:bg-white/10">Keluar</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-5 py-6 lg:py-10">{{ $slot }}</main>
</body>
</html>