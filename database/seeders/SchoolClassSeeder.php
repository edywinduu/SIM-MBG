<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classesByLevel = [
            'SD' => ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'],
            'SMP' => ['VII A', 'VII B', 'VII C', 'VIII A', 'VIII B', 'VIII C', 'IX A', 'IX B', 'IX C'],
            'SMA' => ['X IPA 1', 'X IPS 1', 'XI IPA 1', 'XI IPS 1', 'XII IPA 1', 'XII IPS 1'],
            'SMK' => ['X RPL 1', 'X TKJ 1', 'XI RPL 1', 'XI TKJ 1', 'XII RPL 1', 'XII TKJ 1'],
        ];

        $schools = DB::table('schools')->select(['id', 'education_level'])->get();

        foreach ($schools as $school) {
            $level = strtoupper((string) $school->education_level);
            $classNames = $classesByLevel[$level] ?? ['Umum'];

            foreach ($classNames as $name) {
                DB::table('classes')->updateOrInsert(
                    [
                        'school_id' => $school->id,
                        'name' => $name,
                    ],
                    [
                        'school_id' => $school->id,
                        'name' => $name,
                    ]
                );
            }
        }
    }
}
