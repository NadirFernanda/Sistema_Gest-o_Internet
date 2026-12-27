@extends('layouts.app')

@section('content')
<div class="estoque-container-moderna">
    @include('layouts.partials.clientes-hero', [
        'title' => 'Editar Usuário',
        'subtitle' => '',
        'stackLeft' => true,
    ])

    <div style="margin-top:8px;"> <!-- back button removed -->
    </div>

    <div class="container" style="max-width:720px;margin:0 auto;">
        <form method="POST" action="{{ route('admin.users.update', $user->id) }}" class="form-modern">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label>Nome</label>
                <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="form-group">
                <label>E-mail</label>
                <input name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
            </div>
            <div class="form-group">
                <label>Senha (deixe em branco para manter)</label>
                <input type="password" name="password" class="form-control">
            </div>
            <div class="form-group">
                <label>Confirmar senha</label>
                <input type="password" name="password_confirmation" class="form-control">
            </div>
            <div class="form-group">
                <label>Papel</label>
                <select name="role" class="form-control select" data-placeholder="Pesquisar papel (role)...">
                    <option value="">-- Selecionar --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r }}" {{ in_array($r, $user->roles->pluck('name')->toArray()) ? 'selected' : '' }}>{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Sites atribuídos</label>
                <select name="site_ids[]" class="form-control" multiple size="{{ min(8, max(3, $sites->count())) }}">
                    @foreach($sites as $site)
                        <option value="{{ $site->id }}" {{ in_array($site->id, old('site_ids', $selectedSites)) ? 'selected' : '' }}>{{ $site->nome }}</option>
                    @endforeach
                </select>
                <small>Obrigatório para sócios. Para outros perfis, sem seleção significa acesso a todos os sites, sempre um de cada vez.</small>
                @error('site_ids')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="form-footer">
                <button class="btn btn-primary" type="submit">Salvar</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
