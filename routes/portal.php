<?php

use App\Http\Controllers\Portal\AnnouncementController;
use App\Http\Controllers\Portal\CertificateRequestController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\EventController;
use App\Http\Controllers\Portal\FamilyController;
use App\Http\Controllers\Portal\MassIntentionController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Controllers\Portal\SocietyController;
use App\Http\Controllers\Portal\SocietyMemberController;
use App\Http\Middleware\EnsureMemberLinked;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Member Portal Routes
|--------------------------------------------------------------------------
|
| The portal is for parishioners. The home page is open to every signed-in
| user; the rest needs the account to be linked to a member record.
|
*/

Route::middleware(['auth', 'verified'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::middleware(EnsureMemberLinked::class)->group(function () {
            Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
            Route::post('profile/changes', [ProfileController::class, 'store'])->name('profile.changes.store');
            Route::delete('profile/changes', [ProfileController::class, 'destroy'])->name('profile.changes.destroy');

            Route::get('family', FamilyController::class)->name('family.show');

            Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
            Route::get('announcements/{announcement}/attachments/{attachment}', [AnnouncementController::class, 'attachment'])->whereUuid('attachment')->name('announcements.attachments.show');

            Route::get('events', EventController::class)->name('events.index');

            Route::get('societies', [SocietyController::class, 'index'])->name('societies.index');
            Route::scopeBindings()->prefix('societies/{society}')->name('societies.')->group(function () {
                Route::get('/', [SocietyController::class, 'show'])->name('show');
                Route::get('candidates', [SocietyController::class, 'candidates'])->name('candidates');
                Route::post('members', [SocietyMemberController::class, 'store'])->name('members.store');
                Route::patch('members/{membership}', [SocietyMemberController::class, 'update'])->name('members.update');
            });

            Route::get('intentions', [MassIntentionController::class, 'index'])->name('intentions.index');
            Route::post('intentions', [MassIntentionController::class, 'store'])->name('intentions.store');
            Route::delete('intentions/{intention}', [MassIntentionController::class, 'destroy'])->name('intentions.destroy');

            Route::get('certificates', [CertificateRequestController::class, 'index'])->name('certificates.index');
            Route::post('certificates', [CertificateRequestController::class, 'store'])->name('certificates.store');
            Route::delete('certificates/{certificateRequest}', [CertificateRequestController::class, 'destroy'])->name('certificates.destroy');
        });
    });
