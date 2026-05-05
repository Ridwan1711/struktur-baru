<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Diniyyah\AcademicSchedule;
use App\Models\LessonAttendance;
use App\Models\LessonSession;
use App\Models\Student;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->canManageAttendance($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengakses sesi absensi.',
            ], 403);
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = isset($validated['date']) ? Carbon::parse($validated['date'])->toDateString() : now()->toDateString();
        $dayOfWeek = (int) Carbon::parse($date)->isoWeekday();
        $activeSemester = AcademicPeriod::query()->active()->with('semester:id,name')->first()?->semester;

        $schedules = AcademicSchedule::query()
            ->where('day', $dayOfWeek)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('teacher_id', $user->id))
            ->with([
                'schoolClass:id,name,level',
                'subject:id,name',
            ])
            ->orderBy('time_start')
            ->get();

        $sessions = [];
        foreach ($schedules as $schedule) {
            $session = LessonSession::firstOrCreate(
                [
                    'schedule_id' => $schedule->id,
                    'date' => $date,
                ],
                [
                    'semester_id' => $activeSemester?->id,
                    'start_time' => $schedule->time_start,
                    'end_time' => $schedule->time_end,
                    'status' => 'planned',
                    'created_by' => $user->id,
                ]
            );

            $sessions[] = [
                'id' => $session->id,
                'date' => $session->date->toDateString(),
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'status' => $session->status,
                'class' => [
                    'id' => $schedule->schoolClass?->id,
                    'name' => $schedule->schoolClass?->name,
                    'level' => $schedule->schoolClass?->level,
                ],
                'subject' => [
                    'id' => $schedule->subject?->id,
                    'name' => $schedule->subject?->name,
                ],
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'date' => $date,
                'semester' => $activeSemester ? $activeSemester->only(['id', 'name']) : null,
                'sessions' => $sessions,
            ],
        ]);
    }

    public function showSession(Request $request, LessonSession $session): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManageAttendance($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk melihat detail sesi.',
            ], 403);
        }

        $this->authorizeSession($session, $user);

        $schedule = $session->schedule()->with([
            'schoolClass:id,name,level',
            'subject:id,name',
        ])->firstOrFail();
        $class = $schedule->schoolClass;

        $students = Student::where('current_class_id', $class->id)
            ->where('status', Student::STATUS_ACTIVE)
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name']);

        $attendances = LessonAttendance::where('lesson_session_id', $session->id)
            ->get()
            ->keyBy('student_id');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'session' => [
                    'id' => $session->id,
                    'date' => $session->date->toDateString(),
                    'start_time' => $session->start_time,
                    'end_time' => $session->end_time,
                    'status' => $session->status,
                    'class' => [
                        'id' => $class->id,
                        'name' => $class->name,
                        'level' => $class->level,
                    ],
                    'subject' => [
                        'id' => $schedule->subject?->id,
                        'name' => $schedule->subject?->name,
                    ],
                ],
                'students' => $students->map(function (Student $student) use ($attendances) {
                    $attendance = $attendances->get($student->id);

                    return [
                        'id' => $student->id,
                        'nis' => $student->nis,
                        'full_name' => $student->full_name,
                        'attendance' => $attendance ? [
                            'id' => $attendance->id,
                            'status' => $attendance->status,
                            'reason' => $attendance->reason,
                        ] : null,
                    ];
                })->values(),
            ],
        ]);
    }

    public function updateSession(Request $request, LessonSession $session): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasPermission(Permissions::ATTENDANCE_INPUT) && ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk input absensi.',
            ], 403);
        }

        $this->authorizeSession($session, $user);

        $schedule = $session->schedule()->with('schoolClass')->firstOrFail();
        $class = $schedule->schoolClass;

        $validated = $request->validate([
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.student_id' => ['required', 'exists:students,id'],
            'attendances.*.status' => ['required', 'in:present,excused,absent'],
            'attendances.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated['attendances'] as $index => $row) {
            if (($row['status'] ?? 'present') !== 'present' && blank($row['reason'] ?? null)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => [
                        "attendances.{$index}.reason" => ['Keterangan wajib diisi untuk status izin/alpha.'],
                    ],
                ], 422);
            }
        }

        $allowedStudentIds = Student::where('current_class_id', $class->id)
            ->where('status', Student::STATUS_ACTIVE)
            ->pluck('id')
            ->all();

        foreach ($validated['attendances'] as $row) {
            $studentId = (int) $row['student_id'];
            if (! in_array($studentId, $allowedStudentIds, true)) {
                continue;
            }

            LessonAttendance::updateOrCreate(
                [
                    'lesson_session_id' => $session->id,
                    'student_id' => $studentId,
                ],
                [
                    'status' => $row['status'],
                    'reason' => $row['reason'] ?: null,
                    'marked_by' => $user->id,
                    'marked_at' => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Kehadiran santri berhasil disimpan.',
            'data' => null,
        ]);
    }

    public function self(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasPermission(Permissions::ATTENDANCE_VIEW_SELF) && ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk melihat absensi pribadi.',
            ], 403);
        }

        $student = $user->student;
        if (! $student) {
            return response()->json([
                'success' => true,
                'message' => 'OK',
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 0,
                ],
            ]);
        }

        $perPage = (int) ($request->integer('per_page') ?: 20);

        $attendances = LessonAttendance::query()
            ->where('student_id', $student->id)
            ->with([
                'lessonSession.schedule.schoolClass:id,name',
                'lessonSession.schedule.subject:id,name',
            ])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $attendances->getCollection()->map(function (LessonAttendance $attendance) {
                return [
                    'id' => $attendance->id,
                    'status' => $attendance->status,
                    'reason' => $attendance->reason,
                    'marked_at' => $attendance->marked_at?->toIso8601String(),
                    'session' => [
                        'id' => $attendance->lessonSession?->id,
                        'date' => $attendance->lessonSession?->date?->toDateString(),
                        'class_name' => $attendance->lessonSession?->schedule?->schoolClass?->name,
                        'subject_name' => $attendance->lessonSession?->schedule?->subject?->name,
                    ],
                ];
            })->values(),
            'meta' => [
                'current_page' => $attendances->currentPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
            ],
        ]);
    }

    private function authorizeSession(LessonSession $session, User $user): void
    {
        $session->loadMissing('schedule');
        $schedule = $session->schedule;
        abort_unless($schedule, 404, 'Sesi tidak memiliki jadwal yang valid.');

        if (! $user->isAdmin() && $schedule->teacher_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengelola sesi ini.');
        }
    }

    private function canManageAttendance(User $user): bool
    {
        return $user->isAdmin()
            || $user->hasPermission(Permissions::ATTENDANCE_VIEW)
            || $user->hasPermission(Permissions::ATTENDANCE_INPUT)
            || $user->hasPermission(Permissions::ATTENDANCE_VIEW_ALL)
            || $user->hasPermission(Permissions::ATTENDANCE_VIEW_CLASS)
            || $user->teacherAssignments()->exists();
    }
}
