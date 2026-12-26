<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TeacherProfile;
use App\Services\TeacherLinkService;
use App\Rules\TeacherCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Teacher join codes.
 *  - lookup (public, rate-limited): shows the parent whose teacher a code
 *    belongs to before they sign up.
 *  - link (signed-in parent without a teacher): attach the child to the
 *    teacher and notify them.
 *  - mine / regenerate (teacher): their own code and QR link.
 */
class TeacherCodeController extends Controller
{
    public function lookup(string $code): JsonResponse
    {
        $teacher = TeacherProfile::teacherForCode($code);
        abort_unless($teacher, 404, __('messages.teacher_code_invalid'));

        return response()->json(['teacher' => ['name' => $teacher->name], 'code' => TeacherProfile::normalize($code)]);
    }

    public function link(Request $request, TeacherLinkService $links): JsonResponse
    {
        $data = $request->validate(['teacher_code' => ['required', 'string', 'max:20', new TeacherCode]]);
        $student = $request->user()->student;
        abort_unless($student, 403, __('messages.no_student_profile'));
        // Once linked, only the academy admin can move a child to another teacher.
        abort_if($student->teacher_id !== null, 409, __('messages.teacher_already_linked'));

        $teacher = TeacherProfile::teacherForCode($data['teacher_code']);
        $links->link($student, $teacher);

        return response()->json(['message' => __('messages.teacher_linked', ['name' => $teacher->name]), 'teacher_name' => $teacher->name]);
    }

    public function mine(Request $request): JsonResponse
    {
        $profile = $request->user()->teacherProfile;
        abort_unless($profile, 404);

        return response()->json(['code' => $profile->code, 'join_url' => $profile->joinUrl()]);
    }

    /** New code; the old code and printed QR codes stop working. */
    public function regenerate(Request $request): JsonResponse
    {
        $profile = $request->user()->teacherProfile;
        abort_unless($profile, 404);
        $profile->update(['code' => TeacherProfile::newCode()]);

        return response()->json(['code' => $profile->code, 'join_url' => $profile->joinUrl()]);
    }
}
