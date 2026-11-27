<?php

namespace App\Services\Planning;

use App\Models\StudyPlan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menyusun rencana belajar otomatis untuk satu minggu.
 *
 * Rancangan algoritma (greedy):
 *  1. Ambil subtugas belum selesai dari tugas aktif, urutkan berdasarkan priority_score (desc)
 *     lalu deadline (asc).
 *  2. Bangun daftar slot kosong minggu tersebut dari study_slots user,
 *     dikurangi jadwal kuliah (class_schedules) dan study_plans yang sudah ada.
 *  3. Untuk setiap subtugas, alokasikan estimated_hours ke slot paling awal yang masih
 *     sebelum deadline tugasnya; pecah menjadi beberapa sesi (maks. 2 jam per sesi).
 *  4. Subtugas yang tidak muat sebelum deadline dikembalikan sebagai peringatan.
 */
class StudyPlanScheduler
{
    public function __construct(
        protected PriorityScoringService $scoring,
    ) {}

    /**
     * @return Collection<int, StudyPlan> sesi yang dibuat
     */
    public function generate(User $user, CarbonInterface $weekStart): Collection
    {
        // TODO: implementasi
        //  - $subtasks = ... (langkah 1)
        //  - $freeSlots = $this->freeSlots($user, $weekStart) (langkah 2)
        //  - alokasikan & simpan StudyPlan baru (langkah 3)
        //  - kumpulkan subtugas yang tidak terjadwal (langkah 4)

        return collect();
    }

    /**
     * Slot kosong dalam seminggu: study_slots − class_schedules − study_plans yang ada.
     *
     * @return Collection<int, array{date: string, start: string, end: string}>
     */
    protected function freeSlots(User $user, CarbonInterface $weekStart): Collection
    {
        // TODO: implementasi
        return collect();
    }
}
