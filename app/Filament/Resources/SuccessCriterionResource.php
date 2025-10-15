<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SuccessCriterionResource\Pages;
use App\Models\SuccessCriterion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SuccessCriterionResource extends Resource
{
    protected static ?string $model = SuccessCriterion::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';
    protected static ?string $navigationLabel = 'إعدادات النجاح';
    protected static ?string $pluralModelLabel = 'إعدادات النجاح';
    protected static ?string $modelLabel = 'إعداد النجاح';
    protected static ?string $navigationGroup = 'الإعدادات الأكاديمية';
    protected static ?string $slug = 'success-criteria';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('بيانات الإعداد')
                ->description('قم بتحديد المرحلة، الصف، الفصل، ودرجة النجاح المطلوبة.')
                ->schema([
                    Forms\Components\Select::make('stage_id')
                        ->label('المرحلة الدراسية')
                        ->relationship('stage', 'stage_name')
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function (callable $set) {
                            $set('grade_id', null);
                            $set('classroom_id', null);
                        }),

                    Forms\Components\Select::make('grade_id')
                        ->label('الصف الدراسي')
                        ->options(function (callable $get) {
                            $stageId = $get('stage_id');
                            if (!$stageId) return [];
                            return \App\Models\Grade::where('stage_id', $stageId)->pluck('grade_name', 'id');
                        })
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn(callable $set) => $set('classroom_id', null)),

                    Forms\Components\Select::make('classroom_id')
                        ->label('الفصل الدراسي')
                        ->options(function (callable $get) {
                            $gradeId = $get('grade_id');
                            if (!$gradeId) return [];
                            return \App\Models\Classroom::where('grade_id', $gradeId)->pluck('name', 'id');
                        })
                        ->required()
                        ->reactive(),

                    Forms\Components\Select::make('subject_id')
                        ->label('المادة')
                        ->relationship('subject', 'name')
                        ->required(),

<<<<<<< HEAD
                    ])
                    ->columns(3),
            ]);
=======

                    Forms\Components\TextInput::make('passing_mark')
                        ->label('درجة النجاح')
                        ->numeric()
                        ->suffix('من 100')
                        ->default(50)
                        ->required(),
                ])
                ->columns(2),
        ]);
>>>>>>> 1f950a0220255325315bdf6367a537d27381e71f
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('stage.stage_name')
                    ->label('المرحلة')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('grade.grade_name')
                    ->label('الصف')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('classroom.class_name')
                    ->label('الفصل')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('passing_mark')
                    ->label('درجة النجاح')
                    ->sortable()
                    ->badge()
                    ->color(fn($state) => $state >= 50 ? 'success' : 'danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage_id')
                    ->label('تصفية حسب المرحلة')
                    ->relationship('stage', 'stage_name'),

                Tables\Filters\SelectFilter::make('grade_id')
                    ->label('تصفية حسب الصف')
                    ->relationship('grade', 'grade_name'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
            ])
            ->emptyStateHeading('لا توجد إعدادات نجاح بعد')
            ->emptyStateDescription('ابدأ بإضافة إعداد نجاح جديد من الزر أدناه.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label('إضافة إعداد نجاح جديد'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSuccessCriteria::route('/'),
            // 'create' => Pages\CreateSuccessCriterion::route('/create'),
            // 'edit'   => Pages\EditSuccessCriterion::route('/{record}/edit'),
        ];
    }
}
