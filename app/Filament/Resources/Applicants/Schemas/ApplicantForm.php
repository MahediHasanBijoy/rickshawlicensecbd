<?php

namespace App\Filament\Resources\Applicants\Schemas;

use App\Helpers\Helper;
use App\Models\ApplicationSetting;
use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Carbon\Carbon;

use function Symfony\Component\Clock\now;

class ApplicantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Wizard::make([

                    // =========================================
                    // Step 1: রুট ও ক্যাটাগরি নির্বাচন
                    // =========================================

                    Step::make('রুট ও ক্যাটাগরি নির্বাচন')
                        ->id('selection')
                        ->schema([

                            Section::make('রুট ও ক্যাটাগরি নির্বাচন')
                                ->schema([

                                    Select::make('area_id')
                                        ->label(__('forms.area_name'))
                                        ->relationship('area', 'area_name')
                                        ->required(),

                                    Select::make('category_id')
                                        ->label(__('forms.category_name'))
                                        ->relationship('category', 'category_name')
                                        ->required()
                                        ->reactive()
                                        // ->afterStateUpdated(function (callable $set, $state) {

                                        //     $category = Category::find($state);

                                        //     if (! $category) {
                                        //         return;
                                        //     }

                                        //     $settings = ApplicationSetting::latest()->first();

                                        //     if (! $settings) {
                                        //         return;
                                        //     }

                                        //     if ($category->category_slug == 'special') {

                                        //         $today = Carbon::parse(Carbon::today()->toDateString());

                                        //         $lastDay = Carbon::parse(
                                        //             Carbon::now()->endOfYear()->toDateString()
                                        //         );

                                        //         $remainingDays = $today->diffInDays($lastDay) + 1;

                                        //         $yearly_fee = $settings->license_year > date('Y')
                                        //             ? $settings->yearly_fee
                                        //             : $remainingDays * $settings->daily_fee;

                                        //         $set('amount', Helper::en2bn($yearly_fee));

                                        //     } else {

                                        //         $set('amount', Helper::en2bn($settings->yearly_fee));

                                        //     }
                                        // })
                                        ->disabled(fn ($record) =>
                                            $record?->status == 'approved'
                                            || $record?->status == 'unselected'
                                        ),

                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                        ]),

                    // =========================================
                    // Step 2: ব্যক্তিগত তথ্য
                    // =========================================

                    Step::make('ব্যক্তিগত তথ্য')
                        ->id('personal')
                        ->schema([

                            Section::make('ব্যক্তিগত তথ্য')
                                ->schema([

                                    TextInput::make('applicant_name')
                                        ->label(__('forms.applicant_name'))
                                        ->required(),

                                    TextInput::make('guardian_name')
                                        ->label(__('forms.guardian_name'))
                                        ->required(),

                                    Textarea::make('present_address')
                                        ->label(__('forms.present_address'))
                                        ->required(),

                                    Textarea::make('permanent_address')
                                        ->label(__('forms.permanent_address'))
                                        ->required(),

                                    Grid::make(3)
                                        ->schema([

                                            TextInput::make('nid_no')
                                                ->label(__('forms.nid_no'))
                                                ->unique(
                                                    ignoreRecord: true,
                                                    modifyRuleUsing: fn ($rule) =>
                                                        $rule->where(
                                                            'applicant_year',
                                                            now()->format('Y')
                                                        )
                                                )
                                                ->required()
                                                ->formatStateUsing(
                                                    fn ($state) => Helper::en2bn($state)
                                                )
                                                ->dehydrateStateUsing(
                                                    fn ($state) => Helper::bn2en($state)
                                                ),

                                            TextInput::make('email')
                                                ->label(__('forms.email'))
                                                ->email()
                                                ->default(null),

                                            TextInput::make('phone')
                                                ->label(__('forms.phone'))
                                                ->unique(
                                                    ignoreRecord: true,
                                                    modifyRuleUsing: fn ($rule) =>
                                                        $rule->where(
                                                            'applicant_year',
                                                            now()->format('Y')
                                                        )
                                                )
                                                ->formatStateUsing(
                                                    fn ($state) => Helper::en2bn($state)
                                                )
                                                ->dehydrateStateUsing(
                                                    fn ($state) => Helper::bn2en($state)
                                                )
                                                ->required(),

                                        ])
                                        ->columnSpanFull(),

                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                        ]),

                    // =========================================
                    // Step 3: প্রয়োজনীয় ডকুমেন্ট সংযুক্তকরণ
                    // =========================================

                    Step::make('প্রয়োজনীয় ডকুমেন্ট সংযুক্তকরণ')
                        ->id('documents')
                        ->schema([

                            Section::make('প্রয়োজনীয় ডকুমেন্ট সংযুক্তকরণ')
                                ->schema([

                                    FileUpload::make('applicant_image')
                                        ->label(__('forms.applicant_image'))
                                        ->image()
                                        ->previewable()
                                        ->imageEditor()
                                        ->circleCropper()
                                        ->disk('public')
                                        ->directory('applicant')
                                        ->required(),

                                    FileUpload::make('nid_image')
                                        ->label(__('forms.nid_image'))
                                        ->acceptedFileTypes([
                                            'image/*',
                                            'application/pdf',
                                        ])
                                        ->previewable(true)
                                        ->openable()
                                        ->downloadable()
                                        ->disk('public')
                                        ->directory('applicants/nid')
                                        ->required(),

                                    FileUpload::make('citizen_certificate_image')
                                        ->label(__('forms.citizen_certificate_image'))
                                        ->acceptedFileTypes([
                                            'image/*',
                                            'application/pdf',
                                        ])
                                        ->previewable(true)
                                        ->openable()
                                        ->downloadable()
                                        ->disk('public')
                                        ->directory('citizen_certificate'),

                                    FileUpload::make('category_proof_image')
                                        ->label(__('forms.category_proof_image'))
                                        ->acceptedFileTypes([
                                            'image/*',
                                            'application/pdf',
                                        ])
                                        ->previewable(true)
                                        ->openable()
                                        ->downloadable()
                                        ->disk('public')
                                        ->directory('category_proof'),

                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                        ]),

                ])

                    ->persistStepInQueryString()
                    ->skippable()
                    ->columns(2)
                    ->columnSpanFull(),

            ]);
    }
}
