<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\CatalogueService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off upgrade for data created before teachers owned their courses:
 * every teacher gets their own copy of each catalogue course their students
 * use, and those students' course, lessons and certificates move to the copy.
 * Nothing is deleted. Safe to run again.
 */
class CatalogueAssignExisting extends Command
{
    protected $signature = 'catalogue:assign-existing';

    protected $description = "Give each teacher their own copies of the catalogue courses their students use";

    public function handle(CatalogueService $catalogue): int
    {
        $moved = 0;
        foreach (User::where('role', User::ROLE_TEACHER)->get() as $teacher) {
            $studentIds = Student::where('teacher_id', $teacher->id)->pluck('id');
            $used = Student::whereIn('id', $studentIds)->pluck('course_id')
                ->merge(ClassSession::whereIn('student_id', $studentIds)->pluck('course_id'))
                ->merge(Certificate::whereIn('student_id', $studentIds)->pluck('course_id'))
                ->filter()->unique();

            foreach (Course::catalogue()->whereIn('id', $used)->get() as $source) {
                DB::transaction(function () use ($catalogue, $source, $teacher, $studentIds, &$moved) {
                    $copy = $catalogue->addCourse($source, $teacher);
                    $moved += Student::whereIn('id', $studentIds)->where('course_id', $source->id)->update(['course_id' => $copy->id]);
                    ClassSession::whereIn('student_id', $studentIds)->where('course_id', $source->id)->update(['course_id' => $copy->id]);
                    Certificate::whereIn('student_id', $studentIds)->where('course_id', $source->id)->update(['course_id' => $copy->id]);
                    $this->line("  {$teacher->name}: {$source->title_en} → own copy #{$copy->id}");
                });
            }
        }
        $this->info("Done. {$moved} students moved to their teacher's own course.");

        return self::SUCCESS;
    }
}
