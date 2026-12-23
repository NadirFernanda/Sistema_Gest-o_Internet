<?php

use Illuminate\Support\Facades\Route;

// ─── DEV-ONLY autologin (never active in production) ─────────────────────────
if (app()->environment('local')) {
    Route::get('/dev-autologin/{email?}', function (\Illuminate\Http\Request $request, string $email = 'agente@teste.ao') {
        $app = \App\Models\ResellerApplication::where('email', $email)
            ->where('status', 'approved')
            ->firstOrFail();
        $request->session()->put('reseller_id', $app->id);
        return redirect('/painel-revendedor')
            ->with('success', "DEV: logado como {$app->full_name} ({$app->email})");
    });
}
// ─────────────────────────────────────────────────────────────────────────────
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AutovendaOrderAdminController;
use App\Http\Controllers\Admin\InstallationAppointmentAdminController;
use App\Http\Controllers\Admin\NetworkSettingsAdminController;
use App\Http\Controllers\Admin\ResellerAdminController;
use App\Http\Controllers\Admin\ResellerPurchaseAdminController;
use App\Http\Controllers\Admin\ProductAdminController;
use App\Http\Controllers\Admin\EquipmentOrderAdminController;
use App\Http\Controllers\Admin\SiteStatsAdminController;
use App\Http\Controllers\Admin\VoucherPlanAdminController;
use App\Http\Controllers\Admin\GpoReconciliationController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\AdTrackingController;
use App\Http\Controllers\FamilyPlanPaymentController;
use App\Http\Controllers\FamilyPlanRequestController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\InstallationAppointmentController;
use App\Http\Controllers\ResellerPanelController;

Route::get('/', function () {
    return app(\App\Http\Controllers\StorefrontController::class)->index();
});
Route::get('/imagens-carrossel/{slide}', [\App\Http\Controllers\StorefrontController::class, 'heroImage'])->name('hero-slides.image');

// Proxy endpoints — loja → SG (necessários em todos os ambientes)
Route::get('/sg/plans', [\App\Http\Controllers\StoreProxyController::class, 'plans']);
Route::get('/sg/plan-templates', [\App\Http\Controllers\StoreProxyController::class, 'planTemplates']);
Route::post('/api/internal/bust-plan-cache', [\App\Http\Controllers\StoreProxyController::class, 'bustPlanCache'])->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/sg/equipment-catalog', [\App\Http\Controllers\StoreProxyController::class, 'equipmentCatalog']);
Route::post('/sg/orders/sync', [\App\Http\Controllers\StoreProxyController::class, 'sendOrder'])->middleware('throttle:10,1');
Route::get('/sg/active-clients', [\App\Http\Controllers\StoreProxyController::class, 'activeClients']);
Route::get('/store/live-stats', [\App\Http\Controllers\StorefrontController::class, 'liveStats'])->middleware('throttle:30,1')->name('store.live-stats');
Route::get('/ads/{campaign}/image', [AdTrackingController::class, 'image'])
    ->whereNumber('campaign')
    ->name('ads.image');
Route::get('/ads/sol/{campaign}/image', [AdTrackingController::class, 'solImage'])
    ->whereNumber('campaign')
    ->name('ads.sol-image')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ]);
Route::post('/ads/{campaign}/impression', [AdTrackingController::class, 'impression'])
    ->middleware('throttle:60,1')
    ->whereNumber('campaign')
    ->name('ads.impression');
Route::get('/ads/{campaign}/click', [AdTrackingController::class, 'click'])
    ->middleware('throttle:60,1')
    ->whereNumber('campaign')
    ->name('ads.click');
Route::get('/ads/sol/{campaign}/impression/{nonce}', [AdTrackingController::class, 'solImpression'])
    ->middleware(['signed:relative', 'throttle:60,1'])
    ->whereNumber('campaign')
    ->where('nonce', '[a-f0-9]{64}')
    ->name('ads.sol-impression')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ]);
Route::get('/ads/sol/{campaign}/click/{nonce}', [AdTrackingController::class, 'solClick'])
    ->middleware(['signed:relative', 'throttle:60,1'])
    ->whereNumber('campaign')
    ->where('nonce', '[a-f0-9]{64}')
    ->name('ads.sol-click')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ]);

Route::get('/publicidade/portal-wifi', [\App\Http\Controllers\PublicWifiAdController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('ads.portal-wifi')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ]);
Route::get('/publicidade/campanha/{campaign}', [\App\Http\Controllers\PublicWifiAdController::class, 'showOwnCampaign'])
    ->whereNumber('campaign')
    ->name('ads.own-campaign');

// Storefront routes
Route::get('/plan/{id}', [\App\Http\Controllers\StorefrontController::class, 'show']);
// Checkout rápido pode receber o plano pela URL ou por query string ?plan=
Route::get('/checkout/{plan?}', [\App\Http\Controllers\StorefrontController::class, 'checkout'])->name('store.checkout');
Route::post('/checkout', [\App\Http\Controllers\StorefrontController::class, 'processCheckout'])->middleware('throttle:10,1')->name('store.checkout.process');
Route::get('/checkout/confirmacao/{order}', [\App\Http\Controllers\StorefrontController::class, 'checkoutConfirm'])->name('store.checkout.confirm');

// EMIS GPO (webframe: cartão + Multicaixa Express) — planos individuais
// POST /webhooks/gpo* são CSRF-exempt (ver bootstrap/app.php)
Route::get('/pagar/gpo/{order}', [\App\Http\Controllers\GpoController::class, 'show'])->name('gpo.show');
Route::get('/pagar/gpo/{order}/status', [\App\Http\Controllers\GpoController::class, 'status'])->middleware('throttle:60,1')->name('gpo.status');
Route::post('/webhooks/gpo', [\App\Http\Controllers\GpoController::class, 'callback'])->middleware('throttle:30,1')->name('webhooks.gpo');
Route::post('/webhooks/gpo/reseller', [\App\Http\Controllers\GpoController::class, 'resellerCallback'])->middleware('throttle:30,1')->name('webhooks.gpo.reseller');
Route::post('/webhooks/gpo/maintenance', [\App\Http\Controllers\GpoController::class, 'maintenanceCallback'])->middleware('throttle:30,1')->name('webhooks.gpo.maintenance');


// Planos Familiares & Empresariais — checkout com identificação do cliente
// (NÃO confundir com individual plans — ver StorefrontController / autovenda_orders)
Route::get('/solicitar-plano', [FamilyPlanRequestController::class, 'show'])->name('family.request.show');
Route::post('/solicitar-plano', [FamilyPlanRequestController::class, 'store'])->middleware('throttle:5,1')->name('family.request.store');
// NOTA: não usar /checkout/* — esse prefixo é roteado pelo nginx para o SG (Sistema de Gestão)
Route::post('/cliente-lookup', [FamilyPlanRequestController::class, 'lookup'])->middleware('throttle:30,1')->name('family.request.lookup');

// Pagamento dos planos familiares/empresariais
// POST /payment/familia/webhook é CSRF-exempt (ver bootstrap/app.php)
Route::get('/pagar-plano/{id}', [FamilyPlanPaymentController::class, 'show'])
    ->middleware('signed')
    ->name('family.payment.show');
Route::post('/payment/familia/webhook', [FamilyPlanPaymentController::class, 'webhook'])->middleware('throttle:30,1')->name('family.payment.webhook');
Route::get('/payment/familia/simular/{id}', [FamilyPlanPaymentController::class, 'simulateSuccess'])->name('family.payment.simulate');

// Pagamento GPO para planos familiares/empresariais/institucionais
Route::get('/pagar-plano-gpo/{id}', [FamilyPlanPaymentController::class, 'showGpo'])->name('family.payment.gpo');
Route::get('/pagar-plano-gpo/{id}/status', [FamilyPlanPaymentController::class, 'gpoStatus'])->middleware('throttle:60,1')->name('family.payment.gpo.status');
Route::get('/pagar-plano-gpo/{id}/confirmar', [FamilyPlanPaymentController::class, 'gpoConfirm'])->name('family.payment.gpo.confirm');
Route::post('/pagar-plano-gpo/{id}/cancelar', [FamilyPlanPaymentController::class, 'gpoCancel'])->name('family.payment.gpo.cancel');
Route::post('/webhooks/gpo/family', [FamilyPlanPaymentController::class, 'gpoCallback'])->name('webhooks.gpo.family');

// Módulo Revendedor - página de adesão
Route::get('/quero-ser-revendedor', [\App\Http\Controllers\ResellerController::class, 'showForm'])->name('reseller.apply');
Route::post('/quero-ser-revendedor', [\App\Http\Controllers\ResellerController::class, 'submit'])->middleware('throttle:2,1')->name('reseller.apply.submit');
Route::get('/quero-ser-revendedor/obrigado', [\App\Http\Controllers\ResellerController::class, 'thankYou'])->name('reseller.apply.thankyou');

// Área do Revendedor (pós-aprovação)
Route::get('/painel-revendedor', [ResellerPanelController::class, 'index'])->name('reseller.panel');
Route::post('/painel-revendedor/login', [ResellerPanelController::class, 'login'])->middleware('throttle:5,1')->name('reseller.panel.login');
Route::post('/painel-revendedor/verify', [ResellerPanelController::class, 'verify'])->middleware('throttle:10,1')->name('reseller.panel.verify');
Route::post('/painel-revendedor/logout', [ResellerPanelController::class, 'logout'])->name('reseller.panel.logout');
Route::post('/painel-revendedor/compras', [ResellerPanelController::class, 'storePurchase'])->middleware('throttle:10,1')->name('reseller.panel.purchase');
Route::get('/painel-revendedor/compras/{purchase}/csv', [ResellerPanelController::class, 'downloadCsv'])->middleware('throttle:30,1')->name('reseller.panel.purchase.csv');
Route::get('/painel-revendedor/compras/{purchase}/vouchers', [ResellerPanelController::class, 'downloadVouchers'])->middleware('throttle:30,1')->name('reseller.panel.purchase.vouchers');
Route::get('/painel-revendedor/compras/{purchase}/pdf', [ResellerPanelController::class, 'downloadPdf'])->middleware('throttle:20,1')->name('reseller.panel.purchase.pdf');
Route::get('/painel-revendedor/compras/{purchase}/codigos', [ResellerPanelController::class, 'showCodes'])->middleware('throttle:30,1')->name('reseller.panel.purchase.codes');
Route::post('/painel-revendedor/voucher/{wifiCode}/distribuir', [ResellerPanelController::class, 'distributeVoucher'])->name('reseller.voucher.distribute');
Route::post('/painel-revendedor/voucher/{wifiCode}/cancelar-distribuicao', [ResellerPanelController::class, 'undistributeVoucher'])->name('reseller.voucher.undistribute');

// Módulo de vendas do revendedor
Route::get('/painel-revendedor/vender', [ResellerPanelController::class, 'showSellPage'])->name('reseller.sell');
Route::post('/painel-revendedor/vender', [ResellerPanelController::class, 'processSale'])->name('reseller.sell.process');
Route::post('/painel-revendedor/vender/carrinho/adicionar', [ResellerPanelController::class, 'sellCartAdd'])->name('reseller.sell.cart.add');
Route::post('/painel-revendedor/vender/carrinho/adicionar-todos', [ResellerPanelController::class, 'sellCartAddAll'])->name('reseller.sell.cart.add.all');
Route::post('/painel-revendedor/vender/carrinho/remover', [ResellerPanelController::class, 'sellCartRemove'])->name('reseller.sell.cart.remove');
Route::post('/painel-revendedor/vender/carrinho/limpar', [ResellerPanelController::class, 'sellCartClear'])->name('reseller.sell.cart.clear');
Route::get('/painel-revendedor/historico-vendas', [ResellerPanelController::class, 'salesHistory'])->name('reseller.sales.history');
Route::get('/painel-revendedor/historico-vendas/{saleGroup}/pdf', [ResellerPanelController::class, 'downloadSalePdf'])->name('reseller.sales.pdf');

// Pagamento do carrinho do revendedor
Route::get('/painel-revendedor/pagamento', [ResellerPanelController::class, 'showPayment'])->name('reseller.panel.payment');
Route::post('/painel-revendedor/pagamento/confirmar', [ResellerPanelController::class, 'confirmPayment'])->name('reseller.panel.payment.confirm');
Route::post('/painel-revendedor/pagamento/cancelar', [ResellerPanelController::class, 'cancelPayment'])->name('reseller.panel.payment.cancel');
Route::get('/painel-revendedor/compras/{purchase}/retomar', [ResellerPanelController::class, 'resumePayment'])->name('reseller.panel.resume.payment');
Route::get('/painel-revendedor/pagamento/gpo', [ResellerPanelController::class, 'showGpoPayment'])->name('reseller.panel.payment.gpo');
Route::get('/painel-revendedor/pagamento/gpo/status', [ResellerPanelController::class, 'gpoStatus'])->middleware('throttle:60,1')->name('reseller.panel.payment.gpo.status');
Route::get('/painel-revendedor/pagamento/gpo/confirmar', [ResellerPanelController::class, 'gpoConfirm'])->name('reseller.panel.payment.gpo.confirm');

// Taxa de manutenção — pagamento pelo revendedor
Route::get('/painel-revendedor/taxa-manutencao', [ResellerPanelController::class, 'showMaintenanceGpoPayment'])->name('reseller.maintenance.payment');
Route::post('/painel-revendedor/taxa-manutencao/confirmar', [ResellerPanelController::class, 'confirmMaintenancePayment'])->name('reseller.maintenance.payment.confirm');
Route::get('/painel-revendedor/taxa-manutencao/gpo/status', [ResellerPanelController::class, 'maintenanceGpoStatus'])->middleware('throttle:60,1')->name('reseller.maintenance.gpo.status');
Route::get('/painel-revendedor/taxa-manutencao/gpo/confirmar', [ResellerPanelController::class, 'maintenanceGpoConfirm'])->name('reseller.maintenance.gpo.confirm');
Route::get('/painel-revendedor/compras/{purchase}/factura', [ResellerPanelController::class, 'downloadInvoice'])->name('reseller.panel.purchase.invoice');
Route::get('/painel-revendedor/taxa-manutencao/factura', [ResellerPanelController::class, 'downloadMaintenanceInvoice'])->name('reseller.maintenance.invoice');

// Equipa do Revendedor (sub-revendedores)
Route::get('/painel-revendedor/equipa', [\App\Http\Controllers\ResellerStaffController::class, 'index'])->name('reseller.staff.index');
Route::post('/painel-revendedor/equipa', [\App\Http\Controllers\ResellerStaffController::class, 'store'])->middleware('throttle:20,1')->name('reseller.staff.store');
Route::patch('/painel-revendedor/equipa/{staff}/toggle', [\App\Http\Controllers\ResellerStaffController::class, 'toggle'])->name('reseller.staff.toggle');
Route::post('/painel-revendedor/equipa/{staff}/pin', [\App\Http\Controllers\ResellerStaffController::class, 'resetPin'])->name('reseller.staff.pin');
Route::delete('/painel-revendedor/equipa/{staff}', [\App\Http\Controllers\ResellerStaffController::class, 'destroy'])->name('reseller.staff.destroy');

// Painel da Equipa (sub-revendedores)
Route::get('/painel-equipa', [\App\Http\Controllers\StaffPanelController::class, 'index'])->name('staff.panel');
Route::post('/painel-equipa/login', [\App\Http\Controllers\StaffPanelController::class, 'login'])->middleware('throttle:10,1')->name('staff.panel.login');
Route::post('/painel-equipa/logout', [\App\Http\Controllers\StaffPanelController::class, 'logout'])->name('staff.panel.logout');
Route::post('/painel-equipa/vender', [\App\Http\Controllers\StaffPanelController::class, 'sell'])->middleware('throttle:60,1')->name('staff.sell');

// Carrinho de vouchers do revendedor
Route::post('/painel-revendedor/carrinho/adicionar', [ResellerPanelController::class, 'cartAdd'])->name('reseller.cart.add');
Route::post('/painel-revendedor/carrinho/adicionar-todos', [ResellerPanelController::class, 'cartAddAll'])->name('reseller.cart.add.all');
Route::post('/painel-revendedor/carrinho/remover', [ResellerPanelController::class, 'cartRemove'])->name('reseller.cart.remove');
Route::post('/painel-revendedor/carrinho/limpar', [ResellerPanelController::class, 'cartClear'])->name('reseller.cart.clear');
Route::post('/painel-revendedor/checkout', [ResellerPanelController::class, 'checkout'])->middleware('throttle:10,1')->name('reseller.panel.checkout');

// Protótipo de callback de pagamento (para testes sem gateway real)
Route::get('/autovenda/callback/simulate/{order}', [\App\Http\Controllers\PaymentCallbackController::class, 'simulateSuccess'])
    ->name('autovenda.callback.simulate');

// Agendamento de instalação (Família, Empresa, Instituição)
Route::get('/agendar-instalacao', [InstallationAppointmentController::class, 'show'])->name('appointment.show');
Route::post('/agendar-instalacao', [InstallationAppointmentController::class, 'store'])->middleware('throttle:5,1')->name('appointment.store');

// Static page: Quem Somos
Route::view('/quem-somos', 'pages.about');
// Static page: Como Comprar
Route::view('/como-comprar', 'pages.how-to-buy');
// Páginas legais
Route::view('/terms', 'pages.termos')->name('legal.terms');
Route::view('/privacy', 'pages.privacidade')->name('legal.privacy');

// ── Loja de Equipamentos / Produtos ──────────────────────────────────────────
Route::get('/equipamentos', [EquipmentController::class, 'index'])->name('equipment.index');
Route::get('/carrinho', [EquipmentController::class, 'cart'])->name('equipment.cart');
Route::post('/carrinho/adicionar', [EquipmentController::class, 'addToCart'])->name('equipment.cart.add');
Route::post('/carrinho/remover', [EquipmentController::class, 'removeFromCart'])->name('equipment.cart.remove');
Route::post('/carrinho/limpar', [EquipmentController::class, 'clearCart'])->name('equipment.cart.clear');
Route::get('/equipamentos/checkout', [EquipmentController::class, 'checkout'])->name('equipment.checkout');
Route::post('/equipamentos/checkout', [EquipmentController::class, 'processCheckout'])->middleware('throttle:5,1')->name('equipment.checkout.process');
Route::get('/equipamentos/confirmacao/{id}', [EquipmentController::class, 'confirmation'])
    ->middleware('signed')
    ->name('equipment.confirmation');
// Must be last to avoid shadowing named routes above
Route::get('/equipamentos/{slug}', [EquipmentController::class, 'show'])->name('equipment.show');
// Área do Cliente (histórico de compras via e-mail + OTP)
Route::get('/minha-conta', [CustomerAccountController::class, 'index'])->name('account.index');
Route::post('/minha-conta/login', [CustomerAccountController::class, 'login'])->middleware('throttle:5,1')->name('account.login');
Route::post('/minha-conta/verify', [CustomerAccountController::class, 'verify'])->middleware('throttle:10,1')->name('account.verify');
Route::post('/minha-conta/logout', [CustomerAccountController::class, 'logout'])->name('account.logout');
Route::post('/minha-conta/orders/{order}/resend-email', [CustomerAccountController::class, 'resendEmail'])->middleware('throttle:5,1')->name('account.orders.resend-email');
Route::get('/minha-conta/orders/{order}/whatsapp', [CustomerAccountController::class, 'openWhatsapp'])->name('account.orders.whatsapp');

// Painel Administrativo da Loja (autovenda + revenda + equipamentos)
// Login/logout NÃO passam pelo middleware 'sg-admin' (ainda não autenticado).
Route::get('/admin/login', [AdminDashboardController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminDashboardController::class, 'processLogin'])->middleware('throttle:10,1')->name('admin.login.submit');
Route::post('/admin/logout', [AdminDashboardController::class, 'logout'])->name('admin.logout');

// Todas as restantes rotas admin requerem sessão válida.
Route::prefix('admin')->middleware('sg-admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/carrossel', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'index'])->name('admin.hero-slides.index');
    Route::get('/carrossel/criar', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'create'])->name('admin.hero-slides.create');
    Route::post('/carrossel', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'store'])->name('admin.hero-slides.store');
    Route::get('/carrossel/{slide}/editar', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'edit'])->name('admin.hero-slides.edit');
    Route::put('/carrossel/{slide}', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'update'])->name('admin.hero-slides.update');
    Route::delete('/carrossel/{slide}', [\App\Http\Controllers\Admin\HeroSlideAdminController::class, 'destroy'])->name('admin.hero-slides.destroy');
    Route::post('/anuncios/comercial/autorizar', [\App\Http\Controllers\Admin\CommercialAdsAccessController::class, 'store'])
        ->middleware('throttle:5,1')->name('admin.ads.commercial.authorize');
    Route::post('/anuncios/comercial/terminar', [\App\Http\Controllers\Admin\CommercialAdsAccessController::class, 'destroy'])
        ->name('admin.ads.commercial.revoke');
    Route::get('/anuncios', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'index'])->name('admin.ads.index');
    Route::get('/anuncios/criar', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'create'])->name('admin.ads.create');
    Route::post('/anuncios', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'store'])->name('admin.ads.store');
    Route::get('/anuncios/{campaign}/editar', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'edit'])->whereNumber('campaign')->name('admin.ads.edit');
    Route::get('/anuncios/{campaign}/imagem', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'image'])->whereNumber('campaign')->name('admin.ads.image');
    Route::put('/anuncios/{campaign}', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'update'])->whereNumber('campaign')->name('admin.ads.update');
    Route::delete('/anuncios/{campaign}', [\App\Http\Controllers\Admin\AdCampaignAdminController::class, 'destroy'])->whereNumber('campaign')->name('admin.ads.destroy');
    Route::get('/recargas', [AutovendaOrderAdminController::class, 'index'])->name('admin.autovenda.index');
    Route::get('/recargas/exportar', [AutovendaOrderAdminController::class, 'export'])->name('admin.autovenda.export');
    Route::post('/recargas/{order}/reconciliar-gpo', [AutovendaOrderAdminController::class, 'reconcile'])->middleware('throttle:5,1')->name('admin.autovenda.reconcile');
    Route::get('/reconciliacao-gpo', [GpoReconciliationController::class, 'index'])->name('admin.reconciliation.gpo');
    Route::get('/reconciliacao-gpo/exportar', [GpoReconciliationController::class, 'export'])->name('admin.reconciliation.gpo.export');
    Route::get('/relatorios', [AdminDashboardController::class, 'reports'])->name('admin.reports');
    Route::get('/revendedores', [ResellerAdminController::class, 'index'])->name('admin.resellers.index');
    Route::post('/revendedores/apagar-seleccionados', [ResellerAdminController::class, 'bulkDestroy'])->name('admin.resellers.bulk-destroy');
    Route::get('/revendedores/compras', [ResellerPurchaseAdminController::class, 'index'])->name('admin.resellers.purchases.index');
    Route::post('/revendedores/compras/{purchase}/aprovar', [ResellerPurchaseAdminController::class, 'approve'])->name('admin.resellers.purchases.approve');
    Route::post('/revendedores/compras/{purchase}/rejeitar', [ResellerPurchaseAdminController::class, 'reject'])->name('admin.resellers.purchases.reject');
    Route::get('/revendedores/historico', [ResellerAdminController::class, 'historyOverview'])->name('admin.resellers.history');
    Route::get('/revendedores/{application}', [ResellerAdminController::class, 'show'])->name('admin.resellers.show');
    Route::put('/revendedores/{application}', [ResellerAdminController::class, 'update'])->name('admin.resellers.update');
    Route::patch('/revendedores/{application}/status', [ResellerAdminController::class, 'updateStatus'])->name('admin.resellers.status');
    Route::post('/revendedores/{application}/bonus', [ResellerAdminController::class, 'sendBonus'])->name('admin.resellers.bonus');
    Route::post('/revendedores/{application}/pagar-manutencao', [ResellerAdminController::class, 'payMaintenance'])->name('admin.resellers.pay-maintenance');
    Route::post('/revendedores/{application}/alterar-internet', [ResellerAdminController::class, 'changeInternetType'])->name('admin.resellers.change-internet');

    // Percentagens da rede de revendedores (admin-configurable)
    Route::get('/configuracoes/rede', [NetworkSettingsAdminController::class, 'index'])->name('admin.network-settings.index');
    Route::put('/configuracoes/rede', [NetworkSettingsAdminController::class, 'update'])->name('admin.network-settings.update');
    Route::get('/ajuda-compra/video', [\App\Http\Controllers\Admin\PurchaseHelpVideoAdminController::class, 'index'])->name('admin.purchase-help-video.index');
    Route::post('/ajuda-compra/video', [\App\Http\Controllers\Admin\PurchaseHelpVideoAdminController::class, 'store'])->name('admin.purchase-help-video.store');
    Route::post('/ajuda-compra/video/remover', [\App\Http\Controllers\Admin\PurchaseHelpVideoAdminController::class, 'destroy'])->name('admin.purchase-help-video.destroy');

    // Gestão de produtos (equipamentos)
    Route::get('/equipamentos', [ProductAdminController::class, 'index'])->name('admin.equipment.products.index');
    Route::get('/equipamentos/criar', [ProductAdminController::class, 'create'])->name('admin.equipment.products.create');
    Route::post('/equipamentos', [ProductAdminController::class, 'store'])->name('admin.equipment.products.store');
    Route::get('/equipamentos/{id}/editar', [ProductAdminController::class, 'edit'])->name('admin.equipment.products.edit');
    Route::put('/equipamentos/{id}', [ProductAdminController::class, 'update'])->name('admin.equipment.products.update');
    Route::delete('/equipamentos/{id}', [ProductAdminController::class, 'destroy'])->name('admin.equipment.products.destroy');

    // Encomendas de equipamentos
    Route::get('/encomendas-equipamentos', [EquipmentOrderAdminController::class, 'index'])->name('admin.equipment.orders.index');
    Route::get('/encomendas-equipamentos/{id}', [EquipmentOrderAdminController::class, 'show'])->name('admin.equipment.orders.show');
    Route::patch('/encomendas-equipamentos/{id}/estado', [EquipmentOrderAdminController::class, 'updateStatus'])->name('admin.equipment.orders.status');

    // Gestão de stock de códigos WiFi (fornecidos pela operadora, importados pelo admin)
    Route::get('/wifi-codes', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'index'])->name('admin.wifi_codes.index');
    Route::post('/wifi-codes/import-paste', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'importPaste'])->name('admin.wifi_codes.import_paste');
    Route::post('/wifi-codes/import-csv', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'importCsv'])->name('admin.wifi_codes.import_csv');
    Route::post('/wifi-codes/bulk-delete', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'destroyBulk'])->name('admin.wifi_codes.bulk_destroy');
    Route::post('/wifi-codes/delete-all-available', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'destroyAllAvailable'])->name('admin.wifi_codes.destroy_all_available');
    Route::post('/wifi-codes/release-stuck', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'releaseStuckReservations'])->name('admin.wifi_codes.release_stuck');
    Route::delete('/wifi-codes/{wifiCode}', [\App\Http\Controllers\Admin\WifiCodeAdminController::class, 'destroy'])->name('admin.wifi_codes.destroy');

    // Estatísticas da página inicial
    Route::get('/estatisticas', [SiteStatsAdminController::class, 'index'])->name('admin.site_stats.index');
    Route::put('/estatisticas/{stat}', [SiteStatsAdminController::class, 'update'])->name('admin.site_stats.update');

    // Histórico de actividade da loja (gráficos)
    Route::get('/actividade', [\App\Http\Controllers\Admin\ActivityController::class, 'index'])->name('admin.activity.index');
    Route::get('/actividade/data', [\App\Http\Controllers\Admin\ActivityController::class, 'data'])->name('admin.activity.data');

    // Pedidos de planos familiares / empresariais — confirmação activa janela no SG
    Route::get('/pedidos-planos-familiares', [\App\Http\Controllers\Admin\FamilyPlanRequestAdminController::class, 'index'])->name('admin.family_requests.index');
    Route::post('/pedidos-planos-familiares/apagar-seleccionados', [\App\Http\Controllers\Admin\FamilyPlanRequestAdminController::class, 'bulkDestroy'])->name('admin.family_requests.bulk-destroy');
    Route::get('/pedidos-planos-familiares/{familyPlanRequest}', [\App\Http\Controllers\Admin\FamilyPlanRequestAdminController::class, 'show'])->name('admin.family_requests.show');
    Route::post('/pedidos-planos-familiares/{familyPlanRequest}/confirmar', [\App\Http\Controllers\Admin\FamilyPlanRequestAdminController::class, 'confirmar'])->name('admin.family_requests.confirmar');
    Route::post('/pedidos-planos-familiares/{familyPlanRequest}/cancelar', [\App\Http\Controllers\Admin\FamilyPlanRequestAdminController::class, 'cancelar'])->name('admin.family_requests.cancelar');

    // Agendamentos de instalação
    Route::get('/agendamentos-instalacao', [InstallationAppointmentAdminController::class, 'index'])->name('admin.appointments.index');
    Route::patch('/agendamentos-instalacao/{appointment}/estado', [InstallationAppointmentAdminController::class, 'updateStatus'])->name('admin.appointments.status');

    // Planos de voucher (canal de revenda)
    Route::get('/planos-voucher', [VoucherPlanAdminController::class, 'index'])->name('admin.voucher_plans.index');
    Route::post('/planos-voucher', [VoucherPlanAdminController::class, 'store'])->name('admin.voucher_plans.store');
    Route::put('/planos-voucher/{voucherPlan}', [VoucherPlanAdminController::class, 'update'])->name('admin.voucher_plans.update');
    Route::patch('/planos-voucher/{voucherPlan}/toggle', [VoucherPlanAdminController::class, 'toggle'])->name('admin.voucher_plans.toggle');

    // Venda manual de vouchers a revendedores
    Route::get('/vender-vouchers-manual', [\App\Http\Controllers\Admin\AdminManualVoucherSaleController::class, 'create'])->name('admin.manual_voucher_sale.create');
    Route::post('/vender-vouchers-manual', [\App\Http\Controllers\Admin\AdminManualVoucherSaleController::class, 'store'])->name('admin.manual_voucher_sale.store');

    // Tickets de suporte — painel admin
    Route::get('/tickets', [\App\Http\Controllers\Admin\TicketAdminController::class, 'index'])->name('admin.tickets.index');
    Route::get('/tickets/{ticket}', [\App\Http\Controllers\Admin\TicketAdminController::class, 'show'])->name('admin.tickets.show');
    Route::post('/tickets/{ticket}/responder', [\App\Http\Controllers\Admin\TicketAdminController::class, 'reply'])->name('admin.tickets.reply');
    Route::patch('/tickets/{ticket}/estado', [\App\Http\Controllers\Admin\TicketAdminController::class, 'updateStatus'])->name('admin.tickets.status');
});

// Tickets — área pública (sem login, acesso por token único)
Route::get('/suporte/novo', [TicketController::class, 'create'])->name('tickets.create')->middleware('throttle:10,1');
Route::post('/suporte/novo', [TicketController::class, 'store'])->name('tickets.store')->middleware('throttle:5,1');
Route::get('/suporte/ticket/{token}', [TicketController::class, 'show'])->name('tickets.show');
Route::post('/suporte/ticket/{token}/responder', [TicketController::class, 'reply'])->name('tickets.reply')->middleware('throttle:10,1');
