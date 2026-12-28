@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

<div class="estoque-container-moderna whatsapp-page">
    @include('layouts.partials.clientes-hero', [
        'title'    => 'Comunicados WhatsApp',
        'subtitle' => 'Escreva uma mensagem livre e envie para todos os clientes ou para números específicos.',
        'stackLeft' => true,
    ])

    <div class="sg-action-bar">
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">← Painel</a>
        <a href="{{ route('saldo-whatsapp.index') }}" class="btn btn-ghost">Ver saldo WhatsApp</a>
    </div>

    {{-- Resultado do envio --}}
    @if (session('resultado'))
        @php $r = session('resultado'); @endphp
        <div class="resultado-box">
            <div class="{{ ($r['falhados'] === 0 && !$r['sem_saldo']) ? 'ok' : 'err' }}">
                <strong>{{ $r['resumo'] }}</strong>
                @if (! empty($r['erros']))
                    <ul>
                        @foreach ($r['erros'] as $erro)
                            <li>{{ $erro }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="resultado-box">
            <div class="err">{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('whatsapp-comunicado.enviar') }}" id="form-comunicado">
        @csrf

        <div class="comunicado-grid">

            {{-- Coluna esquerda: mensagem --}}
            <div class="card-comunicado">
                <h3>Mensagem</h3>

                <label >Texto da mensagem</label>
                <textarea name="mensagem" id="mensagem" rows="12"
                          maxlength="4000" placeholder="Escreva a sua mensagem aqui…"
                          class="search-input"
                          required>{{ old('mensagem') }}</textarea>
                <div class="comunicado-counter">
                    <span id="char-count">0</span>/4000 caracteres
                </div>

                <div class="custo-bar" id="custo-bar">
                    <span>Destinatários seleccionados: <strong id="total-dest">0</strong></span>
                    <span>Custo estimado: <strong id="custo-total">0,00 Kz</strong></span>
                </div>

                @php $saldoNum = (float) $saldo; $alertaSaldo = $saldoNum < 500; @endphp
                @if ($alertaSaldo)
                    <div class="alerta-saldo">
                        ⚠️ Saldo disponível: <strong>{{ number_format($saldo, 2, ',', '.') }} Kz</strong>. Recarregue antes de enviar.
                    </div>
                @else
                    <div class="comunicado-saldo">
                        Saldo disponível: <strong>{{ number_format($saldo, 2, ',', '.') }} Kz</strong>
                    </div>
                @endif

                <button type="submit" class="btn btn-search" id="btn-enviar">
                    Enviar mensagem
                </button>
            </div>

            {{-- Coluna direita: destinatários --}}
            <div class="card-comunicado">
                <h3>Destinatários</h3>

                <div class="modo-radio">
                    <label>
                        <input type="radio" name="modo" value="todos" id="modo-todos"
                               {{ old('modo', 'todos') === 'todos' ? 'checked' : '' }}>
                        <span>
                            <strong>Todos os clientes activos</strong>
                            <span class="comunicado-option-help">{{ $clientes->count() }} cliente(s) com número de telefone</span>
                        </span>
                    </label>

                    <label>
                        <input type="radio" name="modo" value="seleccionados" id="modo-seleccionados"
                               {{ old('modo') === 'seleccionados' ? 'checked' : '' }}>
                        <span>
                            <strong>Seleccionar clientes específicos</strong>
                            <span class="comunicado-option-help">Escolha da lista de clientes</span>
                        </span>
                    </label>

                    <label>
                        <input type="radio" name="modo" value="manuais" id="modo-manuais"
                               {{ old('modo') === 'manuais' ? 'checked' : '' }}>
                        <span>
                            <strong>Números manuais</strong>
                            <span class="comunicado-option-help">Cole ou escreva números separados por vírgula ou linha</span>
                        </span>
                    </label>
                </div>

                {{-- Painel: seleccionar clientes --}}
                <div id="painel-seleccionados">
                    <input type="text" id="filtro-clientes" class="search-input" placeholder="Filtrar clientes…" autocomplete="off">
                    <div class="comunicado-selection-actions">
                        <button type="button" onclick="selectAll(true)" class="btn btn-ghost">Todos</button>
                        <button type="button" onclick="selectAll(false)" class="btn btn-ghost">Nenhum</button>
                    </div>
                    <div class="cliente-lista" id="lista-clientes">
                        @foreach ($clientes as $c)
                            <label class="cliente-item" data-nome="{{ strtolower($c->nome) }}">
                                <input type="checkbox" name="cliente_ids[]" value="{{ $c->id }}"
                                       class="cb-cliente"
                                       {{ is_array(old('cliente_ids')) && in_array($c->id, old('cliente_ids')) ? 'checked' : '' }}>
                                <span>
                                    <strong>{{ $c->nome }}</strong>
                                    <span class="comunicado-contact">{{ $c->contato }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Painel: números manuais --}}
                <div id="painel-manuais">
                    <label >
                        Um número por linha, ou separados por vírgula. <br>
                        Formato local (9XXXXXXXX) ou internacional (244XXXXXXXXX).
                    </label>
                    <textarea name="numeros" id="numeros" rows="10"
                              class="search-input"
                              placeholder="912345678&#10;923456789&#10;244912345678">{{ old('numeros') }}</textarea>
                </div>

                {{-- Modo todos: informativo --}}
                <div id="painel-todos">
                    <div class="comunicado-all-note">
                        A mensagem será enviada a <strong>{{ $clientes->count() }}</strong> cliente(s) que têm número de telefone registado.
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

@push('scripts')
<script>
const CUSTO = {{ $custoPorMensagem }};
const TOTAL_CLIENTES = {{ $clientes->count() }};

// Contagem de caracteres
const msgArea = document.getElementById('mensagem');
const charCount = document.getElementById('char-count');
msgArea.addEventListener('input', () => { charCount.textContent = msgArea.value.length; atualizarCusto(); });
charCount.textContent = msgArea.value.length;

// Alternar painéis de modo
const modos = document.querySelectorAll('input[name="modo"]');
modos.forEach(r => r.addEventListener('change', alternarPainel));

function alternarPainel() {
    const modo = document.querySelector('input[name="modo"]:checked')?.value;
    document.getElementById('painel-todos').style.display        = modo === 'todos'         ? '' : 'none';
    document.getElementById('painel-seleccionados').style.display = modo === 'seleccionados' ? '' : 'none';
    document.getElementById('painel-manuais').style.display      = modo === 'manuais'        ? '' : 'none';
    atualizarCusto();
}
alternarPainel();

// Filtro da lista de clientes
document.getElementById('filtro-clientes').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#lista-clientes .cliente-item').forEach(el => {
        el.style.display = el.dataset.nome.includes(q) ? '' : 'none';
    });
});

// Seleccionar tudo / nenhum
function selectAll(check) {
    document.querySelectorAll('.cb-cliente').forEach(cb => { cb.checked = check; });
    atualizarCusto();
}
document.querySelectorAll('.cb-cliente').forEach(cb => cb.addEventListener('change', atualizarCusto));

// Contar manuais
document.getElementById('numeros').addEventListener('input', atualizarCusto);

function contarManuais() {
    const txt = document.getElementById('numeros').value;
    if (!txt.trim()) return 0;
    return txt.split(/[\n,;]+/).filter(n => n.trim() !== '').length;
}

function atualizarCusto() {
    const modo = document.querySelector('input[name="modo"]:checked')?.value;
    let n = 0;
    if (modo === 'todos') n = TOTAL_CLIENTES;
    else if (modo === 'seleccionados') n = document.querySelectorAll('.cb-cliente:checked').length;
    else if (modo === 'manuais') n = contarManuais();

    document.getElementById('total-dest').textContent = n;
    const custo = (n * CUSTO).toFixed(2).replace('.', ',');
    document.getElementById('custo-total').textContent = custo + ' Kz';
}

// Confirmação antes de enviar
document.getElementById('form-comunicado').addEventListener('submit', function (e) {
    const modo = document.querySelector('input[name="modo"]:checked')?.value;
    let n = 0;
    if (modo === 'todos') n = TOTAL_CLIENTES;
    else if (modo === 'seleccionados') n = document.querySelectorAll('.cb-cliente:checked').length;
    else if (modo === 'manuais') n = contarManuais();

    if (n === 0) { e.preventDefault(); alert('Seleccione pelo menos um destinatário.'); return; }

    const custo = (n * CUSTO).toFixed(2).replace('.', ',');
    if (!confirm(`Confirma o envio para ${n} destinatário(s)?\nCusto estimado: ${custo} Kz`)) {
        e.preventDefault();
        return;
    }
    document.getElementById('btn-enviar').disabled = true;
    document.getElementById('btn-enviar').textContent = 'A enviar…';
});

atualizarCusto();
</script>
@endpush
@endsection
