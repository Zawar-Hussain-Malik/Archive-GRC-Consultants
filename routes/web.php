<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClientActivityController;
use App\Http\Controllers\Admin\ClientContactController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientPortalAccessController;
use App\Http\Controllers\Admin\ComplianceController;
use App\Http\Controllers\Admin\ConversationController as AdminConversationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentVersionController as AdminDocumentVersionController;
use App\Http\Controllers\Admin\EmailDeliveryLogController;
use App\Http\Controllers\Admin\EngagementController;
use App\Http\Controllers\Admin\EngagementDeliverableController;
use App\Http\Controllers\Admin\EngagementMilestoneController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\EvidencePolicyController;
use App\Http\Controllers\Admin\FrameworkController as AdminFrameworkController;
use App\Http\Controllers\Admin\ImportPolicyController;
use App\Http\Controllers\Admin\LandingPageController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FrameworkController;
use App\Http\Controllers\Portal\AccessReviewsController;
use App\Http\Controllers\Portal\AuditorPacksController;
use App\Http\Controllers\Portal\AuthController as ClientAuthController;
use App\Http\Controllers\Portal\CompanyController;
use App\Http\Controllers\Portal\ComplianceAuditController;
use App\Http\Controllers\Portal\ComplianceImportController;
use App\Http\Controllers\Portal\ComplianceTaskController;
use App\Http\Controllers\Portal\ConversationController as ClientConversationController;
use App\Http\Controllers\Portal\DashboardController as ClientDashboardController;
use App\Http\Controllers\Portal\DocumentVersionController as ClientDocumentVersionController;
use App\Http\Controllers\Portal\EngagementController as ClientEngagementController;
use App\Http\Controllers\Portal\EvidenceController;
use App\Http\Controllers\Portal\HistoryController as ClientHistoryController;
use App\Http\Controllers\Portal\LearningController;
use App\Http\Controllers\Portal\ManagementReviewController;
use App\Http\Controllers\Portal\ModuleController;
use App\Http\Controllers\Portal\NotificationController as ClientNotificationController;
use App\Http\Controllers\Portal\ObjectivesController;
use App\Http\Controllers\Portal\OperatingRegistersController;
use App\Http\Controllers\Portal\OperationalCasesController;
use App\Http\Controllers\Portal\ProfileController as ClientProfileController;
use App\Http\Controllers\Portal\ProgrammeDocumentController;
use App\Http\Controllers\Portal\RequestController as ClientRequestController;
use App\Http\Controllers\Portal\SecurityController as ClientSecurityController;
use App\Http\Controllers\Portal\SharedPacksController;
use App\Http\Controllers\Portal\SoaController;
use App\Http\Controllers\Portal\SupplierReviewsController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureAssignedClientAccess;
use App\Http\Middleware\EnsureAuditorScope;
use App\Http\Middleware\EnsureClientUserIsActive;
use App\Http\Middleware\EnsureStaffIsActive;
use App\Models\IsmsRecord;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('portal')
    ->as('portal.')
    ->group(function (): void {
        Route::get('login', [ClientAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [ClientAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
        Route::post('logout', [ClientAuthController::class, 'logout'])
            ->middleware('auth:client')
            ->name('logout');
    });

Route::prefix('portal')
    ->as('portal.')
    ->middleware(['auth:client', EnsureClientUserIsActive::class, EnsureAuditorScope::class, 'throttle:120,1'])
    ->group(function (): void {
        Route::get('shared-packs', [SharedPacksController::class, 'index'])->name('shared-packs.index');
        Route::get('shared-packs/{share}', [SharedPacksController::class, 'show'])->whereNumber('share')->name('shared-packs.show');
        Route::get('shared-packs/{share}/print', [SharedPacksController::class, 'show'])->whereNumber('share')->name('shared-packs.print');
        Route::get('shared-packs/{share}/download', [SharedPacksController::class, 'download'])->whereNumber('share')->name('shared-packs.download');
        Route::get('shared-packs/{share}/evidence/{evidence}', [SharedPacksController::class, 'attachment'])->whereNumber(['share', 'evidence'])->name('shared-packs.attachment');
        Route::get('modules/{clientModule}/packs', [AuditorPacksController::class, 'index'])->name('packs.index');
        Route::post('modules/{clientModule}/packs', [AuditorPacksController::class, 'store'])->name('packs.store');
        Route::get('modules/{clientModule}/packs/{pack}', [AuditorPacksController::class, 'show'])->whereNumber('pack')->name('packs.show');
        Route::get('modules/{clientModule}/packs/{pack}/snapshot', [AuditorPacksController::class, 'snapshot'])->whereNumber('pack')->name('packs.snapshot');
        Route::get('modules/{clientModule}/packs/{pack}/revisions/{revision}/download', [AuditorPacksController::class, 'release'])->whereNumber(['pack', 'revision'])->name('packs.release');
        Route::post('modules/{clientModule}/packs/{pack}/revisions/{revision}/{action}', [AuditorPacksController::class, 'revisionAction'])->whereNumber(['pack', 'revision'])->whereIn('action', ['share', 'withdraw'])->name('packs.revision-action');
        Route::post('modules/{clientModule}/packs/{pack}/shares/{share}/revoke', [AuditorPacksController::class, 'revoke'])->whereNumber(['pack', 'share'])->name('packs.revoke');
        Route::post('modules/{clientModule}/packs/{pack}/{action}', [AuditorPacksController::class, 'action'])->whereNumber('pack')->whereIn('action', ['capture', 'submit', 'approve', 'return'])->name('packs.action');
        Route::get('dashboard', ClientDashboardController::class)->name('dashboard');
        Route::get('company', [CompanyController::class, 'edit'])->name('company.edit');
        Route::patch('company', [CompanyController::class, 'update'])->name('company.update');
        Route::post('company/approve', [CompanyController::class, 'approve'])->name('company.approve');
        Route::get('modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('modules', [ModuleController::class, 'requestAccess'])->name('modules.request');
        Route::get('modules/{clientModule}', [ModuleController::class, 'show'])->name('modules.show');
        Route::patch('modules/{clientModule}/activation', [ModuleController::class, 'save'])->name('modules.save');
        Route::post('modules/{clientModule}/submit', [ModuleController::class, 'submit'])->name('modules.submit');
        Route::post('modules/{clientModule}/approve', [ModuleController::class, 'approve'])->name('modules.approve');
        Route::post('modules/{clientModule}/return', [ModuleController::class, 'returnForChanges'])->name('modules.return');
        Route::post('modules/{clientModule}/members', [ModuleController::class, 'member'])->name('modules.members');
        Route::delete('modules/{clientModule}/members/{clientUser}', [ModuleController::class, 'removeMember'])->whereNumber('clientUser')->name('modules.members.remove');
        Route::get('modules/{clientModule}/imports', [ComplianceImportController::class, 'index'])->name('imports.index');
        Route::post('modules/{clientModule}/imports', [ComplianceImportController::class, 'store'])->middleware('throttle:10,1,imports-upload')->name('imports.store');
        Route::get('modules/{clientModule}/imports/{importBatch}', [ComplianceImportController::class, 'show'])->name('imports.show');
        Route::post('modules/{clientModule}/imports/{importBatch}/review', [ComplianceImportController::class, 'review'])->name('imports.review');
        Route::post('modules/{clientModule}/imports/{importBatch}/cancel', [ComplianceImportController::class, 'cancel'])->name('imports.cancel');
        Route::post('modules/{clientModule}/imports/{importBatch}/retry', [ComplianceImportController::class, 'retry'])->middleware('throttle:10,1,imports-retry')->name('imports.retry');
        Route::get('modules/{clientModule}/imports/{importBatch}/sources/{source}', [ComplianceImportController::class, 'source'])->name('imports.source');
        Route::get('modules/{clientModule}/documents', [ProgrammeDocumentController::class, 'index'])->name('controlled-documents.index');
        Route::post('modules/{clientModule}/documents/generate', [ProgrammeDocumentController::class, 'generate'])->middleware('throttle:10,1,document-generation')->name('controlled-documents.generate');
        Route::get('modules/{clientModule}/documents/{document}', [ProgrammeDocumentController::class, 'show'])->name('controlled-documents.show');
        Route::patch('modules/{clientModule}/documents/{document}', [ProgrammeDocumentController::class, 'update'])->name('controlled-documents.update');
        Route::post('modules/{clientModule}/documents/{document}/submit', [ProgrammeDocumentController::class, 'submit'])->name('controlled-documents.submit');
        Route::post('modules/{clientModule}/documents/{document}/approve', [ProgrammeDocumentController::class, 'approve'])->name('controlled-documents.approve');
        Route::post('modules/{clientModule}/documents/{document}/return', [ProgrammeDocumentController::class, 'return'])->name('controlled-documents.return');
        Route::post('modules/{clientModule}/documents/{document}/review', [ProgrammeDocumentController::class, 'review'])->name('controlled-documents.review');
        Route::get('modules/{clientModule}/documents/{document}/revisions/{revision}', [ProgrammeDocumentController::class, 'show'])->name('controlled-documents.revision');
        Route::get('modules/{clientModule}/documents/{document}/revisions/{revision}/download', [ProgrammeDocumentController::class, 'download'])->name('controlled-documents.download');
        Route::get('modules/{clientModule}/operations/{kind}', [OperationalCasesController::class, 'index'])->whereIn('kind', ['incidents', 'changes', 'exceptions'])->name('operations.index');
        Route::post('modules/{clientModule}/operations/{kind}', [OperationalCasesController::class, 'store'])->whereIn('kind', ['incidents', 'changes', 'exceptions'])->name('operations.store');
        Route::get('modules/{clientModule}/operations/{kind}/{operationalCase}', [OperationalCasesController::class, 'show'])->whereIn('kind', ['incidents', 'changes', 'exceptions'])->whereNumber('operationalCase')->name('operations.show');
        Route::get('modules/{clientModule}/operations/{kind}/{operationalCase}/snapshot', [OperationalCasesController::class, 'snapshot'])->whereIn('kind', ['incidents', 'changes', 'exceptions'])->whereNumber('operationalCase')->name('operations.snapshot');
        Route::post('modules/{clientModule}/operations/{kind}/{operationalCase}/{action}', [OperationalCasesController::class, 'action'])->whereIn('kind', ['incidents', 'changes', 'exceptions'])->whereNumber('operationalCase')->whereIn('action', ['save_request', 'save_result', 'submit', 'approve', 'return', 'reassign', 'reopen', 'withdraw', 'cancel'])->name('operations.action');
        Route::get('modules/{clientModule}/learning', [LearningController::class, 'index'])->name('learning.index');
        Route::post('modules/{clientModule}/learning', [LearningController::class, 'store'])->name('learning.store');
        Route::get('modules/{clientModule}/learning/{requirement}', [LearningController::class, 'show'])->whereNumber('requirement')->name('learning.show');
        Route::get('modules/{clientModule}/learning/{requirement}/snapshot', [LearningController::class, 'snapshot'])->whereNumber('requirement')->name('learning.snapshot');
        Route::post('modules/{clientModule}/learning/{requirement}/{action}', [LearningController::class, 'action'])->whereNumber('requirement')->whereIn('action', ['save', 'submit', 'approve', 'return', 'pause', 'resume', 'retire'])->name('learning.action');
        Route::get('modules/{clientModule}/learning/{requirement}/periods/{period}', [LearningController::class, 'period'])->whereNumber(['requirement', 'period'])->name('learning.period');
        Route::post('modules/{clientModule}/learning/{requirement}/periods/{period}/{action}', [LearningController::class, 'periodAction'])->whereNumber(['requirement', 'period'])->whereIn('action', ['save', 'submit', 'acknowledge', 'approve', 'return', 'withdraw', 'reassign', 'cancel'])->name('learning.period-action');
        Route::get('modules/{clientModule}/access-reviews', [AccessReviewsController::class, 'index'])->name('access-reviews.index');
        Route::post('modules/{clientModule}/access-reviews', [AccessReviewsController::class, 'store'])->name('access-reviews.store');
        Route::get('modules/{clientModule}/access-reviews/{scope}', [AccessReviewsController::class, 'show'])->whereNumber('scope')->name('access-reviews.show');
        Route::get('modules/{clientModule}/access-reviews/{scope}/snapshot', [AccessReviewsController::class, 'snapshot'])->whereNumber('scope')->name('access-reviews.snapshot');
        Route::post('modules/{clientModule}/access-reviews/{scope}/{action}', [AccessReviewsController::class, 'action'])->whereNumber('scope')->whereIn('action', ['save', 'submit', 'approve', 'return', 'pause', 'resume', 'retire'])->name('access-reviews.action');
        Route::get('modules/{clientModule}/access-reviews/{scope}/periods/{period}', [AccessReviewsController::class, 'period'])->whereNumber(['scope', 'period'])->name('access-reviews.period');
        Route::post('modules/{clientModule}/access-reviews/{scope}/periods/{period}/{action}', [AccessReviewsController::class, 'periodAction'])->whereNumber(['scope', 'period'])->whereIn('action', ['save', 'submit', 'approve', 'return', 'withdraw', 'cancel', 'reassign'])->name('access-reviews.period-action');
        Route::get('modules/{clientModule}/suppliers', [SupplierReviewsController::class, 'index'])->name('suppliers.index');
        Route::post('modules/{clientModule}/suppliers', [SupplierReviewsController::class, 'store'])->name('suppliers.store');
        Route::get('modules/{clientModule}/suppliers/{supplier}', [SupplierReviewsController::class, 'show'])->whereNumber('supplier')->name('suppliers.show');
        Route::get('modules/{clientModule}/suppliers/{supplier}/snapshot', [SupplierReviewsController::class, 'snapshot'])->whereNumber('supplier')->name('suppliers.snapshot');
        Route::post('modules/{clientModule}/suppliers/{supplier}/{action}', [SupplierReviewsController::class, 'action'])->whereNumber('supplier')->whereIn('action', ['save', 'submit', 'approve', 'return', 'pause', 'resume', 'retire'])->name('suppliers.action');
        Route::get('modules/{clientModule}/suppliers/{supplier}/reviews/{period}', [SupplierReviewsController::class, 'period'])->whereNumber(['supplier', 'period'])->name('suppliers.period');
        Route::post('modules/{clientModule}/suppliers/{supplier}/reviews/{period}/{action}', [SupplierReviewsController::class, 'periodAction'])->whereNumber(['supplier', 'period'])->whereIn('action', ['submit', 'approve', 'return', 'withdraw', 'cancel', 'reassign'])->name('suppliers.period-action');
        Route::get('modules/{clientModule}/objectives', [ObjectivesController::class, 'index'])->name('objectives.index');
        Route::post('modules/{clientModule}/objectives', [ObjectivesController::class, 'store'])->name('objectives.store');
        Route::get('modules/{clientModule}/objectives/{objective}', [ObjectivesController::class, 'show'])->whereNumber('objective')->name('objectives.show');
        Route::get('modules/{clientModule}/objectives/{objective}/snapshot', [ObjectivesController::class, 'snapshot'])->whereNumber('objective')->name('objectives.snapshot');
        Route::post('modules/{clientModule}/objectives/{objective}/{action}', [ObjectivesController::class, 'action'])->whereNumber('objective')->whereIn('action', ['save', 'submit', 'approve', 'return', 'pause', 'resume', 'retire'])->name('objectives.action');
        Route::get('modules/{clientModule}/objectives/{objective}/periods/{period}', [ObjectivesController::class, 'period'])->whereNumber(['objective', 'period'])->name('objectives.period');
        Route::post('modules/{clientModule}/objectives/{objective}/periods/{period}/{action}', [ObjectivesController::class, 'periodAction'])->whereNumber(['objective', 'period'])->whereIn('action', ['submit', 'approve', 'return', 'withdraw', 'cancel', 'reassign'])->name('objectives.period-action');
        Route::get('modules/{clientModule}/reviews', [ManagementReviewController::class, 'index'])->name('reviews.index');
        Route::post('modules/{clientModule}/reviews', [ManagementReviewController::class, 'store'])->name('reviews.store');
        Route::get('modules/{clientModule}/reviews/{review}', [ManagementReviewController::class, 'show'])->whereNumber('review')->name('reviews.show');
        Route::get('modules/{clientModule}/reviews/{review}/snapshot', [ManagementReviewController::class, 'snapshot'])->whereNumber('review')->name('reviews.snapshot');
        Route::post('modules/{clientModule}/reviews/{review}/{action}', [ManagementReviewController::class, 'action'])->whereNumber('review')->whereIn('action', ['save', 'refresh', 'submit', 'approve', 'return', 'cancel'])->name('reviews.action');
        Route::get('modules/{clientModule}/audits', [ComplianceAuditController::class, 'index'])->name('audits.index');
        Route::post('modules/{clientModule}/audits', [ComplianceAuditController::class, 'store'])->name('audits.store');
        Route::get('modules/{clientModule}/audits/{audit}', [ComplianceAuditController::class, 'show'])->whereNumber('audit')->name('audits.show');
        Route::get('modules/{clientModule}/audits/{audit}/snapshot', [ComplianceAuditController::class, 'snapshot'])->whereNumber('audit')->name('audits.snapshot');
        Route::post('modules/{clientModule}/audits/{audit}/{action}', [ComplianceAuditController::class, 'auditAction'])->whereNumber('audit')->whereIn('action', ['report', 'accept', 'return', 'revise', 'cancel'])->name('audits.action');
        Route::get('modules/{clientModule}/findings', [ComplianceAuditController::class, 'findingIndex'])->name('findings.index');
        Route::post('modules/{clientModule}/findings', [ComplianceAuditController::class, 'findingStore'])->name('findings.store');
        Route::get('modules/{clientModule}/findings/{finding}', [ComplianceAuditController::class, 'findingShow'])->whereNumber('finding')->name('findings.show');
        Route::post('modules/{clientModule}/findings/{finding}/{action}', [ComplianceAuditController::class, 'findingAction'])->whereNumber('finding')->whereIn('action', ['submit', 'effective', 'ineffective', 'reopen', 'reassign', 'correct'])->name('findings.action');
        Route::get('modules/{clientModule}/tasks', [ComplianceTaskController::class, 'index'])->name('tasks.index');
        Route::get('modules/{clientModule}/tasks/schedules', [ComplianceTaskController::class, 'schedules'])->name('tasks.schedules');
        Route::post('modules/{clientModule}/tasks/schedules', [ComplianceTaskController::class, 'store'])->name('tasks.store');
        Route::get('modules/{clientModule}/tasks/schedules/{schedule}', [ComplianceTaskController::class, 'scheduleShow'])->name('tasks.schedule');
        Route::patch('modules/{clientModule}/tasks/schedules/{schedule}', [ComplianceTaskController::class, 'update'])->name('tasks.update');
        Route::post('modules/{clientModule}/tasks/schedules/{schedule}/{action}', [ComplianceTaskController::class, 'scheduleAction'])->whereIn('action', ['pause', 'resume'])->name('tasks.schedule-action');
        Route::get('modules/{clientModule}/tasks/{task}', [ComplianceTaskController::class, 'show'])->whereNumber('task')->name('tasks.show');
        Route::post('modules/{clientModule}/tasks/{task}/{action}', [ComplianceTaskController::class, 'action'])->whereNumber('task')->whereIn('action', ['submit', 'approve', 'return', 'reschedule', 'cancel', 'reopen'])->name('tasks.action');
        Route::get('modules/{clientModule}/evidence', [EvidenceController::class, 'index'])->name('evidence.index');
        Route::post('modules/{clientModule}/evidence', [EvidenceController::class, 'store'])->middleware('throttle:10,1,evidence-upload')->name('evidence.store');
        Route::get('modules/{clientModule}/evidence/{evidence}', [EvidenceController::class, 'show'])->name('evidence.show');
        Route::patch('modules/{clientModule}/evidence/{evidence}', [EvidenceController::class, 'update'])->middleware('throttle:10,1,evidence-update')->name('evidence.update');
        Route::get('modules/{clientModule}/evidence/{evidence}/revisions/{revision}/download', [EvidenceController::class, 'download'])->name('evidence.download');
        Route::post('modules/{clientModule}/evidence/{evidence}/{action}', [EvidenceController::class, 'decide'])->whereIn('action', ['submit', 'approve', 'return', 'withdraw'])->name('evidence.decide');
        Route::post('modules/{clientModule}/registers/method', [OperatingRegistersController::class, 'method'])->name('registers.method');
        Route::post('modules/{clientModule}/registers/treatments/{record}/progress', [OperatingRegistersController::class, 'progress'])->name('registers.progress');
        Route::post('modules/{clientModule}/registers/risks/{record}/acceptance', [OperatingRegistersController::class, 'acceptance'])->name('registers.acceptance');
        Route::post('modules/{clientModule}/registers/acceptances/{acceptance}/{action}', [OperatingRegistersController::class, 'acceptanceDecision'])->whereNumber('acceptance')->whereIn('action', ['approve', 'reject', 'revoke'])->name('registers.acceptance-decision');
        Route::get('modules/{clientModule}/registers/{kind}/export', [OperatingRegistersController::class, 'export'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->name('registers.export');
        Route::get('modules/{clientModule}/registers/{kind}', [OperatingRegistersController::class, 'index'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->name('registers.index');
        Route::post('modules/{clientModule}/registers/{kind}', [OperatingRegistersController::class, 'store'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->name('registers.store');
        Route::get('modules/{clientModule}/registers/{kind}/{record}', [OperatingRegistersController::class, 'show'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->name('registers.show');
        Route::patch('modules/{clientModule}/registers/{kind}/{record}', [OperatingRegistersController::class, 'update'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->name('registers.update');
        Route::post('modules/{clientModule}/registers/{kind}/{record}/{action}', [OperatingRegistersController::class, 'decide'])->whereIn('kind', array_keys(IsmsRecord::KINDS))->whereIn('action', ['submit', 'approve', 'return'])->name('registers.decide');
        Route::get('modules/{clientModule}/soa', [SoaController::class, 'index'])->name('soa.index');
        Route::post('modules/{clientModule}/soa/initialize', [SoaController::class, 'initialize'])->name('soa.initialize');
        Route::post('modules/{clientModule}/soa/custom', [SoaController::class, 'custom'])->name('soa.custom');
        Route::get('modules/{clientModule}/soa/entries/{entry}', [SoaController::class, 'entry'])->name('soa.entry');
        Route::patch('modules/{clientModule}/soa/entries/{entry}', [SoaController::class, 'save'])->name('soa.save');
        Route::post('modules/{clientModule}/soa/entries/{entry}/confirm', [SoaController::class, 'confirm'])->name('soa.confirm');
        Route::get('modules/{clientModule}/soa/revisions/{revision}/export', [SoaController::class, 'export'])->name('soa.export');
        Route::post('modules/{clientModule}/soa/{action}', [SoaController::class, 'decide'])->whereIn('action', ['submit', 'approve', 'return'])->name('soa.decide');
        Route::get('history', ClientHistoryController::class)->name('history');
        Route::get('engagements/{engagement}', [ClientEngagementController::class, 'show'])->name('engagements.show');
        Route::get('conversations', [ClientConversationController::class, 'index'])->name('conversations.index');
        Route::get('conversations/create', [ClientConversationController::class, 'create'])->name('conversations.create');
        Route::post('conversations', [ClientConversationController::class, 'store'])->name('conversations.store');
        Route::get('conversations/{thread}', [ClientConversationController::class, 'show'])->name('conversations.show');
        Route::post('conversations/{thread}/reply', [ClientConversationController::class, 'reply'])->name('conversations.reply');
        Route::post('conversations/{thread}/resolve', [ClientConversationController::class, 'resolve'])->name('conversations.resolve');
        Route::get('notifications', [ClientNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [ClientNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('notifications/{notification}', [ClientNotificationController::class, 'read'])->name('notifications.read');
        Route::get('documents/{version}/preview', [ClientDocumentVersionController::class, 'preview'])->name('documents.preview');
        Route::get('documents/{version}/download', [ClientDocumentVersionController::class, 'download'])->name('documents.download');
        Route::get('profile', [ClientProfileController::class, 'edit'])->name('profile');
        Route::patch('profile', [ClientProfileController::class, 'update'])->name('profile.update');
        Route::get('request', [ClientRequestController::class, 'create'])->name('request.create');
        Route::post('request', [ClientRequestController::class, 'store'])->name('request.store');
        Route::get('security', [ClientSecurityController::class, 'edit'])->name('security.edit');
        Route::patch('security/password', [ClientSecurityController::class, 'update'])->name('security.password');
    });

Route::prefix('admin')
    ->as('admin.')
    ->middleware(['auth:web', EnsureStaffIsActive::class, EnsureAssignedClientAccess::class, 'audit.admin'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('compliance', [ComplianceController::class, 'index'])->name('compliance.index');
        Route::get('clients/{client}/modules', [ComplianceController::class, 'show'])->name('compliance.client');
        Route::get('clients/{client}/company', [ComplianceController::class, 'company'])->name('compliance.company');
        Route::patch('clients/{client}/company', [ComplianceController::class, 'saveCompany'])->name('compliance.company.save');
        Route::middleware('admin.role')->group(function (): void {
            Route::post('clients/{client}/modules', [ComplianceController::class, 'grant'])->name('compliance.grant');
            Route::patch('clients/{client}/modules/{clientModule}', [ComplianceController::class, 'update'])->name('compliance.update');
            Route::post('clients/{client}/modules/{clientModule}/members', [ComplianceController::class, 'member'])->name('compliance.members');
            Route::delete('clients/{client}/modules/{clientModule}/members/{clientUser}', [ComplianceController::class, 'removeMember'])->whereNumber('clientUser')->name('compliance.members.remove');
            Route::post('clients/{client}/staff', [ComplianceController::class, 'staff'])->name('compliance.staff');
            Route::post('clients/{client}/import-policy', [ImportPolicyController::class, 'store'])->name('compliance.import-policy');
            Route::post('clients/{client}/evidence-policy', [EvidencePolicyController::class, 'store'])->name('compliance.evidence-policy');
            Route::post('clients/{client}/evidence/{evidence}/hold', [EvidencePolicyController::class, 'hold'])->name('compliance.evidence-hold');
            Route::post('clients/{client}/imports/{importBatch}/hold', [ImportPolicyController::class, 'hold'])->name('compliance.import-hold');
            Route::delete('clients/{client}/staff/{user}', [ComplianceController::class, 'removeStaff'])->name('compliance.staff.remove');
        });
        Route::get('reports', ReportController::class)->name('reports.index');

        Route::get('requests/export', [EnquiryController::class, 'export'])->name('requests.export');
        Route::resource('requests', EnquiryController::class)
            ->parameters(['requests' => 'enquiry']);
        Route::post('requests/{enquiry}/activity', [EnquiryController::class, 'activity'])
            ->name('requests.activity');
        Route::post('requests/{enquiry}/convert', [EnquiryController::class, 'convert'])
            ->name('requests.convert');

        Route::get('clients/export', [ClientController::class, 'export'])->name('clients.export');
        Route::get('conversations', [AdminConversationController::class, 'index'])->name('conversations.index');
        Route::get('conversations/{thread}', [AdminConversationController::class, 'show'])->name('conversations.show');
        Route::post('conversations/{thread}/reply', [AdminConversationController::class, 'reply'])->name('conversations.reply');
        Route::post('conversations/{thread}/resolve', [AdminConversationController::class, 'resolve'])->name('conversations.resolve');
        Route::post('conversations/{thread}/reopen', [AdminConversationController::class, 'reopen'])->name('conversations.reopen');
        Route::resource('clients', ClientController::class);
        Route::post('clients/{client}/activity', [ClientActivityController::class, 'store'])->name('clients.activity.store');
        Route::post('clients/{client}/contacts', [ClientContactController::class, 'store'])->name('clients.contacts.store');
        Route::patch('clients/{client}/contacts/{contact}', [ClientContactController::class, 'update'])->name('clients.contacts.update');
        Route::delete('clients/{client}/contacts/{contact}', [ClientContactController::class, 'destroy'])->name('clients.contacts.destroy');
        Route::middleware('admin.role')->group(function (): void {
            Route::post('clients/{client}/portal-users', [ClientPortalAccessController::class, 'store'])->name('clients.portal-users.store');
            Route::patch('clients/{client}/portal-users/{clientUser}', [ClientPortalAccessController::class, 'update'])->name('clients.portal-users.update');
            Route::post('clients/{client}/portal-users/{clientUser}/rotate', [ClientPortalAccessController::class, 'rotate'])->name('clients.portal-users.rotate');
            Route::post('clients/{client}/portal-users/{clientUser}/resend', [ClientPortalAccessController::class, 'resend'])->name('clients.portal-users.resend');
            Route::post('clients/{client}/portal-users/{clientUser}/toggle', [ClientPortalAccessController::class, 'toggle'])->name('clients.portal-users.toggle');
        });
        Route::get('clients/{client}/engagements/create', [EngagementController::class, 'create'])
            ->name('clients.engagements.create');
        Route::post('clients/{client}/engagements', [EngagementController::class, 'store'])
            ->name('clients.engagements.store');
        Route::get('engagements/{engagement}/edit', [EngagementController::class, 'edit'])
            ->name('engagements.edit');
        Route::get('engagements/{engagement}', [EngagementController::class, 'show'])
            ->name('engagements.show');
        Route::patch('engagements/{engagement}', [EngagementController::class, 'update'])
            ->name('engagements.update');
        Route::post('engagements/{engagement}/close', [EngagementController::class, 'close'])
            ->name('engagements.close');
        Route::post('engagements/{engagement}/reopen', [EngagementController::class, 'reopen'])
            ->name('engagements.reopen');
        Route::post('engagements/{engagement}/milestones', [EngagementMilestoneController::class, 'store'])
            ->name('engagements.milestones.store');
        Route::patch('engagements/{engagement}/milestones/{milestone}', [EngagementMilestoneController::class, 'update'])
            ->name('engagements.milestones.update');
        Route::delete('engagements/{engagement}/milestones/{milestone}', [EngagementMilestoneController::class, 'destroy'])
            ->name('engagements.milestones.destroy');
        Route::post('engagements/{engagement}/deliverables', [EngagementDeliverableController::class, 'store'])
            ->name('engagements.deliverables.store');
        Route::patch('engagements/{engagement}/deliverables/{deliverable}', [EngagementDeliverableController::class, 'update'])
            ->name('engagements.deliverables.update');
        Route::delete('engagements/{engagement}/deliverables/{deliverable}', [EngagementDeliverableController::class, 'destroy'])
            ->name('engagements.deliverables.destroy');
        Route::post('engagements/{engagement}/deliverables/{deliverable}/documents', [AdminDocumentVersionController::class, 'store'])->middleware('throttle:20,1')
            ->name('engagements.deliverables.documents.store');
        Route::post('engagements/{engagement}/deliverables/{deliverable}/documents/{version}/current', [AdminDocumentVersionController::class, 'makeCurrent'])
            ->name('engagements.deliverables.documents.current');
        Route::get('documents/{version}/preview', [AdminDocumentVersionController::class, 'preview'])->name('documents.preview');
        Route::get('documents/{version}/download', [AdminDocumentVersionController::class, 'download'])->name('documents.download');
        Route::middleware('admin.role')->group(function (): void {
            Route::get('website/landing', [LandingPageController::class, 'edit'])->name('landing.edit');
            Route::patch('website/landing', [LandingPageController::class, 'update'])->name('landing.update');
            Route::resource('pages', PageController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
            Route::resource('services', AdminServiceController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
            Route::resource('frameworks', AdminFrameworkController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
            Route::get('site-settings', [SiteSettingController::class, 'edit'])->name('site-settings.edit');
            Route::patch('site-settings', [SiteSettingController::class, 'update'])->name('site-settings.update');
            Route::get('team', [TeamController::class, 'index'])->name('team.index');
            Route::post('team', [TeamController::class, 'store'])->name('team.store');
            Route::patch('team/{user}', [TeamController::class, 'update'])->name('team.update');
            Route::post('team/{user}/toggle', [TeamController::class, 'toggle'])->name('team.toggle');
            Route::get('governance/audit', [AuditLogController::class, 'index'])->name('governance.audit');
            Route::get('governance/email', [EmailDeliveryLogController::class, 'index'])->name('governance.email');
        });
    });

Route::post('/enquiries', [SiteController::class, 'storeEnquiry'])->middleware('throttle:10,1')->name('site.enquiries.store');
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/services', [ServiceController::class, 'index'])->name('site.services');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('site.service');
Route::get('/frameworks', [FrameworkController::class, 'index'])->name('site.standards');
Route::get('/frameworks/{slug}', [FrameworkController::class, 'show'])->name('site.framework');
Route::get('/{slug}', [SiteController::class, 'show'])
    ->where('slug', '^(?!admin(?:/|$)|portal(?:/|$)|enquiries(?:/|$)|frameworks(?:/|$)|up(?:/|$)).*$')
    ->name('site.page');
