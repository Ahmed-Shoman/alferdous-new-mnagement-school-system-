<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TopStudent;
use App\Models\Stage;
use App\Models\Grade;
use App\Models\Classroom;

class TopStudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        TopStudent::query()->delete();
        
        $topStudents = [
            [
                'student_name' => 'أحمد علي محمد',
                'cumulative' => 98.5,
                'address' => 'القاهرة - مدينة نصر',
                'guardian_phone' => '01012345678',
                'level_one' => 'رياضيات',
                'level_two' => 'علوم',
                'rank' => 1,
                'stage_name' => 'المرحلة الابتدائية',
                'grade_name' => 'الصف السادس الابتدائي',
                'image' => null,
            ],
            [
                'student_name' => 'سارة محمد حسن',
                'cumulative' => 97.8,
                'address' => 'الإسكندرية - سموحة',
                'guardian_phone' => '01123456789',
                'level_one' => 'لغة عربية',
                'level_two' => 'رياضيات',
                'rank' => 2,
                'stage_name' => 'المرحلة الابتدائية',
                'grade_name' => 'الصف السادس الابتدائي',
                'image' => null,
            ],
            [
                'student_name' => 'محمد خالد أحمد',
                'cumulative' => 96.5,
                'address' => 'الجيزة - الدقي',
                'guardian_phone' => '01234567890',
                'level_one' => 'علوم',
                'level_two' => 'لغة إنجليزية',
                'rank' => 3,
                'stage_name' => 'المرحلة الابتدائية',
                'grade_name' => 'الصف الخامس الابتدائي',
                'image' => null,
            ],
            [
                'student_name' => 'فاطمة يوسف إبراهيم',
                'cumulative' => 99.2,
                'address' => 'القاهرة - مصر الجديدة',
                'guardian_phone' => '01098765432',
                'level_one' => 'رياضيات',
                'level_two' => 'علوم',
                'rank' => 1,
                'stage_name' => 'المرحلة الإعدادية',
                'grade_name' => 'الصف الثالث الإعدادي',
                'image' => null,
            ],
            [
                'student_name' => 'عمر حسام الدين',
                'cumulative' => 98.0,
                'address' => 'الإسكندرية - المنتزه',
                'guardian_phone' => '01156789012',
                'level_one' => 'لغة إنجليزية',
                'level_two' => 'رياضيات',
                'rank' => 2,
                'stage_name' => 'المرحلة الإعدادية',
                'grade_name' => 'الصف الثالث الإعدادي',
                'image' => null,
            ],
            [
                'student_name' => 'نور الهدى عبدالله',
                'cumulative' => 97.3,
                'address' => 'الجيزة - المهندسين',
                'guardian_phone' => '01267890123',
                'level_one' => 'علوم',
                'level_two' => 'لغة عربية',
                'rank' => 3,
                'stage_name' => 'المرحلة الإعدادية',
                'grade_name' => 'الصف الثاني الإعدادي',
                'image' => null,
            ],
            [
                'student_name' => 'يوسف محمود سالم',
                'cumulative' => 99.8,
                'address' => 'القاهرة - المعادي',
                'guardian_phone' => '01178901234',
                'level_one' => 'فيزياء',
                'level_two' => 'رياضيات',
                'rank' => 1,
                'stage_name' => 'المرحلة الثانوية',
                'grade_name' => 'الصف الثالث الثانوي',
                'image' => null,
            ],
            [
                'student_name' => 'مريم أحمد فتحي',
                'cumulative' => 99.5,
                'address' => 'الإسكندرية - ستانلي',
                'guardian_phone' => '01289012345',
                'level_one' => 'كيمياء',
                'level_two' => 'أحياء',
                'rank' => 2,
                'stage_name' => 'المرحلة الثانوية',
                'grade_name' => 'الصف الثالث الثانوي',
                'image' => null,
            ],
            [
                'student_name' => 'حسن عبدالرحمن طارق',
                'cumulative' => 98.7,
                'address' => 'الجيزة - الهرم',
                'guardian_phone' => '01190123456',
                'level_one' => 'رياضيات',
                'level_two' => 'فيزياء',
                'rank' => 3,
                'stage_name' => 'المرحلة الثانوية',
                'grade_name' => 'الصف الثاني الثانوي',
                'image' => null,
            ],
            [
                'student_name' => 'ياسمين سعيد رمضان',
                'cumulative' => 96.8,
                'address' => 'القاهرة - الزمالك',
                'guardian_phone' => '01201234567',
                'level_one' => 'لغة عربية',
                'level_two' => 'تاريخ',
                'rank' => 1,
                'stage_name' => 'المرحلة الثانوية',
                'grade_name' => 'الصف الأول الثانوي',
                'image' => null,
            ],
        ];

        foreach ($topStudents as $student) {
            $stage = Stage::where('stage_name', $student['stage_name'])->first();
            
            if (!$stage) continue;
            
            $grade = Grade::where('grade_name', $student['grade_name'])->where('stage_id', $stage->id)->first();
            
            if (!$grade) continue;
            
            $classroom = Classroom::where('grade_id', $grade->id)->inRandomOrder()->first();

            if (!$classroom) {
                $classroom = Classroom::inRandomOrder()->first();
            }

            if (!$classroom) continue;

            TopStudent::create([
                'stage_id' => $stage->id,
                'grade_id' => $grade->id,
                'classroom_id' => $classroom->id,
                'student_name' => $student['student_name'],
                'cumulative' => $student['cumulative'],
                'address' => $student['address'],
                'guardian_phone' => $student['guardian_phone'],
                'level_one' => $student['level_one'],
                'level_two' => $student['level_two'],
                'rank' => $student['rank'],
                'image' => $student['image'],
            ]);
        }
    }
}
