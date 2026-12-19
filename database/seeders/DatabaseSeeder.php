<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\ClassCourse;
use App\Models\Course;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Creates a consistent, repeatable sample dataset for CLASS development.
 *
 * The names, identifiers, emails, and curriculum entries in this seeder are
 * examples. Replace them with the officially approved Informatics data before
 * using the application in production.
 */
class DatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Class@2026';

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedRoles();

            $admin = $this->seedAdmin();
            $komtiUsers = $this->seedKomtiUsers();
            $lecturerUsers = $this->seedLecturers();
            $this->retireLegacyDemoAccounts();

            $this->seedRooms();
            $courses = $this->seedCourses($lecturerUsers);
            $period = $this->seedActiveAcademicPeriod($admin);
            $this->assignCoursesToKomti($period, $admin, $komtiUsers, $courses);

            $this->command?->info('CLASS sample data berhasil disiapkan: 6 Komti, 10 dosen, 36 mata kuliah, dan 1 periode akademik aktif.');
            $this->command?->table(
                ['Semester', 'Jumlah Mata Kuliah'],
                collect(range(1, 8))->map(fn (int $semester) => [
                    $semester,
                    $courses->where('semester', (string) $semester)->count(),
                ])->all()
            );
        });
    }

    private function seedRoles(): void
    {
        $roles = [
            ['code' => 'komti', 'name' => 'Mahasiswa / Komti', 'description' => 'Perwakilan kelas yang mengajukan peminjaman ruangan.'],
            ['code' => 'dosen', 'name' => 'Dosen Pengampu', 'description' => 'Dosen yang bertanggung jawab atas mata kuliah.'],
            ['code' => 'admin', 'name' => 'Admin Ruangan', 'description' => 'Pengelola data akademik, ruangan, dan persetujuan.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['code' => $role['code']], [
                'name' => $role['name'],
                'description' => $role['description'],
            ]);
        }
    }

    private function seedAdmin(): User
    {
        return User::updateOrCreate(
            ['email' => 'admin@kampus.ac.id'],
            [
                'name' => 'Admin CLASS',
                'password' => self::DEMO_PASSWORD,
                'role' => 'admin',
                'student_number' => null,
                'employee_number' => null,
                'is_active' => true,
            ]
        );
    }

    /** @return array<string, User> */
    private function seedKomtiUsers(): array
    {
        $groups = [
            ['year' => 2025, 'class' => 'A', 'npm' => 'G1A025001'],
            ['year' => 2025, 'class' => 'B', 'npm' => 'G1A025002'],
            ['year' => 2024, 'class' => 'A', 'npm' => 'G1A024001'],
            ['year' => 2024, 'class' => 'B', 'npm' => 'G1A024002'],
            ['year' => 2023, 'class' => 'A', 'npm' => 'G1A023001'],
            ['year' => 2023, 'class' => 'B', 'npm' => 'G1A023002'],
        ];

        $users = [];
        foreach ($groups as $group) {
            $key = $group['year'].$group['class'];
            $email = 'komti.'.strtolower((string) $group['year'].$group['class']).'@class.test';

            $users[$key] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => 'Komti Informatika '.$group['year'].' Kelas '.$group['class'],
                    'password' => self::DEMO_PASSWORD,
                    'role' => 'komti',
                    'student_number' => $group['npm'],
                    'employee_number' => null,
                    'is_active' => true,
                ]
            );
        }

        return $users;
    }

    /** @return array<int, User> */
    private function seedLecturers(): array
    {
        $lecturers = [
            ['name' => 'Dr. Andi Saputra, M.Kom.', 'email' => 'dosen01@class.test', 'number' => 'D-001'],
            ['name' => 'Rina Kartika, M.Kom.', 'email' => 'dosen02@class.test', 'number' => 'D-002'],
            ['name' => 'Budi Santoso, M.Kom.', 'email' => 'dosen03@class.test', 'number' => 'D-003'],
            ['name' => 'Citra Ananda, M.Kom.', 'email' => 'dosen04@class.test', 'number' => 'D-004'],
            ['name' => 'Dedi Pratama, M.T.', 'email' => 'dosen05@class.test', 'number' => 'D-005'],
            ['name' => 'Eka Putri, M.Kom.', 'email' => 'dosen06@class.test', 'number' => 'D-006'],
            ['name' => 'Fajar Nugroho, M.Kom.', 'email' => 'dosen07@class.test', 'number' => 'D-007'],
            ['name' => 'Gina Maharani, M.T.', 'email' => 'dosen08@class.test', 'number' => 'D-008'],
            ['name' => 'Hendra Wijaya, M.Kom.', 'email' => 'dosen09@class.test', 'number' => 'D-009'],
            ['name' => 'Intan Permata, M.Kom.', 'email' => 'dosen10@class.test', 'number' => 'D-010'],
        ];

        $users = [];
        foreach ($lecturers as $lecturer) {
            $users[] = User::updateOrCreate(
                ['email' => $lecturer['email']],
                [
                    'name' => $lecturer['name'],
                    'password' => self::DEMO_PASSWORD,
                    'role' => 'dosen',
                    'student_number' => null,
                    'employee_number' => $lecturer['number'],
                    'is_active' => true,
                ]
            );
        }

        return $users;
    }

    /** Disable only the three demo accounts from the original starter seeder. */
    private function retireLegacyDemoAccounts(): void
    {
        $legacyKomti = User::where('email', 'komti@kampus.ac.id')->first();
        if ($legacyKomti) {
            ClassCourse::where('komti_id', $legacyKomti->id)->delete();
            $legacyKomti->update(['is_active' => false]);
        }

        $legacyLecturer = User::where('email', 'dosen@kampus.ac.id')->first();
        if ($legacyLecturer) {
            Course::where('lecturer_id', $legacyLecturer->id)
                ->update(['lecturer_id' => null, 'lecturer_name' => null]);
            $legacyLecturer->update(['is_active' => false]);
        }
    }

    private function seedRooms(): void
    {
        $rooms = [
            ['code' => 'R.301', 'name' => 'Ruang Kelas 301', 'building' => 'Gedung A', 'capacity' => 40, 'facilities' => ['Proyektor', 'AC', 'Whiteboard'], 'description' => 'Ruang kelas reguler untuk kegiatan perkuliahan.'],
            ['code' => 'R.302', 'name' => 'Ruang Kelas 302', 'building' => 'Gedung A', 'capacity' => 30, 'facilities' => ['Proyektor', 'AC', 'Whiteboard'], 'description' => 'Ruang kelas reguler berkapasitas sedang.'],
            ['code' => 'LAB-1', 'name' => 'Lab Pemrograman 1', 'building' => 'Gedung B', 'capacity' => 35, 'facilities' => ['PC', 'Proyektor', 'AC'], 'description' => 'Laboratorium untuk praktikum pemrograman.'],
            ['code' => 'AUD-1', 'name' => 'Auditorium Mini', 'building' => 'Gedung C', 'capacity' => 100, 'facilities' => ['Proyektor', 'AC', 'Sound System'], 'description' => 'Ruang pertemuan dan kegiatan akademik skala besar.'],
            ['code' => 'R.204', 'name' => 'Ruang Diskusi 204', 'building' => 'Gedung A', 'capacity' => 20, 'facilities' => ['AC', 'Whiteboard'], 'description' => 'Ruang diskusi dan kegiatan kelompok.'],
        ];

        foreach ($rooms as $roomData) {
            $room = Room::withTrashed()->firstOrNew(['code' => $roomData['code']]);
            $room->fill($roomData);
            $room->status = 'active';
            if ($room->trashed()) {
                $room->restore();
            }
            $room->save();
        }
    }

    /** @param array<int, User> $lecturerUsers */
    private function seedCourses(array $lecturerUsers)
    {
        $courseRows = [
            // Semester 1 (5 mata kuliah)
            ['IF101', 'Pengantar Informatika', 1, 2],
            ['IF102', 'Algoritma dan Pemrograman', 1, 4],
            ['IF103', 'Matematika Diskrit', 1, 3],
            ['IF104', 'Kalkulus I', 1, 3],
            ['IF105', 'Bahasa Inggris Teknik', 1, 2],
            // Semester 2 (4 mata kuliah)
            ['IF201', 'Struktur Data', 2, 4],
            ['IF202', 'Pemrograman Berorientasi Objek', 2, 3],
            ['IF203', 'Aljabar Linear', 2, 3],
            ['IF204', 'Sistem Digital dan Organisasi Komputer', 2, 3],
            // Semester 3 (5 mata kuliah)
            ['IF301', 'Pemrograman Berbasis Kerangka Kerja', 3, 3],
            ['IF302', 'Basis Data Lanjut', 3, 3],
            ['IF303', 'Jaringan Komputer', 3, 3],
            ['IF304', 'Sistem Operasi', 3, 3],
            ['IF305', 'Statistika dan Probabilitas', 3, 3],
            // Semester 4 (4 mata kuliah)
            ['IF401', 'Rekayasa Perangkat Lunak', 4, 3],
            ['IF402', 'Analisis dan Perancangan Sistem', 4, 3],
            ['IF403', 'Interaksi Manusia dan Komputer', 4, 3],
            ['IF404', 'Pemrograman Web', 4, 3],
            // Semester 5 (5 mata kuliah)
            ['IF501', 'Kecerdasan Buatan', 5, 3],
            ['IF502', 'Pembelajaran Mesin', 5, 3],
            ['IF503', 'Pengolahan Citra Digital', 5, 3],
            ['IF504', 'Data Mining', 5, 3],
            ['IF505', 'Keamanan Informasi', 5, 3],
            // Semester 6 (4 mata kuliah)
            ['IF601', 'Deep Learning', 6, 3],
            ['IF602', 'Cloud Computing', 6, 3],
            ['IF603', 'Pemrograman Aplikasi Bergerak', 6, 3],
            ['IF604', 'Manajemen Proyek Teknologi Informasi', 6, 3],
            // Semester 7 (5 mata kuliah)
            ['IF701', 'Computer Vision', 7, 3],
            ['IF702', 'Sistem Terdistribusi', 7, 3],
            ['IF703', 'Big Data Analytics', 7, 3],
            ['IF704', 'Proyek Perangkat Lunak', 7, 4],
            ['IF705', 'Etika Profesi dan Profesionalisme', 7, 2],
            // Semester 8 (4 mata kuliah)
            ['IF801', 'Metodologi Penelitian', 8, 3],
            ['IF802', 'Kerja Praktik', 8, 2],
            ['IF803', 'Skripsi', 8, 6],
            ['IF804', 'Kewirausahaan Digital', 8, 2],
        ];

        $savedCourses = collect();
        foreach ($courseRows as $index => [$code, $name, $semester, $credits]) {
            // 36 courses / 10 lecturers: first six lecturers receive 4 courses,
            // the remaining four lecturers receive 3 courses each.
            $lecturer = $lecturerUsers[$index % count($lecturerUsers)];

            $course = Course::withTrashed()->firstOrNew(['code' => $code]);
            $course->fill([
                'code' => $code,
                'name' => $name,
                'lecturer_id' => $lecturer->id,
                'lecturer_name' => $lecturer->name,
                'semester' => (string) $semester,
                'credits' => $credits,
                'description' => 'Data contoh mata kuliah Program Studi Informatika untuk Semester '.$semester.'. Sesuaikan dengan kurikulum resmi program studi.',
            ]);
            if ($course->trashed()) {
                $course->restore();
            }
            $course->save();
            $savedCourses->push($course->fresh());
        }

        return $savedCourses;
    }

    private function seedActiveAcademicPeriod(User $admin): AcademicPeriod
    {
        AcademicPeriod::query()->update(['is_active' => false]);

        return AcademicPeriod::updateOrCreate(
            ['academic_year' => '2026/2027', 'term' => 'Ganjil'],
            [
                'start_date' => '2026-08-01',
                'end_date' => '2027-01-31',
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );
    }

    /**
     * Current sample mapping in Ganjil 2026/2027:
     * 2025 cohort = semester 3, 2024 cohort = semester 5, 2023 cohort = semester 7.
     * Each A/B class receives the complete course list for its current semester.
     *
     * @param array<string, User> $komtiUsers
     */
    private function assignCoursesToKomti(AcademicPeriod $period, User $admin, array $komtiUsers, $courses): void
    {
        $semesterByCohort = [
            2025 => '3',
            2024 => '5',
            2023 => '7',
        ];

        foreach ($komtiUsers as $key => $komti) {
            $cohortYear = (int) substr($key, 0, 4);
            $semester = $semesterByCohort[$cohortYear];
            $courseIds = $courses
                ->where('semester', $semester)
                ->pluck('id')
                ->all();

            ClassCourse::where('academic_period_id', $period->id)
                ->where('komti_id', $komti->id)
                ->delete();

            foreach ($courseIds as $courseId) {
                ClassCourse::create([
                    'academic_period_id' => $period->id,
                    'komti_id' => $komti->id,
                    'course_id' => $courseId,
                    'assigned_by' => $admin->id,
                ]);
            }
        }
    }
}
