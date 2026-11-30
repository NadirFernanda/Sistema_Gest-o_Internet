<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\MikroTikSite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminUnassignedClientController extends Controller
{
    public function index(Request $request)
    {
        $clientes = Cliente::withoutGlobalScope('current_site')
            ->whereNull('mikrotik_site_id')->orderBy('nome')->paginate(25);
        $sites = MikroTikSite::withoutGlobalScope('current_site')
            ->whereIn('id', $request->user()->availableSiteIds())
            ->orderBy('nome')->get(['id', 'nome']);

        return view('admin.clientes-sem-site', compact('clientes', 'sites'));
    }

    public function assign(Request $request, int $cliente)
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::exists('mikrotik_sites', 'id'), Rule::in($request->user()->availableSiteIds())],
        ]);
        $client = Cliente::withoutGlobalScope('current_site')
            ->whereNull('mikrotik_site_id')->findOrFail($cliente);
        $client->update(['mikrotik_site_id' => $data['site_id']]);

        return redirect()->route('admin.clientes.sem-site')->with('status', 'Cliente atribuído ao site.');
    }
}
