<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\NewStudentStatusResource\Pages;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section;

class NewStudentStatusResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'الطلاب الناجحين';
    protected static ?string $modelLabel = 'طالب ناجح';
    protected static ?string $pluralModelLabel = 'الطلاب الناجحين';
    protected static ?string $navigationGroup = 'حالة الطلاب';
    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) User::where('status', 'new')->count();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('بيانات الطالب')->schema([
                TextEntry::make('code')
                    ->label('الكود')
                    ->badge()
                    ->color('primary'),
                TextEntry::make('name')
                    ->label('اسم الطالب')
                    ->size('lg')
                    ->weight('bold'),
                TextEntry::make('national_id')
                    ->label('الرقم القومي')
                    ->placeholder('غير محدد'),
            ])->columns(3),

            Section::make('البيانات الأكاديمية')->schema([
                TextEntry::make('stage.stage_name')
                    ->label('المرحلة')
                    ->badge()
                    ->color('primary'),
                TextEntry::make('grade.grade_name')
                    ->label('الصف')
                    ->badge()
                    ->color('success')
                    ->size('lg'),
                TextEntry::make('classroom.name')
                    ->label('الفصل')
                    ->badge()
                    ->color('info'),
                TextEntry::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'new' => 'ناجح',
                        default => $state,
                    })
                    ->badge()
                    ->color('success')
                    ->size('lg'),
            ])->columns(2),

            Section::make('معلومات النظام')->schema([
                TextEntry::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('d/m/Y - h:i A'),
                TextEntry::make('updated_at')
                    ->label('تاريخ التحديث')
                    ->dateTime('d/m/Y - h:i A'),
            ])->columns(2)
            ->collapsible()
            ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('الكود')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الطالب')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('national_id')
                    ->label('الرقم القومي')
                    ->searchable(),

                Tables\Columns\TextColumn::make('stage.stage_name')
                    ->label('المرحلة')
                    ->sortable(),

                Tables\Columns\TextColumn::make('grade.grade_name')
                    ->label('الصف')
                    ->sortable()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('classroom.name')
                    ->label('الفصل')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'new' => 'ناجح',
                        default => $state,
                    })
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->date('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage_id')
                    ->label('المرحلة')
                    ->relationship('stage', 'stage_name')
                    ->multiple()
                    ->preload(),

                Tables\Filters\SelectFilter::make('grade_id')
                    ->label('الصف')
                    ->relationship('grade', 'grade_name')
                    ->multiple()
                    ->preload(),

                Tables\Filters\SelectFilter::make('classroom_id')
                    ->label('الفصل')
                    ->relationship('classroom', 'name')
                    ->multiple()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('عرض'),
            ])
            ->bulkActions([])
            ->defaultSort('name', 'asc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 'new')
            ->with(['stage', 'grade', 'classroom']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewStudentStatuses::route('/'),
            'view' => Pages\ViewNewStudentStatus::route('/{record}'),
        ];
    }
}
