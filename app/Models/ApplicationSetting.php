<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationSetting extends Model
{
    // 
    public function licenseFeeBreakdown(): array
    {
        $tax = round(($this->yearly_fee + $this->security_fee) * $this->tax_percent / 100, 2);
        return [
            'items' => [
                ['fee_type' => 'yearly_fee',   'amount' => (float) $this->yearly_fee],
                ['fee_type' => 'security_fee', 'amount' => (float) $this->security_fee],
                ['fee_type' => 'tax',          'amount' => $tax],
            ],
            'total' => (float) $this->yearly_fee + (float) $this->security_fee + $tax,
        ];
    }
}
