<?php

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FiscalSettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NFeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\CoraWebhookController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SuperAdmin\SuperAdminController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UpgradeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserInviteController;
use App\Http\Controllers\WebhookEndpointController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AsaasWebhookController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/api-docs', fn() => response(file_get_contents(public_path('api-docs.html')), 200, ['Content-Type' => 'text/html']))->name('api.docs');

Route::get('/offline', fn() => view('offline'))->name('offline');

// Webhook Asaas — público (sem autenticação)
Route::post('/webhook/asaas/{companySlug}', [AsaasWebhookController::class, 'handle'])->name('webhook.asaas');

Route::get('/', [LandingController::class, 'index'])->name('landing');

// Páginas legais (públicas, sem autenticação)
Route::get('/privacidade', fn () => view('legal.privacidade'))->name('privacidade');
Route::get('/termos',      fn () => view('legal.termos'))->name('termos');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.post');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.post');
});

// 2FA — verificação pós-login (sem auth completo, sessão temporária)
Route::get('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
Route::post('/two-factor/validate', [TwoFactorController::class, 'validateCode'])->name('two-factor.validate');

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Onboarding
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');

    // Upgrade / Assinatura
    // A tela de planos fica visível a qualquer papel (é para onde o usuário é
    // redirecionado quando o trial acaba/empresa está bloqueada — um vendedor
    // ou gerente precisa conseguir ver que precisa pedir upgrade ao admin).
    // As ações que mexem em cobrança de verdade continuam só para admin.
    Route::get('/upgrade', [UpgradeController::class, 'index'])->name('upgrade');
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::get('/upgrade/assinatura', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::get('/upgrade/assinar', [SubscriptionController::class, 'confirm'])->name('subscription.confirm');
        Route::post('/upgrade/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
        Route::get('/upgrade/fatura/{invoice}', [SubscriptionController::class, 'invoice'])->name('subscription.invoice');
        Route::get('/upgrade/fatura/{invoice}/status', [SubscriptionController::class, 'invoiceStatus'])->name('subscription.invoice.status');
        Route::post('/upgrade/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
        Route::post('/upgrade/reactivate', [SubscriptionController::class, 'reactivate'])->name('subscription.reactivate');
    });

    Route::middleware(['two-factor', 'trial'])->group(function () {

        // Home (página inicial pós-login)
        Route::get('/home', [HomeController::class, 'index'])->name('home');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // 2FA Setup
        Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.index');
        Route::post('/two-factor/enable', [TwoFactorController::class, 'confirm'])->name('two-factor.enable');
        Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

        // Company Settings / Fiscal Settings — somente admin
        Route::middleware('role:admin,superadmin')->group(function () {
            Route::get('/settings/company',         [CompanyProfileController::class, 'edit'])->name('settings.company');
            Route::patch('/settings/company',       [CompanyProfileController::class, 'update'])->name('settings.company.update');
            Route::post('/settings/asaas',          [CompanyProfileController::class, 'updateAsaas'])->name('settings.asaas.update');
            Route::delete('/settings/company/logo', [CompanyProfileController::class, 'destroyLogo'])->name('settings.company.logo.destroy');

            Route::get('/settings/fiscal',   [FiscalSettingsController::class, 'edit'])->name('settings.fiscal');
            Route::patch('/settings/fiscal', [FiscalSettingsController::class, 'update'])->name('settings.fiscal.update');
        });

        // NF-e
        Route::get('/nfes',                        [NFeController::class, 'index'])->name('nfes.index');
        Route::get('/nfes/{nfe}',                  [NFeController::class, 'show'])->name('nfes.show');
        Route::post('/nfes/{sale}/emitir',         [NFeController::class, 'emitir'])->name('nfes.emitir');
        Route::post('/nfes/{nfe}/consultar',       [NFeController::class, 'consultar'])->name('nfes.consultar');
        Route::post('/nfes/{nfe}/cancelar',        [NFeController::class, 'cancelar'])->name('nfes.cancelar');
        Route::post('/nfes/{nfe}/carta-correcao',  [NFeController::class, 'cartaCorrecao'])->name('nfes.carta-correcao');
        Route::get('/nfes/{nfe}/xml',              [NFeController::class, 'downloadXml'])->name('nfes.xml');
        Route::get('/nfes/{nfe}/danfe',            [NFeController::class, 'downloadDanfe'])->name('nfes.danfe');

        // Sales
        Route::resource('sales', SaleController::class);
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
        Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.status');
        Route::get('/sales/{sale}/nf', [SaleController::class, 'invoice'])->name('sales.nf');
        Route::get('/sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
        Route::post('/sales/{id}/restore', [SaleController::class, 'restore'])->name('sales.restore');
        Route::delete('/sales/{id}/force-destroy', [SaleController::class, 'forceDestroy'])->name('sales.force-destroy');

        // Orçamentos
        Route::resource('quotes', QuoteController::class)->except(['edit', 'update']);
        Route::patch('/quotes/{quote}/status',  [QuoteController::class, 'updateStatus'])->name('quotes.status');
        Route::post('/quotes/{quote}/convert',  [QuoteController::class, 'convert'])->name('quotes.convert');
        Route::get('/quotes/{quote}/pdf',       [QuoteController::class, 'pdf'])->name('quotes.pdf');

        // Customers
        Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
        Route::resource('customers', CustomerController::class);

        // Returns
        Route::resource('returns', SaleReturnController::class);
        Route::get('returns/{sale}/items', [SaleReturnController::class, 'items'])->name('returns.items');

        // Módulos de gestão (Estoque/Compras/Financeiro/Relatórios) — gerente ou admin
        Route::middleware('role:admin,superadmin,gerente')->group(function () {

        // Suppliers
        Route::resource('suppliers', SupplierController::class);

        // Purchase Orders
        Route::resource('purchase-orders', PurchaseOrderController::class);
        Route::post('/purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receive'])
            ->name('purchase-orders.receive');

        // Products & Categories
        Route::get('/products/import',          [ProductController::class, 'importIndex'])->name('products.import');
        Route::post('/products/import',         [ProductController::class, 'import'])->name('products.import.store');
        Route::get('/products/import/template', [ProductController::class, 'importTemplate'])->name('products.import.template');
        Route::resource('products', ProductController::class);
        Route::resource('categories', CategoryController::class);

        // Stock — rota de reset ANTES do resource para não ser capturada pelo {stockMovement}
        Route::delete('/stock/reset-all', [StockMovementController::class, 'resetAll'])->name('stock.reset-all');
        Route::resource('stock', StockMovementController::class)->parameters(['stock' => 'stockMovement']);

        // Financial
        Route::resource('bills', BillController::class);
        Route::post('/bills/{bill}/pay',         [BillController::class, 'pay'])->name('bills.pay');
        Route::post('/bills/bulk-pay',           [BillController::class, 'bulkPay'])->name('bills.bulk-pay');
        Route::get('/bills/{bill}/pdf',          [BillController::class, 'pdf'])->name('bills.pdf');
        Route::post('/receivables/bulk-receive', [ReceivableController::class, 'bulkReceive'])->name('receivables.bulk-receive');
        Route::resource('receivables', ReceivableController::class);
        Route::post('/receivables/{receivable}/receive', [ReceivableController::class, 'receive'])->name('receivables.receive');
        Route::patch('/receivables/{receivable}/cancel', [ReceivableController::class, 'cancel'])->name('receivables.cancel');
        Route::get('/receivables/{receivable}/pdf',      [ReceivableController::class, 'pdf'])->name('receivables.pdf');

        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');

            Route::get('/profitability',     [ReportController::class, 'profitability'])->name('profitability');
            Route::get('/profitability/pdf', [ReportController::class, 'profitabilityPdf'])->name('profitability.pdf');
            Route::get('/profitability/csv', [ReportController::class, 'profitabilityCsv'])->name('profitability.csv');

            Route::get('/top-products',     [ReportController::class, 'topProducts'])->name('top-products');
            Route::get('/top-products/pdf', [ReportController::class, 'topProductsPdf'])->name('top-products.pdf');
            Route::get('/top-products/csv', [ReportController::class, 'topProductsCsv'])->name('top-products.csv');

            Route::get('/purchases',     [ReportController::class, 'purchases'])->name('purchases');
            Route::get('/purchases/pdf', [ReportController::class, 'purchasesPdf'])->name('purchases.pdf');
            Route::get('/purchases/csv', [ReportController::class, 'purchasesCsv'])->name('purchases.csv');

            Route::get('/sales',     [ReportController::class, 'sales'])->name('sales');
            Route::get('/sales/pdf', [ReportController::class, 'salesPdf'])->name('sales.pdf');
            Route::get('/sales/csv', [ReportController::class, 'salesCsv'])->name('sales.csv');

            Route::get('/returns',     [ReportController::class, 'returns'])->name('returns');
            Route::get('/returns/pdf', [ReportController::class, 'returnsPdf'])->name('returns.pdf');
            Route::get('/returns/csv', [ReportController::class, 'returnsCsv'])->name('returns.csv');

            Route::get('/financial',     [ReportController::class, 'financial'])->name('financial');
            Route::get('/financial/pdf', [ReportController::class, 'financialPdf'])->name('financial.pdf');
            Route::get('/financial/csv', [ReportController::class, 'financialCsv'])->name('financial.csv');

            Route::get('/stock',     [ReportController::class, 'stock'])->name('stock');
            Route::get('/stock/pdf', [ReportController::class, 'stockPdf'])->name('stock.pdf');
            Route::get('/stock/csv', [ReportController::class, 'stockCsv'])->name('stock.csv');

            Route::get('/suppliers',     [ReportController::class, 'suppliers'])->name('suppliers');
            Route::get('/suppliers/pdf', [ReportController::class, 'suppliersPdf'])->name('suppliers.pdf');
            Route::get('/suppliers/csv', [ReportController::class, 'suppliersCsv'])->name('suppliers.csv');

            Route::get('/bills',     [ReportController::class, 'bills'])->name('bills');
            Route::get('/bills/pdf', [ReportController::class, 'billsPdf'])->name('bills.pdf');
            Route::get('/bills/csv', [ReportController::class, 'billsCsv'])->name('bills.csv');
        });

        }); // end middleware('role:admin,superadmin,gerente')

        // Notifications
        Route::get('/notifications',                              [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread',                       [NotificationController::class, 'unread'])->name('notifications.unread');
        Route::post('/notifications/mark-all-read',               [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read',         [NotificationController::class, 'markRead'])->name('notifications.mark-read');
        Route::delete('/notifications/{notification}',            [NotificationController::class, 'destroy'])->name('notifications.destroy');

        // Company Profile / API Tokens / Webhooks / Users — somente admin
        Route::middleware('role:admin,superadmin')->group(function () {
            // Company Profile
            Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
            Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');

            // API Tokens
            Route::get('/settings/api',                   [ApiTokenController::class, 'index'])->name('settings.api');
            Route::post('/settings/api/tokens',           [ApiTokenController::class, 'store'])->name('settings.api.tokens.store');
            Route::delete('/settings/api/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('settings.api.tokens.destroy');

            // Webhooks
            Route::resource('webhooks', WebhookEndpointController::class);

            // Users
            Route::resource('users', UserController::class);
            Route::post('/users/{user}/resend-invite',  [UserInviteController::class, 'resend'])->name('users.resend-invite');
            Route::post('/users/{user}/invite',         [UserInviteController::class, 'send'])->name('users.invite.send');
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        });

        // Sair do modo suporte
        Route::post('/superadmin/leave-impersonate', [SuperAdminController::class, 'leaveImpersonate'])->name('admin.leave-impersonate');

        // Super Admin
        Route::middleware('superadmin')->prefix('superadmin')->name('admin.')->group(function () {
            Route::get('/',          [SuperAdminController::class, 'index'])->name('index');

            Route::post('/companies/{company}/impersonate',  [SuperAdminController::class, 'impersonate'])->name('companies.impersonate');
            Route::patch('/companies/{company}/toggle',      [SuperAdminController::class, 'toggleCompany'])->name('companies.toggle');
            Route::patch('/companies/{company}/plan',        [SuperAdminController::class, 'changePlan'])->name('companies.plan');
            Route::delete('/companies/{company}/reset-stock',[SuperAdminController::class, 'resetStock'])->name('companies.reset-stock');
            Route::delete('/companies/{company}',            [SuperAdminController::class, 'destroyCompany'])->name('companies.destroy');
        });

    }); // end middleware(['two-factor', 'trial'])

}); // end middleware('auth')

// Webhook da Cora — pagamento das assinaturas (sem auth; protegido por token na URL)
Route::post('/cora/webhook/{token}', CoraWebhookController::class)->name('cora.webhook');
