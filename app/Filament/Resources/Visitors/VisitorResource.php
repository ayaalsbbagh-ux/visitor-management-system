<?php

namespace App\Filament\Resources\Visitors;

use App\Filament\Resources\Visitors\Pages;
use App\Models\Visitor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class VisitorResource extends Resource
{
    protected static ?string $model = Visitor::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|\UnitEnum|null $navigationGroup = 'إدارة الأشخاص';
    protected static ?string $navigationLabel = 'دليل الزوار';
    protected static ?string $pluralModelLabel = 'دليل الزوار';
    protected static ?string $modelLabel = 'زائر';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('national_id')
                    ->label('رقم الهوية / الرقم الوطني')
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('first_name')
                    ->label('الاسم الأول')
                    ->required(),

                TextInput::make('last_name')
                    ->label('الكنية / العائلة')
                    ->required(),

                TextInput::make('father_name')
                    ->label('اسم الأب'),

                TextInput::make('mother_name')
                    ->label('اسم الأم'),

                TextInput::make('phone')
                    ->label('رقم الموبايل')
                    ->tel()
                    ->required(),

                TextInput::make('address')
                    ->label('العنوان / محل السكن')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('national_id')
                    ->label('الرقم الوطني')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('first_name')
                    ->label('الاسم الكامل')
                    ->formatStateUsing(fn ($record) => trim("{$record->first_name} {$record->father_name} {$record->last_name}"))
                    ->searchable(['first_name', 'last_name', 'father_name']),

                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الموبايل')
                    ->searchable(),

                Tables\Columns\TextColumn::make('visits_count')
                    ->label('عدد الزيارات')
                    ->counts('visits')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d')
                    ->sortable(),
            ]);
    }
    public static function canCreate(): bool
{
    return false;
}
public static function getRelations(): array
{
    return [
        RelationManagers\VisitsRelationManager::class,
    ];
}
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitors::route('/'),
            'create' => Pages\CreateVisitor::route('/create'),
            'edit' => Pages\EditVisitor::route('/{record}/edit'),
        ];
    }
}