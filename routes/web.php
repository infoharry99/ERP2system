<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShipmentLead\CustomerReportController;
use App\Http\Controllers\ShipmentLead\DashboardController;
use App\Http\Controllers\ShipmentLead\EmailAccountController;
use App\Http\Controllers\ShipmentLead\EmailSyncController;
use App\Http\Controllers\ShipmentLead\ExcludedDomainController;
use App\Http\Controllers\ShipmentLead\ExcludedKeywordController;
use App\Http\Controllers\ShipmentLead\LeadController;
use App\Http\Controllers\ShipmentLead\UserManagementController;
use App\Http\Controllers\ShipmentLead\WorkflowTabController;
use Illuminate\Support\Facades\Route;

// Public Home Page: shows live BI Manager RFQ & order interaction overview without requiring login
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);

// Guest Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Backward-compatible redirect from legacy /shipment-leads URLs to /bi-manager
Route::get('/shipment-leads', fn () => redirect('/bi-manager'));
Route::get('/shipment-leads/{any}', fn (string $any) => redirect('/bi-manager/' . $any))->where('any', '.*');

// Authenticated Admin Routes — BI Manager
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ── BI Manager: RFQ, Quotation & Order Interaction Platform ──
    Route::prefix('bi-manager')->name('shipment-leads.')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

        // Multiple Email Accounts Management
        Route::match(['post', 'put'], '/accounts/test-connection', [EmailAccountController::class, 'testConnection'])->name('accounts.test-connection');
        Route::get('/accounts', [EmailAccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [EmailAccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [EmailAccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{id}/edit', [EmailAccountController::class, 'edit'])->name('accounts.edit')->whereNumber('id');
        Route::put('/accounts/{id}', [EmailAccountController::class, 'update'])->name('accounts.update')->whereNumber('id');
        Route::delete('/accounts/{id}', [EmailAccountController::class, 'destroy'])->name('accounts.destroy')->whereNumber('id');

        // Excluded Domains Management
        Route::get('/excluded-domains', [ExcludedDomainController::class, 'index'])->name('excluded-domains.index');
        Route::post('/excluded-domains', [ExcludedDomainController::class, 'store'])->name('excluded-domains.store');
        Route::patch('/excluded-domains/{id}/toggle', [ExcludedDomainController::class, 'toggle'])->name('excluded-domains.toggle')->whereNumber('id');
        Route::delete('/excluded-domains/{id}', [ExcludedDomainController::class, 'destroy'])->name('excluded-domains.destroy')->whereNumber('id');
        Route::post('/excluded-domains/prune', [ExcludedDomainController::class, 'pruneLeads'])->name('excluded-domains.prune');

        // Excluded Subject Keywords / Phrases Management
        Route::get('/excluded-keywords', [ExcludedKeywordController::class, 'index'])->name('excluded-keywords.index');
        Route::post('/excluded-keywords', [ExcludedKeywordController::class, 'store'])->name('excluded-keywords.store');
        Route::patch('/excluded-keywords/{id}/toggle', [ExcludedKeywordController::class, 'toggle'])->name('excluded-keywords.toggle')->whereNumber('id');
        Route::delete('/excluded-keywords/{id}', [ExcludedKeywordController::class, 'destroy'])->name('excluded-keywords.destroy')->whereNumber('id');
        Route::post('/excluded-keywords/prune', [ExcludedKeywordController::class, 'pruneLeads'])->name('excluded-keywords.prune');

        // Workflow Tabs & Subject Line Filter Keywords
        Route::post('/workflow-tabs/{tabId}/keywords', [WorkflowTabController::class, 'storeKeyword'])->name('workflow-tabs.keywords.store')->whereNumber('tabId');
        Route::patch('/workflow-tabs/keywords/{id}/toggle', [WorkflowTabController::class, 'toggleKeyword'])->name('workflow-tabs.keywords.toggle')->whereNumber('id');
        Route::delete('/workflow-tabs/keywords/{id}', [WorkflowTabController::class, 'destroyKeyword'])->name('workflow-tabs.keywords.destroy')->whereNumber('id');
        Route::post('/workflow-tabs/{tabId}/rescan', [WorkflowTabController::class, 'rescan'])->name('workflow-tabs.rescan')->whereNumber('tabId');

        // RFQs, Quotations & Orders Management
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/leads/{id}', [LeadController::class, 'show'])->name('leads.show')->whereNumber('id');
        Route::patch('/leads/{id}/status', [LeadController::class, 'updateStatus'])->name('leads.update-status')->whereNumber('id');
        Route::patch('/leads/{id}/assign', [LeadController::class, 'assign'])->name('leads.assign')->whereNumber('id');
        Route::post('/leads/{id}/notes', [LeadController::class, 'addNote'])->name('leads.add-note')->whereNumber('id');
        Route::patch('/leads/{id}/extracted', [LeadController::class, 'updateExtracted'])->name('leads.update-extracted')->whereNumber('id');
        Route::delete('/leads/{id}/mark-not-lead', [LeadController::class, 'markNotLead'])->name('leads.mark-not-lead')->whereNumber('id');

        // Vendor Quotation Comparison on an RFQ
        Route::post('/leads/{id}/vendor-quotes', [LeadController::class, 'storeVendorQuote'])->name('leads.vendor-quotes.store')->whereNumber('id');
        Route::patch('/leads/{leadId}/vendor-quotes/{quoteId}/select', [LeadController::class, 'selectVendorQuote'])->name('leads.vendor-quotes.select')->whereNumber(['leadId', 'quoteId']);
        Route::delete('/leads/{leadId}/vendor-quotes/{quoteId}', [LeadController::class, 'destroyVendorQuote'])->name('leads.vendor-quotes.destroy')->whereNumber(['leadId', 'quoteId']);

        // Buyer / Vendor Interaction Reports
        Route::get('/customer-reports', [CustomerReportController::class, 'index'])->name('customer-reports.index');
        Route::get('/customer-reports/show', [CustomerReportController::class, 'show'])->name('customer-reports.show');

        // Email Synchronization & Logs
        Route::post('/sync', [EmailSyncController::class, 'sync'])->name('sync');
        Route::get('/sync-logs', [EmailSyncController::class, 'history'])->name('sync-logs.index');

        // Team User Management
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserManagementController::class, 'edit'])->name('users.edit')->whereNumber('id');
        Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('users.update')->whereNumber('id');
        Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->name('users.destroy')->whereNumber('id');

        // Profile & Change Password
        Route::get('/profile/change-password', [AuthController::class, 'showChangePassword'])->name('profile.change-password');
        Route::post('/profile/change-password', [AuthController::class, 'updatePassword']);

        // Cache clear helper inside admin group
        Route::get('/clear-cache', function () {
            return redirect('/clear-cache');
        })->name('clear-cache');

        // Database Migration & Seed helpers inside admin group
        Route::get('/migrate', function () {
            return redirect('/migrate');
        })->name('migrate');
        Route::get('/migrate-seed', function () {
            return redirect('/migrate-seed');
        })->name('migrate-seed');
    });
});

// Database Migration & Seeding Helper Routes
Route::get('/migrate', function (\Illuminate\Http\Request $request) {
    return handleDatabaseMigrationAndSeeding($request->boolean('seed', false));
});

Route::get('/migrate-seed', function () {
    return handleDatabaseMigrationAndSeeding(true);
});

if (!function_exists('handleDatabaseMigrationAndSeeding')) {
    function handleDatabaseMigrationAndSeeding(bool $withSeed = false): \Illuminate\Http\Response
    {
    $results = [];
    $isSuccess = true;

    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = trim(\Illuminate\Support\Facades\Artisan::output());
        $results[] = [
            'title' => 'Database Migration (php artisan migrate --force)',
            'output' => $migrateOutput ?: 'Database schema is up to date. No pending migrations.',
            'status' => 'success',
        ];
    } catch (\Throwable $e) {
        $isSuccess = false;
        $results[] = [
            'title' => 'Database Migration Failed',
            'output' => $e->getMessage(),
            'status' => 'error',
        ];
    }

    if ($withSeed && $isSuccess) {
        try {
            \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
            $seedOutput = trim(\Illuminate\Support\Facades\Artisan::output());
            $results[] = [
                'title' => 'Database Seeding (php artisan db:seed --force)',
                'output' => $seedOutput ?: 'Database seeded successfully. Default admin account prepared.',
                'status' => 'success',
            ];
        } catch (\Throwable $e) {
            $results[] = [
                'title' => 'Database Seeding Failed',
                'output' => $e->getMessage(),
                'status' => 'error',
            ];
        }
    }

    $tables = [];
    try {
        $tables = \Illuminate\Support\Facades\Schema::getTableListing();
    } catch (\Throwable $e) {
        // ignore table listing failure
    }

    $themeColor = $isSuccess ? '#059669' : '#dc2626';
    $statusHeading = $isSuccess
        ? ($withSeed ? 'Database Migration &amp; Seeding Complete!' : 'Database Migration Complete!')
        : 'Database Migration Failed!';

    $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . strip_tags($statusHeading) . '</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">'
        . '<style>body { background:#f8fafc; font-family:system-ui, -apple-system, sans-serif; padding:30px 15px; } .card { border-radius:12px; border:1px solid #e2e8f0; }</style>'
        . '</head><body>'
        . '<div class="container" style="max-width: 860px;">'
        . '<div class="card shadow-sm p-4 mb-4">'
        . '<div class="d-flex align-items-center gap-3 mb-3">'
        . '<div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width:48px;height:48px;background:' . $themeColor . ';font-size:1.4rem;">'
        . ($isSuccess ? '<i class="fa-solid fa-check"></i>' : '<i class="fa-solid fa-triangle-exclamation"></i>')
        . '</div>'
        . '<div>'
        . '<h3 class="fw-bold mb-0" style="color:#0f172a;">' . $statusHeading . '</h3>'
        . '<p class="text-muted small mb-0">BI Manager Platform Database Automation</p>'
        . '</div>'
        . '</div>';

    foreach ($results as $res) {
        $bg = $res['status'] === 'success' ? '#f0fdf4' : '#fef2f2';
        $border = $res['status'] === 'success' ? '#bbf7d0' : '#fecaca';
        $text = $res['status'] === 'success' ? '#166534' : '#991b1b';
        $html .= '<div class="p-3 mb-3 rounded" style="background:' . $bg . ';border:1px solid ' . $border . ';">'
            . '<h6 class="fw-bold mb-1" style="color:' . $text . ';">' . htmlspecialchars($res['title']) . '</h6>'
            . '<pre class="mb-0" style="font-size:0.82rem;white-space:pre-wrap;color:#1e293b;">' . htmlspecialchars($res['output']) . '</pre>'
            . '</div>';
    }

    if (!empty($tables)) {
        $html .= '<div class="mb-3"><span class="fw-bold small text-muted text-uppercase">Existing Database Tables (' . count($tables) . '):</span>'
            . '<div class="d-flex flex-wrap gap-1 mt-2">'
            . implode('', array_map(fn($t) => '<span class="badge bg-light text-dark border">' . htmlspecialchars($t) . '</span>', $tables))
            . '</div></div>';
    }

    $html .= '<div class="p-3 rounded bg-light border mb-4" style="font-size:0.85rem;">'
        . '<strong>Default Admin Credentials:</strong><br>'
        . 'Email: <code>admin@company.com</code><br>'
        . 'Password: <code>password</code>'
        . '</div>';

    $html .= '<div class="d-flex flex-wrap gap-2">'
        . '<a href="/login" class="btn btn-primary px-3" style="border-radius:8px;"><i class="fa-solid fa-right-to-bracket me-1"></i> Go to Login</a>'
        . '<a href="/bi-manager/dashboard" class="btn btn-outline-secondary px-3" style="border-radius:8px;"><i class="fa-solid fa-gauge me-1"></i> Go to Dashboard</a>'
        . '<a href="/migrate-seed" class="btn btn-outline-primary px-3" style="border-radius:8px;"><i class="fa-solid fa-seedling me-1"></i> Re-Run Migrate &amp; Seed</a>'
        . '</div>'
        . '</div></div></body></html>';

    return response($html);
    }
}

// Emergency Cache Clear & Diagnostic Route
Route::get('/clear-cache', function () {
    $results = [];

    try {
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $results[] = 'Artisan view:clear: ' . trim(\Illuminate\Support\Facades\Artisan::output());
    } catch (\Throwable $e) {
        $results[] = 'Artisan view:clear error: ' . $e->getMessage();
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        $results[] = 'Artisan cache:clear: ' . trim(\Illuminate\Support\Facades\Artisan::output());
    } catch (\Throwable $e) {
        $results[] = 'Artisan cache:clear error: ' . $e->getMessage();
    }

    $viewPath = storage_path('framework/views');
    $deletedFiles = 0;
    if (is_dir($viewPath)) {
        foreach (glob($viewPath . '/*.php') as $file) {
            if (is_file($file)) {
                @unlink($file);
                $deletedFiles++;
            }
        }
    }
    $results[] = "Manually deleted {$deletedFiles} compiled view files from storage/framework/views.";

    if (function_exists('opcache_reset')) {
        $op = @opcache_reset();
        $results[] = 'OPcache reset: ' . ($op ? 'success' : 'failed/disabled');
    }

    try {
        $dedupCount = app(\App\Services\Lead\LeadService::class)->deduplicateExistingLeads();
        $results[] = "Deduplication: Merged and removed {$dedupCount} duplicate interaction(s) with identical subjects.";
    } catch (\Throwable $e) {
        $results[] = 'Deduplication notice: ' . $e->getMessage();
    }

    try {
        $pruneCount = app(\App\Services\Lead\LeadService::class)->pruneNonLeads();
        $results[] = "Pruning: Removed {$pruneCount} non-business email(s).";
    } catch (\Throwable $e) {
        $results[] = 'Pruning notice: ' . $e->getMessage();
    }

    try {
        $leadService = app(\App\Services\Lead\LeadService::class);
        $stageUpdated = $leadService->syncAllLeadStages();
        $totalLeads = \App\Models\ShipmentLead\Lead::count();
        $results[] = "BI Manager Stages: Evaluated {$totalLeads} interaction(s). Updated {$stageUpdated} stage(s) across RFQ, Quotation Sharing, Quotation Approval, Order Confirmation, and Order Updates.";
    } catch (\Throwable $e) {
        $results[] = 'Stage evaluation notice: ' . $e->getMessage();
    }

    return response('<html><body style="font-family:sans-serif;padding:30px;line-height:1.6;">'
        . '<h2>BI Manager Cache &amp; Stage Sync Complete!</h2>'
        . '<ul>' . implode('', array_map(fn($r) => "<li>{$r}</li>", $results)) . '</ul>'
        . '<p><a href="' . route('shipment-leads.leads.index') . '" style="display:inline-block;padding:10px 20px;background:#0284c7;color:#fff;text-decoration:none;border-radius:5px;">Go back to BI Manager RFQs</a></p>'
        . '</body></html>');
});
