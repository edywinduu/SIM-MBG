<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('school_id')->index();
            $table->string('name', 20);

            $table->unique(['school_id', 'name'], 'classes_school_id_name_unique');
            $table->foreign(['school_id'], 'classes_school_id_foreign')
                ->references(['id'])
                ->on('schools')
                ->onUpdate('no action')
                ->onDelete('cascade');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->integer('class_id')->nullable()->after('school_id')->index();
        });

        // Migrasi data existing dari students.class_name ke tabel classes & students.class_id
        if (Schema::hasColumn('students', 'class_name')) {
            $students = DB::table('students')->select(['id', 'school_id', 'class_name'])->get();

            foreach ($students as $student) {
                $className = trim((string) ($student->class_name ?? ''));
                if ($className === '') {
                    $className = 'Umum';
                }

                $existingClass = DB::table('classes')
                    ->where('school_id', $student->school_id)
                    ->where('name', $className)
                    ->first();

                $classId = $existingClass
                    ? $existingClass->id
                    : DB::table('classes')->insertGetId([
                        'school_id' => $student->school_id,
                        'name' => $className,
                    ]);

                DB::table('students')
                    ->where('id', $student->id)
                    ->update(['class_id' => $classId]);
            }

            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('class_name');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            $table->foreign(['class_id'], 'students_class_id_foreign')
                ->references(['id'])
                ->on('classes')
                ->onUpdate('no action')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('class_name', 20)->default('')->after('school_id');
        });

        $students = DB::table('students')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->select(['students.id', 'classes.name as class_name'])
            ->get();

        foreach ($students as $student) {
            DB::table('students')
                ->where('id', $student->id)
                ->update(['class_name' => $student->class_name ?? '']);
        }

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign('students_class_id_foreign');
            $table->dropColumn('class_id');
        });

        Schema::dropIfExists('classes');
    }
};
