<?php

namespace App\Filament\Resources\Applicants\RelationManagers;

use App\Models\Applicant;
use App\Models\ApplicationSetting;
use App\Models\PaymentInfo;
use App\Models\PaymentItem;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'paymentItems';

    protected static bool $isLazy = false;

    protected static ?string $title = 'খাত ভিত্তিক তথ্য তথ্য';

    protected static ?string $modelLabel = 'পেমেন্ট আইটেম';

    protected static ?string $pluralModelLabel = 'পেমেন্ট আইটেম সমূহ';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query->with('paymentInfo')
            )
            ->defaultSort('created_at', 'desc')
            ->columns([

                TextColumn::make('paymentInfo.invoice_no')
                    ->label('ইনভয়েস নম্বর')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('paymentInfo.payment_date')
                    ->label('পেমেন্টের তারিখ')
                    ->date('d/m/Y')
                    ->placeholder('তারিখ নেই')
                    ->sortable(),

                TextColumn::make('paymentInfo.type')
                    ->label('ধরন')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'payment' => 'পেমেন্ট',
                        'refund' => 'রিফান্ড',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'payment' => 'success',
                        'refund' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('paymentInfo.status')
                    ->label('অবস্থা')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'অপেক্ষমাণ',
                        'success' => 'সফল',
                        'failed' => 'ব্যর্থ',
                        'cancelled' => 'বাতিল',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'success' => 'success',
                        'pending' => 'warning',
                        'failed', 'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('fee_type')
                    ->label('পেমেন্টের খাত')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'application_fee' => 'আবেদন ফি',
                        'yearly_fee' => 'বার্ষিক ফি',
                        'license_fee' => 'লাইসেন্স ফি',
                        'security_fee' => 'জামানত',
                        'tax' => 'ট্যাক্স',
                        'vat' => 'ভ্যাট',
                        'security_refund' => 'জামানত ফেরত',
                        'yearly_fee_refund' => 'বার্ষিক ফি ফেরত',
                        'fee_refund' => 'ফি ফেরত',
                        default => str($state)->replace('_', ' ')->title(),
                    })
                    ->searchable(),

                TextColumn::make('description')
                    ->label('বিবরণ')
                    ->placeholder('—')
                    ->wrap(),

                TextColumn::make('amount')
                    ->label('টাকার পরিমাণ')
                    ->money('BDT')
                    ->sortable(),

                TextColumn::make('fee_date')
                    ->label('খাতের তারিখ')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),

            ])
            ->recordActions([

                Action::make('refundSecurityFee')
                    ->label('জামানত ফেরত')
                    ->icon('heroicon-o-banknotes')
                    ->color('warning')

                    ->visible(fn (PaymentItem $record): bool =>
                        $this->canRefundSecurityFee($record)
                    )

                    ->modalHeading('জামানত ফেরত')

                    ->modalDescription(
                        'Application Setting-এ নির্ধারিত Refund Amount অনুযায়ী জামানত ফেরত দেওয়া হবে।'
                    )

                    ->modalSubmitActionLabel('রিফান্ড নিশ্চিত করুন')

                    ->schema([

                        TextInput::make('refund_amount')
                            ->label('রিফান্ডের পরিমাণ')
                            ->default(
                                fn () => ApplicationSetting::query()
                                    ->latest('id')
                                    ->value('security_fee_refund')
                            )
                            ->prefix('৳')
                            ->disabled()
                            ->dehydrated(false),

                        Select::make('refund_method')
                            ->label('রিফান্ডের মাধ্যম')
                            ->options([
                                'cash' => 'নগদ',
                                'bank' => 'ব্যাংক',
                            ])
                            ->required()
                            ->live(),

                        TextInput::make('refund_bank_name')
                            ->label('ব্যাংকের নাম')
                            ->visible(fn (Get $get) =>
                                $get('refund_method') === 'bank'
                            )
                            ->required(fn (Get $get) =>
                                $get('refund_method') === 'bank'
                            )
                            ->default('জনতা ব্যাংক')
                            ->maxLength(255),

                        TextInput::make('refund_reference')
                            ->label('চেক / ট্রানজেকশন নম্বর')
                            ->visible(fn (Get $get) =>
                                $get('refund_method') === 'bank'
                            )
                            ->required(fn (Get $get) =>
                                $get('refund_method') === 'bank'
                            )
                            ->maxLength(255),

                        Textarea::make('refund_remarks')
                            ->label('মন্তব্য')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),

                    ])

                    // requiresConfirmation() ইচ্ছাকৃতভাবে বাদ দেওয়া হয়েছে।
                    // এই Form Modal থেকেই Refund Confirm হবে।

                    ->action(function (
                        array $data,
                        PaymentItem $record
                    ): void {

                        $applicantId = $this->getOwnerRecord()->getKey();

                        DB::transaction(function () use (
                            $data,
                            $record,
                            $applicantId
                        ) {

                            // Applicant Lock
                            Applicant::query()
                                ->whereKey($applicantId)
                                ->lockForUpdate()
                                ->firstOrFail();

                            // মূল Payment Item Lock
                            $item = PaymentItem::query()
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->firstOrFail();

                            // মূল Payment Information Lock
                            $payment = PaymentInfo::query()
                                ->whereKey($item->payment_info_id)
                                ->lockForUpdate()
                                ->firstOrFail();

                            // মূল Payment যাচাই
                            if (
                                $item->fee_type !== 'security_fee' ||
                                $payment->applicant_id != $applicantId ||
                                $payment->type !== 'payment' ||
                                $payment->status !== 'success'
                            ) {
                                throw ValidationException::withMessages([
                                    'refund_method' =>
                                        'এই Security Fee-এর Refund করা যাবে না।',
                                ]);
                            }

                            // সর্বশেষ Application Setting
                            $settings = ApplicationSetting::query()
                                ->latest('id')
                                ->first();

                            $refundAmount = round(
                                (float) ($settings?->security_fee_refund ?? 0),
                                2
                            );

                            if ($refundAmount <= 0) {
                                throw ValidationException::withMessages([
                                    'refund_method' =>
                                        'Application Setting-এ Refund Amount নির্ধারণ করা নেই।',
                                ]);
                            }

                            // Refund Method যাচাই
                            if (! in_array($data['refund_method'] ?? null, ['cash', 'bank'], true)) {
                                throw ValidationException::withMessages([
                                    'refund_method' =>
                                        'সঠিক Refund Method নির্বাচন করুন।',
                                ]);
                            }

                            // মোট সফল Security Fee
                            $totalPaid = (float) DB::table('payment_items')
                                ->join(
                                    'payment_infos',
                                    'payment_infos.id',
                                    '=',
                                    'payment_items.payment_info_id'
                                )
                                ->where('payment_infos.applicant_id', $applicantId)
                                ->where('payment_infos.type', 'payment')
                                ->where('payment_infos.status', 'success')
                                ->where('payment_items.fee_type', 'security_fee')
                                ->sum('payment_items.amount');

                            // মোট সফল Security Refund
                            $totalRefunded = (float) DB::table('payment_items')
                                ->join(
                                    'payment_infos',
                                    'payment_infos.id',
                                    '=',
                                    'payment_items.payment_info_id'
                                )
                                ->where('payment_infos.applicant_id', $applicantId)
                                ->where('payment_infos.type', 'refund')
                                ->where('payment_infos.status', 'success')
                                ->where('payment_items.fee_type', 'security_refund')
                                ->sum('payment_items.amount');

                            $remainingAmount = round(
                                $totalPaid - $totalRefunded,
                                2
                            );

                            if ($refundAmount > $remainingAmount) {
                                throw ValidationException::withMessages([
                                    'refund_method' =>
                                        'নির্ধারিত Refund Amount অবশিষ্ট জামানতের চেয়ে বেশি।',
                                ]);
                            }

                            // Bank হলে তথ্য যাচাই
                            if ($data['refund_method'] === 'bank') {

                                if (
                                    blank($data['refund_bank_name'] ?? null) ||
                                    blank($data['refund_reference'] ?? null)
                                ) {
                                    throw ValidationException::withMessages([
                                        'refund_method' =>
                                            'ব্যাংকের নাম ও চেক/ট্রানজেকশন নম্বর দিতে হবে।',
                                    ]);
                                }
                            }

                            // Refund Invoice Number
                            do {
                                $invoiceNo = 'REF-' .
                                    now()->format('Ymd') . '-' .
                                    Str::upper(Str::random(8));

                            } while (
                                PaymentInfo::query()
                                    ->where('invoice_no', $invoiceNo)
                                    ->where('type', 'refund')
                                    ->exists()
                            );

                            // Refund Payment Information তৈরি
                            $refund = PaymentInfo::create([

                                'applicant_id' => $applicantId,

                                'invoice_no' => $invoiceNo,

                                'type' => 'refund',

                                'status' => 'success',

                                'total_amount' => $refundAmount,

                                'currency' => 'BDT',

                                'payment_date' => now()->toDateString(),

                                'refund_method' => $data['refund_method'],

                                'refund_bank_name' =>
                                    $data['refund_method'] === 'bank'
                                        ? $data['refund_bank_name']
                                        : null,

                                'refund_reference' =>
                                    $data['refund_method'] === 'bank'
                                        ? $data['refund_reference']
                                        : null,

                                'refund_remarks' =>
                                    $data['refund_remarks'] ?? null,

                                'created_by' => Auth::id(),

                                'updated_by' => Auth::id(),

                            ]);

                            // Refund Payment Item তৈরি
                            $refund->items()->create([

                                'fee_type' => 'security_refund',

                                'amount' => $refundAmount,

                                'fee_date' => now()->toDateString(),

                                'description' => 'Security Fee Refund',

                            ]);

                        });

                    })

                    ->successNotificationTitle(
                        'জামানত ফেরত সফলভাবে সংরক্ষিত হয়েছে।'
                    )

                    ->failureNotificationTitle(
                        'জামানত ফেরত সংরক্ষণ করা যায়নি।'
                    ),

            ])
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    /**
     * Security Fee Refund করা যাবে কি না যাচাই।
     */
    protected function canRefundSecurityFee(PaymentItem $record): bool
    {
        if (
            $record->fee_type !== 'security_fee' ||
            $record->paymentInfo?->type !== 'payment' ||
            $record->paymentInfo?->status !== 'success'
        ) {
            return false;
        }

        $refundAmount = (float) (
            ApplicationSetting::query()
                ->latest('id')
                ->value('security_fee_refund') ?? 0
        );

        if ($refundAmount <= 0) {
            return false;
        }

        $applicantId = $this->getOwnerRecord()->getKey();

        $totalPaid = (float) DB::table('payment_items')
            ->join(
                'payment_infos',
                'payment_infos.id',
                '=',
                'payment_items.payment_info_id'
            )
            ->where('payment_infos.applicant_id', $applicantId)
            ->where('payment_infos.type', 'payment')
            ->where('payment_infos.status', 'success')
            ->where('payment_items.fee_type', 'security_fee')
            ->sum('payment_items.amount');

        $totalRefunded = (float) DB::table('payment_items')
            ->join(
                'payment_infos',
                'payment_infos.id',
                '=',
                'payment_items.payment_info_id'
            )
            ->where('payment_infos.applicant_id', $applicantId)
            ->where('payment_infos.type', 'refund')
            ->where('payment_infos.status', 'success')
            ->where('payment_items.fee_type', 'security_refund')
            ->sum('payment_items.amount');

        return round($totalPaid - $totalRefunded, 2) >= $refundAmount;
    }
}
