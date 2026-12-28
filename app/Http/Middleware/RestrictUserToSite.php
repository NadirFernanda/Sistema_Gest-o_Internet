<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestrictUserToSite
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->hasAnyRole(['Administrador', 'Gestor', 'Colaborador', 'Sócio'])) {
            abort(403);
        }

        $allowed = [
            'sites.select', 'relatorios.site', 'relatorios.site.pdf', 'relatorios.site.excel',
            'relatorios.site.pagamentos', 'relatorios.site.pagamentos.pdf', 'relatorios.site.pagamentos.excel',
            'password.change', 'password.update',
            'clientes', 'clientes.*', 'clientes.search.json',
            'planos.index', 'planos.json', 'planos.show', 'planos.edit',
            'planos.update', 'planos.destroy', 'planos.create', 'planos.store',
            'cobrancas.*',
            'internal.clientes', 'internal.planos', 'internal.planos.show',
            'plan-templates.index', 'plan-templates.list.json', 'plan-templates.json',
            'mikrotik.index', 'mikrotik.sync', 'mikrotik.suspend', 'mikrotik.remove',
            'mikrotik.export-pdf', 'mikrotik.export-excel',
            'mikrotik.sites.edit', 'mikrotik.sites.update', 'mikrotik.sites.test',
            'mikrotik.sites.sync-pendentes', 'mikrotik.sites.profiles',
            'mikrotik.planos.detalhes', 'mikrotik.planos.traffic-data',
            'mikrotik.planos.update-username',
        ];
        if ($user->isSocio() && ! $request->routeIs(...array_merge($allowed, ['dashboard', 'relatorios.gerais']))) {
            abort(403);
        }

        $siteIds = $user->availableSiteIds();
        if ($request->routeIs('sites.select')) {
            if (! in_array((int) $request->input('site_id'), $siteIds, true)) {
                abort(403);
            }
            return $next($request);
        }

        if ($request->routeIs('mikrotik.index') && $request->query('site_id') !== null) {
            $requestedSiteId = (int) $request->query('site_id');
            if (! in_array($requestedSiteId, $siteIds, true)) {
                abort(403);
            }
            $request->session()->put('active_site_id', $requestedSiteId);
        }

        if ($request->routeIs('password.change', 'password.update')) {
            return $next($request);
        }
        if ($request->routeIs('dashboard') && ! $user->isSocio()) {
            return $next($request);
        }
        if ($user->hasRole('Administrador') && $request->routeIs('admin.clientes.sem-site', 'admin.clientes.atribuir-site')) {
            return $next($request);
        }
        if ($user->hasRole('Administrador') && $request->routeIs('mikrotik.sites.create', 'mikrotik.sites.store')) {
            return $next($request);
        }

        $activeSiteId = $user->activeSiteId();
        if (! $activeSiteId) {
            if ($user->hasRole('Administrador') && $request->routeIs('dashboard')) {
                return redirect()->route('mikrotik.sites.create');
            }
            abort(403, 'Nenhum site disponível para este utilizador.');
        }
        $request->session()->put('active_site_id', $activeSiteId);

        if ($request->routeIs('dashboard', 'relatorios.gerais')) {
            return redirect()->route('relatorios.site', $activeSiteId);
        }
        if ($request->routeIs('relatorios.gerais.download', 'relatorios.gerais.gerar')) {
            abort(403);
        }

        $siteIds = [$activeSiteId];
        $route = $request->route();
        foreach (['site', 'cliente', 'plano', 'id', 'cobranca', 'vinculo'] as $key) {
            $value = $route?->parameter($key);
            if ($value === null) {
                continue;
            }
            $id = is_object($value) ? $value->id : $value;
            $table = match ($key) {
                'site' => 'mikrotik_sites',
                'cliente' => 'clientes',
                'plano' => 'planos',
                'id' => $request->routeIs('cobrancas.*') ? 'cobrancas' : 'planos',
                'cobranca' => 'cobrancas',
                'vinculo' => 'cliente_equipamento',
            };
            if (! $this->recordBelongsToSites($table, $id, $siteIds)) {
                abort(404);
            }
            if ($key === 'vinculo' && $route->parameter('cliente') !== null
                && ! DB::table('cliente_equipamento')->where('id', $id)
                    ->where('cliente_id', is_object($route->parameter('cliente')) ? $route->parameter('cliente')->id : $route->parameter('cliente'))
                    ->exists()) {
                abort(404);
            }
        }

        $inputSiteIds = $user->hasRole('Administrador') && $request->routeIs('clientes.store', 'clientes.update')
            ? $user->availableSiteIds()
            : $siteIds;
        foreach (['site_id', 'mikrotik_site_id'] as $key) {
            if ($request->filled($key) && ! in_array((int) $request->input($key), $inputSiteIds, true)) {
                abort(403);
            }
        }
        if ($request->has('mikrotik_site_id') && ! $request->filled('mikrotik_site_id') && ! $request->routeIs('clientes.store')) {
            abort(403);
        }
        if ($request->routeIs('clientes.store') && ! $request->filled('mikrotik_site_id')) {
            $request->merge(['mikrotik_site_id' => $activeSiteId]);
        }
        if ($request->filled('cliente_id') && ! $this->recordBelongsToSites('clientes', $request->input('cliente_id'), $siteIds)) {
            abort(403);
        }
        if ($request->filled('plano_id')) {
            $plano = DB::table('planos')->where('id', $request->input('plano_id'))->first(['cliente_id']);
            if (! $plano || ! $this->recordBelongsToSites('planos', $request->input('plano_id'), $siteIds)
                || ($request->filled('cliente_id') && (int) $request->input('cliente_id') !== (int) $plano->cliente_id)) {
                abort(403);
            }
        }

        return $next($request);
    }

    private function recordBelongsToSites(string $table, $id, array $siteIds): bool
    {
        if ($table === 'mikrotik_sites') {
            return in_array((int) $id, $siteIds, true);
        }
        if ($table === 'clientes') {
            return DB::table('clientes')->where('id', $id)->whereIn('mikrotik_site_id', $siteIds)->exists();
        }
        return DB::table($table)
            ->join('clientes', 'clientes.id', '=', $table.'.cliente_id')
            ->where($table.'.id', $id)
            ->whereIn('clientes.mikrotik_site_id', $siteIds)
            ->exists();
    }
}
