<?php

namespace App\Filament\Resources\Visits;

use App\Filament\Resources\Visits\Pages;
use App\Models\Visit;
use App\Models\Visitor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'سجل الزيارات';
    protected static ?string $modelLabel = 'زيارة';
    protected static ?string $pluralModelLabel = 'الزيارات';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('VisitDetails')
                    ->tabs([
                        Tabs\Tab::make('بيانات الزائر / المواطن')
                            ->icon('heroicon-o-user')
                            ->schema([
                                TextInput::make('national_id')
                                    ->label('رقم الهوية / الرقم الوطني')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        if ($state) {
                                            $visitor = Visitor::where('national_id', $state)->first();
                                            if ($visitor) {
                                                $set('first_name', $visitor->first_name);
                                                $set('last_name', $visitor->last_name);
                                                $set('father_name', $visitor->father_name);
                                                $set('mother_name', $visitor->mother_name);
                                                $set('address', $visitor->address);
                                                $set('phone', $visitor->phone);
                                            }
                                        }
                                    }),

                                TextInput::make('first_name')->label('الاسم الأول')->required(),
                                TextInput::make('last_name')->label('الكنية / العائلة')->required(),
                                TextInput::make('father_name')->label('اسم الأب'),
                                TextInput::make('mother_name')->label('اسم الأم'),
                                TextInput::make('address')->label('محل السكن / العنوان'),
                                TextInput::make('phone')->label('رقم الموبايل')->tel()->required(),
                            ])->columns(2),

                        Tabs\Tab::make('تفاصيل الوجهة والتوقيت')
                            ->icon('heroicon-o-building-office')
                            ->schema([
                                Select::make('employee_id')
                                    ->label('اختر الموظف المزار')
                                    ->relationship('employee', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                TextInput::make('badge_number')
                                    ->label('رقم بطاقة الزائر المؤقتة')
                                    ->placeholder('يتم التوليد تلقائياً إن ترك فارغاً'),

                                Select::make('id_type_left')
                                    ->label('الوثيقة المتروكة بالاستقبال')
                                    ->options([
                                        'national_id' => 'بطاقة شخصية',
                                        'driving_license' => 'رخصة قيادة',
                                        'passport' => 'جواز سفر',
                                        'none' => 'لم يترك وثيقة',
                                    ])
                                    ->default('national_id'),

                                TextInput::make('reference_number')
                                    ->label('رقم المعاملة / الكتاب (إن وجد)'),

                                DateTimePicker::make('check_in_at')
                                    ->label('وقت الدخول')
                                    ->default(now())
                                    ->required(),

                                DateTimePicker::make('check_out_at')
                                    ->label('وقت الخروج'),

                                Textarea::make('notes')
                                    ->label('سبب الزيارة / ملاحظات')
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['visitor', 'employee']))
            ->columns([
                TextColumn::make('visitor.first_name')
                    ->label('اسم الزائر')
                    ->formatStateUsing(fn ($record) => trim(($record->visitor?->first_name ?? '') . ' ' . ($record->visitor?->last_name ?? '')))
                    ->searchable(),

                TextColumn::make('visitor.national_id')
                    ->label('الرقم الوطني')
                    ->searchable(),

                TextColumn::make('notes')
                    ->label('سبب الزيارة')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('check_in_at')
                    ->label('وقت الزيارة')
                    ->dateTime('Y-m-d h:i A')
                    ->sortable(),

                TextColumn::make('badge_number')
                    ->label('رقم البطاقة')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('employee.name')
                    ->label('الموظف المزار')
                    ->searchable(),

                TextColumn::make('check_out_at')
                    ->label('وقت الخروج')
                    ->dateTime('Y-m-d h:i A')
                    ->placeholder('ما زال بالداخل')
                    ->sortable(),

                ToggleColumn::make('is_checked_out')
                    ->label('تم الخروج؟')
                    ->getStateUsing(fn ($record) => !is_null($record->check_out_at))
                    ->updateStateUsing(function ($record, $state) {
                        $record->update([
                            'check_out_at' => $state ? now() : null,
                        ]);
                    }),
            ])
            ->filters([
                Filter::make('currently_inside')
                    ->label('الزوار الموجودون حالياً بالداخل')
                    ->query(fn (Builder $query): Builder => $query->whereNull('check_out_at')),

                Filter::make('today')
                    ->label('زيارات اليوم')
                    ->query(fn (Builder $query): Builder => $query->whereDate('check_in_at', today())),
            ])
            ->actions([
                Action::make('print_pass')
                    ->label('طباعة البطاقة')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->action(function (Visit $record) {
                        $visitorName = trim(($record->visitor?->first_name ?? '') . ' ' . ($record->visitor?->last_name ?? ''));
                        $nationalId  = $record->visitor?->national_id ?? '---';
                        $employee    = $record->employee?->name ?? '---';
                        $badge       = $record->badge_number ?? ('CARD-' . str_pad($record->id, 3, '0', STR_PAD_LEFT));
                        $checkIn     = $record->check_in_at ? \Carbon\Carbon::parse($record->check_in_at)->format('Y-m-d h:i A') : '---';

                        $html = "
                            <html>
                            <head>
                                <meta charset='utf-8'>
                                <title>بطاقة زيارة</title>
                                <style>
                                    body { font-family: Tahoma, sans-serif; direction: rtl; text-align: center; padding: 10px; background: #fff; }
                                    .card { border: 2px dashed #333; padding: 20px; border-radius: 12px; width: 300px; margin: auto; background: #f9f9f9; }
                                    h2 { margin: 0 0 10px 0; font-size: 20px; color: #111; }
                                    hr { border: 0; border-top: 1px solid #ccc; margin: 10px 0; }
                                    .badge-box { font-size: 22px; font-weight: bold; color: #16a34a; background: #e6f4ea; padding: 8px; border-radius: 6px; margin: 12px 0; }
                                    .info { font-size: 15px; margin: 8px 0; text-align: right; display: flex; justify-content: space-between; }
                                    .info span.label { font-weight: bold; color: #555; }
                                    .info span.value { color: #000; }
                                    .footer { font-size: 11px; color: #777; margin-top: 15px; border-top: 1px dotted #ccc; padding-top: 8px; }
                                </style>
                            </head>
                            <body>
                                <div class='card'>
                                    <h2>بطاقة زيارة مؤقتة</h2>
                                    <hr>
                                    <div class='badge-box'>{$badge}</div>
                                    
                                    <div class='info'><span class='label'>اسم الزائر:</span> <span class='value'>{$visitorName}</span></div>
                                    <div class='info'><span class='label'>الرقم الوطني:</span> <span class='value'>{$nationalId}</span></div>
                                    <div class='info'><span class='label'>الموظف المزار:</span> <span class='value'>{$employee}</span></div>
                                    <div class='info'><span class='label'>وقت الدخول:</span> <span class='value'>{$checkIn}</span></div>
                                    
                                    <div class='footer'>يرجى تسليم هذه البطاقة عند الخروج من المبنى</div>
                                </div>
                                <script>
                                    window.onload = function() { window.print(); }
                                </script>
                            </body>
                            </html>
                        ";

                        return response()->streamDownload(function () use ($html) {
                            echo $html;
                        }, 'visitor-pass-' . $record->id . '.html', ['Content-Type' => 'text/html']);
                    })
                    ->openUrlInNewTab(),

                Action::make('edit')
                    ->label('تعديل')
                    ->icon('heroicon-m-pencil-square')
                    ->fillForm(fn (Visit $record): array => [
                        'national_id'  => $record->visitor?->national_id,
                        'first_name'   => $record->visitor?->first_name,
                        'last_name'    => $record->visitor?->last_name,
                        'phone'        => $record->visitor?->phone,
                        'badge_number' => $record->badge_number,
                        'employee_id'  => $record->employee_id,
                        'check_in_at'  => $record->check_in_at,
                        'check_out_at' => $record->check_out_at,
                        'notes'        => $record->notes,
                    ])
                    ->form([
                        TextInput::make('national_id')->label('رقم الهوية')->required(),
                        TextInput::make('first_name')->label('الاسم')->required(),
                        TextInput::make('last_name')->label('الكنية')->required(),
                        TextInput::make('phone')->label('الموبايل')->required(),
                        TextInput::make('badge_number')->label('رقم البطاقة المؤقتة'),
                        Select::make('employee_id')
                            ->label('الموظف')
                            ->relationship('employee', 'name')
                            ->required(),
                        DateTimePicker::make('check_in_at')->label('وقت الدخول')->required(),
                        DateTimePicker::make('check_out_at')->label('وقت الخروج'),
                        Textarea::make('notes')->label('ملاحظات'),
                    ])
                    ->action(function (array $data, Visit $record): void {
                        if ($record->visitor) {
                            $record->visitor->update([
                                'national_id' => $data['national_id'],
                                'first_name'  => $data['first_name'],
                                'last_name'   => $data['last_name'],
                                'phone'       => $data['phone'],
                            ]);
                        }

                        $record->update([
                            'badge_number' => $data['badge_number'],
                            'employee_id'  => $data['employee_id'],
                            'check_in_at'  => $data['check_in_at'],
                            'check_out_at' => $data['check_out_at'],
                            'notes'        => $data['notes'],
                        ]);
                    }),
            ])
            ->headerActions([
                ExportAction::make()
                    ->label('تصدير Excel')
                    ->exports([
                        ExcelExport::make()
                            ->withFilename('تقرير_الزيارات_' . date('Y-m-d'))
                            ->withColumns([
                                Column::make('visitor.national_id')->heading('رقم الهوية'),
                                Column::make('visitor.first_name')->heading('الاسم الأول'),
                                Column::make('visitor.last_name')->heading('النسبة'),
                                Column::make('badge_number')->heading('رقم البطاقة'),
                                Column::make('employee.name')->heading('الموظف'),
                                Column::make('check_in_at')->heading('وقت الدخول'),
                                Column::make('check_out_at')->heading('وقت الخروج'),
                            ]),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisits::route('/'),
            'create' => Pages\CreateVisit::route('/create'),
            'edit' => Pages\EditVisit::route('/{record}/edit'),
        ];
    }
}