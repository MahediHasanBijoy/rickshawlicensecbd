<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Application;
use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Applicant extends Model
{

    protected $fillable = [
        'area_id', 'category_id',
        'applicant_name', 'guardian_name',
        'present_address', 'permanent_address',
        'nid_no', 'email', 'phone',
        'bank_name', 'pay_order_no', 'amount', 'order_date',
        'applicant_image', 'signature_image', 'nid_image', 'py_order_image',
    ];
    protected static function booted()
    {
        static::creating(function ($application) {
            
            $settings=ApplicationSetting::latest()->first();
           
            $prefix = now()->format('Y') . '-';
            $lastapplication = self::where('application_number', 'like', $prefix . '%')->orderByDesc('application_number')->first();
            $number = $lastapplication
                ? ((int)substr($lastapplication->application_number, -4)) + 1
                : 1;
            $application->application_number = $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
            $application->applicaton_date = now()->format('Y-m-d');
            $application->applicant_year = $settings->license_year-1;
        });
        // static::created(function($application){
        //         $settings=ApplicationSetting::latest()->first();
        //         // $applicant = Applicant::find($payment->applicant_id);
        //         $prefix = 'INV-' . now()->format('Y') . '-';
        //         $lastpayment = Payment::where('invoice_no', 'like', $prefix . '%')->orderByDesc('invoice_no')->first();
        //         $number = $lastpayment
        //             ? ((int)substr($lastpayment->invoice_no , -4)) + 1
        //             : 1;
        //      $application->payment()->create([
        //         'invoice_no'         => $prefix . str_pad($number, 4, '0', STR_PAD_LEFT),
        //         'fee'               =>$settings->application_fee,
        //         'yearly_fee'         => $application->amount ?? 0,
        //         'security_payable'   => $settings->security_fee ?? 0,
        //         'security_refundable'=> $settings->security_fee_refund ?? 0,
        //         'yearly_fee_date'    => $application->order_date,
        //         // 'fee_date' => now()->format('Y-m-d'),
        //         // 'fee_paid' => 'paid',
        //         // 'created_by' => auth()->id(),
        //          'payment_date' => now()->format('Y-m-d'),
        //     ]);

        // });

         static::updated(function ($application) {
            
            $settings=ApplicationSetting::latest()->first();
            if ($application->isDirty('status') && $application->status === 'approved') {

                $area = Area::find($application->area_id);
                $digits = strlen($area->end_number);

                // ===== LICENSE NUMBER GENERATION =====
                $last = self::where([
                        'area_id' => $area->id,
                        'applicant_year' => $application->applicant_year,
                    ])
                    ->whereNotNull('license_number')
                    ->max(DB::raw("CAST(license_number AS UNSIGNED)"));

                $next = $last ? $last + 1 : $area->start_number;
                $licenseNumber = str_pad($next, $digits, '0', STR_PAD_LEFT);

                // ===== EXPIRE DATE LOGIC =====
                $currentYear = now()->year;
                $currentMonth = now()->month;

                if ($settings->license_year > $currentYear) {
                    // January → expire this year
                    $expireYear = $currentYear + 1;
                } else {
                    // February to December → expire next year
                    $expireYear = $currentYear;
                }

                $expireDate = $expireYear . '-12-31';
                
                $application->license_number = $licenseNumber;
                $application->expire_date = $expireDate;
                $application->approval_date = now()->format('Y-m-d');
                $application->saveQuietly();
            }

            if($application->isDirty('is_rejected') && $application->is_rejected){
                $application->status='rejected';
                $application->saveQuietly();
            }
             if($application->isDirty('is_rejected') && !$application->is_rejected){
                $application->status='pending';
                $application->saveQuietly();
            }
        });
    }
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

     public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    // this method will be removed.
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
    public function paymentInfos(): HasMany
    {
        return $this->hasMany(PaymentInfo::class);
    }

    public function paymentItems(): HasManyThrough
    {
        return $this->hasManyThrough(
            PaymentItem::class,
            PaymentInfo::class,
            'applicant_id',
            'payment_info_id',
            'id',
            'id'
        );
    }

    // Has this applicant a successful payment containing this fee type?
    public function hasPaid(string $feeType): bool
    {
        return PaymentItem::where('fee_type', $feeType)
            ->whereHas('paymentInfo', fn ($q) => $q->where('applicant_id', $this->id)->paid())
            ->exists();
    }
    public function discardUnpaid(): bool
    {
        // The gateway confirmed money for this applicant: never delete, even if reconcile is still pending
        if (DB::table('gateway_payment_attempts')
                ->where('applicant_id', $this->id)->where('status', 'success')->exists()) {
            return false;
        }
        if ($this->hasPaid('application_fee')) {
            return false;
        }

        $fileFields = ['applicant_image', 'signature_image', 'nid_image',
                    'citizen_certificate_image', 'category_proof_image'];

        // collect file paths before deleting the row
        $paths = collect($fileFields)->map(fn ($f) => $this->{$f})->filter()->all();
        $id    = $this->id;

        try {
            Log::warning('Unpaid applicant discarded', [
                'applicant_id' => $this->id, 'nid' => $this->nid_no, 'phone' => $this->phone,
                'attempts' => DB::table('gateway_payment_attempts')->where('applicant_id', $this->id)
                                ->pluck('reference_id'),
            ]);
            // payment_infos / payment_items go with it if their foreign keys use cascadeOnDelete
            DB::transaction(fn () => $this->delete());   // use forceDelete() if Applicant uses SoftDeletes
        } catch (Throwable $e) {
            Log::error('Failed to discard applicant after payment failure', [
                'applicant_id' => $id,
                'error'        => $e->getMessage(),
            ]);
            return false;
        }

        // delete files only after the database delete has succeeded
        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }

        return true;
    }
}
