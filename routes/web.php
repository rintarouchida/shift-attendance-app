<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CorrectionController;
use App\Http\Controllers\CorrectionReviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoMailController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PunchController;
use App\Http\Controllers\PunchTerminalController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ShiftBoardController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\ShiftWeekController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffingRequirementController;
use App\Http\Middleware\EnsurePunchTerminal;
use Illuminate\Support\Facades\Route;

// Route::redirect はサブフォルダを付けずに転送するため、使わない
Route::get('/', fn () => to_route('dashboard'))->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('registration/complete', [RegistrationController::class, 'complete'])->name('registration.complete');

    Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('staff/{user}', [StaffController::class, 'show'])->name('staff.show');
    Route::patch('staff/{user}/role', [StaffController::class, 'updateRole'])->name('staff.role.update');
    Route::post('staff/{user}/deactivate', [StaffController::class, 'deactivate'])->name('staff.deactivate');
    Route::post('staff/{user}/reactivate', [StaffController::class, 'reactivate'])->name('staff.reactivate');
    Route::post('staff/{user}/wages', [StaffController::class, 'storeWage'])->name('staff.wages.store');

    Route::post('invitations', [InvitationController::class, 'store'])->name('invitations.store');
    Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('invitations.resend');

    Route::get('shift-weeks', [ShiftWeekController::class, 'index'])->name('shift-weeks.index');
    Route::put('shift-weeks/{weekStart}/deadline', [ShiftWeekController::class, 'updateDeadline'])->name('shift-weeks.deadline.update');

    Route::get('staffing-requirements', [StaffingRequirementController::class, 'edit'])->name('staffing-requirements.edit');
    Route::put('staffing-requirements', [StaffingRequirementController::class, 'update'])->name('staffing-requirements.update');

    Route::get('shift-board/{weekStart?}', [ShiftBoardController::class, 'show'])->name('shift-board.show');
    Route::put('shift-board/{weekStart}', [ShiftBoardController::class, 'update'])->name('shift-board.update');
    Route::post('shift-board/{weekStart}/preview', [ShiftBoardController::class, 'preview'])->name('shift-board.preview');

    Route::get('shifts/{weekStart?}', [ShiftController::class, 'index'])->name('shifts.index');

    Route::get('attendances/{month?}', [AttendanceController::class, 'index'])->name('attendances.index');

    Route::get('corrections', [CorrectionController::class, 'index'])->name('corrections.index');
    Route::get('corrections/create', [CorrectionController::class, 'create'])->name('corrections.create');
    Route::post('corrections', [CorrectionController::class, 'store'])->name('corrections.store');

    Route::get('correction-reviews', [CorrectionReviewController::class, 'index'])->name('correction-reviews.index');
    Route::post('corrections/{correction}/approve', [CorrectionReviewController::class, 'approve'])->name('corrections.approve');
    Route::post('corrections/{correction}/reject', [CorrectionReviewController::class, 'reject'])->name('corrections.reject');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('demo-mails', [DemoMailController::class, 'index'])->name('demo-mails.index');
    Route::get('demo-mails/{demoMail}', [DemoMailController::class, 'show'])->name('demo-mails.show');

    Route::get('punch-terminals', [PunchTerminalController::class, 'index'])->name('punch-terminals.index');
    Route::post('punch-terminals', [PunchTerminalController::class, 'store'])->name('punch-terminals.store');
    Route::post('punch-terminals/{punchTerminal}/revoke', [PunchTerminalController::class, 'revoke'])->name('punch-terminals.revoke');

    Route::get('availabilities', [AvailabilityController::class, 'index'])->name('availabilities.index');
    Route::get('availabilities/{shiftWeek}', [AvailabilityController::class, 'edit'])->name('availabilities.edit');
    Route::put('availabilities/{shiftWeek}', [AvailabilityController::class, 'update'])->name('availabilities.update');
});

// 店舗端末の打刻画面。ログインは不要で、登録済みの端末だけが使える
Route::middleware(EnsurePunchTerminal::class)->group(function () {
    Route::get('punch', [PunchController::class, 'show'])->name('punch.show');
    Route::post('punch', [PunchController::class, 'store'])->name('punch.store');
});

// 招待メールの署名付きURL。GET も POST も同じURLで受け、署名はコントローラで検証する
Route::middleware('guest')->group(function () {
    Route::get('invitation/{token}', [RegistrationController::class, 'create'])->name('registration.create');
    Route::post('invitation/{token}', [RegistrationController::class, 'store'])->name('registration.store');
});

require __DIR__.'/settings.php';
