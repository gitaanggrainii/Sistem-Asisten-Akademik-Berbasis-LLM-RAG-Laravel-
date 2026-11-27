<?php

namespace Database\Seeders;

use App\Enums\ChatRole;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\StudyPlanStatus;
use App\Enums\TaskStatus;
use App\Models\Course;
use App\Models\Document;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DeadlineReminderNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data demo untuk akun "gita" + mahasiswa tambahan untuk tabel admin.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $gita = User::where('username', 'gita')->firstOrFail();

        $courses = $this->seedCourses($gita);
        $this->seedStudySlots($gita);
        $documents = $this->seedDocuments($gita, $courses);
        $tasks = $this->seedTasks($gita, $courses, $documents);
        $this->seedStudyPlans($gita, $tasks);
        $this->seedChats($gita, $courses, $documents, $tasks);
        $this->seedNotifications($gita, $tasks);
        $this->seedOtherStudents();
    }

    /** @return array<string, Course> */
    private function seedCourses(User $user): array
    {
        $data = [
            'bd' => [
                'name' => 'Basis Data Lanjut', 'code' => 'IF3101', 'lecturer' => 'Dr. Rina Kusuma, M.T.', 'sks' => 3, 'color' => 'indigo',
                'schedules' => [[1, '08:00', '10:30', 'R. 301']],
            ],
            'web' => [
                'name' => 'Pemrograman Web', 'code' => 'IF3203', 'lecturer' => 'Budi Santoso, M.Kom.', 'sks' => 3, 'color' => 'teal',
                'schedules' => [[3, '13:00', '15:30', 'Lab Komputer 2']],
            ],
            'ai' => [
                'name' => 'Kecerdasan Buatan', 'code' => 'IF3305', 'lecturer' => 'Prof. Ahmad Fauzi, Ph.D.', 'sks' => 3, 'color' => 'rose',
                'schedules' => [[2, '10:00', '11:40', 'R. 204'], [4, '08:00', '08:50', 'R. 204']],
            ],
            'stat' => [
                'name' => 'Statistika & Probabilitas', 'code' => 'MA2104', 'lecturer' => 'Dra. Sri Wahyuni, M.Si.', 'sks' => 2, 'color' => 'amber',
                'schedules' => [[5, '08:00', '09:40', 'R. 105']],
            ],
        ];

        $courses = [];

        foreach ($data as $key => $row) {
            $schedules = $row['schedules'];
            unset($row['schedules']);

            $course = $user->courses()->create($row);

            foreach ($schedules as [$day, $start, $end, $room]) {
                $course->classSchedules()->create([
                    'day' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'room' => $room,
                ]);
            }

            $courses[$key] = $course;
        }

        return $courses;
    }

    private function seedStudySlots(User $user): void
    {
        foreach (range(1, 5) as $day) {
            $user->studySlots()->create(['day' => $day, 'start_time' => '19:00', 'end_time' => '21:00']);
        }
        $user->studySlots()->create(['day' => 6, 'start_time' => '09:00', 'end_time' => '11:00']);
    }

    /**
     * @param  array<string, Course>  $courses
     * @return array<string, Document>
     */
    private function seedDocuments(User $user, array $courses): array
    {
        $rows = [
            'normalisasi' => ['bd', 'Modul 3 — Normalisasi Basis Data', DocumentType::Materi, DocumentStatus::Siap, 42, 2_412_000, 9],
            'routing' => ['web', 'Slide Pertemuan 5 — Routing & Controller Laravel', DocumentType::Materi, DocumentStatus::Siap, 28, 3_870_000, 7],
            'soal_bd' => ['bd', 'Soal Tugas Besar Basis Data', DocumentType::Tugas, DocumentStatus::Siap, 4, 312_000, 6],
            'search' => ['ai', 'Bab 4 — Algoritma Pencarian (Search)', DocumentType::Materi, DocumentStatus::Diproses, null, 5_240_000, 1],
            'soal_ai' => ['ai', 'Soal Tugas 2 — Algoritma A*', DocumentType::Tugas, DocumentStatus::Menunggu, null, 198_000, 0],
            'probabilitas' => ['stat', 'Rangkuman Distribusi Probabilitas', DocumentType::Materi, DocumentStatus::Gagal, null, 8_120_000, 3],
        ];

        $documents = [];

        foreach ($rows as $key => [$course, $title, $type, $status, $pages, $size, $daysAgo]) {
            $documents[$key] = $user->documents()->create([
                'course_id' => $courses[$course]->id,
                'title' => $title,
                'type' => $type,
                'file_path' => 'documents/'.$user->id.'/'.Str::slug($title).'.pdf',
                'original_name' => Str::slug($title).'.pdf',
                'size' => $size,
                'pages' => $pages,
                'status' => $status,
                'error_message' => $status === DocumentStatus::Gagal ? 'Gagal mengekstrak teks: PDF berupa hasil scan tanpa lapisan teks.' : null,
                'processed_at' => $status === DocumentStatus::Siap ? now()->subDays($daysAgo)->addMinutes(3) : null,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
        }

        return $documents;
    }

    /**
     * @param  array<string, Course>  $courses
     * @param  array<string, Document>  $documents
     * @return array<string, Task>
     */
    private function seedTasks(User $user, array $courses, array $documents): array
    {
        $rows = [
            'erd' => [
                'course' => 'bd', 'doc' => 'soal_bd',
                'title' => 'Perancangan ERD & Normalisasi Sistem Perpustakaan',
                'description' => 'Rancang ERD untuk sistem perpustakaan kampus, lalu normalisasikan hingga bentuk 3NF. Sertakan kamus data dan penjelasan setiap langkah normalisasi.',
                'deliverables' => ['Diagram ERD (PDF)', 'Dokumen normalisasi 1NF–3NF', 'Kamus data'],
                'criteria' => ['Kelengkapan entitas & relasi (30%)', 'Ketepatan normalisasi (40%)', 'Kerapian dokumen (30%)'],
                'days' => 2, 'weight' => 25, 'hours' => 8, 'status' => TaskStatus::Dikerjakan,
                'score' => 82.5, 'reason' => 'Deadline tinggal 2 hari dengan bobot nilai 25% dan masih ada 2 subtugas utama. Kerjakan normalisasi malam ini agar ada waktu revisi.',
                'subtasks' => [['Identifikasi entitas & atribut', 1.5, true], ['Gambar ERD di draw.io', 2, true], ['Normalisasi 1NF–3NF', 3, false], ['Susun kamus data', 1.5, false]],
            ],
            'astar' => [
                'course' => 'ai', 'doc' => 'soal_ai',
                'title' => 'Laporan Implementasi Algoritma A*',
                'description' => 'Implementasikan algoritma A* untuk mencari rute terpendek pada peta grid, bandingkan dengan BFS, dan tulis laporan singkat.',
                'deliverables' => ['Kode Python (.ipynb)', 'Laporan maks. 5 halaman'],
                'criteria' => ['Kebenaran implementasi', 'Analisis perbandingan', 'Kualitas laporan'],
                'days' => 1, 'weight' => 15, 'hours' => 4, 'status' => TaskStatus::BelumMulai,
                'score' => 78.0, 'reason' => 'Deadline besok dan belum dimulai. Meski bobotnya 15%, estimasi 4 jam masih bisa diselesaikan jika mulai hari ini.',
                'subtasks' => [['Pelajari heuristik Manhattan', 1, false], ['Implementasi A* dan BFS', 2, false], ['Tulis laporan perbandingan', 1, false]],
            ],
            'crud' => [
                'course' => 'web', 'doc' => null,
                'title' => 'Implementasi CRUD Produk dengan Laravel',
                'description' => 'Buat fitur CRUD produk lengkap dengan validasi, upload gambar, dan paginasi menggunakan Laravel.',
                'deliverables' => ['Repository GitHub', 'Video demo 3 menit'],
                'criteria' => ['Fungsionalitas CRUD', 'Validasi input', 'Struktur kode (MVC)', 'Tampilan'],
                'days' => 5, 'weight' => 20, 'hours' => 10, 'status' => TaskStatus::Dikerjakan,
                'score' => 64.3, 'reason' => 'Bobot 20% dan estimasi kerja cukup besar (10 jam). Deadline masih 5 hari, jadi cicil 2 jam per hari.',
                'subtasks' => [['Migration & model Produk', 1.5, true], ['Controller & validasi', 3, false], ['Tampilan Blade + paginasi', 3, false]],
            ],
            'kuis' => [
                'course' => 'stat', 'doc' => null,
                'title' => 'Latihan Soal Distribusi Normal',
                'description' => 'Kerjakan 20 soal latihan distribusi normal dan uji hipotesis dari buku Walpole Bab 6.',
                'deliverables' => ['Jawaban tulisan tangan (scan PDF)'],
                'criteria' => ['Ketepatan jawaban', 'Langkah pengerjaan'],
                'days' => 9, 'weight' => 10, 'hours' => 3, 'status' => TaskStatus::BelumMulai,
                'score' => 31.2, 'reason' => 'Deadline masih 9 hari dengan bobot kecil (10%). Bisa dikerjakan setelah tugas Basis Data selesai.',
                'subtasks' => [['Soal 1–10', 1.5, false], ['Soal 11–20', 1.5, false]],
            ],
            'resume' => [
                'course' => 'web', 'doc' => null,
                'title' => 'Resume Jurnal Keamanan Aplikasi Web',
                'description' => 'Buat resume 2 halaman dari jurnal tentang OWASP Top 10.',
                'deliverables' => ['Resume PDF 2 halaman'],
                'criteria' => ['Pemahaman isi jurnal', 'Bahasa'],
                'days' => 12, 'weight' => 10, 'hours' => 2, 'status' => TaskStatus::Selesai,
                'score' => null, 'reason' => null,
                'subtasks' => [['Baca jurnal', 1, true], ['Tulis resume', 1, true]],
            ],
            'presentasi' => [
                'course' => 'bd', 'doc' => null,
                'title' => 'Presentasi Tugas Besar Basis Data',
                'description' => 'Presentasikan hasil rancangan basis data dan demo query di depan kelas.',
                'deliverables' => ['Slide presentasi', 'Script query SQL'],
                'criteria' => ['Penguasaan materi', 'Kualitas demo', 'Manajemen waktu'],
                'days' => 20, 'weight' => 30, 'hours' => 6, 'status' => TaskStatus::BelumMulai,
                'score' => null, 'reason' => null,
                'subtasks' => [['Susun slide', 2, false], ['Siapkan query demo', 2.5, false], ['Latihan presentasi', 1.5, false]],
            ],
        ];

        $tasks = [];

        foreach ($rows as $key => $row) {
            $task = $user->tasks()->create([
                'course_id' => $courses[$row['course']]->id,
                'source_document_id' => $row['doc'] ? $documents[$row['doc']]->id : null,
                'title' => $row['title'],
                'description' => $row['description'],
                'deliverables' => $row['deliverables'],
                'criteria' => $row['criteria'],
                'deadline' => now()->addDays($row['days'])->setTime(23, 59),
                'weight' => $row['weight'],
                'estimated_hours' => $row['hours'],
                'status' => $row['status'],
                'priority_score' => $row['score'],
                'priority_reason' => $row['reason'],
                'priority_updated_at' => $row['score'] ? now()->subHours(3) : null,
            ]);

            foreach ($row['subtasks'] as $i => [$title, $hours, $done]) {
                $task->subtasks()->create([
                    'title' => $title,
                    'estimated_hours' => $hours,
                    'is_done' => $done,
                    'sort_order' => $i,
                ]);
            }

            $tasks[$key] = $task->load('subtasks');
        }

        return $tasks;
    }

    /** @param  array<string, Task>  $tasks */
    private function seedStudyPlans(User $user, array $tasks): void
    {
        // Antrean subtugas yang belum selesai, diurutkan sesuai prioritas.
        $queue = collect(['astar', 'erd', 'crud', 'kuis', 'presentasi'])
            ->flatMap(fn ($key) => $tasks[$key]->subtasks->where('is_done', false))
            ->values();

        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $i = 0;

        foreach (range(0, 6) as $offset) {
            $date = $weekStart->copy()->addDays($offset);
            $sessions = $date->isWeekend()
                ? ($date->isSaturday() ? [['09:00', '11:00']] : [])
                : [['19:00', '20:00'], ['20:00', '21:00']];

            foreach ($sessions as [$start, $end]) {
                /** @var Subtask $subtask */
                $subtask = $queue[$i % $queue->count()];
                $i++;

                $status = match (true) {
                    $date->isToday() || $date->isFuture() => StudyPlanStatus::Terjadwal,
                    $i % 4 === 0 => StudyPlanStatus::Terlewat,
                    default => StudyPlanStatus::Selesai,
                };

                $user->studyPlans()->create([
                    'subtask_id' => $subtask->id,
                    'date' => $date->toDateString(),
                    'start_time' => $start,
                    'end_time' => $end,
                    'status' => $status,
                ]);
            }
        }

        // Pastikan "Rencana Hari Ini" di dashboard selalu berisi contoh.
        if (! $user->studyPlans()->whereDate('date', today())->exists()) {
            foreach ([['16:00', '17:00'], ['19:00', '20:30']] as $n => [$start, $end]) {
                $user->studyPlans()->create([
                    'subtask_id' => $queue[$n]->id,
                    'date' => today()->toDateString(),
                    'start_time' => $start,
                    'end_time' => $end,
                    'status' => StudyPlanStatus::Terjadwal,
                ]);
            }
        }
    }

    /**
     * @param  array<string, Course>  $courses
     * @param  array<string, Document>  $documents
     * @param  array<string, Task>  $tasks
     */
    private function seedChats(User $user, array $courses, array $documents, array $tasks): void
    {
        $doc = $documents['normalisasi'];

        $general = $user->chatSessions()->create([
            'course_id' => $courses['bd']->id,
            'title' => 'Perbedaan 2NF dan 3NF',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $this->addMessages($general, now()->subDays(2), [
            [ChatRole::User, 'Apa perbedaan bentuk normal kedua (2NF) dan ketiga (3NF)?', null],
            [ChatRole::Assistant, "Perbedaannya ada pada jenis ketergantungan yang dihilangkan:\n\n• **2NF** menghilangkan *ketergantungan parsial*, yaitu atribut non-kunci yang hanya bergantung pada sebagian dari kunci komposit.\n• **3NF** menghilangkan *ketergantungan transitif*, yaitu atribut non-kunci yang bergantung pada atribut non-kunci lain.\n\nJadi tabel harus sudah memenuhi 2NF sebelum bisa dinyatakan 3NF.", [
                ['document_id' => $doc->id, 'title' => $doc->title, 'page' => 12],
                ['document_id' => $doc->id, 'title' => $doc->title, 'page' => 15],
            ]],
            [ChatRole::User, 'Bisa kasih contoh ketergantungan transitif?', null],
            [ChatRole::Assistant, "Contoh pada tabel Mahasiswa(NIM, Nama, KodeProdi, NamaProdi):\n\nNIM → KodeProdi, dan KodeProdi → NamaProdi. Artinya NamaProdi bergantung secara transitif pada NIM melalui KodeProdi.\n\nSolusinya, pecah menjadi dua tabel: Mahasiswa(NIM, Nama, KodeProdi) dan Prodi(KodeProdi, NamaProdi).", [
                ['document_id' => $doc->id, 'title' => $doc->title, 'page' => 17],
            ]],
        ]);

        $task = $tasks['erd'];
        $soal = $documents['soal_bd'];

        $taskChat = $user->chatSessions()->create([
            'course_id' => $courses['bd']->id,
            'task_id' => $task->id,
            'title' => 'Diskusi: '.$task->title,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $this->addMessages($taskChat, now()->subDay(), [
            [ChatRole::User, 'Entitas apa saja yang wajib ada di ERD perpustakaan ini?', null],
            [ChatRole::Assistant, "Berdasarkan soal, minimal ada 5 entitas: **Anggota**, **Buku**, **Eksemplar**, **Peminjaman**, dan **Petugas**. Soal juga meminta relasi many-to-many antara Buku dan Penulis, jadi tambahkan entitas **Penulis** beserta tabel penghubungnya.", [
                ['document_id' => $soal->id, 'title' => $soal->title, 'page' => 1],
                ['document_id' => $soal->id, 'title' => $soal->title, 'page' => 2],
            ]],
        ]);
    }

    /** @param  list<array{0: ChatRole, 1: string, 2: ?array}>  $messages */
    private function addMessages($session, Carbon $start, array $messages): void
    {
        foreach ($messages as $i => [$role, $content, $sources]) {
            $at = $start->copy()->addMinutes($i * 2);

            $session->messages()->create([
                'role' => $role,
                'content' => $content,
                'sources' => $sources,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /** @param  array<string, Task>  $tasks */
    private function seedNotifications(User $user, array $tasks): void
    {
        $items = [
            [new DeadlineReminderNotification($tasks['astar'], 1), now()->subHours(2), null],
            [new DeadlineReminderNotification($tasks['erd'], 3), now()->subDay(), null],
            [new DeadlineReminderNotification($tasks['crud'], 3), now()->subDays(2), now()->subDays(2)],
        ];

        foreach ($items as [$notification, $at, $readAt]) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => $notification::class,
                'data' => $notification->toArray($user),
                'read_at' => $readAt,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\DocumentProcessedNotification',
            'data' => [
                'title' => 'Dokumen siap digunakan',
                'message' => '"Modul 3 — Normalisasi Basis Data" selesai diproses dan bisa ditanyakan ke Asisten Belajar.',
                'url' => route('mahasiswa.documents.index'),
                'icon' => 'file-text',
            ],
            'read_at' => now()->subDays(9),
            'created_at' => now()->subDays(9),
            'updated_at' => now()->subDays(9),
        ]);
    }

    private function seedOtherStudents(): void
    {
        User::factory()
            ->count(5)
            ->sequence(fn ($sequence) => ['is_active' => $sequence->index !== 3, 'created_at' => now()->subDays(($sequence->index + 1) * 4)])
            ->create()
            ->each(function (User $student) {
                $course = Course::factory()->for($student)->create();

                Document::factory()
                    ->count(fake()->numberBetween(1, 4))
                    ->for($student)
                    ->state(fn () => [
                        'course_id' => $course->id,
                        'status' => fake()->randomElement(DocumentStatus::cases()),
                        'created_at' => now()->subDays(fake()->numberBetween(0, 40)),
                    ])
                    ->create();

                Task::factory()
                    ->count(fake()->numberBetween(1, 5))
                    ->for($student)
                    ->state(fn () => [
                        'course_id' => $course->id,
                        'status' => fake()->randomElement(TaskStatus::cases()),
                    ])
                    ->has(Subtask::factory()->count(2))
                    ->create();
            });
    }
}
