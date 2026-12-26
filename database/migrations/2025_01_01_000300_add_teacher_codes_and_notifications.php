<?php

use App\Models\TeacherProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - teacher_profiles.code: each teacher's public join code (printed as a QR
 *   code). Parents enter it when signing up so the child is linked to them.
 * - notifications: Laravel database notifications (e.g. "a new family joined
 *   with your code — activate their plan").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->unique()->after('user_id');
        });

        // Give existing teachers a code.
        foreach (DB::table('teacher_profiles')->whereNull('code')->pluck('id') as $id) {
            DB::table('teacher_profiles')->where('id', $id)->update(['code' => TeacherProfile::newCode()]);
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
