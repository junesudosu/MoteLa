<?php

namespace App\Http\Controllers;

use App\Models\Saldo;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TransaksiController extends Controller
{
    private function dataQris(Transaksi $trx): array{
    return $trx->only('order_id', 'jumlah', 'status', 'qr_url')
        + ['url' => route('topup.show', $trx)];
}
    public function topupStore(Request $request){
        $data = $request->validate(['jumlah' => 'required|integer|min:10000|max:5000000']);
        $trx = Transaksi::create([
            'user_id' => Auth::id(),
            'order_id' => 'TOPUP-' . Str::ulid(),
            'tipe' => 'topup',
            'jumlah' => $data['jumlah'],
        ]);
        $res = Http::withBasicAuth(config('services.midtrans.server_key'), '')->post('https://api.sandbox.midtrans.com/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $trx->order_id,
                'gross_amount' => (int) $trx->jumlah,
            ]
        ])->throw()->json();
        $qr = collect($res['actions'] ?? [])->firstWhere('name', 'generate-qr-code');
        abort_unless($qr, 502, 'Gagal memuat QRIS: ' . ($res['status_message'] ?? ''));
        $trx->update(['qr_url' => $qr['url']]);
        return $request->expectsJson()
        ? response()->json($this->dataQris($trx->refresh()))
        : redirect()->route('topup.show', $trx);
    }
    public function showTransaksi(Transaksi $transaksi){
        abort_unless($transaksi->user_id === Auth::id(), 403);
        return request()->expectsJson()
        ? response()->json($this->dataQris($transaksi))
        : view('dashboard', ['aktif' => $transaksi]);
    }
    public function topupNotification(Request $request){
        $expected = hash('sha512', $request->order_id
        . $request->status_code
        . $request->gross_amount
        . config('services.midtrans.signature_key'));
        abort_unless(hash_equals($expected, (string) $request->signature_key), 403);
        DB::transaction(function () use ($request) {
            $trx = Transaksi::where('order_id', $request->order_id)->lockForUpdate()->firstOrFail();
            if ($trx->status !== 'pending') return;
            if ($request->transaction_status === 'expire'){
                $trx->update(['status' => 'expired']);
                return;
            }
            if ($request->transaction_status === 'cancel'){
                $trx->update(['status' => 'cancel']);
                return;
            }
            if ($request->transaction_status === 'deny'){
                $trx->update(['status' => 'deny']);
                return;
            }
            if ($request->transaction_status === 'settlement'){
                $trx->update(['status' => 'paid']);
                Saldo::firstOrCreate(['user_id' => $trx->user_id])->increment('jumlah', $trx->jumlah);
            }
        });
        return response()->json(['ok' => true]);
    }
}
