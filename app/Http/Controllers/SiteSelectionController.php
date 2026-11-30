<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SiteSelectionController extends Controller
{
    public function select(Request $request)
    {
        $request->session()->put('active_site_id', (int) $request->input('site_id'));

        return redirect()->route('relatorios.site', (int) $request->input('site_id'));
    }
}
