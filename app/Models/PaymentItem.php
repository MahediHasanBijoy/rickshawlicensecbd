<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentItem extends Model
{
    protected $guarded = [];
    protected $casts = ['fee_date' => 'date'];
    public function paymentInfo() { return $this->belongsTo(PaymentInfo::class); }
}
