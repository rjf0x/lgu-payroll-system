<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BlockchainAnchorController;
use App\Http\Controllers\BlockchainStatusController;
use App\Http\Controllers\CompensationProfileController;
use App\Http\Controllers\ContributionRateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeductionTypeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EarningTypeController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDeductionAssignmentController;
use App\Http\Controllers\EmployeeEarningAssignmentController;
use App\Http\Controllers\EmploymentRecordController;
use App\Http\Controllers\PayrollApprovalController;
use App\Http\Controllers\PayrollDetailController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\PayrollRegisterController;
use App\Http\Controllers\PayrollRegistrationController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\PayrollRunExclusionController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryGradeStepController;
use App\Http\Controllers\SalaryScheduleController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\TaxBracketController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PreventSensitiveResponseCaching;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {

    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create',
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store',
    ])->middleware('throttle:login')->name('login.store');

});

Route::middleware(['auth', EnsureAccountIsActive::class, PreventSensitiveResponseCaching::class])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/blockchain/status', [BlockchainStatusController::class, 'show'])->name('blockchain.status');
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('system-settings', [SystemSettingController::class, 'edit'])->name('system-settings.edit');
        Route::put('system-settings', [SystemSettingController::class, 'update'])->name('system-settings.update');
    });

    Route::middleware('can:audit.view')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
        Route::get('audit-logs/{audit_log}', [AuditLogController::class, 'show'])->whereNumber('audit_log')->name('audit-logs.show');
    });

    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy',
    ])->name('logout');

    // Master data: reads require employees.view, writes require the listed permission.
    $masterData = [
        ['departments', DepartmentController::class, 'employees.manage'],
        ['positions', PositionController::class, 'employees.manage'],
        ['employees', EmployeeController::class, 'employees.manage'],
        ['employment-records', EmploymentRecordController::class, 'employees.manage'],
        ['salary-schedules', SalaryScheduleController::class, 'compensation.manage'],
        ['salary-grade-steps', SalaryGradeStepController::class, 'compensation.manage'],
        ['compensation-profiles', CompensationProfileController::class, 'compensation.manage'],
    ];

    foreach ($masterData as [$uri, $controller, $writePermission]) {
        Route::resource($uri, $controller)
            ->middlewareFor(['index', 'show'], 'can:employees.view')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], "can:{$writePermission}");
    }

    // Earnings, deductions, and statutory configuration (no show screens).
    $configResources = [
        ['earning-types', EarningTypeController::class],
        ['employee-earning-assignments', EmployeeEarningAssignmentController::class],
        ['deduction-types', DeductionTypeController::class],
        ['employee-deduction-assignments', EmployeeDeductionAssignmentController::class],
        ['tax-brackets', TaxBracketController::class],
        ['contribution-rates', ContributionRateController::class],
    ];

    foreach ($configResources as [$uri, $controller]) {
        Route::resource($uri, $controller)
            ->except('show')
            ->middlewareFor('index', 'can:employees.view')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:compensation.manage');
    }

    Route::resource('users', UserController::class)->middleware('can:users.manage');

    // Payroll processing.
    Route::middleware('can:payroll.view')->group(function () {
        Route::get('payroll-periods', [PayrollPeriodController::class, 'index'])->name('payroll-periods.index');
        Route::get('payroll-periods/{payroll_period}', [PayrollPeriodController::class, 'show'])->whereNumber('payroll_period')->name('payroll-periods.show');
        Route::get('payroll-runs', [PayrollRunController::class, 'index'])->name('payroll-runs.index');
        Route::get('payroll-runs/{payroll_run}', [PayrollRunController::class, 'show'])
            ->whereNumber('payroll_run')->name('payroll-runs.show');
    });

    Route::middleware('can:payroll.prepare')->group(function () {
        Route::get('payroll-periods/create', [PayrollPeriodController::class, 'create'])->name('payroll-periods.create');
        Route::post('payroll-periods', [PayrollPeriodController::class, 'store'])->name('payroll-periods.store');
        Route::post('payroll-periods/{payroll_period}/close', [PayrollPeriodController::class, 'close'])->whereNumber('payroll_period')->name('payroll-periods.close');
        Route::get('payroll-periods/{payroll_period}/edit', [PayrollPeriodController::class, 'edit'])->name('payroll-periods.edit');
        Route::put('payroll-periods/{payroll_period}', [PayrollPeriodController::class, 'update'])->name('payroll-periods.update');
        Route::delete('payroll-periods/{payroll_period}', [PayrollPeriodController::class, 'destroy'])->name('payroll-periods.destroy');

        Route::get('payroll-runs/create', [PayrollRunController::class, 'create'])->name('payroll-runs.create');
        Route::post('payroll-runs', [PayrollRunController::class, 'store'])->name('payroll-runs.store');
        Route::delete('payroll-runs/{payroll_run}', [PayrollRunController::class, 'destroy'])
            ->whereNumber('payroll_run')->name('payroll-runs.destroy');
        Route::post('payroll-runs/{payroll_run}/cancel', [PayrollRunController::class, 'cancel'])
            ->whereNumber('payroll_run')->name('payroll-runs.cancel');
        Route::post('payroll-runs/{payroll_run}/compute', [PayrollRunController::class, 'compute'])
            ->whereNumber('payroll_run')->name('payroll-runs.compute');

        Route::get('payroll-runs/{payroll_run}/details/{payroll_detail}/edit', [PayrollDetailController::class, 'edit'])
            ->scopeBindings()->name('payroll-details.edit');
        Route::put('payroll-runs/{payroll_run}/details/{payroll_detail}', [PayrollDetailController::class, 'update'])
            ->scopeBindings()->name('payroll-details.update');
        Route::post('payroll-runs/{payroll_run}/details/{payroll_detail}/confirm', [PayrollDetailController::class, 'confirm'])
            ->scopeBindings()->name('payroll-details.confirm');
        Route::post('payroll-runs/{payroll_run}/details', [PayrollDetailController::class, 'store'])
            ->whereNumber('payroll_run')->name('payroll-details.store');
        Route::delete('payroll-runs/{payroll_run}/details/{payroll_detail}', [PayrollDetailController::class, 'destroy'])
            ->scopeBindings()->name('payroll-details.destroy');
        Route::delete('payroll-runs/{payroll_run}/exclusions/{exclusion}', [PayrollRunExclusionController::class, 'destroy'])
            ->scopeBindings()->name('payroll-exclusions.destroy');
    });

    // Payroll approval workflow (permission + separation of duties enforced in the service).
    Route::post('payroll-runs/{payroll_run}/submit', [PayrollApprovalController::class, 'submit'])
        ->whereNumber('payroll_run')->middleware('can:payroll.submit')->name('payroll-runs.submit');
    Route::post('payroll-runs/{payroll_run}/approve', [PayrollApprovalController::class, 'approve'])
        ->whereNumber('payroll_run')->middleware('can:payroll.approve')->name('payroll-runs.approve');
    Route::post('payroll-runs/{payroll_run}/reject', [PayrollApprovalController::class, 'reject'])
        ->whereNumber('payroll_run')->middleware('can:payroll.reject')->name('payroll-runs.reject');
    Route::post('payroll-runs/{payroll_run}/return', [PayrollApprovalController::class, 'returnForCorrection'])
        ->whereNumber('payroll_run')->middleware('can:payroll.review')->name('payroll-runs.return');
    Route::post('payroll-runs/{payroll_run}/finalize', [PayrollApprovalController::class, 'finalize'])
        ->whereNumber('payroll_run')->middleware('can:payroll.finalize')->name('payroll-runs.finalize');

    // Register, payslips, and reports.
    Route::middleware('can:payroll.view')->group(function () {
        Route::get('payroll-runs/{payroll_run}/register', [PayrollRegisterController::class, 'show'])
            ->whereNumber('payroll_run')->name('payroll-runs.register');
        Route::get('payroll-runs/{payroll_run}/payslips', [PayslipController::class, 'index'])
            ->whereNumber('payroll_run')->name('payroll-runs.payslips');
        Route::get('payroll-runs/{payroll_run}/payslips/print', [PayslipController::class, 'printAll'])
            ->whereNumber('payroll_run')->name('payroll-runs.payslips.print');
        Route::get('payslips/{payslip}', [PayslipController::class, 'show'])->name('payslips.show');
        Route::get('payroll-runs/{payroll_run}/summary', [ReportController::class, 'summary'])
            ->whereNumber('payroll_run')->name('reports.payroll-summary');
        Route::get('payroll-runs/{payroll_run}/deductions', [ReportController::class, 'deductions'])
            ->whereNumber('payroll_run')->name('reports.deductions');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::get('payroll-runs/{payroll_run}/register/download', [PayrollRegisterController::class, 'download'])
        ->whereNumber('payroll_run')->middleware('can:reports.export')->name('payroll-runs.register.download');

    Route::middleware('can:reports.generate')->group(function () {
        Route::post('payroll-runs/{payroll_run}/payslips/generate', [PayslipController::class, 'generate'])
            ->whereNumber('payroll_run')->name('payroll-runs.payslips.generate');
    });

    // Blockchain anchoring & verification (only a hash and metadata leave the app).
    Route::middleware('can:blockchain.verify')->group(function () {
        Route::get('payroll-registrations/{payroll_registration}', [PayrollRegistrationController::class, 'show'])
            ->whereNumber('payroll_registration')->name('payroll-registrations.show');
        Route::post('payroll-registrations/{payroll_registration}/verify', [PayrollRegistrationController::class, 'verify'])
            ->whereNumber('payroll_registration')->name('payroll-registrations.verify');
        Route::get('blockchain', [BlockchainAnchorController::class, 'index'])->name('blockchain.index');
        Route::post('payroll-runs/{payroll_run}/anchor', [BlockchainAnchorController::class, 'anchor'])
            ->whereNumber('payroll_run')->name('payroll-runs.anchor');
        Route::get('blockchain-anchors/{blockchain_anchor}', [BlockchainAnchorController::class, 'show'])
            ->name('blockchain-anchors.show');
        Route::post('blockchain-anchors/{blockchain_anchor}/verify', [BlockchainAnchorController::class, 'verify'])
            ->name('blockchain-anchors.verify');
    });

});
