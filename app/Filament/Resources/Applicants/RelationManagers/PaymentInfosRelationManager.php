<?php

namespace App\Filament\Resources\Applicants\RelationManagers;

use App\Models\PaymentInfo;
use App\Models\PaymentItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentInfosRelationManager extends RelationManager
{
    protected static string $relationship = 'paymentInfos';

    protected static bool $isLazy = false;

    protected static ?string $title = 'পেমেন্ট তথ্য';

    protected static ?string $modelLabel = 'পেমেন্ট';

    protected static ?string $pluralModelLabel = 'পেমেন্ট সমূহ';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query->with('items')
            )
            ->defaultSort('payment_date', 'desc')
            ->columns([

                Tables\Columns\TextColumn::make('invoice_no')
                    ->label('ইনভয়েস নম্বর')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('type')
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

                Tables\Columns\TextColumn::make('status')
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

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('মোট টাকা')
                    ->money('BDT')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_date')
                    ->label('পেমেন্টের তারিখ')
                    ->date('d/m/Y')
                    ->placeholder('তারিখ নেই')
                    ->sortable(),

                Tables\Columns\TextColumn::make('items_summary')
                    ->label('খাতভিত্তিক বিবরণ')
                    ->state(function (PaymentInfo $record): string {
                        return $record->items
                            ->map(function (PaymentItem $item) {
                                $amount = number_format(
                                    (float) $item->amount,
                                    2
                                );

                                return "{$item->fee_type}: ৳{$amount}";
                            })
                            ->implode(' | ');
                    })
                    ->wrap()
                    ->placeholder('কোনো Item নেই'),

            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }
}
