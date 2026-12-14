<?php

namespace App\Filament\Resources\Applicants\Pages;

use App\Filament\Resources\Applicants\ApplicantResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewApplicant extends ViewRecord
{
    protected static string $resource = ApplicantResource::class;
    protected string $view = 'filament.resources.applicants.pages.view-applicant';

    public function getTitle(): string
    {
        return "আবেদন নং: {$this->record->application_number} — {$this->record->applicant_name}";
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('confirm')
                ->label('আবেদন নিশ্চিত করুন')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('আবেদন নিশ্চিতকরণ')
                ->modalDescription('আপনি কি এই আবেদনটি নিশ্চিত করতে চান? নিশ্চিত করার পর আবেদনের Status confirmed হবে।')
                ->modalSubmitActionLabel('হ্যাঁ, নিশ্চিত করুন')

                ->visible(fn () =>
                    $this->record->status === 'pending'
                    &&
                    $this->record->paymentInfos()
                        ->where('type', 'payment')
                        ->where('status', 'success')
                        ->whereHas('items', function ($query) {
                            $query->where('fee_type', 'application_fee');
                        })
                        ->exists()
                )

                ->action(function () {

                    // পুনরায় যাচাই করা হচ্ছে
                    $applicationFeePaid = $this->record->paymentInfos()
                        ->where('type', 'payment')
                        ->where('status', 'success')
                        ->whereHas('items', function ($query) {
                            $query->where('fee_type', 'application_fee');
                        })
                        ->exists();

                    if ($this->record->status !== 'pending' || ! $applicationFeePaid) {
                        Notification::make()
                            ->title('আবেদন নিশ্চিত করা সম্ভব নয়')
                            ->body('আবেদনটি Pending থাকতে হবে এবং আবেদন ফি সফলভাবে পরিশোধিত হতে হবে।')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->update([
                        'status' => 'confirmed',
                        'confirmed_by' => Auth::id(),
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('আবেদন সফলভাবে নিশ্চিত করা হয়েছে')
                        ->success()
                        ->send();
                }),
                Action::make('returnApplication')
                ->label('আবেদন ফেরত দিন')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->visible(fn () => in_array($this->record->status, ['pending']))
                ->modalHeading('আবেদন ফেরত প্রদান')
                ->modalDescription('আবেদনের তথ্যে কোনো অসংগতি থাকলে ফেরত দেওয়ার কারণ লিখুন।')
                ->modalSubmitActionLabel('আবেদন ফেরত দিন')
                ->modalCancelActionLabel('বাতিল')
                ->schema([
                    Textarea::make('note')
                        ->label('ফেরত দেওয়ার কারণ')
                        ->placeholder('যেমন: জাতীয় পরিচয়পত্রের তথ্যের সাথে আবেদনের তথ্যের মিল নেই।')
                        ->required()
                        ->minLength(5)
                        ->maxLength(2000)
                        ->rows(4),
                ])
                ->requiresConfirmation()
                ->action(function (array $data) {

                    if (! in_array($this->record->status, ['pending', 'confirmed'])) {
                        Notification::make()
                            ->title('আবেদন ফেরত দেওয়া সম্ভব নয়')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->update([
                        // 'status' => 'returned',
                        'note' => $data['note'],
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('আবেদন ফেরত দেওয়া হয়েছে')
                        ->body('আবেদন ফেরত দেওয়ার কারণ সংরক্ষণ করা হয়েছে।')
                        ->success()
                        ->send();
                }),

            
            Action::make('Print Receipt')
                ->label('রশিদ প্রিন্ট করুন')
                ->url(fn () => route('applicant.receipt', ['app_id' => $this->record->id]))
                ->openUrlInNewTab()
                ->visible(fn () => ! in_array($this->record->status, ['pending', 'rejected'])),
        ];
    }
}
