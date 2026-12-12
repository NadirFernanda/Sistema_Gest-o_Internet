<?php



use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\PasswordController;

// Login routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Redirecionar / para login ou dashboard
use App\Http\Controllers\ClienteController;

Route::get('/', function () {
    return auth()->check() ? redirect('/dashboard') : redirect('/login');
});

// Rotas protegidas por auth


Route::middleware(['auth', \App\Http\Middleware\RestrictUserToSite::class])->group(function () {
    Route::post('/sites/selecionar', [\App\Http\Controllers\SiteSelectionController::class, 'select'])->name('sites.select');
    Route::get('/sites/{site}/relatorio', [\App\Http\Controllers\SiteReportController::class, 'show'])->name('relatorios.site');
    Route::get('/sites/{site}/relatorio/pdf', [\App\Http\Controllers\SiteReportController::class, 'pdf'])->name('relatorios.site.pdf');
    Route::get('/sites/{site}/relatorio/excel', [\App\Http\Controllers\SiteReportController::class, 'excel'])->name('relatorios.site.excel');
    Route::get('/sites/{site}/pagamentos', [\App\Http\Controllers\SiteReportController::class, 'payments'])->name('relatorios.site.pagamentos');
    Route::get('/sites/{site}/pagamentos/pdf', [\App\Http\Controllers\SiteReportController::class, 'paymentsPdf'])->name('relatorios.site.pagamentos.pdf');
    Route::get('/sites/{site}/pagamentos/excel', [\App\Http\Controllers\SiteReportController::class, 'paymentsExcel'])->name('relatorios.site.pagamentos.excel');
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/clientes', [\App\Http\Controllers\ClienteController::class, 'index'])->name('clientes');
    Route::get('/clientes/export/excel', [\App\Http\Controllers\ClienteController::class, 'exportExcel'])->name('clientes.export.excel');
    Route::get('/clientes/export/pdf', [\App\Http\Controllers\ClienteController::class, 'exportPdf'])->name('clientes.export.pdf');
    Route::get('/clientes/create', [\App\Http\Controllers\ClienteController::class, 'create'])
        ->name('clientes.create')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.create');
    Route::post('/clientes', [\App\Http\Controllers\ClienteController::class, 'store'])->name('clientes.store')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.create');
    Route::get('/clientes/{cliente}', [\App\Http\Controllers\ClienteController::class, 'show'])->name('clientes.show')->whereNumber('cliente');
    Route::get('/clientes/{cliente}/edit', [\App\Http\Controllers\ClienteController::class, 'edit'])
        ->name('clientes.edit')
        ->whereNumber('cliente')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.edit');
    Route::get('/clientes/{cliente}/ficha', [\App\Http\Controllers\ClienteController::class, 'ficha'])->name('clientes.ficha');
    // Corrige erro 500: rota para compensar dias (handler moved to dedicated controller)
    Route::post('/clientes/{cliente}/compensar-dias', [\App\Http\Controllers\ClienteCompensacaoController::class, 'store'])->name('clientes.compensar_dias')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':planos.edit');
    // Adicionar janela automÃ¡tica: extende a prÃ³xima renovaÃ§Ã£o pelo ciclo do plano
    Route::post('/clientes/{cliente}/adicionar-janela', [\App\Http\Controllers\ClienteController::class, 'adicionarJanela'])->name('clientes.adicionar_janela')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':planos.edit');
    // HistÃ³rico de compensaÃ§Ãµes de dias (por cliente)
    Route::get('/clientes/{cliente}/compensacoes', [\App\Http\Controllers\ClienteCompensacaoController::class, 'index'])->name('clientes.compensacoes');
    // Exportar histÃ³rico de compensaÃ§Ãµes (Excel)
    Route::get('/clientes/{cliente}/compensacoes/export', [\App\Http\Controllers\ClienteController::class, 'exportCompensacoes'])->name('clientes.compensacoes.export')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.export');
    Route::get('/clientes/{cliente}/ficha/pdf', [\App\Http\Controllers\ClienteController::class, 'fichaPdf'])->name('clientes.ficha.pdf');
    Route::get('/clientes/{cliente}/ficha/download-send', [\App\Http\Controllers\ClienteController::class, 'fichaPdfAndSend'])->name('clientes.ficha.download_send');
    Route::post('/clientes/{cliente}/ficha/send', [\App\Http\Controllers\ClienteController::class, 'sendFichaEmail'])->name('clientes.ficha.send');
    // Gera uma URL assinada temporÃ¡ria para download sem sessÃ£o
    Route::get('/clientes/{cliente}/ficha/signed-url', [\App\Http\Controllers\ClienteController::class, 'createSignedUrl'])->name('clientes.ficha.signed.url');
    
    // PÃ¡gina geral de relatÃ³rios multi-aba
    Route::get('/relatorios-gerais', [\App\Http\Controllers\RelatorioController::class, 'geral'])
        ->name('relatorios.gerais');
    // Download dos relatÃ³rios automÃ¡ticos (aceita nome de ficheiro opcional para histÃ³rico)
    Route::get('/relatorios-gerais/download/{period}/{file?}', [\App\Http\Controllers\RelatorioController::class, 'download'])
        ->name('relatorios.gerais.download');
    // GeraÃ§Ã£o manual via UI
    Route::post('/relatorios-gerais/gerar', [\App\Http\Controllers\RelatorioController::class, 'gerarAgora'])
        ->name('relatorios.gerais.gerar');
    Route::put('/clientes/{cliente}', [\App\Http\Controllers\ClienteController::class, 'update'])->name('clientes.update')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.edit');
    Route::delete('/clientes/{cliente}', [\App\Http\Controllers\ClienteController::class, 'destroy'])->name('clientes.destroy')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.delete');
    Route::get('/planos', [\App\Http\Controllers\PlanoController::class, 'webIndex'])->name('planos.index');
    // Session-authenticated JSON feed for the planos page (no API token required)
    Route::get('/planos-json', [\App\Http\Controllers\PlanoController::class, 'webIndexJson'])->name('planos.json');
    // Only users with the 'Administrador' role can access the planos create/store web routes
    Route::post('/planos', [\App\Http\Controllers\PlanoController::class, 'storeWeb'])
        ->name('planos.store')
        ->middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador|Sócio');
    // Show the create form for planos on a separate page
    Route::get('/planos/create', [\App\Http\Controllers\PlanoController::class, 'createWeb'])->name('planos.create')->middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador|Sócio');
    // JSON endpoint used by the plan form to load/search clients dynamically (always fresh)
    Route::get('/clientes-search-json', [\App\Http\Controllers\ClienteController::class, 'searchJson'])->name('clientes.search.json');
    // JSON endpoint: list active plans for a specific client (used by cobrança form)
    Route::get('/clientes/{cliente}/planos-json', [\App\Http\Controllers\ClienteController::class, 'planosJson'])->name('clientes.planos.json');
    // Web routes for individual planos (prevent 404s from card actions)
    Route::get('/planos/{plano}', [\App\Http\Controllers\PlanoController::class, 'webShow'])->name('planos.show')->whereNumber('plano');
    Route::get('/planos/{plano}/edit', [\App\Http\Controllers\PlanoController::class, 'editWeb'])->name('planos.edit')->whereNumber('plano');
    Route::put('/planos/{plano}', [\App\Http\Controllers\PlanoController::class, 'update'])->name('planos.update')->whereNumber('plano')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':planos.edit');
    Route::delete('/planos/{plano}', [\App\Http\Controllers\PlanoController::class, 'destroyWeb'])->name('planos.destroy')->whereNumber('plano')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':planos.delete');
    Route::get('/alertas', fn () => view('alertas'))->name('alertas');

    // RelatÃ³rio e cadastro de cobranÃ§as
    Route::get('/cobrancas', [\App\Http\Controllers\CobrancaController::class, 'index'])->name('cobrancas.index');
    Route::get('/cobrancas/export', [\App\Http\Controllers\CobrancaController::class, 'exportExcel'])->name('cobrancas.export')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.export');
    Route::get('/cobrancas/create', [\App\Http\Controllers\CobrancaController::class, 'create'])->name('cobrancas.create')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.create');
    Route::post('/cobrancas', [\App\Http\Controllers\CobrancaController::class, 'store'])->name('cobrancas.store')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.create');
    Route::get('/cobrancas/{id}', [\App\Http\Controllers\CobrancaController::class, 'show'])->name('cobrancas.show');
    Route::get('/cobrancas/{id}/comprovante', [\App\Http\Controllers\CobrancaController::class, 'comprovante'])->name('cobrancas.comprovante');
    Route::get('/cobrancas/{id}/edit', [\App\Http\Controllers\CobrancaController::class, 'edit'])->name('cobrancas.edit')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.edit');
    Route::put('/cobrancas/{id}', [\App\Http\Controllers\CobrancaController::class, 'update'])->name('cobrancas.update')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.edit');
    Route::delete('/cobrancas/{id}', [\App\Http\Controllers\CobrancaController::class, 'destroy'])->name('cobrancas.destroy')->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':cobrancas.delete');


    // Rotas de equipamentos
    // Allow any authenticated user to view the create form and submit equipamentos
    Route::get('/clientes/{cliente}/equipamentos/create', [\App\Http\Controllers\EquipamentoController::class, 'create'])
        ->name('equipamentos.create');
    Route::post('/clientes/{cliente}/equipamentos', [\App\Http\Controllers\EquipamentoController::class, 'store'])
        ->name('equipamentos.store');
    
    // Self-service password change
    Route::get('password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::post('password/change', [PasswordController::class, 'update'])->name('password.update');

    // User management (admin)
    Route::middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador')->group(function () {
        Route::get('/admin/clientes-sem-site', [\App\Http\Controllers\AdminUnassignedClientController::class, 'index'])->name('admin.clientes.sem-site');
        Route::post('/admin/clientes-sem-site/{cliente}', [\App\Http\Controllers\AdminUnassignedClientController::class, 'assign'])->name('admin.clientes.atribuir-site');
    });
    Route::get('/admin/users/create', [\App\Http\Controllers\UserController::class, 'create'])
        ->name('admin.users.create')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.create');
    Route::post('/admin/users', [\App\Http\Controllers\UserController::class, 'store'])
        ->name('admin.users.store')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.create');
    // Admin users index, edit, update and destroy
    Route::get('/admin/users', [\App\Http\Controllers\UserController::class, 'index'])
        ->name('admin.users.index')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.view');
    Route::get('/admin/users/{user}/edit', [\App\Http\Controllers\UserController::class, 'edit'])
        ->name('admin.users.edit')
        ->whereNumber('user')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.edit');
    Route::put('/admin/users/{user}', [\App\Http\Controllers\UserController::class, 'update'])
        ->name('admin.users.update')
        ->whereNumber('user')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.edit');
    Route::delete('/admin/users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])
        ->name('admin.users.destroy')
        ->whereNumber('user')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':users.delete');
    
    // Audit logs removed (legacy) â€” routes cleaned
    // New audit UI (minimal) - access controlled by permission 'audits.view' if present
    Route::get('/admin/audit-logs', [\App\Http\Controllers\AuditController::class, 'index'])
        ->name('admin.audit.index')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':audits.view');

    // JSON endpoints for dynamic filter lists
    Route::get('/admin/audit-logs/modules', [\App\Http\Controllers\AuditController::class, 'modules'])
        ->name('admin.audit.modules')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':audits.view');
    Route::get('/admin/audit-logs/actions', [\App\Http\Controllers\AuditController::class, 'actions'])
        ->name('admin.audit.actions')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':audits.view');


    
    // Plan templates (catalog of reusable plans)
    Route::get('/plan-templates', [\App\Http\Controllers\PlanTemplateController::class, 'index'])->name('plan-templates.index');
    Route::get('/plan-templates/create', [\App\Http\Controllers\PlanTemplateController::class, 'create'])->name('plan-templates.create');
    Route::post('/plan-templates', [\App\Http\Controllers\PlanTemplateController::class, 'store'])->name('plan-templates.store');
    Route::get('/plan-templates/{plan_template}/edit', [\App\Http\Controllers\PlanTemplateController::class, 'edit'])->name('plan-templates.edit');
    Route::put('/plan-templates/{plan_template}', [\App\Http\Controllers\PlanTemplateController::class, 'update'])->name('plan-templates.update');
    Route::delete('/plan-templates/{plan_template}', [\App\Http\Controllers\PlanTemplateController::class, 'destroy'])->name('plan-templates.destroy');
    // JSON endpoint
    Route::get('/plan-templates/{plan_template}/json', [\App\Http\Controllers\PlanTemplateController::class, 'json'])->name('plan-templates.json');
    // Backwards-compatible endpoints: some older assets request these paths
    Route::get('/plan-templates/list.json', [\App\Http\Controllers\PlanTemplateController::class, 'listJson']);
    Route::get('/plan-templates-list-json', [\App\Http\Controllers\PlanTemplateController::class, 'listJson'])->name('plan-templates.list.json');

    // Rotas de pagamento via Pay4All (Multicaixa Express GPO)
    Route::prefix('pagamentos')->name('pagamentos.')->group(function () {
        Route::get('/cobranca/{cobranca}/iniciar', [\App\Http\Controllers\PagamentoController::class, 'iniciar'])
            ->name('iniciar');
        Route::post('/cobranca/{cobranca}/processar', [\App\Http\Controllers\PagamentoController::class, 'processar'])
            ->name('processar');
        Route::get('/{pagamento}/aguardar', [\App\Http\Controllers\PagamentoController::class, 'aguardar'])
            ->name('aguardar');
        Route::get('/{pagamento}/status', [\App\Http\Controllers\PagamentoController::class, 'status'])
            ->name('status');
    });

    // Debug routes only available when APP_DEBUG=true
    if (config('app.debug')) {
        Route::get('/debug/plan-template-counts', [\App\Http\Controllers\PlanTemplateController::class, 'debugCounts'])->name('debug.plan-template-counts');
    }

    // MikroTik admin panel (Administrador only)
    Route::middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador|Sócio')
        ->prefix('mikrotik')->name('mikrotik.')->group(function () {
            Route::get('/',                        [\App\Http\Controllers\MikroTikAdminController::class, 'index'])->name('index');
            Route::post('/run-sync',               [\App\Http\Controllers\MikroTikAdminController::class, 'runSync'])->name('run-sync');
            Route::post('/sync/{plano}',           [\App\Http\Controllers\MikroTikAdminController::class, 'syncPlano'])->name('sync');
            Route::post('/suspend/{plano}',        [\App\Http\Controllers\MikroTikAdminController::class, 'suspendPlano'])->name('suspend');
            Route::post('/remove/{plano}',         [\App\Http\Controllers\MikroTikAdminController::class, 'removePlano'])->name('remove');
            // Sites (RouterBoards)
            Route::get('/sites/create',            [\App\Http\Controllers\MikroTikAdminController::class, 'createSite'])->name('sites.create');
            Route::post('/sites',                  [\App\Http\Controllers\MikroTikAdminController::class, 'storeSite'])->name('sites.store');
            Route::get('/sites/{site}/edit',       [\App\Http\Controllers\MikroTikAdminController::class, 'editSite'])->name('sites.edit');
            Route::put('/sites/{site}',            [\App\Http\Controllers\MikroTikAdminController::class, 'updateSite'])->name('sites.update');
            Route::get('/sites/{site}/test',       [\App\Http\Controllers\MikroTikAdminController::class, 'testSite'])->name('sites.test');
            Route::post('/sites/{site}/sync-pendentes', [\App\Http\Controllers\MikroTikAdminController::class, 'syncPendentesSite'])->name('sites.sync-pendentes');
            Route::get('/sites/{site}/profiles',        [\App\Http\Controllers\MikroTikAdminController::class, 'listProfiles'])->name('sites.profiles');
            Route::get('/export-pdf',              [\App\Http\Controllers\MikroTikAdminController::class, 'exportPdf'])->name('export-pdf');
            Route::get('/export-excel',            [\App\Http\Controllers\MikroTikAdminController::class, 'exportExcel'])->name('export-excel');
            // Detalhes de um plano com histórico
            Route::get('/planos/{plano}/detalhes',      [\App\Http\Controllers\MikroTikAdminController::class, 'showDetails'])->name('planos.detalhes');
            Route::get('/planos/{plano}/traffic-data',  [\App\Http\Controllers\MikroTikAdminController::class, 'trafficData'])->name('planos.traffic-data');
            Route::post('/planos/{plano}/username',     [\App\Http\Controllers\MikroTikAdminController::class, 'updateUsername'])->name('planos.update-username');
            Route::get('/sites/{site}/secrets',              [\App\Http\Controllers\MikroTikAdminController::class, 'listSiteSecrets'])->name('sites.secrets');
            Route::get('/diagnostico',                        [\App\Http\Controllers\MikroTikAdminController::class, 'diagnostico'])->name('diagnostico');
            Route::get('/sites/{site}/diagnostico-router',   [\App\Http\Controllers\MikroTikAdminController::class, 'siteDiagnosticoRouter'])->name('sites.diagnostico-router');
            Route::post('/diagnostico/bulk-fix',             [\App\Http\Controllers\MikroTikAdminController::class, 'bulkUpdateUsernames'])->name('diagnostico.bulk-fix');
            Route::get('/sites/{site}/scheduler',            [\App\Http\Controllers\MikroTikAdminController::class, 'listSchedulerRules'])->name('sites.scheduler');
            Route::post('/sites/{site}/scheduler/remove',    [\App\Http\Controllers\MikroTikAdminController::class, 'removeSchedulerRule'])->name('sites.scheduler.remove');
        });

    // Configurações de email SMTP — super-admin only
    Route::middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador')
        ->prefix('email-settings')->name('email-settings.')->group(function () {
            Route::get('/',      [\App\Http\Controllers\EmailSettingsController::class, 'index'])->name('index');
            Route::put('/',      [\App\Http\Controllers\EmailSettingsController::class, 'update'])->name('update');
            Route::post('/test', [\App\Http\Controllers\EmailSettingsController::class, 'testar'])->name('testar');
        });

    // Saldo de mensagens WhatsApp (extrato + carregamento) — Administrador only
    Route::middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador')
        ->prefix('saldo-whatsapp')->name('saldo-whatsapp.')->group(function () {
            Route::get('/',          [\App\Http\Controllers\SaldoWhatsAppController::class, 'index'])->name('index');
            Route::post('/carregar', [\App\Http\Controllers\SaldoWhatsAppController::class, 'carregar'])->name('carregar');
            Route::get('/estado',       [\App\Http\Controllers\SaldoWhatsAppController::class, 'estadoWhatsApp'])->name('estado');
            Route::post('/pairing-code', [\App\Http\Controllers\SaldoWhatsAppController::class, 'pairingCode'])->name('pairing-code');
        });

    // Comunicados WhatsApp — envio de mensagens livres — Administrador only
    Route::middleware(\Spatie\Permission\Middleware\RoleMiddleware::class . ':Administrador')
        ->prefix('whatsapp-comunicado')->name('whatsapp-comunicado.')->group(function () {
            Route::get('/',      [\App\Http\Controllers\WhatsAppComunicadoController::class, 'index'])->name('index');
            Route::post('/enviar', [\App\Http\Controllers\WhatsAppComunicadoController::class, 'enviar'])->name('enviar');
        });

    // Export routes removed per request

});
// Webhook Pay4All — rota pública, sem autenticação nem CSRF
Route::post('/webhooks/pay4all', [\App\Http\Controllers\PagamentoController::class, 'webhook'])
    ->name('webhooks.pay4all');

// Public download proxy for files stored on the public disk. Encoded path is URL-safe base64 without padding.
Route::get('/files/download/{encoded}', [\App\Http\Controllers\FileDownloadController::class, 'download'])
    ->name('files.download');

// Rotas de Estoque de Equipamentos
Route::middleware(['auth', \App\Http\Middleware\RestrictUserToSite::class])->group(function () {
    Route::get('/estoque-equipamentos', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'index'])->name('estoque_equipamentos.index');
    Route::get('/estoque-equipamentos/create', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'create'])->name('estoque_equipamentos.create');
    Route::post('/estoque-equipamentos', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'store'])->name('estoque_equipamentos.store');

    Route::get('/estoque-equipamentos/{equipamento}/edit', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'edit'])->name('estoque_equipamentos.edit');
    Route::put('/estoque-equipamentos/{equipamento}', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'update'])->name('estoque_equipamentos.update');
    Route::delete('/estoque-equipamentos/{equipamento}', [\App\Http\Controllers\EstoqueEquipamentoController::class, 'destroy'])->name('estoque_equipamentos.destroy');
    // ExportaÃ§Ã£o especÃ­fica do estoque de equipamentos
    Route::get('/estoque-equipamentos/export', function() {
        $equipamentos = \App\Models\EstoqueEquipamento::orderBy('nome')->get();
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EstoqueEquipamentosExport($equipamentos), 'estoque_equipamentos.xlsx');
    })->name('estoque_equipamentos.export');

    // Vincular equipamentos do estoque a clientes
    Route::get('/clientes/{cliente}/vincular-equipamento', [\App\Http\Controllers\ClienteEquipamentoController::class, 'create'])->name('cliente_equipamento.create');
    Route::post('/clientes/{cliente}/vincular-equipamento', [\App\Http\Controllers\ClienteEquipamentoController::class, 'store'])->name('cliente_equipamento.store');
    Route::get('/clientes/{cliente}/vincular-equipamento/{vinculo}/editar', [\App\Http\Controllers\ClienteEquipamentoController::class, 'edit'])->name('cliente_equipamento.edit');
    Route::put('/clientes/{cliente}/vincular-equipamento/{vinculo}', [\App\Http\Controllers\ClienteEquipamentoController::class, 'update'])->name('cliente_equipamento.update');
    Route::delete('/clientes/{cliente}/vincular-equipamento/{vinculo}', [\App\Http\Controllers\ClienteEquipamentoController::class, 'destroy'])->name('cliente_equipamento.destroy');
    // Manual request to mark all client's equipamentos for return and notify client
    Route::post('/clientes/{cliente}/solicitar-devolucao', [\App\Http\Controllers\ClienteEquipamentoController::class, 'solicitarDevolucao'])
        ->name('cliente.solicitar_devolucao')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.devolucao');

    // Register a received return for a specific vinculo (restore stock and mark devolvido)
    Route::post('/clientes/{cliente}/vincular-equipamento/{vinculo}/registrar-devolucao', [\App\Http\Controllers\ClienteEquipamentoController::class, 'registrarDevolucao'])
        ->name('cliente_equipamento.registrar_devolucao')
        ->middleware(\Spatie\Permission\Middleware\PermissionMiddleware::class . ':clientes.devolucao');

    // Catalogo de venda de equipamentos (loja)
    Route::get('/catalog-equipamentos', [\App\Http\Controllers\CatalogEquipamentosController::class, 'index'])->name('catalog_equipamentos.index');
    Route::get('/catalog-equipamentos/create', [\App\Http\Controllers\CatalogEquipamentosController::class, 'create'])->name('catalog_equipamentos.create');
    Route::post('/catalog-equipamentos', [\App\Http\Controllers\CatalogEquipamentosController::class, 'store'])->name('catalog_equipamentos.store');
    Route::get('/catalog-equipamentos/{catalog_equipamento}/edit', [\App\Http\Controllers\CatalogEquipamentosController::class, 'edit'])->name('catalog_equipamentos.edit')->whereNumber('catalog_equipamento');
    Route::put('/catalog-equipamentos/{catalog_equipamento}', [\App\Http\Controllers\CatalogEquipamentosController::class, 'update'])->name('catalog_equipamentos.update')->whereNumber('catalog_equipamento');
    Route::delete('/catalog-equipamentos/{catalog_equipamento}', [\App\Http\Controllers\CatalogEquipamentosController::class, 'destroy'])->name('catalog_equipamentos.destroy')->whereNumber('catalog_equipamento');
});

// Dev helper routes removed. For local testing use the `diagnose:stock` command and feature branches.



// ──────────────────────────────────────────────────────────────────────────────
// Internal AJAX routes for the web frontend (session auth, no shared API token).
// These replace the /api/* calls from main.js so the API_CLIENTES_TOKEN does not
// need to be embedded in the HTML source.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware(['auth', \App\Http\Middleware\RestrictUserToSite::class])->prefix('internal')->name('internal.')->group(function () {
    Route::get('/alertas', [\App\Http\Controllers\ClienteController::class, 'listarAlertas'])->name('alertas');
    Route::post('/alertas/disparar', [\App\Http\Controllers\ClienteController::class, 'dispararAlertas'])->name('alertas.disparar');
    Route::get('/clientes', [\App\Http\Controllers\ClienteController::class, 'index'])->name('clientes');
    Route::get('/planos', [\App\Http\Controllers\PlanoController::class, 'index'])->name('planos');
    Route::get('/planos/{id}', [\App\Http\Controllers\PlanoController::class, 'show'])->name('planos.show')->whereNumber('id');
});
// Rota pÃºblica apenas via URL assinada para permitir download temporÃ¡rio sem sessÃ£o
Route::get('/clientes/{cliente}/ficha/signed/download', [\App\Http\Controllers\ClienteController::class, 'fichaPdfSigned'])
    ->name('clientes.ficha.signed')
    ->middleware('signed');



