@extends('layouts.app')

@section('seo_title', 'Quero ser Revendedor | Programa de Parceria AngolaWiFi')
@section('seo_description', 'Torne-se parceiro oficial da AngolaWiFi. Revenda vouchers WiFi com lucro garantido, painel de gestão dedicado e suporte da equipa. Registe-se gratuitamente.')

@push('styles')
<style>
  .reseller-apply-page{background:linear-gradient(180deg,#eef4fb 0%,#f8fafc 48%,#fff 100%);padding:clamp(1rem,3vw,2.5rem) 0 clamp(3rem,6vw,6rem)}
  .reseller-apply-page .reseller-page{max-width:1180px;padding:0 var(--page-gutter)}
  .reseller-hero{position:relative;display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);align-items:center;gap:clamp(1.5rem,4vw,4rem);overflow:hidden;min-height:440px;padding:clamp(2rem,5vw,4.5rem);border-radius:28px;background:radial-gradient(circle at 87% 16%,rgba(247,181,0,.17),transparent 29%),linear-gradient(135deg,#071124,#102b58 68%,#0a4581);color:#fff;box-shadow:0 24px 60px rgba(6,25,61,.18)}
  .reseller-hero::after{content:"";position:absolute;right:-100px;bottom:-175px;width:420px;height:420px;border:1px solid rgba(255,255,255,.12);border-radius:50%;box-shadow:0 0 0 65px rgba(255,255,255,.035),0 0 0 130px rgba(255,255,255,.025);pointer-events:none}
  .reseller-hero__copy,.reseller-hero__visual{position:relative;z-index:1;min-width:0}
  .reseller-apply-page .reseller-badge{display:inline-flex;gap:.5rem;align-items:center;margin:0 0 1.15rem;padding:.4rem .75rem;border:1px solid rgba(247,181,0,.35);border-radius:999px;background:rgba(247,181,0,.12);color:#ffd663;font-size:.72rem;letter-spacing:.08em}
  .reseller-apply-page .reseller-title{max-width:690px;margin:0 0 1.1rem;color:#fff;font-size:clamp(2.2rem,4.8vw,4.2rem);font-weight:900;line-height:1.06;letter-spacing:-.05em}
  .reseller-title span{color:#f7b500}
  .reseller-apply-page .reseller-lead{max-width:610px;margin:0;color:#d5e1ef;font-size:clamp(.98rem,1.5vw,1.1rem);line-height:1.7}
  .reseller-hero__actions{display:flex;flex-wrap:wrap;align-items:center;gap:.85rem;margin-top:1.7rem}
  .reseller-hero__action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:.75rem 1.2rem;border-radius:10px;background:#f7b500;color:#14213a;font-size:.94rem;font-weight:800;text-decoration:none;transition:transform .2s,background .2s}
  .reseller-hero__action:hover{background:#ffcc3f;transform:translateY(-2px)}
  .reseller-hero__note{color:#d5e1ef;font-size:.82rem}
  .reseller-hero__visual{display:grid;place-items:center;min-height:300px}
  .reseller-preview{width:min(100%,340px);padding:1.4rem;border:1px solid rgba(255,255,255,.22);border-radius:22px;background:linear-gradient(160deg,rgba(255,255,255,.16),rgba(255,255,255,.06));box-shadow:0 25px 55px rgba(0,0,0,.23);backdrop-filter:blur(10px);transform:rotate(3deg)}
  .reseller-preview__top{display:flex;align-items:center;justify-content:space-between;gap:1rem;color:#dce8f7;font-size:.76rem;font-weight:700}
  .reseller-preview__signal{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;background:#f7b500;color:#0c2344}
  .reseller-preview__title{margin:2rem 0 .5rem;color:#fff;font-size:1.35rem;font-weight:800;line-height:1.25}
  .reseller-preview__text{margin:0;color:#c9d8ea;font-size:.88rem;line-height:1.5}
  .reseller-preview__footer{display:flex;align-items:center;gap:.65rem;margin-top:1.6rem;padding-top:1rem;border-top:1px solid rgba(255,255,255,.2);color:#fff;font-size:.83rem;font-weight:700}
  .reseller-preview__dot{width:9px;height:9px;border-radius:50%;background:#f7b500;box-shadow:0 0 0 5px rgba(247,181,0,.16)}
  .reseller-benefits{padding:clamp(2.5rem,5vw,4.5rem) 0}
  .reseller-section-label{display:block;margin:0 0 .55rem;color:#9b6900;font-size:.72rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase}
  .reseller-benefits h2,.reseller-form-aside h2{margin:0;color:#0b2349;font-size:clamp(1.65rem,3vw,2.45rem);line-height:1.15;letter-spacing:-.035em}
  .reseller-benefits__intro{max-width:630px;margin:.65rem 0 1.5rem;color:#526477;line-height:1.6}
  .reseller-apply-page .reseller-points{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}
  .reseller-apply-page .reseller-points li{min-height:165px;padding:1.25rem;border:1px solid #dfe7ef;border-radius:16px;background:#fff;box-shadow:0 8px 24px rgba(16,37,71,.06);font-size:.89rem;line-height:1.55}
  .reseller-apply-page .reseller-points li::before{position:static;display:grid;place-items:center;width:32px;height:32px;margin-bottom:.9rem;border-radius:9px;background:#fff3cf;color:#8b6100;font-size:1.2rem;font-family:'bootstrap-icons';content:'\f633'}
  .reseller-form-shell{display:grid;grid-template-columns:minmax(240px,.65fr) minmax(0,1.35fr);gap:clamp(1.25rem,4vw,3rem);align-items:start;padding:clamp(1.25rem,4vw,3.25rem);border:1px solid #dfe7ef;border-radius:24px;background:#fff;box-shadow:0 18px 50px rgba(18,42,76,.08);scroll-margin-top:110px}
  .reseller-form-aside{padding:clamp(.5rem,2vw,1.5rem) 0}
  .reseller-form-aside>p:not(.reseller-section-label){color:#526477;line-height:1.65}
  .reseller-process{display:grid;gap:1rem;margin:2rem 0 0;padding:0;list-style:none}
  .reseller-process li{display:flex;align-items:flex-start;gap:.8rem;color:#31445b;font-size:.9rem;line-height:1.45}
  .reseller-process span{display:grid;place-items:center;flex:0 0 28px;width:28px;height:28px;border-radius:50%;background:#fff2ca;color:#6d4b00;font-size:.75rem;font-weight:800}
  .reseller-apply-page .reseller-form-card{min-width:0;padding:clamp(1.25rem,3vw,2rem);border:1px solid #e3e9f0;border-radius:18px;background:#f8fbff;box-shadow:none}
  .reseller-apply-page .reseller-form-title{font-size:1.45rem;letter-spacing:-.025em}
  .reseller-apply-page .reseller-form-subtitle{margin-bottom:1.4rem}
  .reseller-apply-page .reseller-form-grid{gap:1rem}
  .reseller-apply-page .reseller-form-row{gap:.35rem}
  .reseller-apply-page .reseller-form-row label{font-size:.84rem;font-weight:700}
  .reseller-choice-field{min-width:0;margin:0;padding:0;border:0}
  .reseller-choice-field legend{margin-bottom:.45rem;color:var(--text-dark);font-size:.84rem;font-weight:700}
  .reseller-apply-page .reseller-form-row input:not([type=radio]){min-height:46px;border:1px solid #cbd7e5;border-radius:9px;background:#fff}
  .reseller-apply-page .reseller-radio-option{padding:.7rem .85rem;border:1px solid #d9e3ee;border-radius:10px;background:#fff;font-size:.86rem;line-height:1.4}
  .reseller-apply-page .reseller-radio-option:has(input:checked){border-color:#d4a017;background:#fff9e8}
  .reseller-apply-page .reseller-fixed-message{margin-top:.2rem;background:#eef5fc;border-color:#cad9eb}
  .reseller-apply-page .reseller-form-actions .btn-primary{min-height:48px;padding:.75rem 1.5rem;border-radius:10px}
  @media(max-width:900px){.reseller-apply-page .reseller-points{grid-template-columns:repeat(2,minmax(0,1fr))}.reseller-form-shell{grid-template-columns:1fr}.reseller-form-aside{padding:0}.reseller-process{grid-template-columns:repeat(3,minmax(0,1fr));margin-top:1.25rem}}
  @media(max-width:700px){.reseller-hero{grid-template-columns:1fr;min-height:0;padding:2rem 1.35rem}.reseller-hero__visual{min-height:0}.reseller-preview{max-width:290px;transform:none}.reseller-apply-page .reseller-title{font-size:clamp(2rem,8vw,3rem)}.reseller-form-shell{padding:1rem}.reseller-process{grid-template-columns:1fr}.reseller-apply-page .reseller-form-grid{grid-template-columns:1fr}}
  @media(max-width:480px){.reseller-apply-page .reseller-points{grid-template-columns:1fr}.reseller-apply-page .reseller-points li{min-height:0}.reseller-hero__action{width:100%}.reseller-hero__note{width:100%;text-align:center}.reseller-apply-page .reseller-form-actions .btn-primary{width:100%}}
</style>
@endpush

@section('content')
  <div class="reseller-apply-page">
    <div class="reseller-page container">
      <section class="reseller-hero" aria-labelledby="reseller-title">
        <div class="reseller-hero__copy">
          <span class="reseller-badge">Programa de Revenda AngolaWiFi</span>
          <h1 class="reseller-title" id="reseller-title">Leve internet mais longe. <span>Cresça connosco.</span></h1>
          <p class="reseller-lead">Torne o seu negócio num ponto de venda de vouchers WiFi. Conte com uma plataforma de gestão, descontos por volume e apoio da nossa equipa.</p>
          <div class="reseller-hero__actions">
            <a class="reseller-hero__action" href="#candidatura">Quero ser revendedor <span aria-hidden="true">&nbsp;→</span></a>
            <span class="reseller-hero__note">Candidatura simples e gratuita</span>
          </div>
        </div>
        <div class="reseller-hero__visual" aria-hidden="true">
          <div class="reseller-preview">
            <div class="reseller-preview__top"><span>AngolaWiFi · Parceiros</span><span class="reseller-preview__signal">◉</span></div>
            <p class="reseller-preview__title">O seu negócio, sempre ligado.</p>
            <p class="reseller-preview__text">Vouchers digitais e ferramentas para gerir as suas vendas num só lugar.</p>
            <div class="reseller-preview__footer"><span class="reseller-preview__dot"></span> Programa de revenda</div>
          </div>
        </div>
      </section>

      <section class="reseller-benefits" aria-labelledby="reseller-benefits-title">
        <span class="reseller-section-label">Porquê ser parceiro</span>
        <h2 id="reseller-benefits-title">Uma oportunidade para o seu negócio</h2>
        <p class="reseller-benefits__intro">Tudo o que precisa para oferecer acesso WiFi aos seus clientes e acompanhar a sua operação.</p>
        <ul class="reseller-points">
          <li>Descontos progressivos de acordo com o volume de compra de vouchers.</li>
          <li>Códigos de acesso digitais para uma revenda rápida e simples.</li>
          <li>Suporte técnico e comercial da equipa AngolaWiFi.</li>
          <li>Um modelo adaptado a lojas, bares, restaurantes, salões e outros espaços.</li>
        </ul>
      </section>

      <section class="reseller-form-shell" id="candidatura" aria-labelledby="reseller-form-title">
        <div class="reseller-form-aside">
          <span class="reseller-section-label">Comece aqui</span>
          <h2>Junte-se à rede AngolaWiFi</h2>
          <p>Conte-nos onde pretende vender e como será feita a ligação à internet. A nossa equipa analisará a sua candidatura.</p>
          <ol class="reseller-process">
            <li><span>1</span> Preencha os seus dados</li>
            <li><span>2</span> Envie a candidatura</li>
            <li><span>3</span> Aguarde o nosso contacto</li>
          </ol>
        </div>
        <div class="reseller-form-card">
        <h2 class="reseller-form-title" id="reseller-form-title">Formulário de adesão</h2>
        <p class="reseller-form-subtitle">Preencha os seus dados. Campos marcados com * são obrigatórios.</p>

        @if ($errors->any())
          <div class="reseller-errors">
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('reseller.apply.submit') }}" class="reseller-form">
          @csrf
          <input type="hidden" name="_form_time" value="{{ time() }}">

          {{-- Honeypot anti-bot: invisível a humanos, preenchido por bots --}}
          <div style="position:absolute;left:-9999px;top:-9999px;height:0;overflow:hidden;" aria-hidden="true">
            <label for="hp_website">Website</label>
            <input type="text" name="website" id="hp_website" tabindex="-1" autocomplete="off" value="">
          </div>

          <div class="reseller-form-grid">
          <div class="reseller-form-row">
            <label for="full_name">Nome Completo *</label>
            <input id="full_name" name="full_name" type="text" required value="{{ old('full_name') }}" />
          </div>

          <div class="reseller-form-row">
            <label for="document_number">Nº do BI ou NIF *</label>
            <input id="document_number" name="document_number" type="text" required value="{{ old('document_number') }}" />
          </div>

          <div class="reseller-form-row">
            <label for="address">Morada Completa *</label>
            <input id="address" name="address" type="text" required value="{{ old('address') }}" />
          </div>

          <div class="reseller-form-row">
            <label for="email">E-mail *</label>
            <input id="email" name="email" type="email" required value="{{ old('email') }}" />
          </div>

          <div class="reseller-form-row">
            <label for="phone">Telefone / WhatsApp *</label>
            <input id="phone" name="phone" type="text" required value="{{ old('phone') }}" />
          </div>

          <div class="reseller-form-row">
            <label for="installation_location">Local de Instalação Pretendido *</label>
            <input id="installation_location" name="installation_location" type="text" required value="{{ old('installation_location') }}" />
          </div>
          </div>

          <fieldset class="reseller-form-row reseller-choice-field">
            <legend>Tipo de ligação à internet *</legend>
            <div class="reseller-radio-group">
              <label class="reseller-radio-option">
                <input type="radio" name="internet_type" value="own" required
                  {{ old('internet_type') === 'own' ? 'checked' : '' }}>
                <span>Tenho internet própria no local de instalação</span>
              </label>
              <label class="reseller-radio-option">
                <input type="radio" name="internet_type" value="angolawifi"
                  {{ old('internet_type') === 'angolawifi' ? 'checked' : '' }}>
                <span>Necessito de internet fornecida pela AngolaWiFi</span>
              </label>
            </div>
            @error('internet_type')
              <span class="reseller-field-error">{{ $message }}</span>
            @enderror
          </fieldset>

          <div class="reseller-fixed-message">
            <p class="reseller-fixed-title">Mensagem a enviar</p>
            <p class="reseller-fixed-body">Saudações prezados,
Venho pelo intermédio deste manifestar o interesse para ser agente revendedor do serviço AngolaWiFi.</p>
          </div>

          <div class="reseller-form-actions">
            <button type="submit" class="btn-primary">Enviar Pedido</button>
          </div>
        </form>
        </div>
      </section>
    </div>
  </div>
@endsection
