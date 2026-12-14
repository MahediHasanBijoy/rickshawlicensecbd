<?php

namespace App\Filament\Resources\Applicants\Tables;

use App\Helpers\Helper;
use App\Models\Applicant;
use App\Models\ApplicationSetting;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\View\Components\BadgeComponent;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApplicantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('area.area_name')
                //     ->label(__('forms.area_name'))
                //     ->searchable(),
                // TextColumn::make('category.category_name')
                //     ->label(__('forms.category_name'))
                    // ->searchable(),
                ImageColumn::make('applicant_image')
                    ->label('ছবি')
                    ->disk('public')
                    ->circular()
                    ->imageSize(45),
                TextColumn::make('application_number')
                    ->label('আবেদন নং')
                    ->copyable()
                    ->weight('bold')
                    ->color('primary')
                    ->formatStateUsing(fn($state)=> Helper::en2bn($state))
                    ->searchable(),
                TextColumn::make('license_number')
                    ->label('লাইসেন্স নাম্বার')
                    ->formatStateUsing(fn (string $state): string => Helper::en2bn($state))
                    // ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable(),
                TextColumn::make('applicant_name')
                    ->label(__('forms.applicant_name'))
                    ->searchable(),
                TextColumn::make('guardian_name')
                    ->label(__('forms.guardian_name'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('nid_no')
                    ->label(__('forms.nid_no'))
                    ->formatStateUsing(fn($state)=> Helper::en2bn($state))
                    ->searchable(),
                TextColumn::make('category.category_name')
                    ->label(__('forms.category_name'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                // TextColumn::make('email')
                //     ->label(__('forms.email'))
                //     ->searchable(),
                TextColumn::make('phone')
                    ->label(__('forms.phone'))
                    ->copyable()
                    ->formatStateUsing(fn($state)=> Helper::en2bn($state))
                    ->searchable(),
                TextColumn::make('bank_name')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(__('forms.bank_name'))
                    ->searchable(),
                TextColumn::make('pay_order_no')
                    ->label(__('forms.pay_order_no'))
                    ->formatStateUsing(fn($state)=> Helper::en2bn($state))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                // TextColumn::make('amount')
                //     ->label(__('forms.amount'))
                //     ->formatStateUsing(fn($state)=> Helper::en2bn($state))
                //     ->searchable(),
                // TextColumn::make('order_date')
                //     ->label(__('forms.order_date'))
                //     ->date()
                //     ->sortable(),
                TextColumn::make('applicaton_date')
                    ->label(__('forms.applicaton_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('forms.status'))
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'confirmed',
                        'success' => 'approved',
                        'danger' => 'unselected',
                    ])
                    ->sortable(),
                // TextColumn::make('confirm_date')
                //     ->label(__('forms.confirm_date'))
                //     ->date()
                //     ->sortable(),
                // TextColumn::make('approval_date')
                //     ->label(__('forms.approval_date'))
                //     ->date()
                //     ->sortable(),
                // TextColumn::make('expire_date')
                //     ->label(__('forms.expire_date'))
                //     ->date()
                //     ->sortable(),
                // ImageColumn::make('applicant_image')
                //     ->label(__('forms.applicant_image')),
                // ImageColumn::make('signature_image')
                //     ->label(__('forms.signature_image')),
                // ImageColumn::make('nid_image')
                //     ->label(__('forms.nid_image')),
                // ImageColumn::make('py_order_image')
                //     ->label(__('forms.py_order_image')),
                TextColumn::make('confirmed_by.name')
                    ->label(__('forms.confirmed_by'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('approved_by')
                    ->label(__('forms.area_name'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([

                SelectFilter::make('applicant_year')
                    ->label('আবেদনের বছর')
                    ->options(fn () => Applicant::query()
                        ->whereNotNull('applicant_year')
                        ->distinct()
                        ->orderByDesc('applicant_year')
                        ->pluck('applicant_year', 'applicant_year')
                        ->mapWithKeys(fn ($year) => [
                            $year => \App\Helpers\Helper::en2bn((string) $year),
                        ])
                        ->toArray()
                    )
                    ->default(
                        fn () => (int) (
                            ApplicationSetting::query()
                                ->latest('id')
                                ->value('license_year') - 1
                        )
                    )
                    ->query(function (Builder $query, array $data): Builder {

                        if (filled($data['value'] ?? null)) {
                            $query->where(
                                'applicant_year',
                                $data['value']
                            );
                        }

                        return $query;
                    }),

            ])
            ->defaultSort('id', 'desc')
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->label(''),
                Action::make('selected')
                    ->label('')
                    ->icon('heroicon-o-document-check')
                    ->action(function ($record) {
                        $record->update([
                            'status' => 'selected',
                        ]);
                        
                    })
                    ->color('warning')
                    ->visible(fn($record)=>$record->status==='confirmed' && auth()->user()->hasRole('super_admin')),
                Action::make('unselect')
                    ->label('')
                    ->icon('heroicon-o-x-circle')
                    ->action(function ($record) {
                        $record->update([
                            'status' => 'unselected',
                        ]);

                    })
                    ->color('danger')
                    ->visible(fn($record)=>$record->status==='confirmed' && auth()->user()->hasRole('super_admin')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
