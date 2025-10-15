<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FinalEvaluationResource\Pages;
use App\Models\Evaluation;
use App\Models\User;
use App\Models\Subject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component as Livewire;

class FinalEvaluationResource extends Resource
{
    protected static ?string $model = Evaluation::class;
    protected static ?string $navigationLabel = 'الدرجات النهائية';
    protected static ?string $modelLabel = 'درجة نهائية';
    protected static ?string $pluralModelLabel = 'الدرجات النهائية';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?int $navigationSort = 7;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::whereNull('week_number')->count();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('week_number');
    }

    protected static function calculateTotals(callable $set, callable $get): void
    {
        $avgWeekly = (float) ($get('avg_weekly_score') ?? 0);
        $midterm1 = (float) ($get('midterm_exam') ?? 0);
        $midterm2 = (float) ($get('second_midterm_exam') ?? 0);
        $finalExam = (float) ($get('final_exam') ?? 0);

        $avgMidterm = 0;
        if ($midterm1 > 0 && $midterm2 > 0) {
            $avgMidterm = ($midterm1 + $midterm2) / 2;
        } elseif ($midterm1 > 0) {
            $avgMidterm = $midterm1;
        } elseif ($midterm2 > 0) {
            $avgMidterm = $midterm2;
        }
        $set('avg_midterm_exams', $avgMidterm);

        $total = $avgWeekly + $avgMidterm + $finalExam;
        $set('total_evaluation', $total);

        if ($total >= 90) {
            $set('status', 'ممتاز');
        } elseif ($total >= 80) {
            $set('status', 'جيد جداً');
        } elseif ($total >= 70) {
            $set('status', 'جيد');
        } elseif ($total >= 60) {
            $set('status', 'مقبول');
        } else {
            $set('status', 'يحتاج متابعة');
        }

        if ($total >= 50) {
            $set('result', 'ناجح');
        } elseif ($total >= 37.5) {
            $set('result', 'دور ثاني');
        } elseif ($total > 0) {
            $set('result', 'راسب');
        } else {
            $set('result', 'لم يتم التقييم');
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات الطالب والمادة')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('اسم الطالب')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('subject_id')
                            ->label('المادة')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('الدرجات')
                    ->schema([
                        Forms\Components\TextInput::make('avg_weekly_score')
                            ->label('متوسط التقييمات الأسبوعية')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(30)
                            ->default(0)
                            ->required()
                            ->suffix('/ 30')
                            ->readOnly()
                            ->dehydrated()
                            ->helperText('يتم حسابه من التقييمات الأسبوعية'),

                        Forms\Components\TextInput::make('midterm_exam')
                            ->label('اختبار الشهر الأول')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10)
                            ->default(0)
                            ->required()
                            ->suffix('/ 10')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                self::calculateTotals($set, $get);
                            }),

                        Forms\Components\TextInput::make('second_midterm_exam')
                            ->label('اختبار الشهر الثاني')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10)
                            ->default(0)
                            ->required()
                            ->suffix('/ 10')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                self::calculateTotals($set, $get);
                            }),

                        Forms\Components\TextInput::make('avg_midterm_exams')
                            ->label('متوسط الشهرين')
                            ->numeric()
                            ->readOnly()
                            ->dehydrated()
                            ->suffix('/ 10')
                            ->helperText('يتم حسابه تلقائياً'),

                        Forms\Components\TextInput::make('final_exam')
                            ->label('الاختبار النهائي')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(60)
                            ->default(0)
                            ->required()
                            ->suffix('/ 60')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                self::calculateTotals($set, $get);
                            }),

                        Forms\Components\TextInput::make('total_evaluation')
                            ->label('المجموع النهائي')
                            ->numeric()
                            ->readOnly()
                            ->dehydrated()
                            ->suffix('/ 100')
                            ->helperText('يتم حسابه تلقائياً'),

                        Forms\Components\Select::make('status')
                            ->label('الحالة')
                            ->options([
                                'ممتاز' => 'ممتاز',
                                'جيد جداً' => 'جيد جداً',
                                'جيد' => 'جيد',
                                'مقبول' => 'مقبول',
                                'يحتاج متابعة' => 'يحتاج متابعة',
                            ])
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\Select::make('result')
                            ->label('النتيجة')
                            ->options([
                                'ناجح' => 'ناجح',
                                'دور ثاني' => 'دور ثاني',
                                'راسب' => 'راسب',
                                'لم يتم التقييم' => 'لم يتم التقييم',
                            ])
                            ->disabled()
                            ->dehydrated(),
                    ])->columns(3),

                Forms\Components\Section::make('ملاحظات')
                    ->schema([
                        Forms\Components\Textarea::make('remarks')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('اسم الطالب')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.code')
                    ->label('كود الطالب')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.classroom.name')
                    ->label('الفصل')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('subject.name')
                    ->label('المادة')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('avg_weekly_score')
                    ->label('متوسط الأسبوعي')
                    ->color('success')
                    ->suffix('/30')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 2)),

                Tables\Columns\TextColumn::make('avg_midterm_exams')
                    ->label('متوسط الشهرين')
                    ->numeric()
                    ->color('warning')
                    ->suffix(' / 10')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 2)),

                Tables\Columns\TextColumn::make('final_exam')
                    ->label('الاختبار النهائي')
                    ->badge()
                    ->color('info')
                    ->suffix('/60')
                    ->formatStateUsing(fn ($state) => number_format($state, 2)),

                Tables\Columns\TextColumn::make('total_evaluation')
                    ->label('المجموع النهائي')
                    ->badge()
                    ->color('success')
                    ->suffix('/100')
                    ->weight('bold')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 2)),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ممتاز' => 'success',
                        'جيد جداً' => 'info',
                        'جيد' => 'warning',
                        'مقبول' => 'gray',
                        'يحتاج متابعة' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('result')
                    ->label('النتيجة')
                    ->badge()
                    
                    ->color(fn (string $state): string => match ($state) {
                        'ناجح' => 'success',
                        'دور ثاني' => 'warning',
                        'راسب' => 'danger',
                        'لم يتم التقييم' => 'gray',
                        default => 'gray',
                    })
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('الطالب')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('المادة')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'ممتاز' => 'ممتاز',
                        'جيد جداً' => 'جيد جداً',
                        'جيد' => 'جيد',
                        'مقبول' => 'مقبول',
                        'يحتاج متابعة' => 'يحتاج متابعة',
                    ]),

                Tables\Filters\SelectFilter::make('result')
                    ->label('النتيجة')
                    ->options([
                        'ناجح' => 'ناجح',
                        'دور ثاني' => 'دور ثاني',
                        'راسب' => 'راسب',
                        'لم يتم التقييم' => 'لم يتم التقييم',
                    ]),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->headerActions([
                Action::make('export')
                    ->label('تصدير إلى Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function () {
                        $evaluations = Evaluation::with(['user', 'subject'])
                            ->whereNull('week_number')
                            ->get();

                        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                        $sheet = $spreadsheet->getActiveSheet();

                        $headers = [
                            'الرقم', 'اسم الطالب', 'كود الطالب', 'الفصل', 'المادة',
                            'متوسط الأسبوعي', 'اختبار الشهر الأول', 'الاختبار النهائي',
                            'المجموع النهائي', 'الحالة', 'ملاحظات'
                        ];
                        $sheet->fromArray($headers, null, 'A1');

                        $row = 2;
                        foreach ($evaluations as $evaluation) {
                            $data = [
                                $evaluation->id,
                                $evaluation->user?->name ?? '',
                                $evaluation->user?->code ?? '',
                                $evaluation->user?->classroom?->name ?? '',
                                $evaluation->subject?->name ?? '',
                                number_format($evaluation->avg_weekly_score ?? 0, 2),
                                number_format($evaluation->midterm_exam ?? 0, 2),
                                number_format($evaluation->final_exam ?? 0, 2),
                                number_format($evaluation->total_evaluation ?? 0, 2),
                                $evaluation->status ?? '',
                                $evaluation->remarks ?? '',
                            ];
                            $sheet->fromArray($data, null, 'A' . $row);
                            $row++;
                        }
                        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
                        $sheet->getStyle('A1:K1')->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('4CAF50');

                        foreach (range('A', 'K') as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }

                        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                        $fileName = 'final-evaluations-' . date('Y-m-d') . '.xlsx';
                        $tempFile = tempnam(sys_get_temp_dir(), $fileName);
                        $writer->save($tempFile);

                        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('عرض'),
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->requiresConfirmation()
                    ->modalHeading('حذف التقييم')
                    ->modalDescription('هل أنت متأكد من حذف هذا التقييم؟ لا يمكن التراجع عن هذا الإجراء.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->modalCancelActionLabel('إلغاء'),
                
                Tables\Actions\Action::make('view_weekly')
                    ->label('عرض التقييمات الأسبوعية')
                    ->icon('heroicon-o-calendar')
                    ->color('info')
                    ->url(fn (Evaluation $record): string => 
                        route('filament.admin.resources.weekly-evaluations.index', [
                            'tableFilters' => [
                                'user_id' => ['value' => $record->user_id],
                                'subject_id' => ['value' => $record->subject_id],
                            ]
                        ])
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('حذف المحدد')
                        ->requiresConfirmation()
                        ->modalHeading('حذف التقييمات المحددة')
                        ->modalDescription('هل أنت متأكد من حذف التقييمات المحددة؟ لا يمكن التراجع عن هذا الإجراء.')
                        ->modalSubmitActionLabel('نعم، احذف الكل')
                        ->modalCancelActionLabel('إلغاء'),
                    
                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('تصدير المحدد')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function ($records) {
                            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                            $sheet = $spreadsheet->getActiveSheet();

                            $headers = [
                                'الرقم', 'اسم الطالب', 'كود الطالب', 'الفصل', 'المادة',
                                'متوسط الأسبوعي', 'اختبار الشهر الأول', 'الاختبار النهائي',
                                'المجموع النهائي', 'الحالة', 'ملاحظات'
                            ];
                            $sheet->fromArray($headers, null, 'A1');

                            $row = 2;
                            foreach ($records as $evaluation) {
                                $data = [
                                    $evaluation->id,
                                    $evaluation->user?->name ?? '',
                                    $evaluation->user?->code ?? '',
                                    $evaluation->user?->classroom?->name ?? '',
                                    $evaluation->subject?->name ?? '',
                                    number_format($evaluation->avg_weekly_score ?? 0, 2),
                                    number_format($evaluation->midterm_exam ?? 0, 2),
                                    number_format($evaluation->final_exam ?? 0, 2),
                                    number_format($evaluation->total_evaluation ?? 0, 2),
                                    $evaluation->status ?? '',
                                    $evaluation->remarks ?? '',
                                ];
                                $sheet->fromArray($data, null, 'A' . $row);
                                $row++;
                            }

                            $sheet->getStyle('A1:K1')->getFont()->setBold(true);
                            foreach (range('A', 'K') as $col) {
                                $sheet->getColumnDimension($col)->setAutoSize(true);
                            }

                            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                            $fileName = 'final-evaluations-selected-' . date('Y-m-d') . '.xlsx';
                            $tempFile = tempnam(sys_get_temp_dir(), $fileName);
                            $writer->save($tempFile);

                            return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
                        }),
                ]),
            ])
            ->defaultSort('total_evaluation', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinalEvaluations::route('/'),
            'create' => Pages\CreateFinalEvaluation::route('/create'),
            'view' => Pages\ViewFinalEvaluation::route('/{record}'),
            'edit' => Pages\EditFinalEvaluation::route('/{record}/edit'),
        ];
    }
}
