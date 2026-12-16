<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudentReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $studentMap = DB::table('students')->pluck('id', 'nisn');
        $menuMap = DB::table('menus')->pluck('id', 'name');

        $reviews = [
            [
                'student_nisn' => '0081234567',
                'menu_name' => 'Paket Ayam Panggang Madu & Capcay Sayur',
                'rating' => 5,
                'comment' => 'Delicious and well portioned!',
                'created_at' => now()->subDay(),
            ],
            [
                'student_nisn' => '0081234568',
                'menu_name' => 'Paket Ikan Bakar Sambal Dabu & Cah Kangkung',
                'rating' => 5,
                'comment' => 'Safe for my allergy and healthy',
                'created_at' => now()->subDay(),
            ],
            [
                'student_nisn' => '0081234569',
                'menu_name' => 'Paket Ikan Bakar Sambal Dabu & Cah Kangkung',
                'rating' => 3,
                'comment' => 'A bit mild in taste',
                'created_at' => now()->subDay(),
            ],
        ];

        foreach ($reviews as $review) {
            $studentId = $studentMap[$review['student_nisn']] ?? null;
            $menuId = $menuMap[$review['menu_name']] ?? null;

            if (! $studentId || ! $menuId) {
                continue;
            }

            DB::table('student_reviews')->updateOrInsert(
                [
                    'student_id' => $studentId,
                    'menu_id' => $menuId,
                ],
                [
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                    'created_at' => $review['created_at'],
                ]
            );
        }
    }
}
