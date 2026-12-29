@extends('layouts.app')

@section('title', 'Compra Concluída – AngolaWiFi')

@push('styles')
<style>
/* ── Checkout Confirmation ── namespace .cc-* ─────────────────────── */
.cc-page {
  font-family: Inter, system-ui, sans-serif;
  background: #f4f6f9;
  min-height: 80vh;
  padding: 2.5rem 0 5rem;
  color: #1a202c;
}
.cc-wrap {
  max-width: 960px;
  margin: 0 auto;
  padding: 0 1.25rem;
}

/* ── Success header ─────────────────────────────────────────── */
.cc-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: .75rem;
  margin-bottom: 2.25rem;
}
.cc-check-icon {
  width: 64px;
  height: 64px;
  background: #16a34a;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 20px rgba(22,163,74,.3);
}
.cc-check-icon .bi { color: #fff; }
.cc-title {
  font-size: 1.7rem;
  font-weight: 800;
  letter-spacing: -.03em;
  margin: 0;
}
.cc-subtitle {
  font-size: .95rem;
  color: #64748b;
  margin: 0;
  max-width: 480px;
  line-height: 1.55;
}

/* ── Grid ───────────────────────────────────────────────────── */
.cc-grid {
  display: grid;
  grid-template-columns: 1fr 1.4fr;
  gap: 1.25rem;
  align-items: start;
}

/* ── Cards ──────────────────────────────────────────────────── */
.cc-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  overflow: hidden;
}

/* ── Plan badge ─────────────────────────────────────────────── */
.cc-plan-badge {
  background: linear-gradient(135deg, #f7b500 0%, #e6a800 100%);
  padding: 1.5rem 1.75rem 1.25rem;
}
.cc-plan-label {
  font-size: .7rem;
  font-weight: 800;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: rgba(26,32,44,.55);
  margin: 0 0 .3rem;
}
.cc-plan-name {
  font-size: 1.3rem;
  font-weight: 800;
  color: #1a202c;
  margin: 0 0 .1rem;
}
.cc-plan-price {
  font-size: 1rem;
  font-weight: 700;
  color: #7a4f00;
  margin: 0;
}

/* ── Plan details list ──────────────────────────────────────── */
.cc-plan-details {
  padding: 1.25rem 1.75rem 1.5rem;
  display: flex;
  flex-direction: column;
  gap: .6rem;
}
.cc-detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: .85rem;
}
.cc-detail-lbl {
  color: #64748b;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: .45rem;
}
.cc-detail-lbl .bi { flex-shrink: 0; color: #94a3b8; }
.cc-detail-val {
  font-weight: 700;
  color: #1a202c;
  text-align: right;
}
.cc-divider {
  border: none;
  border-top: 1px solid #f1f5f9;
  margin: .25rem 0;
}

/* ── Code section ───────────────────────────────────────────── */
.cc-code-section {
  padding: 1.5rem 1.75rem;
}
.cc-code-label {
  font-size: .72rem;
  font-weight: 800;
  letter-spacing: .1em;
  text-transform: uppercase;
  color: #64748b;
  margin: 0 0 .85rem;
}
.cc-code-box {
  background: #1a202c;
  border-radius: 14px;
  padding: 1.5rem 1.75rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.25rem;
}
.cc-code-value {
  font-family: 'JetBrains Mono', 'Courier New', monospace;
  font-size: 2rem;
  font-weight: 800;
  letter-spacing: .18em;
  color: #f7b500;
  background: none;
  border: none;
  padding: 0;
  line-height: 1;
  user-select: all;
}
.cc-copy-btn {
  display: flex;
  align-items: center;
  gap: .4rem;
  padding: .55rem .9rem;
  background: rgba(247,181,0,.15);
  border: 1px solid rgba(247,181,0,.4);
  border-radius: 8px;
  color: #f7b500;
  font-size: .78rem;
  font-weight: 700;
  cursor: pointer;
  transition: background .15s;
  white-space: nowrap;
  flex-shrink: 0;
}
.cc-copy-btn:hover { background: rgba(247,181,0,.25); }
.cc-copy-btn .bi { flex-shrink: 0; }

/* ── Action buttons ─────────────────────────────────────────── */
.cc-actions {
  display: flex;
  flex-direction: column;
  gap: .65rem;
}
.cc-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: .55rem;
  padding: .9rem 1.25rem;
  border-radius: 12px;
  font-size: .92rem;
  font-weight: 800;
  text-decoration: none;
  border: none;
  cursor: pointer;
  transition: filter .15s, transform .12s;
  font-family: inherit;
  line-height: 1.2;
}
.cc-btn:hover { filter: brightness(.95); transform: translateY(-1px); }
.cc-btn--primary {
  background: #f7b500;
  color: #1a202c;
  box-shadow: 0 2px 12px rgba(247,181,0,.35);
}
.cc-btn--outline {
  background: #fff;
  color: #1a202c;
  border: 1.5px solid #e2e8f0;
}
.cc-btn--outline:hover { border-color: #f7b500; background: rgba(247,181,0,.06); }

/* ── Instructions card ──────────────────────────────────────── */
.cc-instructions {
  padding: 1.5rem 1.75rem;
}
.cc-instr-title {
  font-size: .88rem;
  font-weight: 800;
  color: #1a202c;
  margin: 0 0 1rem;
  letter-spacing: -.01em;
}
.cc-steps {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: .75rem;
}
.cc-step {
  display: flex;
  align-items: flex-start;
  gap: .75rem;
  font-size: .84rem;
  color: #374151;
  line-height: 1.5;
}
.cc-step-num {
  flex-shrink: 0;
  width: 22px;
  height: 22px;
  background: #f7b500;
  color: #1a202c;
  border-radius: 50%;
  font-size: .72rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: .15rem;
}
.cc-ref-note {
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px solid #f1f5f9;
  font-size: .78rem;
  color: #94a3b8;
  line-height: 1.6;
}
.cc-ref-note strong { color: #64748b; }

/* ── Account created banner ─────────────────────────────────── */
.cc-account-banner {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 10px;
  padding: .9rem 1.1rem;
  margin-top: 1rem;
  font-size: .83rem;
  color: #15803d;
  line-height: 1.5;
}
.cc-account-banner a { color: #16a34a; font-weight: 700; text-decoration: underline; }

/* ── Mobile ─────────────────────────────────────────────────── */
@media (max-width: 640px) {
  .cc-page { padding: 1.5rem 0 4rem; }
  .cc-grid { grid-template-columns: 1fr; }
  .cc-code-value { font-size: 1.6rem; }
  .cc-title { font-size: 1.35rem; }
}
</style>
@endpush

@section('content')
@php
  $waText = rawurlencode(
    "Olá! Seja bem-vindo(a) à AngolaWiFi\n\n"
    . "O seu código de acesso é: " . ($order->wifi_code ?? '') . "\n\n"
    . "Plano: " . ($order->plan_name ?? ($order->plan_id ?? '')) . "\n"
    . ($order->bonus_wifi_code ? "Bónus " . ($order->bonus_plan_name ?? 'promocional') . " (" . ($order->bonus_plan_validity ?? '') . "): " . $order->bonus_wifi_code . "\n" : '')
    . "Referência: #" . ($order->id ?? '') . "\n\n"
    . "Para utilizar:\n\n"
    . "1. Ligue-se à rede AngolaWiFi;\n"
    . "2. Abra o portal de acesso;\n"
    . "3. Introduza o código acima, valide e comece a navegar sem limites.\n\n"
    . "Agradecemos pela sua compra e desejamos uma excelente navegação!"
  );
  $waPhone = null; // URL sem destinatário — cliente escolhe no WhatsApp
@endphp

<div class="cc-page">
<div class="cc-wrap">

  {{-- Success header ─────────────────────────────────────── --}}
  <div class="cc-header store-confirmation-hero">
    <div class="cc-check-icon">
      <i class="bi bi-check-lg" aria-hidden="true" style="font-size:30px"></i>
    </div>
    <h1 class="cc-title">Compra Concluída!</h1>
    <p class="cc-subtitle">O seu código WiFi está pronto. Pode utilizá-lo imediatamente em qualquer ponto da rede AngolaWiFi.</p>
  </div>

  {{-- Grid ──────────────────────────────────────────────── --}}
  <div class="cc-grid">

    {{-- LEFT — plano + detalhes ───────────────────────── --}}
    <div class="cc-card store-plan-card">
      <div class="cc-plan-badge store-plan-summary">
        <p class="cc-plan-label">Plano adquirido</p>
        <p class="cc-plan-name">{{ $plan?->name ?? ($order->plan_name ?? 'Plano WiFi') }}</p>
        @if($plan)
          <p class="cc-plan-price">{{ number_format($plan->price_public_aoa, 0, ',', '.') }} Kz</p>
        @endif
      </div>
      <div class="cc-plan-details">
        @if($plan?->validity_label)
          <div class="cc-detail-row">
            <span class="cc-detail-lbl">
              <i class="bi bi-calendar-event" aria-hidden="true" style="font-size:13px"></i>
              Duração
            </span>
            <span class="cc-detail-val">{{ $plan->validity_label }}</span>
          </div>
        @endif
        @if($plan?->speed_label)
          <div class="cc-detail-row">
            <span class="cc-detail-lbl">
              <i class="bi bi-speedometer2" aria-hidden="true" style="font-size:13px"></i>
              Velocidade
            </span>
            <span class="cc-detail-val">{{ $plan->speed_label }}</span>
          </div>
        @endif
        <hr class="cc-divider">
        <div class="cc-detail-row">
          <span class="cc-detail-lbl">
            <i class="bi bi-receipt" aria-hidden="true" style="font-size:13px"></i>
            Referência
          </span>
          <span class="cc-detail-val">#{{ $order->id }}</span>
        </div>
        <div class="cc-detail-row">
          <span class="cc-detail-lbl">
            <i class="bi bi-credit-card" aria-hidden="true" style="font-size:13px"></i>
            Método
          </span>
          <span class="cc-detail-val" style="display:flex;align-items:center;gap:.5rem;">
            <img src="/img/emis_logo.jpg" alt="EMIS" height="48" style="display:block;width:auto;">
          </span>
        </div>
        @if($plan)
          <hr class="cc-divider">
          <div class="cc-detail-row">
            <span class="cc-detail-lbl" style="font-weight:700;color:#1a202c;">Total pago</span>
            <span class="cc-detail-val" style="font-size:1rem;color:#f7b500;">{{ number_format($plan->price_public_aoa, 0, ',', '.') }} AOA</span>
          </div>
        @endif
      </div>
    </div>

    {{-- RIGHT — código + acções ───────────────────────── --}}
    <div class="cc-card">
      <div class="cc-code-section">
        <p class="cc-code-label">O seu código WiFi</p>

        @if(!empty($order->wifi_code))
          <div class="cc-code-box">
            <code class="cc-code-value" id="ccCode">{{ $order->wifi_code }}</code>
            <button type="button" class="cc-copy-btn" id="ccCopyBtn" onclick="ccCopy()">
              <i class="bi bi-clipboard" aria-hidden="true" style="font-size:14px"></i>
              <span id="ccCopyLbl">Copiar</span>
            </button>
          </div>

          @if($order->bonus_wifi_code)
            <p class="cc-code-label" style="margin-top:1.2rem;">Bónus promocional: {{ $order->bonus_plan_name }} ({{ $order->bonus_plan_validity }})</p>
            <div class="cc-code-box">
              <code class="cc-code-value">{{ $order->bonus_wifi_code }}</code>
            </div>
          @elseif($order->bonus_delivery_status === 'stock_unavailable')
            <p style="margin:.75rem 0;color:#b45309;">O seu bónus está a ser verificado pela equipa AngolaWiFi. Contactaremos o cliente para concluir a entrega.</p>
          @endif

          @if(!empty($order->customer_email))
            <p style="font-size:.8rem;color:#64748b;margin:0 0 1.1rem;display:flex;align-items:center;gap:.4rem;">
              <i class="bi bi-envelope" aria-hidden="true" style="font-size:13px"></i>
              Código enviado para <strong>{{ $order->customer_email }}</strong>
            </p>
          @endif

          <div class="cc-actions">
            @if(!empty($order->wifi_code))
              <a href="https://wa.me/?text={{ $waText }}"
                 target="_blank" rel="noopener"
                 class="cc-btn cc-btn--primary">
                <i class="bi bi-whatsapp" aria-hidden="true" style="font-size:18px"></i>
                Enviar por WhatsApp
              </a>
            @endif
            <a href="{{ url('/') }}" class="cc-btn cc-btn--outline">
              <i class="bi bi-arrow-left" aria-hidden="true" style="font-size:16px"></i>
              Comprar outro plano
            </a>
          </div>

        @else
          <p style="font-size:.88rem;color:#64748b;line-height:1.6;">O código está a ser processado. Se não aparecer em breve, contacte o suporte AngolaWiFi.</p>
        @endif

        @if(!empty($order->customer_email))
          <div class="cc-account-banner">
            Consulte o histórico em <a href="{{ route('account.index') }}">Minha Conta</a>.
            Para entrar, confirme o código enviado para o seu e-mail.
          </div>
        @endif
      </div>

      {{-- Instruções ────────────────────────────────── --}}
      <div class="cc-instructions" style="border-top:1px solid #f1f5f9;">
        <p class="cc-instr-title">Como utilizar o código</p>
        <ol class="cc-steps">
          <li class="cc-step"><span class="cc-step-num">1</span><span>Ligue-se à rede WiFi <strong>AngolaWiFi</strong> no seu dispositivo.</span></li>
          <li class="cc-step"><span class="cc-step-num">2</span><span>Abra o browser — será redirecionado para o portal de acesso.</span></li>
          <li class="cc-step"><span class="cc-step-num">3</span><span>Introduza o código acima e clique em <strong>Ligar</strong>.</span></li>
          <li class="cc-step"><span class="cc-step-num">4</span><span>Pronto — está a navegar!</span></li>
        </ol>
        <p class="cc-ref-note">Ref. pedido: <strong>#{{ $order->id }}</strong></p>
      </div>
    </div>

  </div>
</div>
</div>

@push('scripts')
<script>
function ccCopy() {
  var code = document.getElementById('ccCode');
  var lbl  = document.getElementById('ccCopyLbl');
  if (!code || !lbl) return;
  navigator.clipboard.writeText(code.textContent.trim()).then(function() {
    lbl.textContent = 'Copiado!';
    setTimeout(function(){ lbl.textContent = 'Copiar'; }, 2000);
  }).catch(function() {
    var range = document.createRange();
    range.selectNode(code);
    window.getSelection().removeAllRanges();
    window.getSelection().addRange(range);
  });
}
</script>
@endpush
@endsection
