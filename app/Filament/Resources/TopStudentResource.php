<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TopStudentResource\Pages;
use App\Models\TopStudent;
use App\Models\Stage;
use App\Models\Grade;
use App\Models\Classroom;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Tables\Table;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TernaryFilter;

class TopStudentResource extends Resource
{
    protected static ?string $model = TopStudent::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'طالب متفوق';
    protected static ?string $pluralModelLabel = 'أوائل الطلبة';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }
    
    public static function canCreate(): bool
    {
        return true;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('المعلومات الأكاديمية')
                    ->schema([
                        Forms\Components\Select::make('stage_id')
                            ->label('المرحلة')
                            ->options(Stage::query()->pluck('stage_name', 'id'))
                            ->searchable()
                            ->preload()
                            ->reactive()
                            ->required(),

                        Forms\Components\Select::make('grade_id')
                            ->label('الصف')
                            ->options(function (callable $get) {
                                $stageId = $get('stage_id');
                                if (!$stageId) {
                                    return Grade::query()->pluck('grade_name', 'id');
                                }
                                return Grade::query()->where('stage_id', $stageId)->pluck('grade_name', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->reactive()
                            ->required(),

                        Forms\Components\Select::make('classroom_id')
                            ->label('الفصل')
                            ->options(function (callable $get) {
                                $gradeId = $get('grade_id');
                                if (!$gradeId) {
                                    return [];
                                }
                                return Classroom::query()->where('grade_id', $gradeId)->pluck('name', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('student_name')
                            ->label('اسم الطالب')
                            ->required(),

                        Forms\Components\TextInput::make('cumulative')
                            ->label('التراكمي')
                            ->numeric()
                            ->suffix('%'),

                        Forms\Components\TextInput::make('rank')
                            ->label('المركز')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->rule('integer'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('معلومات التواصل')
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label('العنوان'),

                        Forms\Components\TextInput::make('guardian_phone')
                            ->label('رقم ولي الأمر')
                            ->tel()
                            ->rule('regex:/^01[0-9]{9}$/'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('المستوى الرفيع')
                    ->schema([
                        Forms\Components\TextInput::make('level_one')
                            ->label('مستوى الرفيع الأول'),

                        Forms\Components\TextInput::make('level_two')
                            ->label('مستوى الرفيع الثاني'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('صورة الطالب')
                    ->schema([
                        Forms\Components\FileUpload::make('image')
                            ->label('صورة الطالب')
                            ->image()
                            ->directory('topstudents/images')
                            ->preserveFilenames()
                            ->required(false),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {

        $rankOptions = collect(range(1, 10))->mapWithKeys(fn($n) => [$n => (string) $n])->all();

        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('الصورة'),
                Tables\Columns\TextColumn::make('student_name')->label('اسم الطالب')->searchable(),
                Tables\Columns\TextColumn::make('stage.stage_name')->label('المرحلة')->sortable(),
                Tables\Columns\TextColumn::make('grade.grade_name')->label('الصف')->sortable(),
                Tables\Columns\TextColumn::make('classroom.name')->label('الفصل')->sortable(),
                Tables\Columns\TextColumn::make('cumulative')->label('التراكمي')->suffix('%'),
                Tables\Columns\TextColumn::make('rank')->label('المركز'),
                Tables\Columns\TextColumn::make('guardian_phone')->label('رقم ولي الأمر'),
            ])

            ->filters(
                [
                    Tables\Filters\SelectFilter::make('stage_id')
                        ->label('المرحلة')
                        ->relationship('stage', 'stage_name'),

                    Tables\Filters\SelectFilter::make('grade_id')
                        ->label('الصف')
                        ->relationship('grade', 'grade_name'),

                    Tables\Filters\SelectFilter::make('classroom_id')
                        ->label('الفصل')
                        ->relationship('classroom', 'name'),

                    Tables\Filters\SelectFilter::make('rank')
                        ->label('المركز')
                        ->options($rankOptions),

                    TernaryFilter::make('has_image')
                        ->label('بصورة فقط')
                        ->placeholder('الكل')
                        ->trueLabel('بصورة')
                        ->falseLabel('بدون صورة')
                        ->queries(
                            true: fn($q) => $q->whereNotNull('image')->where('image', '!=', ''),
                            false: fn($q) => $q->whereNull('image')->orWhere('image', ''),
                            blank: fn($q) => $q,
                        ),
                ],
                layout: FiltersLayout::AboveContent,
            )
            ->filtersFormColumns(5)
            ->actions([
                Tables\Actions\ViewAction::make()->label('عرض'),
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTopStudents::route('/'),
            'view' => Pages\ViewTopStudent::route('/{record}'),
            'create' => Pages\CreateTopStudent::route('/create'),
            'edit'   => Pages\EditTopStudent::route('/{record}/edit'),
        ];
    }
}
