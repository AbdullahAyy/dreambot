<?php

use App\Http\Controllers\BotController;
use App\Http\Controllers\IyzicoWebhookController;
use App\Http\Controllers\OfferTemplateController;
use App\Http\Controllers\Panel\DashboardController as PanelDashboardController;
use App\Http\Controllers\Panel\PackageController;
use App\Http\Controllers\Panel\ProfileController as PanelProfileController;
use App\Http\Controllers\Panel\ReportController as PanelReportController;
use App\Http\Controllers\Panel\SessionController as PanelSessionController;
use App\Http\Controllers\Panel\SubscriptionController as PanelSubscriptionController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionFlowController;
use App\Http\Controllers\SignedUploadDownloadController;
use App\Http\Controllers\Superadmin\AccountController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\ErrorLogController;
use App\Http\Controllers\Superadmin\IntegrationSettingController;
use App\Http\Controllers\Superadmin\PlanController as SuperadminPlanController;
use App\Http\Controllers\Superadmin\SiteSettingController;
use App\Http\Controllers\Superadmin\TranslationController;
use App\Http\Controllers\Superadmin\UserController as SuperadminUserController;
use App\Http\Controllers\TwoFactorAuthenticationController;
use App\Http\Controllers\WidgetTextController;
use App\Models\Plan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
    ]);
});

Route::get('/dashboard', function () {
    return Auth::user()->isSuperadmin()
        ? redirect()->route('superadmin.dashboard')
        : redirect()->route('panel.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// iyzico Checkout Form'un (3D Secure dahil) döndüğü callback — oturumsuz
// gelebilir, bkz. bootstrap/app.php CSRF istisnası.
Route::match(['get', 'post'], 'payment/iyzico/callback', [PaymentCallbackController::class, 'iyzicoCheckout'])
    ->name('subscription.callback');

// Faz 3b (B4): iyzico bildirimleri. İmza IyzicoWebhookController'da doğrulanır.
Route::post('payment/iyzico/webhook', IyzicoWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('subscription.webhook');

// Faz 2.4: özel dosyaların süreli, imzalı indirme bağlantısı (yerel disk).
Route::get('files/download', SignedUploadDownloadController::class)
    ->middleware(['signed', 'throttle:downloads'])
    ->name('uploads.download');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/profile/two-factor', [TwoFactorAuthenticationController::class, 'enable'])->name('two-factor.enable');
    Route::get('/profile/two-factor/setup', [TwoFactorAuthenticationController::class, 'setup'])->name('two-factor.setup');
    Route::post('/profile/two-factor/confirm', [TwoFactorAuthenticationController::class, 'confirm'])->name('two-factor.confirm');
    Route::get('/profile/two-factor/recovery-codes', [TwoFactorAuthenticationController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorAuthenticationController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes.regenerate');

    Route::middleware('password.confirm')->delete('/profile/two-factor', [TwoFactorAuthenticationController::class, 'disable'])->name('two-factor.disable');
});

Route::middleware(['auth', 'verified', 'role:user', 'onboarding.complete'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {
        Route::get('/dashboard', [PanelDashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [PanelProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [PanelProfileController::class, 'update'])->name('profile.update');

        Route::get('reports', [PanelReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/pdf', [PanelReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/export/excel', [PanelReportController::class, 'exportExcel'])->name('reports.export.excel');

        Route::get('sessions', [PanelSessionController::class, 'index'])->name('sessions.index');
        Route::get('sessions/export/excel', [PanelSessionController::class, 'exportExcel'])->name('sessions.export.excel');
        Route::get('sessions/{session}', [PanelSessionController::class, 'show'])->name('sessions.show');
        Route::get('sessions/{session}/export/pdf', [PanelSessionController::class, 'exportPdf'])->name('sessions.export.pdf');
        Route::get('sessions/{session}/answers/{answer}/download', [PanelSessionController::class, 'downloadAnswer'])->name('sessions.answers.download');

        Route::get('subscription', [PanelSubscriptionController::class, 'show'])->name('subscription.show');
        Route::get('subscription/checkout', [PanelSubscriptionController::class, 'checkout'])->name('subscription.checkout');
        Route::post('subscription/checkout', [PanelSubscriptionController::class, 'startCheckout'])->name('subscription.checkout.start');
        Route::post('subscription/cancel', [PanelSubscriptionController::class, 'cancel'])->name('subscription.cancel');
        Route::post('subscription/resume', [PanelSubscriptionController::class, 'resume'])->name('subscription.resume');
        Route::get('subscription/card', [PanelSubscriptionController::class, 'card'])->name('subscription.card');
        Route::post('subscription/card', [PanelSubscriptionController::class, 'startCardUpdate'])->name('subscription.card.start');
        Route::get('subscription/change', [PanelSubscriptionController::class, 'previewChange'])->name('subscription.change');
        Route::post('subscription/change', [PanelSubscriptionController::class, 'change'])->name('subscription.change.store');
        Route::delete('subscription/change', [PanelSubscriptionController::class, 'cancelChange'])->name('subscription.change.cancel');

        Route::resource('packages', PackageController::class)->except(['show']);
    });

Route::middleware(['auth', 'verified', 'role:superadmin', 'superadmin.2fa'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');

        Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');

        Route::get('users', [SuperadminUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [SuperadminUserController::class, 'create'])->name('users.create');
        Route::post('users', [SuperadminUserController::class, 'store'])->name('users.store');
        Route::delete('users/{user}', [SuperadminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');

        Route::get('integrations', [IntegrationSettingController::class, 'edit'])->name('integrations.edit');
        Route::put('integrations', [IntegrationSettingController::class, 'update'])->name('integrations.update');

        Route::get('error-logs', [ErrorLogController::class, 'index'])->name('error-logs.index');
        Route::post('error-logs/clear', [ErrorLogController::class, 'clear'])->name('error-logs.clear');

        Route::get('translations', [TranslationController::class, 'index'])->name('translations.index');
        Route::put('translations', [TranslationController::class, 'update'])->name('translations.update');

        Route::resource('plans', SuperadminPlanController::class)->except(['show']);
    });

// Bot ayarları ve soru akışı editörü: hem normal kullanıcı hem superadmin
// erişebilir, gerçek yetkilendirme route middleware'i yerine BotPolicy
// üzerinden yapılır (bir kullanıcı sadece kendi bot'una, superadmin her
// bot'a erişebilir — bkz. Faz 1.3 / R1 revizyonu).
Route::middleware(['auth', 'verified', 'onboarding.complete', 'superadmin.2fa'])->group(function () {
    Route::get('bots/{bot}/edit', [BotController::class, 'edit'])->name('bots.edit');
    Route::patch('bots/{bot}', [BotController::class, 'update'])->name('bots.update');
    Route::patch('bots/{bot}/toggle-active', [BotController::class, 'toggleActive'])->name('bots.toggle-active');

    Route::get('bots/{bot}/flow', [QuestionFlowController::class, 'edit'])->name('bots.flow.edit');
    Route::post('bots/{bot}/flow/publish', [QuestionFlowController::class, 'publish'])->name('bots.flow.publish');

    Route::get('bots/{bot}/offer-template', [OfferTemplateController::class, 'edit'])->name('bots.offer-template.edit');
    Route::put('bots/{bot}/offer-template', [OfferTemplateController::class, 'update'])->name('bots.offer-template.update');
    Route::post('bots/{bot}/offer-template/preview', [OfferTemplateController::class, 'preview'])->name('bots.offer-template.preview');
    Route::post('bots/{bot}/offer-template/generate', [OfferTemplateController::class, 'generateHtml'])->name('bots.offer-template.generate');

    Route::get('bots/{bot}/widget-texts', [WidgetTextController::class, 'edit'])->name('bots.widget-texts.edit');
    Route::put('bots/{bot}/widget-texts', [WidgetTextController::class, 'update'])->name('bots.widget-texts.update');

    Route::post('flows/{flow}/questions', [QuestionController::class, 'store'])->name('flows.questions.store');
    Route::patch('questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::delete('questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('flows/{flow}/questions/reorder', [QuestionController::class, 'reorder'])->name('flows.questions.reorder');
    Route::post('flows/{flow}/questions/suggest', [QuestionController::class, 'suggest'])->name('flows.questions.suggest');
});

require __DIR__.'/auth.php';
