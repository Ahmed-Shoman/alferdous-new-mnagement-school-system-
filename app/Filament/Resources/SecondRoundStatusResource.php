<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\SecondRoundStatusResource\Pages;

class SecondRoundStatusResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationLabel = 'طلاب الدور الثاني';
    protected static ?string $modelLabel = 'طالب دور ثاني';
    protected static ?string $pluralModelLabel = 'طلاب الدور الثاني';
    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) User::where('status', 'second_round')->count();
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
                    ->label('الصف الحالي')
                    ->sortable()
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('classroom.name')
                    ->label('الفصل')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'second_round' => 'دور ثاني',
                        default => $state,
                    })
                    ->color('warning'),

                Tables\Columns\TextColumn::make('failed_subjects_count')
                    ->label('عدد المواد الراسبة')
                    ->getStateUsing(function ($record) {
                        return \App\Models\Evaluation::where('user_id', $record->id)
                            ->whereNotNull('total_evaluation')
                            ->get()
                            ->filter(function ($evaluation) use ($record) {
                                $passingMark = \App\Models\SuccessCriterion::where('subject_id', $evaluation->subject_id)
                                    ->where('stage_id', $record->stage_id)
                                    ->first()?->passing_mark ?? 50;
                                return $evaluation->total_evaluation < $passingMark;
                            })
                            ->count();
                    })
                    ->badge()
                    ->color('danger'),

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
            ->where('status', 'second_round')
            ->with(['stage', 'grade', 'classroom']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSecondRoundStatuses::route('/'),
            'view' => Pages\ViewSecondRoundStatus::route('/{record}'),
        ];
    }
}
