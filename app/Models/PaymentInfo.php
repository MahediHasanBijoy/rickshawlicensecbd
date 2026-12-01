<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentInfo extends Model
{
    protected $guarded = [];
    protected $casts = ['gateway_response' => 'array', 'payment_date' => 'date', 'payment_url_expires_at' => 'datetime',];

    public function applicant() { return $this->belongsTo(Applicant::class); }
    public function items()     { return $this->hasMany(PaymentItem::class); }

    public function scopePaid($q)    { return $q->where('type', 'payment')->where('status', 'success'); }
    public function scopeRefunds($q) { return $q->where('type', 'refund')->where('status', 'success'); }

    public function amountOf(string $itemType): float
    {
        return (float) $this->items->firstWhere('fee_type', $itemType)?->amount;
    }
}
