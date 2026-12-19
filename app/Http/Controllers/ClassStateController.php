<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Booking;
use App\Models\ClassCourse;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Notification;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassStateController extends Controller
{
    /** Return the current database state used by the CLASS interface. */
    public function show(Request $request)
    {
        $user = $request->user();
        $activeAcademicPeriod = AcademicPeriod::where('is_active', true)->first();
        $bookingQuery = Booking::with([
            'room' => fn ($query) => $query->withTrashed(),
            'course' => fn ($query) => $query->withTrashed()->with('lecturer'),
            'user',
            'rescheduleRequests.newRoom',
        ])->orderByDesc('id');

        if ($user->role === 'komti') {
            $bookingQuery->where('user_id', $user->id);
        } elseif ($user->role === 'dosen') {
            // Dosen hanya menerima pengajuan untuk mata kuliah yang benar-benar
            // ditugaskan kepadanya melalui courses.lecturer_id.
            $bookingQuery->whereHas('course', fn ($courseQuery) =>
                $courseQuery->where('lecturer_id', $user->id)
            );
        }

        // Daftar mata kuliah dibatasi dari backend, bukan hanya disaring di browser.
        $courseQuery = Course::with('lecturer')->orderBy('semester')->orderBy('code');
        if ($user->role === 'dosen') {
            $courseQuery->where('lecturer_id', $user->id);
        } elseif ($user->role === 'komti') {
            if ($activeAcademicPeriod) {
                $courseQuery->whereHas('classAssignments', function ($assignmentQuery) use ($user, $activeAcademicPeriod) {
                    $assignmentQuery->where('komti_id', $user->id)
                        ->where('academic_period_id', $activeAcademicPeriod->id);
                })->whereHas('lecturer', function ($lecturerQuery) {
                    $lecturerQuery->where('role', 'dosen')->where('is_active', true);
                });
            } else {
                $courseQuery->whereRaw('1 = 0');
            }
        }
        $visibleCourses = $courseQuery->get();

        $bookings = $bookingQuery->get()->map(function (Booking $booking) {
            $pendingReschedule = $booking->rescheduleRequests
                ->where('status', 'pending')->sortByDesc('id')->first();

            return [
                'id' => $booking->id,
                'kode_booking' => $booking->booking_code,
                'pemohon' => $booking->user?->name ?? '-',
                'role_pemohon' => $booking->user?->role ?? 'komti',
                'ruangan_id' => $booking->room_id,
                'ruangan_kode' => $booking->room?->code,
                'ruangan_nama' => $booking->room?->name,
                'mk_id' => $booking->course_id,
                'mk_kode' => $booking->course?->code,
                'mk_nama' => $booking->course?->name,
                'hari' => $this->dayName($booking->day_of_week),
                'tanggal' => $booking->booking_type === 'weekly'
                    ? 'Rutin tiap '.$this->dayName($booking->day_of_week)
                    : optional($booking->booking_date)->format('Y-m-d'),
                'jam_mulai' => substr((string) $booking->start_time, 0, 5),
                'jam_selesai' => substr((string) $booking->end_time, 0, 5),
                'peserta' => $booking->participant_count,
                'keperluan' => $booking->purpose,
                'status' => $booking->status,
                'alasan_tolak' => $booking->rejection_reason,
                'reschedule_req' => $pendingReschedule ? [
                    'tanggal_baru' => $pendingReschedule->new_date?->format('Y-m-d')
                        ?? ('Rutin tiap '.$this->dayName($pendingReschedule->new_day_of_week)),
                    'jam_mulai_baru' => substr((string) $pendingReschedule->new_start_time, 0, 5),
                    'jam_selesai_baru' => substr((string) $pendingReschedule->new_end_time, 0, 5),
                    'ruangan_baru_id' => $pendingReschedule->new_room_id ?? $booking->room_id,
                    'alasan' => $pendingReschedule->reason,
                    'request_id' => $pendingReschedule->id,
                ] : null,
            ];
        });

        // Approved weekly bookings are the single source of truth for recurring class schedules.
        // A booking with a pending reschedule remains visible as the currently active schedule
        // until the new weekly arrangement has passed the approval workflow.
        $scheduleBookings = Booking::with(['room' => fn ($query) => $query->withTrashed(), 'rescheduleRequests'])
            ->whereNotNull('course_id')
            ->where('booking_type', 'weekly')
            ->where(function ($query) {
                $query->where('status', 'DISETUJUI')
                    ->orWhereHas('rescheduleRequests', fn ($rescheduleQuery) => $rescheduleQuery->where('status', 'pending'));
            })
            ->orderBy('day_of_week')->orderBy('start_time')->get();
        $scheduleByCourse = $scheduleBookings->groupBy('course_id');
        $pendingScheduleCourseIds = Booking::whereNotNull('course_id')
            ->whereIn('status', ['MENUNGGU_DOSEN', 'MENUNGGU_ADMIN'])
            ->whereDoesntHave('rescheduleRequests', fn ($query) => $query->where('status', 'pending'))
            ->pluck('course_id')->unique()->map(fn ($id) => (int) $id)->all();

        return response()->json([
            'ruangans' => Room::query()->orderBy('id')->get()->map(fn (Room $room) => [
                'id' => $room->id,
                'kode' => $room->code,
                'nama' => $room->name,
                'gedung' => $room->building,
                'kapasitas' => $room->capacity,
                'fasilitas' => $room->facilities ?? [],
            ]),
            'academicPeriod' => $activeAcademicPeriod ? [
                'id' => $activeAcademicPeriod->id,
                'academic_year' => $activeAcademicPeriod->academic_year,
                'term' => $activeAcademicPeriod->term,
                'display_name' => $activeAcademicPeriod->display_name,
                'start_date' => $activeAcademicPeriod->start_date?->format('Y-m-d'),
                'end_date' => $activeAcademicPeriod->end_date?->format('Y-m-d'),
            ] : null,
            'mataKuliahs' => $visibleCourses->map(function (Course $course) use ($scheduleByCourse, $pendingScheduleCourseIds) {
                $schedules = ($scheduleByCourse->get($course->id) ?? collect())->map(function (Booking $booking) {
                    $pendingChange = $booking->rescheduleRequests->where('status', 'pending')->sortByDesc('id')->first();
                    return [
                        'booking_id' => $booking->id,
                        'room_id' => $booking->room_id,
                        'room_code' => $booking->room?->code,
                        'room_name' => $booking->room?->name,
                        'day_of_week' => (int) $booking->day_of_week,
                        'hari' => $this->dayName($booking->day_of_week),
                        'start_time' => substr((string) $booking->start_time, 0, 5),
                        'end_time' => substr((string) $booking->end_time, 0, 5),
                        'pending_change' => (bool) $pendingChange,
                    ];
                })->values();
                $scheduleText = $schedules->map(fn ($schedule) => $schedule['hari'].' '.$schedule['start_time'].'-'.$schedule['end_time'].' ('.$schedule['room_code'].')')->implode('; ');

                return [
                    'id' => $course->id,
                    'kode' => $course->code,
                    'nama' => $course->name,
                    'dosen' => $course->lecturer?->name ?: $course->lecturer_name,
                    'dosen_id' => $course->lecturer_id,
                    'semester' => $course->semester,
                    'credits' => $course->credits,
                    'description' => $course->description,
                    'jadwal' => $scheduleText,
                    'schedules' => $schedules,
                    'pending_schedule' => in_array((int) $course->id, $pendingScheduleCourseIds, true),
                ];
            }),
            'pengajuans' => $bookings,
            'notifications' => Notification::where(function ($query) use ($user) {
                $query->whereNull('user_id')->orWhere('user_id', $user->id);
            })->latest()->limit(100)->get()->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'msg' => $notification->message,
                'read' => $notification->is_read,
            ]),
            'riwayats' => ActivityLog::where(function ($query) use ($user) {
                $query->whereNull('user_id')->orWhere('user_id', $user->id);
            })->latest('created_at')->limit(200)->get()->map(fn (ActivityLog $log) => [
                'aksi' => $log->action,
                'desc' => $log->description,
                'time' => optional($log->created_at)->format('H:i'),
            ]),
            'extraUsers' => $user->role === 'admin'
                ? User::where('is_active', true)->orderBy('id')->get()->map(fn (User $account) => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'username' => $account->email,
                    'role' => $account->role,
                    'student_number' => $account->student_number,
                    'employee_number' => $account->employee_number,
                    'course_ids' => Course::where('lecturer_id', $account->id)->pluck('id')->map(fn ($id) => (int) $id)->values(),
                    'course_names' => Course::where('lecturer_id', $account->id)->orderBy('code')->get(['code', 'name'])->map(fn (Course $course) => $course->code.' - '.$course->name)->values(),
                    'class_course_ids' => $activeAcademicPeriod && $account->role === 'komti'
                        ? ClassCourse::where('komti_id', $account->id)->where('academic_period_id', $activeAcademicPeriod->id)->pluck('course_id')->map(fn ($id) => (int) $id)->values()
                        : [],
                    'is_default' => in_array($account->email, ['komti@kampus.ac.id', 'dosen@kampus.ac.id', 'admin@kampus.ac.id'], true),
                ])
                : [],
            'komtiAssignments' => $user->role === 'admin' && $activeAcademicPeriod
                ? User::where('role', 'komti')->where('is_active', true)->orderBy('name')->get()->map(function (User $komti) use ($activeAcademicPeriod) {
                    $courses = ClassCourse::with('course')
                        ->where('komti_id', $komti->id)
                        ->where('academic_period_id', $activeAcademicPeriod->id)
                        ->get()
                        ->pluck('course')
                        ->filter();
                    return [
                        'komti_id' => $komti->id,
                        'komti_name' => $komti->name,
                        'student_number' => $komti->student_number,
                        'course_ids' => $courses->pluck('id')->map(fn ($id) => (int) $id)->values(),
                        'courses' => $courses->map(fn (Course $course) => ['id' => $course->id, 'code' => $course->code, 'name' => $course->name])->values(),
                    ];
                })
                : [],
        ]);
    }

    /** Activate an academic period selected by the administrator. */
    public function activateAcademicPeriod(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'term' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $period = DB::transaction(function () use ($data, $request) {
            AcademicPeriod::query()->lockForUpdate()->get();
            AcademicPeriod::query()->update(['is_active' => false]);

            $period = AcademicPeriod::firstOrNew([
                'academic_year' => trim($data['academic_year']),
                'term' => $data['term'],
            ]);
            if (!$period->exists) {
                $period->created_by = $request->user()->id;
            }
            $period->start_date = $data['start_date'] ?? null;
            $period->end_date = $data['end_date'] ?? null;
            $period->is_active = true;
            $period->save();

            $this->recordActivity(
                $request->user(),
                'PERIODE AKADEMIK DIAKTIFKAN',
                "Periode {$period->display_name} ditetapkan sebagai periode akademik aktif."
            );

            return $period;
        });

        return response()->json([
            'message' => 'Periode akademik berhasil diaktifkan.',
            'academicPeriod' => [
                'id' => $period->id,
                'academic_year' => $period->academic_year,
                'term' => $period->term,
                'display_name' => $period->display_name,
                'start_date' => $period->start_date?->format('Y-m-d'),
                'end_date' => $period->end_date?->format('Y-m-d'),
            ],
        ]);
    }

    /** Replace the course list assigned to one Komti for the active period. */
    public function syncKomtiCourseAssignments(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'komti_id' => ['required', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'komti')->where('is_active', true))],
            'course_ids' => ['present', 'array'],
            'course_ids.*' => ['integer', 'distinct', Rule::exists('courses', 'id')->whereNull('deleted_at')],
        ]);

        $assignmentCount = DB::transaction(function () use ($data, $request) {
            $period = AcademicPeriod::where('is_active', true)->lockForUpdate()->first();
            if (!$period) {
                throw ValidationException::withMessages(['academic_period' => ['Aktifkan periode akademik sebelum mengatur mata kuliah Komti.']]);
            }

            $courseIds = collect($data['course_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            if ($courseIds->isNotEmpty()) {
                $eligibleCount = Course::whereIn('id', $courseIds)
                    ->whereHas('lecturer', fn ($query) => $query->where('role', 'dosen')->where('is_active', true))
                    ->count();
                if ($eligibleCount !== $courseIds->count()) {
                    throw ValidationException::withMessages([
                        'course_ids' => ['Setiap mata kuliah harus memiliki dosen pengampu aktif sebelum ditugaskan kepada Komti.'],
                    ]);
                }
            }

            $baseQuery = ClassCourse::where('academic_period_id', $period->id)
                ->where('komti_id', $data['komti_id']);
            if ($courseIds->isEmpty()) {
                $baseQuery->delete();
            } else {
                (clone $baseQuery)->whereNotIn('course_id', $courseIds->all())->delete();
                foreach ($courseIds as $courseId) {
                    ClassCourse::firstOrCreate([
                        'academic_period_id' => $period->id,
                        'komti_id' => $data['komti_id'],
                        'course_id' => $courseId,
                    ], [
                        'assigned_by' => $request->user()->id,
                    ]);
                }
            }

            $komti = User::findOrFail($data['komti_id']);
            $this->recordActivity(
                $request->user(),
                'MATA KULIAH KOMTI DIPERBARUI',
                'Daftar mata kuliah untuk '.$komti->name.' pada periode '.$period->display_name.' diperbarui.'
            );

            return $courseIds->count();
        });

        return response()->json([
            'message' => 'Daftar mata kuliah Komti berhasil diperbarui.',
            'assigned_count' => $assignmentCount,
        ]);
    }

    /** Create a room. */
    public function storeRoom(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')],
            'nama' => ['required', 'string', 'max:150'],
            'gedung' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:65535'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['string', 'max:80'],
        ]);

        $room = DB::transaction(function () use ($data, $request) {
            $room = Room::create([
                'code' => trim($data['kode']),
                'name' => trim($data['nama']),
                'building' => $data['gedung'] ?? null,
                'capacity' => $data['kapasitas'],
                'facilities' => $data['fasilitas'] ?? [],
                'status' => 'active',
            ]);
            $this->recordActivity($request->user(), 'RUANGAN DITAMBAH', "Ruangan {$room->code} ditambahkan.");
            return $room;
        });

        return response()->json(['message' => 'Ruangan berhasil disimpan.', 'room' => $this->roomPayload($room)], 201);
    }

    /** Update a room. */
    public function updateRoom(Request $request, int $roomId)
    {
        $this->ensureAdmin($request);
        $room = Room::findOrFail($roomId);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room->id)->whereNull('deleted_at')],
            'nama' => ['required', 'string', 'max:150'],
            'gedung' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:65535'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['string', 'max:80'],
        ]);

        $room = DB::transaction(function () use ($roomId, $data, $request) {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);
            $room->update([
                'code' => trim($data['kode']),
                'name' => trim($data['nama']),
                'building' => $data['gedung'] ?? null,
                'capacity' => $data['kapasitas'],
                'facilities' => $data['fasilitas'] ?? [],
            ]);
            $this->recordActivity($request->user(), 'RUANGAN DIUBAH', "Data ruangan {$room->code} diperbarui.");
            return $room;
        });

        return response()->json(['message' => 'Ruangan berhasil diperbarui.', 'room' => $this->roomPayload($room)]);
    }

    /** Soft-delete a room while preserving historical booking references. */
    public function destroyRoom(Request $request, int $roomId)
    {
        $this->ensureAdmin($request);
        DB::transaction(function () use ($roomId, $request) {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);
            $hasActiveBooking = Booking::where('room_id', $room->id)
                ->whereIn('status', ['MENUNGGU_DOSEN', 'MENUNGGU_ADMIN', 'DISETUJUI'])->exists();
            $hasPendingReschedule = \App\Models\RescheduleRequest::where('new_room_id', $room->id)
                ->where('status', 'pending')->exists();

            if ($hasActiveBooking || $hasPendingReschedule) {
                throw ValidationException::withMessages(['ruangan' => ['Ruangan masih digunakan oleh pengajuan aktif, perubahan jadwal, atau peminjaman yang disetujui.']]);
            }

            $room->delete();
            $this->recordActivity($request->user(), 'RUANGAN DIHAPUS', "Ruangan {$room->code} dinonaktifkan.");
        });

        return response()->json(['message' => 'Ruangan berhasil dihapus.']);
    }

    /** Create a course. */
    public function storeCourse(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')],
            'nama' => ['required', 'string', 'max:180'],
            'dosen' => ['nullable', 'string', 'max:150'],
            'semester' => ['nullable', 'string', 'max:30'],
        ]);

        $course = DB::transaction(function () use ($data, $request) {
            $course = Course::create([
                'code' => trim($data['kode']),
                'name' => trim($data['nama']),
                'lecturer_name' => $data['dosen'] ?? null,
                'semester' => $data['semester'] ?? null,
            ]);
            $this->recordActivity($request->user(), 'MATA KULIAH DITAMBAH', "Mata kuliah {$course->code} ditambahkan.");
            return $course;
        });

        return response()->json(['message' => 'Mata kuliah berhasil disimpan.', 'course' => $this->coursePayload($course)], 201);
    }

    /** Update a course. */
    public function updateCourse(Request $request, int $courseId)
    {
        $this->ensureAdmin($request);
        $course = Course::findOrFail($courseId);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course->id)->whereNull('deleted_at')],
            'nama' => ['required', 'string', 'max:180'],
            'dosen' => ['nullable', 'string', 'max:150'],
            'semester' => ['nullable', 'string', 'max:30'],
        ]);
        $course = DB::transaction(function () use ($courseId, $data, $request) {
            $course = Course::query()->lockForUpdate()->findOrFail($courseId);
            $course->update([
                'code' => trim($data['kode']),
                'name' => trim($data['nama']),
                'lecturer_name' => $data['dosen'] ?? null,
                'semester' => $data['semester'] ?? null,
            ]);
            $this->recordActivity($request->user(), 'MATA KULIAH DIUBAH', "Data mata kuliah {$course->code} diperbarui.");
            return $course;
        });

        return response()->json(['message' => 'Mata kuliah berhasil diperbarui.', 'course' => $this->coursePayload($course)]);
    }

    /** Soft-delete a course while keeping booking history intact. */
    public function destroyCourse(Request $request, int $courseId)
    {
        $this->ensureAdmin($request);
        DB::transaction(function () use ($courseId, $request) {
            $course = Course::query()->lockForUpdate()->findOrFail($courseId);
            if (Booking::where('course_id', $course->id)->whereIn('status', ['MENUNGGU_DOSEN', 'MENUNGGU_ADMIN', 'DISETUJUI'])->exists()) {
                throw ValidationException::withMessages(['mata_kuliah' => ['Mata kuliah masih digunakan oleh pengajuan aktif atau peminjaman yang disetujui.']]);
            }
            $course->delete();
            $this->recordActivity($request->user(), 'MATA KULIAH DIHAPUS', "Mata kuliah {$course->code} dinonaktifkan.");
        });

        return response()->json(['message' => 'Mata kuliah berhasil dihapus.']);
    }

    /** Create a user account for the admin. */
    public function storeUser(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['komti', 'dosen', 'admin'])],
            'student_number' => ['required_if:role,komti', 'nullable', 'string', 'max:50', 'unique:users,student_number'],
            'employee_number' => ['nullable', 'string', 'max:50', 'unique:users,employee_number'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'course_ids' => ['nullable', 'array'],
            'course_ids.*' => ['integer', 'distinct', 'exists:courses,id,deleted_at,NULL'],
        ]);

        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => $data['role'],
                'student_number' => $data['role'] === 'komti' ? trim($data['student_number']) : null,
                'employee_number' => $data['role'] === 'dosen' && !empty($data['employee_number']) ? trim($data['employee_number']) : null,
                'is_active' => true,
            ]);
            if ($user->role === 'dosen') {
                $this->syncLecturerCourses($user, $data['course_ids'] ?? []);
            }
            $this->recordActivity($request->user(), 'PENGGUNA DITAMBAH', "Akun {$user->email} ditambahkan dengan peran {$user->role}.");
            return $user;
        });

        return response()->json([
            'message' => 'Pengguna berhasil disimpan.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->email,
                'role' => $user->role,
                'student_number' => $user->student_number,
                'employee_number' => $user->employee_number,
            ],
        ], 201);
    }

    /** Update a user account. */
    public function updateUser(Request $request, int $userId)
    {
        $this->ensureAdmin($request);
        $target = User::findOrFail($userId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'role' => ['required', Rule::in(['komti', 'dosen', 'admin'])],
            'student_number' => ['required_if:role,komti', 'nullable', 'string', 'max:50', Rule::unique('users', 'student_number')->ignore($target->id)],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'employee_number')->ignore($target->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
            'course_ids' => ['nullable', 'array'],
            'course_ids.*' => ['integer', 'distinct', 'exists:courses,id,deleted_at,NULL'],
        ]);
        if ($target->id === $request->user()->id && ($data['role'] !== 'admin' || ($data['is_active'] ?? true) === false)) {
            throw ValidationException::withMessages(['user' => ['Akun admin yang sedang digunakan tidak dapat dinonaktifkan atau diubah perannya sendiri.']]);
        }
        $target = DB::transaction(function () use ($userId, $data, $request) {
            $target = User::query()->lockForUpdate()->findOrFail($userId);
            $target->update([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'role' => $data['role'],
                'student_number' => $data['role'] === 'komti' ? trim($data['student_number']) : null,
                'employee_number' => $data['role'] === 'dosen' && !empty($data['employee_number']) ? trim($data['employee_number']) : null,
                'is_active' => $data['is_active'] ?? $target->is_active,
            ]);
            if (!empty($data['password'])) {
                // User::password uses Laravel's hashed cast.
                $target->password = $data['password'];
                $target->save();
            }
            if ($target->role === 'dosen' && $target->is_active) {
                $this->syncLecturerCourses($target, $data['course_ids'] ?? []);
            } else {
                Course::where('lecturer_id', $target->id)->update(['lecturer_id' => null, 'lecturer_name' => null]);
            }
            $this->recordActivity($request->user(), 'PENGGUNA DIUBAH', "Data akun {$target->email} diperbarui.");
            return $target;
        });

        return response()->json([
            'message' => 'Pengguna berhasil diperbarui.',
            'user' => [
                'id' => $target->id,
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'student_number' => $target->student_number,
                'employee_number' => $target->employee_number,
            ],
        ]);
    }

    /** Deactivate a user instead of physically deleting referenced history. */
    public function destroyUser(Request $request, int $userId)
    {
        $this->ensureAdmin($request);
        $target = User::findOrFail($userId);
        if ($target->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => ['Akun yang sedang digunakan tidak dapat dinonaktifkan.']]);
        }
        if (in_array($target->email, ['komti@kampus.ac.id', 'dosen@kampus.ac.id', 'admin@kampus.ac.id'], true)) {
            throw ValidationException::withMessages(['user' => ['Akun demo bawaan tidak dapat dihapus.']]);
        }
        DB::transaction(function () use ($target, $request) {
            $target->update(['is_active' => false]);
            Course::where('lecturer_id', $target->id)->update(['lecturer_id' => null, 'lecturer_name' => null]);
            $this->recordActivity($request->user(), 'PENGGUNA DINONAKTIFKAN', "Akun {$target->email} dinonaktifkan.");
        });

        return response()->json(['message' => 'Pengguna berhasil dinonaktifkan.']);
    }

    /** Store a booking. Owner is always taken from the authenticated session. */
    public function storeBooking(Request $request)
    {
        if ($request->user()->role === 'admin') {
            abort(403, 'Admin tidak dapat mengajukan peminjaman.');
        }

        $data = $request->validate([
            'room_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'booking_type' => ['required', Rule::in(['once', 'weekly'])],
            'booking_date' => ['nullable', 'date_format:Y-m-d', 'required_if:booking_type,once'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'participant_count' => ['required', 'integer', 'min:1', 'max:65535'],
            'purpose' => ['required', 'string', 'max:255'],
        ]);

        $booking = DB::transaction(function () use ($data, $request) {
            $actor = $request->user();
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);
            $course = Course::query()->lockForUpdate()->findOrFail($data['course_id']);

            $assignedLecturer = $course->lecturer_id
                ? User::where('id', $course->lecturer_id)->where('role', 'dosen')->where('is_active', true)->first()
                : null;
            if (!$assignedLecturer) {
                throw ValidationException::withMessages(['course_id' => ['Mata kuliah belum memiliki dosen pengampu aktif. Hubungi admin.']]);
            }

            if ($actor->role === 'dosen' && (int) $course->lecturer_id !== (int) $actor->id) {
                abort(403, 'Dosen hanya dapat mengajukan jadwal untuk mata kuliah yang diampunya.');
            }
            if ($actor->role === 'komti') {
                $activePeriod = AcademicPeriod::where('is_active', true)->first();
                $isAssignedToKomti = $activePeriod && ClassCourse::where('academic_period_id', $activePeriod->id)
                    ->where('komti_id', $actor->id)
                    ->where('course_id', $course->id)
                    ->exists();
                if (!$isAssignedToKomti) {
                    abort(403, 'Mata kuliah ini tidak terdaftar untuk Komti pada periode akademik aktif.');
                }
            }
            if ($room->status !== 'active') {
                throw ValidationException::withMessages(['room_id' => ['Ruangan sedang tidak aktif.']]);
            }
            if ($data['participant_count'] > $room->capacity) {
                throw ValidationException::withMessages(['participant_count' => ['Jumlah peserta melebihi kapasitas ruangan.']]);
            }

            $status = $request->user()->role === 'dosen' ? 'MENUNGGU_ADMIN' : 'MENUNGGU_DOSEN';
            $booking = Booking::create([
                'booking_code' => 'CLS-'.now()->format('YmdHis').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                'user_id' => $request->user()->id,
                'room_id' => $room->id,
                'course_id' => $course->id,
                'purpose' => trim($data['purpose']),
                'booking_type' => $data['booking_type'],
                'booking_date' => $data['booking_type'] === 'once' ? $data['booking_date'] : null,
                'day_of_week' => $data['day_of_week'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'participant_count' => $data['participant_count'],
                'status' => $status,
            ]);
            $this->recordActivity($request->user(), 'PENGAJUAN', "{$request->user()->name} mengajukan {$booking->booking_code}.");
            $this->notifyApproverForBooking($booking, $course, $status);
            return $booking;
        });

        return response()->json(['message' => 'Pengajuan berhasil dikirim.', 'booking_id' => $booking->id, 'kode_booking' => $booking->booking_code], 201);
    }

    /** Approve, reject, or cancel a booking through an authorized workflow transition. */
    public function decideBooking(Request $request, int $bookingId)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'cancel'])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $actor = $request->user();

        $booking = DB::transaction(function () use ($bookingId, $data, $actor) {
            $booking = Booking::with(['course', 'rescheduleRequests'])->lockForUpdate()->findOrFail($bookingId);
            $action = $data['action'];
            $pendingReschedule = $booking->rescheduleRequests->where('status', 'pending')->sortByDesc('id')->first();

            if ($action === 'cancel') {
                if ($booking->user_id !== $actor->id || !in_array($booking->status, ['MENUNGGU_DOSEN', 'MENUNGGU_ADMIN'], true)) {
                    abort(403, 'Pengajuan ini tidak dapat dibatalkan oleh akun kamu.');
                }
                if ($pendingReschedule) {
                    $pendingReschedule->update(['status' => 'cancelled']);
                    $booking->status = 'DISETUJUI';
                    $description = "Permohonan perubahan jadwal {$booking->booking_code} dibatalkan; jadwal sebelumnya tetap berlaku.";
                } else {
                    $booking->status = 'DIBATALKAN';
                    $description = "{$booking->booking_code} dibatalkan.";
                }
                $booking->save();
                $this->recordActivity($actor, 'BATAL', $description);
                $this->notifyUser($booking->user_id, 'Pengajuan Dibatalkan', $description);
                return $booking;
            }

            if ($action === 'reject' && trim((string) ($data['reason'] ?? '')) === '') {
                throw ValidationException::withMessages(['reason' => ['Alasan penolakan wajib diisi.']]);
            }

            $isLecturerStage = $actor->role === 'dosen' && $booking->status === 'MENUNGGU_DOSEN';
            $isAdminStage = $actor->role === 'admin' && $booking->status === 'MENUNGGU_ADMIN';
            if (!$isLecturerStage && !$isAdminStage) {
                abort(403, 'Kamu tidak memiliki hak untuk memproses tahap pengajuan ini.');
            }

            if ($isLecturerStage) {
                $course = $booking->course;
                $isAssignedLecturer = $course
                    && (int) $course->lecturer_id === (int) $actor->id
                    && $actor->role === 'dosen'
                    && $actor->is_active;
                if (!$isAssignedLecturer) {
                    abort(403, 'Dosen hanya dapat memverifikasi pengajuan untuk mata kuliah yang ditugaskan kepadanya.');
                }
            }

            $decision = $action === 'approve' ? 'approved' : 'rejected';
            Approval::create([
                'booking_id' => $booking->id,
                'approver_id' => $actor->id,
                'decision' => $decision,
                'remarks' => $data['reason'] ?? null,
                'decided_at' => now(),
            ]);

            if ($action === 'reject') {
                if ($pendingReschedule) {
                    $pendingReschedule->update([
                        'status' => 'rejected',
                        'reviewed_by' => $actor->id,
                        'reviewed_at' => now(),
                    ]);
                    // Rejection of a schedule-change request does not reject the original booking.
                    $booking->status = 'DISETUJUI';
                    $description = "Permohonan perubahan jadwal {$booking->booking_code} ditolak.";
                } else {
                    $booking->status = $isLecturerStage ? 'DITOLAK_DOSEN' : 'DITOLAK_ADMIN';
                    $booking->rejection_reason = trim((string) $data['reason']);
                    $description = "{$booking->booking_code} ditolak: {$booking->rejection_reason}";
                }
                $booking->save();
                $this->recordActivity($actor, 'DITOLAK', $description);
                $this->notifyUser($booking->user_id, 'Pengajuan Ditolak', $description);
                if ($pendingReschedule && (int) $pendingReschedule->requested_by !== (int) $booking->user_id) {
                    $this->notifyUser($pendingReschedule->requested_by, 'Perubahan Jadwal Ditolak', $description);
                }
                return $booking;
            }

            if ($isLecturerStage) {
                $booking->status = 'MENUNGGU_ADMIN';
                $booking->save();
                $this->recordActivity($actor, 'VERIFIKASI', "Dosen menyetujui {$booking->booking_code}; menunggu admin.");
                $this->notifyRole('admin', 'Menunggu Persetujuan Admin', "{$booking->booking_code} telah diverifikasi dosen.");
                return $booking;
            }

            // Final admin approval: apply a pending schedule change only after validation.
            if ($pendingReschedule) {
                $booking->room_id = $pendingReschedule->new_room_id ?: $booking->room_id;
                $booking->booking_date = $pendingReschedule->new_date;
                $booking->day_of_week = $pendingReschedule->new_day_of_week
                    ?: ($pendingReschedule->new_date ? (int) date('N', strtotime($pendingReschedule->new_date->format('Y-m-d'))) : $booking->day_of_week);
                $booking->booking_type = $pendingReschedule->new_date ? 'once' : 'weekly';
                $booking->start_time = $pendingReschedule->new_start_time;
                $booking->end_time = $pendingReschedule->new_end_time;
            }

            $targetRoom = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            if ($targetRoom->status !== 'active') {
                throw ValidationException::withMessages(['room_id' => ['Ruangan sudah tidak aktif.']]);
            }
            if ($booking->participant_count > $targetRoom->capacity) {
                throw ValidationException::withMessages(['participant_count' => ['Jumlah peserta melebihi kapasitas ruangan.']]);
            }
            if ($this->hasScheduleConflict($booking, $targetRoom->id)) {
                throw ValidationException::withMessages(['schedule' => ['Ruangan sudah digunakan pada rentang waktu tersebut.']]);
            }

            $booking->status = 'DISETUJUI';
            $booking->rejection_reason = null;
            $booking->save();
            if ($pendingReschedule) {
                $pendingReschedule->update([
                    'status' => 'approved',
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                ]);
            }
            $this->recordActivity($actor, 'DISETUJUI', "Admin menyetujui {$booking->booking_code}.");
            $this->notifyUser($booking->user_id, 'Peminjaman Disetujui', "{$booking->booking_code} telah disetujui admin.");
            if ($pendingReschedule && (int) $pendingReschedule->requested_by !== (int) $booking->user_id) {
                $this->notifyUser($pendingReschedule->requested_by, 'Perubahan Jadwal Disetujui', "Perubahan jadwal {$booking->booking_code} telah disetujui admin.");
            }
            return $booking;
        });

        return response()->json(['message' => 'Status pengajuan berhasil diperbarui.', 'status' => $booking->status]);
    }

    /** Submit a one-time or recurring weekly schedule change for an approved booking. */
    public function requestReschedule(Request $request, int $bookingId)
    {
        $scope = $request->input('change_scope', 'single');
        $data = $request->validate([
            'change_scope' => ['required', Rule::in(['single', 'weekly'])],
            'new_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'new_date' => [$scope === 'single' ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'new_day_of_week' => [$scope === 'weekly' ? 'required' : 'nullable', 'integer', 'between:1,7'],
            'new_start_time' => ['required', 'date_format:H:i'],
            'new_end_time' => ['required', 'date_format:H:i', 'after:new_start_time'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $actor = $request->user();

        $booking = DB::transaction(function () use ($bookingId, $data, $actor) {
            $booking = Booking::with('course')->lockForUpdate()->findOrFail($bookingId);
            $isAssignedLecturer = $actor->role === 'dosen'
                && $booking->course
                && (int) $booking->course->lecturer_id === (int) $actor->id;
            $activePeriod = $actor->role === 'komti'
                ? AcademicPeriod::where('is_active', true)->first()
                : null;
            // Komti can change only a course assigned to their account in the active period.
            $isClassRepresentative = $actor->role === 'komti'
                && (int) $booking->user_id === (int) $actor->id
                && $booking->course
                && $activePeriod
                && ClassCourse::where('academic_period_id', $activePeriod->id)
                    ->where('komti_id', $actor->id)
                    ->where('course_id', $booking->course->id)
                    ->exists();
            if ((!$isClassRepresentative && !$isAssignedLecturer) || $booking->status !== 'DISETUJUI') {
                abort(403, 'Komti hanya dapat mengubah jadwal mata kuliah yang ditugaskan pada periode aktif, sedangkan dosen hanya dapat mengubah jadwal mata kuliah yang diampunya.');
            }
            if ($data['change_scope'] === 'weekly' && $booking->booking_type !== 'weekly') {
                throw ValidationException::withMessages(['change_scope' => ['Perubahan mingguan hanya tersedia untuk jadwal rutin.']]);
            }
            if ($booking->rescheduleRequests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['reschedule' => ['Masih ada permohonan perubahan jadwal yang menunggu proses.']]);
            }
            $newRoom = Room::query()->lockForUpdate()->findOrFail($data['new_room_id']);
            if ($newRoom->status !== 'active') {
                throw ValidationException::withMessages(['new_room_id' => ['Ruangan tujuan sedang tidak aktif.']]);
            }
            if ($booking->participant_count > $newRoom->capacity) {
                throw ValidationException::withMessages(['participant_count' => ['Jumlah peserta melebihi kapasitas ruangan baru.']]);
            }

            $newDate = $data['change_scope'] === 'single' ? $data['new_date'] : null;
            $newDay = $data['change_scope'] === 'weekly'
                ? (int) $data['new_day_of_week']
                : (int) date('N', strtotime($newDate));
            $booking->rescheduleRequests()->create([
                'requested_by' => $actor->id,
                'new_room_id' => $newRoom->id,
                'new_date' => $newDate,
                'new_day_of_week' => $newDay,
                'new_start_time' => $data['new_start_time'],
                'new_end_time' => $data['new_end_time'],
                'reason' => $data['reason'],
                'status' => 'pending',
            ]);
            $booking->status = $actor->role === 'dosen' ? 'MENUNGGU_ADMIN' : 'MENUNGGU_DOSEN';
            $booking->save();
            $scopeLabel = $data['change_scope'] === 'weekly' ? 'jadwal rutin mingguan' : 'pertemuan pada tanggal tertentu';
            $this->recordActivity($actor, 'PERUBAHAN JADWAL', "{$booking->booking_code} mengajukan perubahan {$scopeLabel}.");
            $this->notifyApproverForBooking($booking, $booking->course, $booking->status);
            return $booking;
        });

        return response()->json(['message' => 'Permohonan perubahan jadwal berhasil dikirim.', 'booking_id' => $booking->id], 201);
    }

    /** Mark all notifications belonging to the current user as read. */
    public function markNotificationsRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Hanya admin yang dapat mengelola data ini.');
    }

    private function roomPayload(Room $room): array
    {
        return [
            'id' => $room->id,
            'kode' => $room->code,
            'nama' => $room->name,
            'gedung' => $room->building,
            'kapasitas' => $room->capacity,
            'fasilitas' => $room->facilities ?? [],
        ];
    }

    private function coursePayload(Course $course): array
    {
        return [
            'id' => $course->id,
            'kode' => $course->code,
            'nama' => $course->name,
            'dosen' => $course->lecturer?->name ?: $course->lecturer_name,
            'dosen_id' => $course->lecturer_id,
            'semester' => $course->semester,
            'jadwal' => '',
        ];
    }


    /** Assign a lecturer to their selected courses without silently taking another lecturer's class. */
    private function syncLecturerCourses(User $lecturer, array $courseIds): void
    {
        $courseIds = collect($courseIds)->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($courseIds) {
            $conflicts = Course::whereIn('id', $courseIds)
                ->whereNotNull('lecturer_id')
                ->where('lecturer_id', '<>', $lecturer->id)
                ->pluck('code');
            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'course_ids' => ['Mata kuliah berikut sudah ditugaskan kepada dosen lain: '.$conflicts->implode(', ').'.'],
                ]);
            }
        }

        $detachQuery = Course::where('lecturer_id', $lecturer->id);
        if ($courseIds) {
            $detachQuery->whereNotIn('id', $courseIds);
        }
        $detachQuery->update(['lecturer_id' => null, 'lecturer_name' => null]);

        if ($courseIds) {
            Course::whereIn('id', $courseIds)->update([
                'lecturer_id' => $lecturer->id,
                'lecturer_name' => $lecturer->name,
            ]);
        }
    }

    private function recordActivity(User $user, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
            'created_at' => now(),
        ]);
    }

    private function notifyUser(?int $userId, string $title, string $message): void
    {
        if (!$userId) {
            return;
        }
        Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    private function notifyRole(string $role, string $title, string $message): void
    {
        User::where('role', $role)->where('is_active', true)->get()->each(function (User $user) use ($title, $message) {
            $this->notifyUser($user->id, $title, $message);
        });
    }

    private function notifyApproverForBooking(Booking $booking, ?Course $course, string $status): void
    {
        if ($status === 'MENUNGGU_ADMIN') {
            $this->notifyRole('admin', 'Pengajuan Baru', "{$booking->booking_code} menunggu persetujuan admin.");
            return;
        }

        if (!$course?->lecturer_id) {
            return;
        }

        User::where('id', $course->lecturer_id)
            ->where('role', 'dosen')
            ->where('is_active', true)
            ->get()
            ->each(fn (User $lecturer) => $this->notifyUser($lecturer->id, 'Pengajuan Baru', "{$booking->booking_code} menunggu verifikasi dosen."));
    }

    private function hasScheduleConflict(Booking $booking, int $roomId): bool
    {
        $requestedDate = $booking->booking_date?->format('Y-m-d');
        $requestedDay = $requestedDate
            ? (int) date('N', strtotime($requestedDate))
            : (int) $booking->day_of_week;

        return Booking::where('room_id', $roomId)
            ->where('status', 'DISETUJUI')
            ->where('id', '<>', $booking->id)
            ->lockForUpdate()
            ->get()
            ->contains(function (Booking $other) use ($requestedDate, $requestedDay, $booking) {
                $otherDate = $other->booking_date?->format('Y-m-d');
                $sameOccurrence = $requestedDate
                    ? ($otherDate ? $otherDate === $requestedDate : (int) $other->day_of_week === $requestedDay)
                    : ($otherDate ? (int) date('N', strtotime($otherDate)) === $requestedDay : (int) $other->day_of_week === $requestedDay);

                return $sameOccurrence
                    && (string) $other->start_time < (string) $booking->end_time
                    && (string) $other->end_time > (string) $booking->start_time;
            });
    }

    private function dayNumber(?string $day): ?int
    {
        $days = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 7];
        foreach ($days as $name => $number) {
            if ($day && str_contains($day, $name)) {
                return $number;
            }
        }
        return null;
    }

    private function dayName(?int $day): ?string
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][$day ?? 0] ?? null;
    }
}
