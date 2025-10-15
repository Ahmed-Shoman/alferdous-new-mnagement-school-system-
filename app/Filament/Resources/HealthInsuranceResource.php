<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HealthInsuranceResource\Pages;
use App\Models\HealthInsurance;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HealthInsuranceResource extends Resource
{
    protected static ?string $model = HealthInsurance::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationLabel = 'التأمين الصحي';
    protected static ?string $pluralLabel = 'التأمين الصحي';
    protected static ?string $modelLabel = 'تأمين صحي';
    protected static ?string $navigationGroup = 'شؤون الطلبة';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('بيانات التأمين الصحي')
                ->schema([
                    Forms\Components\Select::make('user_id')
                        ->label('اسم الطالب')
                        ->relationship('student', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->placeholder('اختر الطالب'),

                    Forms\Components\TextInput::make('school')
                        ->label('المدرسة')
                        ->default('مدرسة الفردوس الرسمية المتميزة للغات')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('grade')
                        ->label('الصف')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('classroom')
                        ->label('الفصل')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('academic_year')
                        ->label('العام الدراسي')
                        ->default(fn() => now()->format('Y') . '/' . now()->addYear()->format('Y'))
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('card_number')
                        ->label('رقم البطاقة')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('vice_principal')
                        ->label('وكيل المدرسة')
                        ->default('مروة حامد')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('principal')
                        ->label('مدير المدرسة')
                        ->default('مروة حامد')
                        ->maxLength(255),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('اسم الطالب')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('school')
                    ->label('المدرسة')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('grade')
                    ->label('الصف')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('classroom')
                    ->label('الفصل')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('academic_year')
                    ->label('العام الدراسي')
                    ->sortable(),

                Tables\Columns\TextColumn::make('card_number')
                    ->label('رقم البطاقة')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('تم نسخ رقم البطاقة'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('grade')
                    ->label('الصف'),

                Tables\Filters\Filter::make('academic_year')
                    ->form([
                        Forms\Components\TextInput::make('academic_year')
                            ->label('العام الدراسي'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when($data['academic_year'], fn($q, $year) => $q->where('academic_year', $year));
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListHealthInsurances::route('/'),
            'create' => Pages\CreateHealthInsurance::route('/create'),
            'edit'   => Pages\EditHealthInsurance::route('/{record}/edit'),
        ];
    }
}
