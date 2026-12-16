<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userMap = DB::table('users')->pluck('id', 'username');
        $schoolMap = DB::table('schools')->pluck('id', 'npsn');

        $students = [
            [
                'username' => 'siswa',
                'nisn' => '0081234567',
                'name' => 'Alya MBG',
                'birth_date' => '2011-05-14',
                'school_npsn' => '50103120',
                'class_name' => 'VIII A',
                'recipient_status' => 'active',
            ],
            [
                'username' => 'aditya',
                'nisn' => '0081234568',
                'name' => 'Komang Aditya',
                'birth_date' => '2011-08-22',
                'school_npsn' => '50103120',
                'class_name' => 'VIII C',
                'recipient_status' => 'active',
            ],
            [
                'username' => 'gita',
                'nisn' => '0081234569',
                'name' => 'Ni Putu Gita Dewi',
                'birth_date' => '2012-02-10',
                'school_npsn' => '50103121',
                'class_name' => 'VII B',
                'recipient_status' => 'active',
            ],
            [
                'username' => null,
                'nisn' => '0081234570',
                'name' => 'I Made Bagus Pratama',
                'birth_date' => '2011-11-03',
                'school_npsn' => '50103120',
                'class_name' => 'VIII A',
                'recipient_status' => 'active',
            ],
        ];

        foreach ($students as $student) {
            $userId = $student['username'] !== null ? ($userMap[$student['username']] ?? null) : null;
            $schoolId = $schoolMap[$student['school_npsn']] ?? null;

            if (! $schoolId) {
                continue;
            }

            $classRecord = DB::table('classes')
                ->where('school_id', $schoolId)
                ->where('name', $student['class_name'])
                ->first();

            $classId = $classRecord
                ? $classRecord->id
                : DB::table('classes')->insertGetId([
                    'school_id' => $schoolId,
                    'name' => $student['class_name'],
                ]);

            DB::table('students')->updateOrInsert(
                ['nisn' => $student['nisn']],
                [
                    'user_id' => $userId,
                    'name' => $student['name'],
                    'birth_date' => $student['birth_date'],
                    'school_id' => $schoolId,
                    'class_id' => $classId,
                    'recipient_status' => $student['recipient_status'],
                ]
            );
        }
    }
}
