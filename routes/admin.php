<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\Access\InvitationController;
use App\Http\Controllers\Admin\Access\RoleController;
use App\Http\Controllers\Admin\Access\UserController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\Announcements\AnnouncementAttachmentController;
use App\Http\Controllers\Admin\Announcements\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Events\EventController;
use App\Http\Controllers\Admin\Marriages\BannsLetterController;
use App\Http\Controllers\Admin\Marriages\BannsObjectionController;
use App\Http\Controllers\Admin\Marriages\BannsPublicationController;
use App\Http\Controllers\Admin\Marriages\MarriageApplicationController;
use App\Http\Controllers\Admin\Marriages\MarriageStageController;
use App\Http\Controllers\Admin\Marriages\WeddingController;
use App\Http\Controllers\Admin\Masses\MassIntentionController;
use App\Http\Controllers\Admin\Masses\MassScheduleController;
use App\Http\Controllers\Admin\People\CelebrationController;
use App\Http\Controllers\Admin\People\ChangeRequestController;
use App\Http\Controllers\Admin\People\ClergyAssignmentController;
use App\Http\Controllers\Admin\People\CommunityController;
use App\Http\Controllers\Admin\People\FamilyController;
use App\Http\Controllers\Admin\People\FamilyMemberController;
use App\Http\Controllers\Admin\People\LookupController;
use App\Http\Controllers\Admin\People\MemberController;
use App\Http\Controllers\Admin\People\MemberExportController;
use App\Http\Controllers\Admin\People\MemberImportController;
use App\Http\Controllers\Admin\People\MemberInvitationController;
use App\Http\Controllers\Admin\Sacraments\CertificateRequestController;
use App\Http\Controllers\Admin\Sacraments\SacramentCertificateController;
use App\Http\Controllers\Admin\Sacraments\SacramentRecordController;
use App\Http\Controllers\Admin\Settings\AppearanceController;
use App\Http\Controllers\Admin\Settings\FinanceSettingsController;
use App\Http\Controllers\Admin\Settings\ParishProfileController;
use App\Http\Controllers\Admin\Societies\LeadershipTermController;
use App\Http\Controllers\Admin\Societies\SocietyController;
use App\Http\Controllers\Admin\Societies\SocietyMemberController;
use App\Http\Controllers\Admin\Societies\SocietyPositionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes
|--------------------------------------------------------------------------
|
| Every route in this group needs the "access-admin" gate plus its own
| permission, checked either by a policy in the controller or by the
| "can" middleware below. tests/Feature/Admin/RouteCoverageTest.php fails
| when a route here is reachable without a specific permission.
|
*/

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // People. These routes come before the member resource so that
        // "members/import" is not read as a member id.
        Route::get('members/import', [MemberImportController::class, 'create'])->name('members.import.create');
        Route::post('members/import/upload', [MemberImportController::class, 'upload'])->name('members.import.upload');
        Route::post('members/import', [MemberImportController::class, 'store'])->name('members.import.store');
        Route::delete('members/import', [MemberImportController::class, 'destroy'])->name('members.import.destroy');
        Route::get('members/export', MemberExportController::class)->name('members.export');
        Route::get('members/celebrations', CelebrationController::class)->name('members.celebrations');
        Route::resource('members', MemberController::class);
        Route::post('members/{member}/invitation', [MemberInvitationController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('members.invitation.store');

        Route::resource('families', FamilyController::class);
        Route::post('families/{family}/members', [FamilyMemberController::class, 'store'])->name('families.members.store');
        Route::patch('families/{family}/members/{member}', [FamilyMemberController::class, 'update'])->name('families.members.update');
        Route::delete('families/{family}/members/{member}', [FamilyMemberController::class, 'destroy'])->name('families.members.destroy');

        Route::resource('communities', CommunityController::class)->except('show');
        Route::resource('clergy', ClergyAssignmentController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::resource('sacraments', SacramentRecordController::class);
        Route::get('sacraments/{sacrament}/certificate', [SacramentCertificateController::class, 'show'])->name('sacraments.certificate');

        Route::get('certificate-requests', [CertificateRequestController::class, 'index'])->name('certificate-requests.index');
        Route::prefix('certificate-requests/{certificateRequest}')->name('certificate-requests.')->group(function () {
            Route::put('record', [CertificateRequestController::class, 'link'])->name('link');
            Route::post('ready', [CertificateRequestController::class, 'ready'])->name('ready');
            Route::post('collected', [CertificateRequestController::class, 'collected'])->name('collected');
            Route::post('decline', [CertificateRequestController::class, 'decline'])->name('decline');
        });

        Route::resource('marriages', MarriageApplicationController::class);
        Route::scopeBindings()->prefix('marriages/{marriage}')->name('marriages.')->group(function () {
            Route::put('checks', [MarriageStageController::class, 'checks'])->name('checks.update');
            Route::post('verification', [MarriageStageController::class, 'verify'])->name('verify');
            Route::post('clearance', [MarriageStageController::class, 'clear'])->name('clear');
            Route::post('withdrawal', [MarriageStageController::class, 'withdraw'])->name('withdraw');
            Route::post('banns', [BannsPublicationController::class, 'store'])->name('banns.store');
            Route::delete('banns/{publication}', [BannsPublicationController::class, 'destroy'])->name('banns.destroy');
            Route::post('objections', [BannsObjectionController::class, 'store'])->name('objections.store');
            Route::patch('objections/{objection}', [BannsObjectionController::class, 'update'])->name('objections.update');
            Route::post('wedding', [WeddingController::class, 'store'])->name('wedding.store');
            Route::get('letters/{letter}', [BannsLetterController::class, 'show'])->name('letters.show');
        });

        Route::resource('societies', SocietyController::class);
        Route::scopeBindings()->prefix('societies/{society}')->name('societies.')->group(function () {
            Route::post('members', [SocietyMemberController::class, 'store'])->name('members.store');
            Route::patch('members/{membership}', [SocietyMemberController::class, 'update'])->name('members.update');
            Route::delete('members/{membership}', [SocietyMemberController::class, 'destroy'])->name('members.destroy');
            Route::post('offices', [SocietyPositionController::class, 'store'])->name('offices.store');
            Route::patch('offices/{position}', [SocietyPositionController::class, 'update'])->name('offices.update');
            Route::delete('offices/{position}', [SocietyPositionController::class, 'destroy'])->name('offices.destroy');
            Route::post('terms', [LeadershipTermController::class, 'store'])->name('terms.store');
            Route::patch('terms/{term}', [LeadershipTermController::class, 'update'])->name('terms.update');
            Route::delete('terms/{term}', [LeadershipTermController::class, 'destroy'])->name('terms.destroy');
        });

        Route::resource('announcements', AnnouncementController::class);
        Route::get('announcements/{announcement}/attachments/{attachment}', AnnouncementAttachmentController::class)->whereUuid('attachment')->name('announcements.attachments.show');

        Route::resource('events', EventController::class)->except('show');

        Route::get('masses', [MassScheduleController::class, 'index'])->name('masses.index');
        Route::post('masses', [MassScheduleController::class, 'store'])->name('masses.store');
        Route::put('masses/{mass}', [MassScheduleController::class, 'update'])->name('masses.update');
        Route::delete('masses/{mass}', [MassScheduleController::class, 'destroy'])->name('masses.destroy');

        Route::get('intentions', [MassIntentionController::class, 'index'])->name('intentions.index');
        Route::post('intentions', [MassIntentionController::class, 'store'])->name('intentions.store');
        Route::prefix('intentions/{intention}')->name('intentions.')->group(function () {
            Route::put('schedule', [MassIntentionController::class, 'schedule'])->name('schedule');
            Route::post('offered', [MassIntentionController::class, 'offered'])->name('offered');
            Route::post('cancel', [MassIntentionController::class, 'cancel'])->name('cancel');
        });

        Route::get('change-requests', [ChangeRequestController::class, 'index'])->name('change-requests.index');
        Route::patch('change-requests/{changeRequest}', [ChangeRequestController::class, 'update'])->name('change-requests.update');

        Route::get('lookup/members', [LookupController::class, 'members'])->name('lookup.members');
        Route::get('lookup/members/{member}/parents', [LookupController::class, 'parents'])->name('lookup.parents');
        Route::get('lookup/families', [LookupController::class, 'families'])->name('lookup.families');
        Route::get('lookup/sacraments', [LookupController::class, 'sacraments'])->name('lookup.sacraments');

        Route::resource('roles', RoleController::class)->except('show');
        Route::post('roles/{role}/duplicate', [RoleController::class, 'duplicate'])->name('roles.duplicate');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('users/{user}/access', [UserController::class, 'updateAccess'])->name('users.access.update');
        Route::patch('users/{user}/status', [UserController::class, 'toggleActive'])->name('users.status.update');
        Route::post('users/{user}/password-reset', [UserController::class, 'sendPasswordReset'])
            ->middleware('throttle:6,1')
            ->name('users.password-reset');

        Route::post('invitations', [InvitationController::class, 'store'])->name('invitations.store');
        Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])
            ->middleware('throttle:6,1')
            ->name('invitations.resend');
        Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('parish', [ParishProfileController::class, 'edit'])
                ->can(Permission::SettingsParishUpdate)
                ->name('parish.edit');
            Route::patch('parish', [ParishProfileController::class, 'update'])
                ->can(Permission::SettingsParishUpdate)
                ->name('parish.update');

            Route::get('appearance', [AppearanceController::class, 'edit'])
                ->can(Permission::SettingsAppearanceUpdate)
                ->name('appearance.edit');
            Route::post('appearance', [AppearanceController::class, 'update'])
                ->can(Permission::SettingsAppearanceUpdate)
                ->name('appearance.update');

            Route::get('finance', [FinanceSettingsController::class, 'edit'])
                ->can(Permission::SettingsFinanceUpdate)
                ->name('finance.edit');
            Route::patch('finance', [FinanceSettingsController::class, 'update'])
                ->can(Permission::SettingsFinanceUpdate)
                ->name('finance.update');
        });

        Route::get('activity', ActivityLogController::class)
            ->can(Permission::ActivityView)
            ->name('activity.index');
    });
