<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Mahasiswa;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/

Route::view('/', 'landing')->name('landing');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Mahasiswa — prefix nama route: mahasiswa.*
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:mahasiswa'])->name('mahasiswa.')->group(function () {

    // Onboarding (tanpa middleware onboarded)
    Route::controller(Mahasiswa\OnboardingController::class)->prefix('onboarding')->name('onboarding.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/skip', 'skip')->name('skip');
    });

    Route::middleware('onboarded')->group(function () {
        Route::get('/dashboard', Mahasiswa\DashboardController::class)->name('dashboard');

        // Mata kuliah (form tambah/edit berupa modal di halaman index)
        Route::resource('courses', Mahasiswa\CourseController::class)->only(['index', 'store', 'update', 'destroy']);

        // Dokumen
        Route::get('/documents/{document}/download', [Mahasiswa\DocumentController::class, 'download'])->name('documents.download');
        Route::resource('documents', Mahasiswa\DocumentController::class)->only(['index', 'store', 'show', 'destroy']);

        // Asisten belajar (chat RAG)
        Route::controller(Mahasiswa\AssistantController::class)->prefix('assistant')->name('assistant.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/messages', 'sendMessage')->name('messages.store');
            Route::get('/{session}', 'show')->name('show');
        });

        // Tugas
        Route::post('/tasks/extract', [Mahasiswa\TaskController::class, 'extract'])->name('tasks.extract');
        Route::patch('/tasks/{task}/status', [Mahasiswa\TaskController::class, 'updateStatus'])->name('tasks.status');
        Route::resource('tasks', Mahasiswa\TaskController::class);

        // Subtugas
        Route::post('/tasks/{task}/subtasks', [Mahasiswa\SubtaskController::class, 'store'])->name('subtasks.store');
        Route::patch('/subtasks/{subtask}/toggle', [Mahasiswa\SubtaskController::class, 'toggle'])->name('subtasks.toggle');
        Route::delete('/subtasks/{subtask}', [Mahasiswa\SubtaskController::class, 'destroy'])->name('subtasks.destroy');

        // Prioritas
        Route::get('/priorities', [Mahasiswa\PriorityController::class, 'index'])->name('priorities.index');
        Route::post('/priorities/refresh', [Mahasiswa\PriorityController::class, 'refresh'])->name('priorities.refresh');

        // Rencana belajar
        Route::controller(Mahasiswa\StudyPlanController::class)->prefix('study-plan')->name('study-plan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/generate', 'generate')->name('generate');
            Route::patch('/{studyPlan}/complete', 'complete')->name('complete');
            Route::delete('/{studyPlan}', 'destroy')->name('destroy');
        });

        // Pengaturan
        Route::controller(Mahasiswa\SettingController::class)->prefix('settings')->name('settings.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/profile', 'updateProfile')->name('profile');
            Route::put('/account', 'updateAccount')->name('account');
            Route::put('/password', 'updatePassword')->name('password');
            Route::put('/study-slots', 'updateStudySlots')->name('study-slots');
            Route::put('/notifications', 'updateNotifications')->name('notifications');
        });

        // Notifikasi
        Route::controller(Mahasiswa\NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/read-all', 'markAllRead')->name('read-all');
            Route::get('/{notification}/open', 'open')->name('open');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Admin — prefix URL /admin, nama route admin.*
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard')->name('home');
    Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

    Route::get('/students', [Admin\StudentController::class, 'index'])->name('students.index');
    Route::get('/students/{user}', [Admin\StudentController::class, 'show'])->name('students.show');
    Route::patch('/students/{user}/toggle-active', [Admin\StudentController::class, 'toggleActive'])->name('students.toggle-active');

    Route::controller(Admin\TrainingController::class)->group(function () {
        Route::get('/training', 'index')->name('training.index');
        Route::post('/training', 'store')->name('training.store');
        Route::get('/training/{trainingJob}', 'show')->name('training.show');
        Route::get('/training/{trainingJob}/status', 'status')->name('training.status');
        Route::post('/training/{trainingJob}/cancel', 'cancel')->name('training.cancel');
        Route::post('/models/{modelVersion}/activate', 'activateModel')->name('training.models.activate');
    });

    Route::get('/ai-settings', [Admin\AiSettingController::class, 'index'])->name('ai-settings.index');
    Route::post('/ai-settings/test', [Admin\AiSettingController::class, 'testConnection'])->name('ai-settings.test');
});
