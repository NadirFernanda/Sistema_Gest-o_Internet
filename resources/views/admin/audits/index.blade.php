@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

<div class="estoque-container-moderna">
    @include('layouts.partials.clientes-hero', [
        'title' => 'Auditoria',
        'subtitle' => '',
        'stackLeft' => true,
    ])

        {{-- Toolbar padrão (pesquisar à esquerda, CTAs à direita) --}}
        <div class="clientes-toolbar">
            <form method="GET" action="{{ url()->current() }}" class="search-form-inline">
                <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar auditoria por usuário, ação, módulo ou resumo..." class="search-input" />
                <button type="submit" class="btn btn-search">Pesquisar</button>
                @if(request()->query())
                    <a href="{{ url()->current() }}" class="btn btn-ghost" style="margin-left:6px;">Limpar</a>
                @endif
            </form>
            <div style="display:flex;gap:8px;align-items:center;">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
            </div>
        </div>

    {{-- filtro removido conforme solicitado: permanecer apenas header e tabela --}}

    <div class="estoque-tabela-moderna">
        <table class="tabela-estoque-moderna" style="width:100%;border-collapse:separate;">
            <thead>
                <tr>
                    <th style="text-align:center;vertical-align:middle;">ID</th>
                    <th style="text-align:center;vertical-align:middle;">Quando</th>
                    <th style="text-align:center;vertical-align:middle;">Usuário</th>
                    <th style="text-align:center;vertical-align:middle;">Ação</th>
                    <th style="text-align:center;vertical-align:middle;">Módulo</th>
                    <th style="text-align:center;vertical-align:middle;">Recurso</th>
                    <th style="text-align:center;vertical-align:middle;">Resumo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($audits as $a)
                    <tr>
                        <td style="text-align:center;vertical-align:middle;">{{ $a->id }}</td>
                        <td style="text-align:center;vertical-align:middle;">{{ $a->created_at }}</td>
                        <td style="text-align:center;vertical-align:middle;">
                            {{ $a->actor_name ?? (\App\Models\User::find($a->user_id)?->name ?? $a->user_id) }}
                            ({{ \App\Services\AuditService::translateRole($a->actor_role ?? $a->role) }})
                        </td>
                        <td style="text-align:center;vertical-align:middle;">{{ \App\Services\AuditService::translateAction($a->action) }}</td>
                        <td style="text-align:center;vertical-align:middle;">{{ $a->module ?? class_basename($a->resource_type ?? $a->auditable_type) }}</td>
                        <td style="text-align:center;vertical-align:middle;">{{ class_basename($a->resource_type ?? $a->auditable_type) }}#{{ $a->resource_id ?? $a->auditable_id }}</td>
                        <td style="text-align:center;vertical-align:middle;">{{ \App\Services\AuditService::formatHumanReadable($a) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $audits->links() }}
</div>
@endsection
@push('scripts')
    <script>
document.addEventListener('DOMContentLoaded', function(){
    function fetchAndPopulate(url, selectId, q){
        var sel = document.getElementById(selectId);
        if (!sel) return;
        var selected = sel.dataset.selected || '';
        var fullUrl = url + (q ? ('?q=' + encodeURIComponent(q)) : '');
        fetch(fullUrl, {credentials: 'same-origin'})
            .then(function(r){ return r.json(); })
            .then(function(list){
                // clear existing options except first (placeholder)
                while (sel.options.length > 1) sel.remove(1);
                list.forEach(function(item){
                    var opt = document.createElement('option');
                    opt.value = item;
                    if (selectId === 'action-select'){
                        var actionTranslations = { 'create':'Criar','created':'Criado','update':'Atualizar','updated':'Atualizado','delete':'Remover','deleted':'Removido','restore':'Restaurar','restored':'Restaurado','login':'Login','logout':'Logout','attach':'Associar','detach':'Desassociar' };
                        opt.text = actionTranslations[item] || item;
                    } else {
                        opt.text = item;
                    }
                    sel.appendChild(opt);
                });
                if (selected) sel.value = selected;
                sel.dataset.loaded = '1';
            })
            .catch(function(){ /* ignore */ });
    }

    // simple debounce
    function debounce(fn, delay){
        var t;
        return function(){
            var args = arguments;
            clearTimeout(t);
            t = setTimeout(function(){ fn.apply(null, args); }, delay);
        };
    }

    var modSel = document.getElementById('module-select');
    var modSearch = document.getElementById('module-search');
    // If server did not pre-render options or select has only placeholder, populate it via AJAX
    if (modSel && (!modSel.dataset || !modSel.dataset.loaded || modSel.options.length <= 1)) {
        fetchAndPopulate('{{ url('/admin/audit-logs/modules') }}', 'module-select');
    }
    var actSel = document.getElementById('action-select');
    if (actSel && (!actSel.dataset || !actSel.dataset.loaded || actSel.options.length <= 1)) {
        fetchAndPopulate('{{ url('/admin/audit-logs/actions') }}', 'action-select');
    }
    // client-side translations for common actions (fallback when actions are loaded via AJAX)
    var actionTranslations = {
        'create': 'Criar',
        'created': 'Criado',
        'update': 'Atualizar',
        'updated': 'Atualizado',
        'delete': 'Remover',
        'deleted': 'Removido',
        'restore': 'Restaurar',
        'restored': 'Restaurado',
        'login': 'Login',
        'logout': 'Logout',
        'attach': 'Associar',
        'detach': 'Desassociar'
    };
    // New: unified autocomplete using datalist
    var modInput = document.getElementById('module-autocomplete');
    var moduleList = document.getElementById('module-list');
    if (modInput){
        var dropdown = document.getElementById('module-dropdown');
        var activeIndex = -1;
        var currentItems = [];

        function renderDropdown(list){
            currentItems = list || [];
            activeIndex = -1;
            if (!dropdown) return;
            dropdown.innerHTML = '';
            if (!currentItems.length) { dropdown.style.display = 'none'; return; }
            currentItems.forEach(function(item, idx){
                var el = document.createElement('div');
                el.className = 'module-item';
                el.dataset.index = idx;
                el.dataset.value = item;
                el.style.padding = '8px 10px';
                el.style.cursor = 'pointer';
                el.style.borderBottom = '1px solid #f3f3f3';
                el.textContent = item;
                el.addEventListener('mousedown', function(e){ // use mousedown to set before blur
                    e.preventDefault();
                    modInput.value = item;
                    dropdown.style.display = 'none';
                });
                dropdown.appendChild(el);
            });
            dropdown.style.display = 'block';
        }

        function fetchModules(q){
            var url = '{{ url('/admin/audit-logs/modules') }}' + (q ? ('?q=' + encodeURIComponent(q)) : '');
            fetch(url, {credentials: 'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(list){ renderDropdown(list); })
                .catch(function(){ /* ignore */ });
        }

        // if server provided initial list, render it
        try{
            var initial = JSON.parse(modInput.dataset.initial || '[]');
            if (initial && initial.length) renderDropdown(initial.slice(0,100));
        } catch(e) { /* ignore */ }

        modInput.addEventListener('input', debounce(function(e){
            var q = e.target.value || '';
            if (!q) {
                // show initial list if any
                try{ var init = JSON.parse(modInput.dataset.initial || '[]'); if (init && init.length) return renderDropdown(init.slice(0,100)); }catch(_){}
                dropdown.style.display = 'none';
                return;
            }
            fetchModules(q);
        }, 200));

        modInput.addEventListener('keydown', function(e){
            if (!dropdown || dropdown.style.display === 'none') return;
            var items = dropdown.querySelectorAll('.module-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown'){
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, items.length - 1);
                items.forEach(function(it,i){ it.style.background = i === activeIndex ? '#f5f0d8' : ''; });
                items[activeIndex].scrollIntoView({block:'nearest'});
            } else if (e.key === 'ArrowUp'){
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                items.forEach(function(it,i){ it.style.background = i === activeIndex ? '#f5f0d8' : ''; });
                items[activeIndex].scrollIntoView({block:'nearest'});
            } else if (e.key === 'Enter'){
                if (activeIndex >=0 && items[activeIndex]){
                    e.preventDefault();
                    modInput.value = items[activeIndex].dataset.value;
                    dropdown.style.display = 'none';
                }
            } else if (e.key === 'Escape'){
                dropdown.style.display = 'none';
            }
        });

        // close when clicking outside
        document.addEventListener('click', function(ev){
            if (!dropdown) return;
            if (ev.target === modInput) return;
            if (!dropdown.contains(ev.target)) dropdown.style.display = 'none';
        });
    }

    // Action autocompleter
    var actInput = document.getElementById('action-autocomplete');
    if (actInput){
        var actDropdown = document.getElementById('action-dropdown');
        var actActive = -1;
        var actItems = [];

        function renderActionDropdown(list){
            actItems = list || [];
            actActive = -1;
            if (!actDropdown) return;
            actDropdown.innerHTML = '';
            if (!actItems.length) { actDropdown.style.display = 'none'; return; }
            actItems.forEach(function(item, idx){
                var el = document.createElement('div');
                el.className = 'action-item';
                el.dataset.index = idx;
                el.dataset.value = item;
                el.style.padding = '8px 10px';
                el.style.cursor = 'pointer';
                el.style.borderBottom = '1px solid #f3f3f3';
                el.textContent = (item && item.length) ? (item) : item;
                el.addEventListener('mousedown', function(e){ e.preventDefault(); actInput.value = item; actDropdown.style.display = 'none'; });
                actDropdown.appendChild(el);
            });
            actDropdown.style.display = 'block';
        }

        function fetchActions(q){
            var url = '{{ url('/admin/audit-logs/actions') }}' + (q ? ('?q=' + encodeURIComponent(q)) : '');
            fetch(url, {credentials: 'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(list){ renderActionDropdown(list); })
                .catch(function(){ /* ignore */ });
        }

        try{ var initialActs = JSON.parse(actInput.dataset.initial || '[]'); if (initialActs && initialActs.length) renderActionDropdown(initialActs.slice(0,100)); } catch(e){}

        actInput.addEventListener('input', debounce(function(e){ var q = e.target.value || ''; if (!q){ try{ var ia = JSON.parse(actInput.dataset.initial || '[]'); if (ia && ia.length) return renderActionDropdown(ia.slice(0,100)); }catch(_){} actDropdown.style.display='none'; return; } fetchActions(q); }, 200));

        actInput.addEventListener('keydown', function(e){ if (!actDropdown || actDropdown.style.display === 'none') return; var items = actDropdown.querySelectorAll('.action-item'); if (!items.length) return; if (e.key === 'ArrowDown'){ e.preventDefault(); actActive = Math.min(actActive + 1, items.length - 1); items.forEach(function(it,i){ it.style.background = i === actActive ? '#f5f0d8' : ''; }); items[actActive].scrollIntoView({block:'nearest'}); } else if (e.key === 'ArrowUp'){ e.preventDefault(); actActive = Math.max(actActive - 1, 0); items.forEach(function(it,i){ it.style.background = i === actActive ? '#f5f0d8' : ''; }); items[actActive].scrollIntoView({block:'nearest'}); } else if (e.key === 'Enter'){ if (actActive >=0 && items[actActive]){ e.preventDefault(); actInput.value = items[actActive].dataset.value; actDropdown.style.display='none'; } } else if (e.key === 'Escape'){ actDropdown.style.display='none'; } });

        document.addEventListener('click', function(ev){ if (!actDropdown) return; if (ev.target === actInput) return; if (!actDropdown.contains(ev.target)) actDropdown.style.display = 'none'; });
    }
});
</script>
@endpush
