<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages;
use App\Models\Department;
use App\Models\Employee;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'الموظفين';
    protected static ?string $modelLabel = 'موظف';
    protected static ?string $pluralModelLabel = 'الموظفين';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('اسم الموظف')
                    ->required(),

                TextInput::make('directorate')
                    ->label('المديرية')
                    ->required(),

              

            // أو إذا كنت تجلبين الخيارات من جدول الأقسام:
            Select::make('department')
                ->label('القسم')
                ->options(\App\Models\Department::pluck('name', 'name'))
                ->searchable()
                ->required(),
                   
                TextInput::make('position')
                    ->label('المنصب / المسمى الوظيفي')
                    ->required(),

                TextInput::make('floor')
                    ->label('الطابق')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable(),
                TextColumn::make('directorate')->label('المديرية')->searchable(),
                TextColumn::make('department')
                ->label('القسم')
                ->searchable(),
                
                
                TextColumn::make('position')->label('المنصب'),
                TextColumn::make('floor')->label('الطابق'),
            ])
            ->filters([
                //
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}