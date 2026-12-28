@extends('layouts.app')

@section('page-title', 'Clientes sem site')

@section('content')
<div class="sg-plain-page" style="max-width:1100px;margin:24px auto;padding:0 18px;">
    <h1>Clientes sem site</h1>
    <p>Atribua estes clientes a um site para os incluir na gestão e nos relatórios individuais.</p>
    @if(session('status'))<p class="alert alert-success">{{ session('status') }}</p>@endif
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead><tr><th>Nome</th><th>Contacto</th><th>Email</th><th>Site</th></tr></thead>
            <tbody>
                @forelse($clientes as $cliente)
                    <tr>
                        <td>{{ $cliente->nome }}</td><td>{{ $cliente->contato }}</td><td>{{ $cliente->email }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.clientes.atribuir-site', $cliente->id) }}" style="display:flex;gap:8px;">
                                @csrf
                                <select name="site_id" required>
                                    <option value="">Escolher site</option>
                                    @foreach($sites as $site)
                                        <option value="{{ $site->id }}">{{ $site->nome }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary">Atribuir</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Todos os clientes já têm site atribuído.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $clientes->links() }}</div>
</div>
<style>table th,table td{border:1px solid #e5e7eb;padding:9px;text-align:left}table th{background:#f8fafc}</style>
@endsection
