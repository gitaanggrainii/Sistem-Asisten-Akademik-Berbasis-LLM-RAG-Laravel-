<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Pengingat deadline tugas (H-3 / H-1), disimpan di tabel `notifications`.
 * Format `data`: {title, message, url, icon}.
 */
class DeadlineReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Task $task,
        public int $daysBefore,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Deadline H-{$this->daysBefore}: {$this->task->title}",
            'message' => 'Tenggat tugas '.$this->task->deadline->translatedFormat('l, d F Y H.i').'.',
            'url' => route('mahasiswa.tasks.show', $this->task),
            'icon' => 'calendar-clock',
        ];
    }
}
