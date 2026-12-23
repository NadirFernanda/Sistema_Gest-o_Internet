<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#f7b500">
  <title>{{ $campaign ? 'Publicidade no portal WiFi' : 'Planos WiFi AngolaWiFi' }}</title>
  <style>
    @font-face {
      font-family: 'Inter';
      font-style: normal;
      font-display: optional;
      font-weight: 100 900;
      src: url('{{ asset('fonts/inter-latin-wght-normal.woff2') }}') format('woff2-variations');
    }

    :root {
      color-scheme: light;
      font-family: 'Inter', system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      color: #0F172A;
      background: #F8FAFC;
      font-synthesis: none;
      text-rendering: optimizeLegibility;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      --brand: #f4b400;
      --brand-dark: #d99a00;
      --button-yellow: linear-gradient(180deg, #ffe528, #ffb800);
      --button-yellow-hover: linear-gradient(180deg, #ffdc20, #e9a600);
      --text-dark: #101828;
      --text-muted: #526071;
      --text-light: #758195;
      --surface: #FFFFFF;
      --surface-alt: #f4f6f9;
      --muted-border: #e4e8ee;
      --radius-card: 1rem;
      --shadow-sm: 0 8px 24px rgba(16,24,40,.07);
    }

    * { box-sizing: border-box; }

    html { scroll-behavior: smooth; }

    body {
      min-width: 280px;
      min-height: 100vh;
      margin: 0;
      padding: 18px clamp(14px, 3vw, 28px) 28px;
      background: linear-gradient(145deg, #1d2546 0%, #747b91 55%, #1d2546 100%);
      line-height: 1.5;
    }

    a { color: inherit; }

    a:focus-visible,
    button:focus-visible {
      outline: 3px solid #2563EB;
      outline-offset: 3px;
    }

    .page { width: min(100%, 760px); margin: 0 auto; padding: clamp(18px, 4vw, 34px); border-radius: 24px; background: #fff; box-shadow: 0 24px 55px rgba(5,20,65,.25); }

    .masthead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      margin: 0 0 14px;
    }

    .brand { display: flex; align-items: center; gap: 11px; min-width: 0; }

    .brand__mark {
      display: grid;
      width: 40px;
      height: 40px;
      flex: 0 0 40px;
      place-items: center;
      overflow: hidden;
      border: 1px solid var(--muted-border);
      border-radius: 10px;
      background: var(--surface);
    }

    .brand__mark img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .brand__name { margin: 0; color: #071955; font-size: 1.2rem; font-weight: 800; letter-spacing: -.035em; }
    .brand__tagline { margin: 2px 0 0; color: var(--text-light); font-size: .7rem; }

    .motion-ready .plans-heading { animation: hero-enter .5s cubic-bezier(.2,.7,.25,1) both; }
    .motion-ready .reveal-on-scroll {
      opacity: 0;
      transform: translateY(14px);
      transition: opacity .45s ease, transform .45s cubic-bezier(.2,.7,.25,1);
    }
    .motion-ready .reveal-on-scroll.is-visible { opacity: 1; transform: translateY(0); }

    @keyframes hero-enter {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .campaign,
    .plan {
      overflow: hidden;
      border: 1px solid var(--muted-border);
      border-radius: var(--radius-card);
      background: var(--surface);
      box-shadow: var(--shadow-sm);
    }

    .campaign-section { margin: 0 0 20px; }
    .campaign-section__heading { margin: 0 0 8px; }
    .campaign-section__heading h2 { margin: 0; color: #526071; font-size: .69rem; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
    .campaign-section__heading h2::before { display: inline-block; width: 7px; height: 7px; margin-right: 7px; border-radius: 50%; background: var(--brand); content: ""; vertical-align: 1px; }
    .campaign { display: flex; flex-direction: column; align-items: stretch; gap: 14px; margin: 0; padding: 16px; border-left: 4px solid #0876d9; background: #f7faff; }
    .campaign__media {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      min-width: 0;
      width: 100%;
      aspect-ratio: 16 / 9;
      max-height: 360px;
      place-items: center;
      overflow: hidden;
      border: 1px solid #dce7f5;
      border-radius: 10px;
      background: #edf3fa;
    }

    .campaign__media img { display: block; width: 100%; max-width: 100%; min-width: 0; height: 100%; object-fit: contain; }
    .campaign__content { display: flex; min-width: 0; flex-direction: column; align-items: flex-start; justify-content: center; }
    .campaign__label { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin: 0 0 5px; color: #805b0d; font-size: .64rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .campaign__advertiser { color: #526071; font-weight: 700; letter-spacing: .02em; }
    .campaign__title { margin: 0; color: #071955; font-size: clamp(1.08rem, 2.4vw, 1.4rem); font-weight: 800; line-height: 1.18; letter-spacing: -.025em; overflow-wrap: anywhere; }
    .campaign__description { margin: 5px 0 0; color: var(--text-muted); font-size: .79rem; line-height: 1.4; overflow-wrap: anywhere; }
    .campaign__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 7px 13px; margin-top: 10px; }

    .button {
      display: inline-flex;
      min-height: 40px;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 0 14px;
      border: 0;
      border-radius: 12px;
      color: #071955;
      background: var(--button-yellow);
      box-shadow: 0 4px 12px rgba(16,24,40,.12);
      font-size: .78rem;
      font-weight: 750;
      line-height: 1.2;
      text-align: center;
      text-decoration: none;
      transition: background .18s ease, transform .18s ease;
    }

    .button:hover { transform: translateY(-1px); background: var(--button-yellow-hover); }
    .button:focus-visible { outline: 3px solid #0755ba; outline-offset: 3px; }
    .button__arrow { font-size: 1.15rem; line-height: 1; }
    .campaign__fallback { color: #345477; font-size: .73rem; font-weight: 700; text-decoration-thickness: 1px; text-underline-offset: 3px; }

    .plans-section { margin-top: 8px; scroll-margin-top: 14px; }
    .plans-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin: 0 0 14px; }
    .plans-heading__copy { min-width: 0; }
    .plans-heading__price { flex: 0 0 auto; padding: 8px 10px; border: 1px solid #f0dfae; border-radius: 9px; color: #71520b; background: #fff8e6; font-size: .66rem; font-weight: 700; white-space: nowrap; }
    .plans-heading h1,
    .plans-heading h2 { margin: 0; color: #071955; font-size: clamp(1.9rem, 6vw, 3.4rem); font-weight: 850; line-height: 1.07; letter-spacing: -.055em; }
    .plans-heading__duration { display: inline-block; padding: .06em .22em .13em; border-radius: .24em; color: #fff; background: linear-gradient(135deg, #067bea, #0646bd); box-shadow: 0 5px 13px rgba(0,72,180,.22); white-space: nowrap; }
    .plans-heading p { margin: 4px 0 0; color: var(--text-muted); font-size: .78rem; line-height: 1.4; }
    .plans-grid { display: grid; grid-template-columns: 1fr; gap: 11px; }

    .plan { position: relative; display: flex; min-width: 0; flex-direction: column; padding: clamp(20px, 4vw, 34px); border: 0; border-radius: 22px; background: linear-gradient(150deg, #098ee9 0%, #0758c4 42%, #072e91 100%); box-shadow: 0 14px 28px rgba(0,68,181,.24); }
    .plan__topline { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .plan__name { margin: 0; color: #fff; font-size: clamp(1.35rem, 4vw, 2rem); font-weight: 800; line-height: 1.2; overflow-wrap: anywhere; }
    .plan__details { display: flex; flex-wrap: wrap; gap: 6px; margin: 11px 0 0; }
    .plan__detail { padding: 6px 9px; border: 1px solid rgba(255,255,255,.35); border-radius: 6px; color: #fff; background: rgba(255,255,255,.14); font-size: .72rem; line-height: 1.2; }
    .plan__offer { display: flex; align-items: center; gap: clamp(8px, 2vw, 24px); min-width: 0; }
    .plan__clock { display: block; width: clamp(82px, 30%, 175px); height: auto; flex: 0 0 auto; filter: drop-shadow(0 7px 9px rgba(0,22,92,.28)); }
    .plan__price { min-width: 0; margin: 15px 0 20px; color: #fff; font-size: clamp(2.5rem, 9vw, 6.5rem); font-weight: 850; letter-spacing: -.07em; line-height: 1; text-shadow: 0 4px 12px rgba(0,24,96,.25); white-space: nowrap; }
    .plan__price span { color: #ffcf18; font-size: .5em; font-weight: 800; letter-spacing: 0; }
    .plan__button { width: 100%; min-height: 54px; margin-top: auto; font-size: 1rem; }
    .more-options { display: flex; width: 100%; min-height: 46px; align-items: center; justify-content: center; gap: 10px; margin-top: 12px; border: 2px solid #0755ba; border-radius: 10px; color: #0755ba; background: #fff; font-size: .84rem; font-weight: 750; text-align: center; text-decoration: none; }
    .more-options:hover { background: #eff6ff; }

    .empty-state { padding: 22px; border: 1px solid var(--muted-border); border-radius: var(--radius-card); background: var(--surface); }
    .empty-state h1 { margin: 0; color: var(--text-dark); font-size: 1.05rem; }
    .empty-state p { margin: 7px 0 0; color: var(--text-muted); font-size: .88rem; line-height: 1.5; }

    .page-note { margin: 25px -8px -8px; padding: 17px; border-radius: 0 0 18px 18px; color: #fff; background: linear-gradient(110deg, #049cea, #07399d); font-size: .84rem; font-style: italic; font-weight: 750; line-height: 1.4; text-align: center; }

    @media (max-width: 420px) {
      body { padding: 12px 12px 20px; }
      .page { padding: 15px; border-radius: 18px; }
      .masthead { gap: 8px; margin-bottom: 11px; }
      .brand { gap: 8px; }
      .brand__mark { width: 36px; height: 36px; flex-basis: 36px; }
      .brand__name { font-size: 1rem; }
      .brand__tagline { font-size: .65rem; }
      .campaign { gap: 10px; padding: 11px; }
      .campaign__title { font-size: 1.04rem; }
      .campaign__description { font-size: .73rem; }
      .campaign__actions { width: 100%; gap: 6px 10px; margin-top: 8px; }
      .campaign__actions .button { min-height: 36px; }
      .campaign__fallback { align-self: center; padding: 4px 0; }
      .plans-grid { grid-template-columns: 1fr; }
      .plans-section { margin-top: 18px; }
      .plan { padding: 20px; }
      .plan__clock { width: 72px; }
      .plan__price { font-size: clamp(2.2rem, 9vw, 3.5rem); }
    }

    @media (max-width: 430px) and (max-height: 680px) {
      body { padding: 8px; line-height: 1.4; }
      .masthead { margin-bottom: 8px; }
      .brand__mark { width: 32px; height: 32px; flex-basis: 32px; }
      .brand__tagline { display: none; }
      .plans-heading { align-items: flex-start; gap: 7px; margin-bottom: 10px; }
      .plans-heading h1 { font-size: 1.8rem; }
      .plans-heading p { font-size: .69rem; }
      .campaign-section { margin-bottom: 13px; }
      .campaign { gap: 8px; padding: 9px; }
      .campaign__label { gap: 5px; margin-bottom: 4px; font-size: .58rem; }
      .campaign__title { font-size: 1rem; line-height: 1.15; }
      .campaign__description { margin-top: 6px; font-size: .75rem; line-height: 1.35; }
      .campaign__actions { gap: 5px 9px; margin-top: 7px; }
      .campaign__actions .button { width: auto; min-height: 34px; padding: 0 10px; font-size: .68rem; }
      .campaign__fallback { padding: 2px 0; font-size: .64rem; }
      .plans-section { margin-top: 0; }
      .plans-heading { margin-bottom: 9px; }
      .plans-heading h1, .plans-heading h2 { font-size: 1.2rem; }
      .plans-heading p { font-size: .72rem; }
      .plan { padding: 16px; }
      .plan__details { margin-top: 8px; gap: 5px; }
      .plan__detail { padding: 4px 6px; font-size: .62rem; }
      .plan__price { margin: 10px 0; font-size: 2.2rem; }
      .plan__button { min-height: 38px; }
      .more-options { min-height: 40px; margin-top: 8px; }
      .page-note { margin-top: 6px; font-size: .62rem; }
    }

    body.portal-has-campaign {
      padding: 0;
      background: #071a40;
    }
    .page--campaign {
      width: min(100%, 760px);
      min-height: 100vh;
      min-height: 100dvh;
      padding: 0;
      border-radius: 0;
      background: #061c49;
      box-shadow: none;
    }
    .page--campaign .campaign {
      display: flex;
      width: 100%;
      min-height: 100vh;
      min-height: 100dvh;
      flex-direction: column;
      gap: 0;
      padding: 0;
      border: 0;
      border-radius: 0;
      background: #061c49;
      box-shadow: none;
    }
    .campaign__identity {
      display: flex;
      min-height: 46px;
      align-items: center;
      gap: 8px;
      padding: 9px clamp(16px, 4vw, 32px);
      color: #edf4ff;
      background: #061836;
      font-size: .73rem;
      font-weight: 750;
      line-height: 1.3;
    }
    .campaign__identity::before {
      width: 7px;
      height: 7px;
      flex: 0 0 7px;
      border-radius: 50%;
      background: #ffc728;
      content: '';
    }
    .page--campaign .campaign__media {
      display: flex;
      position: relative;
      width: 100%;
      min-width: 0;
      min-height: 210px;
      max-height: none;
      flex: 1 1 40vh;
      align-items: center;
      justify-content: center;
      aspect-ratio: auto;
      border: 0;
      border-radius: 0;
      background: radial-gradient(circle at 50% 42%, #315d91, #071a40 74%);
    }
    .page--campaign .campaign__media::before {
      position: absolute;
      inset: -30px;
      background-image: var(--creative-url);
      background-position: center;
      background-size: cover;
      filter: blur(30px) brightness(.64) saturate(1.2);
      content: '';
    }
    .page--campaign .campaign__media::after {
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(7,26,64,.36), transparent 25%, transparent 75%, rgba(7,26,64,.36));
      content: '';
    }
    .page--campaign .campaign__media img {
      display: block;
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 100%;
      height: 100%;
      max-height: 100%;
      object-fit: contain;
    }
    .campaign__highlight {
      position: absolute;
      z-index: 2;
      top: 16px;
      left: clamp(16px, 4vw, 32px);
      padding: 7px 11px;
      border: 1px solid rgba(255,255,255,.3);
      border-radius: 999px;
      color: #fff;
      background: rgba(5,24,57,.78);
      box-shadow: 0 8px 24px rgba(0,0,0,.18);
      font-size: .66rem;
      font-weight: 850;
      letter-spacing: .1em;
      text-transform: uppercase;
    }
    .page--campaign .campaign__content {
      display: block;
      width: 100%;
      padding: clamp(18px, 4vw, 30px) clamp(16px, 4vw, 32px) 12px;
      color: #fff;
      background: linear-gradient(155deg, #0b3980, #071f50 65%, #061936);
      text-align: center;
    }
    .page--campaign .campaign__label {
      justify-content: center;
      margin-bottom: 7px;
      color: #ffd247;
      font-size: .7rem;
    }
    .page--campaign .campaign__title {
      max-width: 25ch;
      margin-inline: auto;
      color: #fff;
      font-size: clamp(1.45rem, 4.4vw, 2.35rem);
      line-height: 1.12;
      letter-spacing: -.04em;
    }
    .page--campaign .campaign__description {
      max-width: 55ch;
      margin: 8px auto 0;
      color: #dbe8ff;
      font-size: clamp(.82rem, 2.4vw, .96rem);
      line-height: 1.45;
    }
    .page--campaign .campaign__actions {
      display: grid;
      width: 100%;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      justify-items: center;
      gap: 10px;
      margin: 0;
      padding: 12px clamp(16px, 4vw, 32px) calc(16px + env(safe-area-inset-bottom));
      background: #061936;
    }
    .page--campaign .campaign__actions .button {
      width: 100%;
      max-width: 320px;
      min-height: 52px;
      padding: 8px 10px;
      font-size: clamp(.78rem, 3.5vw, .95rem);
      overflow-wrap: anywhere;
    }
    .page--campaign .campaign__actions .button:only-child {
      grid-column: 1 / -1;
      width: min(100%, 320px);
      justify-self: center;
    }
    .page--campaign .button--secondary {
      border: 1.5px solid rgba(255,255,255,.55);
      color: #fff;
      background: rgba(255,255,255,.08);
      box-shadow: none;
    }
    .page--campaign .button--secondary:hover { background: rgba(255,255,255,.2); }
    @media (min-width: 761px) {
      .page--campaign { box-shadow: 0 0 50px rgba(0, 0, 0, .32); }
    }
    @media (max-width: 600px) {
      body.portal-has-campaign {
        padding: 12px;
        background: radial-gradient(circle at 50% 28%, #194f9a 0, #0b2b62 45%, #061936 100%);
      }
      .page--campaign {
        display: flex;
        min-height: calc(100vh - 24px);
        min-height: calc(100dvh - 24px);
        align-items: center;
        background: transparent;
      }
      .page--campaign .campaign {
        min-height: 0;
        border-radius: 18px;
        box-shadow: 0 22px 50px rgba(0, 8, 32, .35);
      }
      .page--campaign .campaign__media {
        display: flex;
        min-height: clamp(140px, 24dvh, 210px);
        flex: none;
        padding: 0;
        background: radial-gradient(circle at 50% 42%, #315d91, #071a40 74%);
      }
      .page--campaign .campaign__media::after { display: none; }
      .page--campaign .campaign__media img {
        width: 100%;
        max-width: 100%;
        height: auto;
        max-height: 58dvh;
        margin: 0 auto;
        object-fit: contain;
      }
      .campaign__highlight { top: 10px; left: 12px; }
    }
    @media (max-height: 650px) {
      .campaign__identity { min-height: 36px; padding-top: 6px; padding-bottom: 6px; }
      .page--campaign .campaign__media { min-height: 160px; }
      .page--campaign .campaign__content { padding-top: 14px; padding-bottom: 8px; }
      .page--campaign .campaign__description { margin-top: 5px; }
      .page--campaign .campaign__actions { padding-top: 8px; padding-bottom: calc(8px + env(safe-area-inset-bottom)); }
      .page--campaign .campaign__actions .button { min-height: 43px; }
    }
    @media (max-width: 600px) and (max-height: 650px) {
      .page--campaign .campaign__media { min-height: 0; }
    }
    @media (max-width: 360px) {
      .page--campaign .campaign__actions { grid-template-columns: 1fr; gap: 7px; padding-right: 9px; padding-left: 9px; }
      .page--campaign .campaign__actions .button { font-size: .74rem; }
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { animation: none !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body class="{{ $campaign ? 'portal-has-campaign' : '' }}">
<main class="page {{ $campaign ? 'page--campaign' : '' }}">
  @if($campaign)
    <article class="campaign" data-campaign-id="{{ $campaign->id }}" data-impression-url="{{ $impressionUrl }}" aria-label="Publicidade: {{ $campaign->title }}">
      <div class="campaign__identity">
        {{ $campaign->campaign_type === 'own' ? 'Publicidade · AngolaWiFi' : 'Publicidade · '.($campaign->advertiser_name ?: 'Anunciante') }}
      </div>
      <div class="campaign__media" style="--creative-url: url('{{ route('ads.sol-image', ['campaign' => $campaign->id, 'v' => substr(sha1($campaign->image_path), 0, 12)]) }}')">
        <span class="campaign__highlight">Em destaque</span>
        <img
          src="{{ route('ads.sol-image', ['campaign' => $campaign->id, 'v' => substr(sha1($campaign->image_path), 0, 12)]) }}"
          alt="{{ $campaign->title }}"
          width="760"
          loading="eager"
          fetchpriority="high"
        >
      </div>
      <div class="campaign__content">
        <p class="campaign__label">{{ $campaign->campaign_type === 'own' ? 'Oferta AngolaWiFi' : 'Mensagem do anunciante' }}</p>
        <h1 class="campaign__title">{{ $campaign->title }}</h1>
        @if($campaign->description)<p class="campaign__description">{{ $campaign->description }}</p>@endif
      </div>
      <div class="campaign__actions">
        <a class="button" href="{{ $clickUrl }}" target="_top">
          {{ $campaign->button_text ?: 'Ver oferta' }}
          <span class="button__arrow" aria-hidden="true">→</span>
        </a>
        @if($campaign->secondary_destination_url && $campaign->clickDestinationUrl('secondary') !== $campaign->clickDestinationUrl())
          <a class="button button--secondary" href="{{ $secondaryClickUrl }}" target="_top">
            {{ $campaign->secondary_button_text ?: 'Saiba mais' }}
          </a>
        @endif
      </div>
    </article>
  @else
  <header class="masthead">
    <div class="brand">
      <span class="brand__mark">
        <img src="{{ asset('img/logo2.jpeg') }}" alt="" width="44" height="44">
      </span>
      <div>
        <p class="brand__name">AngolaWiFi</p>
        <p class="brand__tagline">Internet WiFi em Angola</p>
      </div>
    </div>
  </header>

  @if($dailyPlan)
    <section class="plans-section" id="planos" aria-labelledby="plans-title">
      <div class="plans-heading">
        <div class="plans-heading__copy">
          <h1 id="plans-title">Navegue <span class="plans-heading__duration">24 horas</span><br>sem limites</h1>
        </div>
      </div>
      <div class="plans-grid">
          <article class="plan">
            <div class="plan__topline">
              <h2 class="plan__name">{{ $dailyPlan->name }}</h2>
            </div>
            <div class="plan__details" aria-label="Detalhes do plano">
              @if($dailyPlan->validity_label)
                <span class="plan__detail">Duração · {{ $dailyPlan->validity_label }}</span>
              @endif
              @if($dailyPlan->speed_label)
                <span class="plan__detail">Velocidade · {{ $dailyPlan->speed_label }}</span>
              @endif
            </div>
            <div class="plan__offer">
              <svg class="plan__clock" viewBox="0 0 220 220" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
                <defs>
                  <linearGradient id="clock-rim" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#36d9ff"/><stop offset=".55" stop-color="#0879e5"/><stop offset="1" stop-color="#00399c"/></linearGradient>
                  <linearGradient id="clock-arrow" x1="0" y1="0" x2="1" y2="0"><stop stop-color="#ffdb27"/><stop offset="1" stop-color="#ffac00"/></linearGradient>
                </defs>
                <circle cx="110" cy="106" r="91" fill="url(#clock-rim)"/>
                <circle cx="110" cy="106" r="75" fill="#fff" stroke="#063a9a" stroke-width="4"/>
                <g stroke="#0753bb" stroke-width="5" stroke-linecap="round">
                  <path d="M110 44v10M110 158v10M48 106h10M162 106h10M66 62l7 7M147 143l7 7M154 62l-7 7M73 143l-7 7"/>
                </g>
                <text x="110" y="124" fill="#052a83" font-size="48" font-weight="800" font-family="Inter,Arial,sans-serif" text-anchor="middle">24h</text>
                <path d="M30 153c26 55 116 72 168 21" fill="none" stroke="url(#clock-arrow)" stroke-width="18" stroke-linecap="round"/>
                <path d="m182 163 21 8-2-25" fill="none" stroke="#ffbe00" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <p class="plan__price">{{ number_format($dailyPlan->price_public_aoa, 0, ',', '.') }} <span>Kz</span></p>
            </div>
            <a class="button plan__button" href="{{ route('store.checkout', ['plan' => $dailyPlan->slug]) }}" target="_top">
              Comprar Agora
              <span class="button__arrow" aria-hidden="true">→</span>
            </a>
          </article>
      </div>
      <a class="more-options" href="{{ url('/').'#planos' }}" target="_top">Ver Mais Opções <span aria-hidden="true">⌄</span></a>
    </section>
  @else
    <section class="empty-state" aria-labelledby="empty-title">
      <h1 id="empty-title">Planos temporariamente indisponíveis</h1>
      <p>Aceda à loja AngolaWiFi para consultar as opções disponíveis.</p>
      <a class="more-options" href="{{ url('/').'#planos' }}" target="_top">Ver Mais Opções <span aria-hidden="true">⌄</span></a>
    </section>
  @endif

  <p class="page-note">AngolaWiFi – Sempre consigo!</p>
  @endif
</main>
<script src="{{ asset('js/sol-ads.js') }}" defer></script>
</body>
</html>
