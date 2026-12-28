<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'order_id', 'tipe', 'jumlah', 'status', 'qr_url'])]
class Transaksi extends Model
{
    //
}
