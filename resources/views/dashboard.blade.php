@php
    $user = auth()->user();
    $riwayat = $user->riwayatSaldo()->latest()->take(5)->get();
    $aktif = $aktif ?? null;

    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');

    $label = [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Berhasil',
        'expired' => 'Kedaluwarsa',
        'cancel' => 'Dibatalkan',
        'deny' => 'Ditolak'
    ];

    $warna = [
        'pending' => 'bg-amber-100 text-amber-800',
        'paid' => 'bg-emerald-100 text-emerald-800'
    ];

    // Siapkan data transaksi aktif untuk JavaScript
    $aktifData = $aktif
        ? $aktif->only('order_id', 'jumlah', 'status', 'qr_url') + [
            'url' => route('topup.show', $aktif)
        ]
        : null;
@endphp

<x-layout>

    <h1 class="font-['Fraunces',serif] text-2xl font-bold lg:text-3xl">
        Halo, {{ $user->name }}
    </h1>

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_1.1fr]">

        <div class="space-y-5">

            {{-- Saldo --}}
            <section class="rounded-2xl bg-[#12263a] p-6 text-white">
                <p class="text-white/70">Saldo Anda</p>

                <p class="mt-1 text-4xl font-bold tabular-nums">
                    {{ $rupiah($user->saldo?->jumlah ?? 0) }}
                </p>
            </section>

            {{-- Form Top Up --}}
            <section class="rounded-2xl bg-white p-6">

                <h2 class="text-lg font-bold">
                    Isi saldo dengan QRIS
                </h2>

                <form
                    id="topupForm"
                    method="POST"
                    action="{{ route('topup.store') }}"
                    class="mt-4"
                >
                    @csrf

                    <div class="grid grid-cols-3 gap-2">

                        @foreach ([50000, 100000, 250000] as $n)
                            <button
                                type="button"
                                data-nominal="{{ $n }}"
                                class="rounded-lg border border-slate-300 py-2.5 text-sm font-semibold hover:border-[#0e6ba8] hover:bg-sky-50"
                            >
                                {{ $rupiah($n) }}
                            </button>
                        @endforeach

                    </div>

                    <label
                        for="jumlah"
                        class="mt-4 block text-sm font-semibold"
                    >
                        Nominal (Rp)
                    </label>

                    <input
                        id="jumlah"
                        name="jumlah"
                        type="number"
                        inputmode="numeric"
                        min="10000"
                        max="5000000"
                        required
                        value="{{ old('jumlah') }}"
                        placeholder="Minimal 10000"
                        class="mt-2 h-12 w-full rounded-lg border border-slate-300 px-4 focus:border-[#0e6ba8] focus:outline-none focus:ring-4 focus:ring-[#0e6ba8]/20"
                    >

                    <p
                        id="formError"
                        role="alert"
                        class="mt-2 text-sm text-red-600"
                    >
                        @error('jumlah')
                            {{ $message }}
                        @enderror
                    </p>

                    <button
                        id="buatBtn"
                        class="mt-3 h-12 w-full rounded-lg bg-[#0e6ba8] font-semibold text-white hover:bg-[#0a557f] disabled:cursor-wait disabled:opacity-70"
                    >
                        Buat QRIS
                    </button>

                </form>
            </section>

        </div>

        {{-- Riwayat Top Up --}}
        <section class="self-start rounded-2xl bg-white p-6">

            <h2 class="text-lg font-bold">
                Riwayat top up
            </h2>

            <ul class="mt-2 divide-y divide-slate-100">

                @forelse ($riwayat as $t)

                    <li class="flex items-center justify-between gap-3 py-3">

                        <div>
                            <p class="font-semibold">
                                {{ $rupiah($t->jumlah) }}
                            </p>

                            <p class="text-sm text-slate-500">
                                {{ $t->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>

                        <div class="text-right">

                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $warna[$t->status] ?? 'bg-red-100 text-red-800' }}"
                            >
                                {{ $label[$t->status] ?? $t->status }}
                            </span>

                            @if ($t->status === 'pending' && $t->qr_url)

                                <button
                                    type="button"
                                    data-lihat="{{ route('topup.show', $t) }}"
                                    class="mt-2 block w-full text-right text-sm font-semibold text-[#0e6ba8]"
                                >
                                    Lihat QR
                                </button>

                            @endif

                        </div>

                    </li>

                @empty

                    <li class="py-6 text-slate-500">
                        Belum ada top up. Pilih nominal lalu buat QRIS.
                    </li>

                @endforelse

            </ul>

        </section>

    </div>


    {{-- Popup QRIS: lembar bawah di HP, di tengah pada desktop --}}
    <dialog
        id="qrisModal"
        data-aktif="{{ Illuminate\Support\Js::encode($aktifData) }}"
        aria-labelledby="qrisJudul"
        class="mx-auto mb-0 mt-auto w-full max-w-full rounded-t-3xl bg-white p-6 text-center text-[#12263a] backdrop:bg-slate-900/70 sm:my-auto sm:max-w-sm sm:rounded-3xl"
    >

        <h2
            id="qrisJudul"
            class="font-['Fraunces',serif] text-xl font-bold"
        >
            Pembayaran QRIS
        </h2>

        <p
            id="qrisTotal"
            class="mt-1 text-2xl font-bold"
        ></p>

        <img
            id="qrisGambar"
            alt="Kode QRIS"
            class="mx-auto mt-4 aspect-square w-full max-w-64 object-contain"
        >

        <p
            id="qrisStatus"
            role="status"
            class="mt-4 rounded-lg px-3 py-3 font-semibold"
        ></p>

        <p
            id="qrisOrder"
            class="mt-2 break-all text-xs text-slate-500"
        ></p>

        <form method="dialog">

            <button
                class="mt-4 h-12 w-full rounded-lg border border-slate-300 font-semibold hover:bg-slate-50"
            >
                Tutup
            </button>

        </form>

    </dialog>


    {{-- JavaScript QRIS --}}
    <script>
    (() => {

        const $ = (id) => document.getElementById(id);

        const modal = $('qrisModal');
        const form = $('topupForm');
        const btn = $('buatBtn');

        const teks = {

            pending: [
                'Menunggu pembayaran…',
                'bg-amber-100',
                'text-amber-800'
            ],

            paid: [
                'Pembayaran berhasil, saldo bertambah',
                'bg-emerald-100',
                'text-emerald-800'
            ],

            expired: [
                'QRIS kedaluwarsa, buat yang baru',
                'bg-red-100',
                'text-red-800'
            ],

            cancel: [
                'Pembayaran dibatalkan',
                'bg-red-100',
                'text-red-800'
            ],

            deny: [
                'Pembayaran ditolak',
                'bg-red-100',
                'text-red-800'
            ]

        };

        let timer;
        let berubah = false;


        // Menampilkan informasi QRIS
        function tampil(t) {

            const [pesan, ...kelas] = teks[t.status] ?? teks.pending;

            $('qrisTotal').textContent =
                'Rp ' + Number(t.jumlah).toLocaleString('id-ID');

            $('qrisGambar').src = t.qr_url;

            $('qrisGambar').hidden = t.status !== 'pending';

            $('qrisOrder').textContent = t.order_id;

            $('qrisStatus').textContent = pesan;

            $('qrisStatus').className =
                'mt-4 rounded-lg px-3 py-3 font-semibold ' + kelas.join(' ');

            if (!modal.open) {
                modal.showModal();
            }

            clearTimeout(timer);

            if (t.status === 'pending') {

                timer = setTimeout(() => cek(t.url), 4000);

            } else {

                berubah = true;

            }

        }


        // Mengecek status pembayaran secara berkala
        async function cek(url) {

            try {

                const res = await fetch(url, {
                    headers: {
                        Accept: 'application/json'
                    },
                    cache: 'no-store'
                });

                if (!res.ok) {
                    throw new Error();
                }

                const t = await res.json();

                if (modal.open) {
                    tampil(t);
                }

            } catch {

                if (modal.open) {
                    timer = setTimeout(() => cek(url), 8000);
                }

            }

        }


        // Membuat transaksi top up
        form.addEventListener('submit', async (e) => {

            e.preventDefault();

            btn.disabled = true;
            btn.textContent = 'Membuat QRIS…';

            $('formError').textContent = '';

            try {

                const res = await fetch(form.action, {

                    method: 'POST',

                    headers: {
                        Accept: 'application/json'
                    },

                    body: new FormData(form)

                });

                const data = await res.json();

                if (!res.ok) {
                    throw new Error(
                        res.status === 422 ? data.message : ''
                    );
                }

                berubah = true;

                tampil(data);

            } catch (err) {

                $('formError').textContent =
                    err.message ||
                    'QRIS gagal dibuat. Muat ulang halaman lalu coba lagi.';

            } finally {

                btn.disabled = false;
                btn.textContent = 'Buat QRIS';

            }

        });


        // Tombol nominal cepat
        document.querySelectorAll('[data-nominal]').forEach((b) => {

            b.onclick = () => {
                $('jumlah').value = b.dataset.nominal;
            };

        });


        // Membuka QRIS dari riwayat transaksi
        document.querySelectorAll('[data-lihat]').forEach((b) => {

            b.onclick = async () => {

                const res = await fetch(b.dataset.lihat, {

                    headers: {
                        Accept: 'application/json'
                    },

                    cache: 'no-store'

                });

                if (res.ok) {
                    tampil(await res.json());
                }

            };

        });


        // Ketika popup ditutup
        modal.addEventListener('close', () => {

            clearTimeout(timer);

            if (berubah) {
                location.href = '/dashboard';
            }

        });


        // Memuat transaksi aktif dari Blade
        const aktif = JSON.parse(modal.dataset.aktif || 'null');

        if (aktif) {
            tampil(aktif);
        }

    })();
    </script>

</x-layout>