<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // public function up(): void
    // {
    //     foreach (DB::table('courses')->get() as $course) {
    //         $association = [
    //             'course_id' => $course->id,
    //             'section_id' => $course->section_id,
    //         ];

    //         if (! DB::table('course_sections')->where($association)->exists()) {
    //             DB::table('course_sections')->insert([
    //                 ...$association,
    //                 'created_at' => now(),
    //                 'updated_at' => now(),
    //             ]);
    //         }
    //     }

    //     Schema::table('courses', function (Blueprint $table) {
    //         $table->dropColumn('section_id');
    //     });
    // }

    // public function down(): void
    // {
    //     $sections = [];

    //     foreach (DB::table('courses')->get() as $course) {
    //         $ids = DB::table('course_sections')
    //             ->where('course_id', $course->id)
    //             ->pluck('section_id');

    //         if ($ids->count() !== 1) {
    //             throw new RuntimeException(
    //                 'Chaque cours doit avoir exactement une section.'
    //             );
    //         }

    //         $sections[$course->id] = $ids->first();
    //     }

    //     Schema::table('courses', function (Blueprint $table) {
    //         $table->foreignId('section_id')->nullable();
    //     });

    //     foreach ($sections as $courseId => $sectionId) {
    //         DB::table('courses')->where('id', $courseId)
    //             ->update(['section_id' => $sectionId]);
    //     }

    //     Schema::table('courses', function (Blueprint $table) {
    //         $table->foreignId('section_id')->nullable(false)->change();
    //     });
    // }
};
