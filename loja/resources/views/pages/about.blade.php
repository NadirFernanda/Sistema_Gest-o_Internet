@extends('layouts.app')

@section('seo_title', 'Quem Somos | AngolaWiFi — Internet em Angola')
@section('seo_description', 'A AngolaWiFi é uma plataforma digital que conecta pessoas, famílias e empresas à internet em Angola. Revenda de serviços por hotspot, fibra e micro-ondas. Suporte local, preços acessíveis, conectividade real.')

@section('content')
  <div class="page-hero">
    <div class="container">
      <span class="page-hero__eyebrow">Quem Somos – AngolaWiFi</span>
      <h1 class="page-hero__title">AngolaWiFi</h1>
      <p class="page-hero__desc">A AngolaWiFi é uma plataforma digital inovadora que conecta pessoas, famílias e empresas à internet de forma simples, segura e confiável. Atuamos na revenda de serviços por hotspot, fibra e micro-ondas, além da comercialização de equipamentos conexos. Nosso foco é oferecer soluções acessíveis, suporte local eficiente e experiências digitais de qualidade, democratizando a conectividade em Angola.</p>
    </div>
  </div>

  <div class="page-body">
    <div class="container">
      <div class="info-grid">
        <div class="info-card">
          <div class="info-card__icon">
            <!-- Alvo SVG -->
            <i class="bi bi-bullseye" aria-hidden="true" style="font-size:32px"></i>
          </div>
          <h3>Missão</h3>
          <p>Conectar pessoas, famílias e empresas à internet de forma simples, segura e confiável, oferecendo acesso fácil a hotspots, fibra e links via micro-ondas, com suporte local eficiente e soluções digitais inovadoras.</p>
        </div>
        <div class="info-card">
          <div class="info-card__icon">
            <!-- Globo SVG -->
            <i class="bi bi-globe" aria-hidden="true" style="font-size:32px"></i>
          </div>
          <h3>Visão</h3>
          <p>Ser a maior e mais confiável plataforma de internet de Angola, reconhecida pela excelência na distribuição, inovação tecnológica e impacto positivo na vida dos usuários, transformando a conectividade em uma experiência acessível e de qualidade para todos.</p>
        </div>
        <div class="info-card">
          <div class="info-card__icon">
            <!-- Estrela SVG -->
            <i class="bi bi-star" aria-hidden="true" style="font-size:32px"></i>
          </div>
          <h3>Valores</h3>
          <ul>
            <li><strong>Conectividade de qualidade</strong> – Garantimos acesso estável e velocidades reais para todos os clientes.</li>
            <li><strong>Inovação contínua</strong> – Buscamos soluções digitais e tecnológicas que facilitem a vida de usuários e revendedores.</li>
            <li><strong>Transparência e ética</strong> – Preços claros, políticas justas e comunicação aberta com clientes e parceiros.</li>
            <li><strong>Foco no cliente</strong> – Atendimento local, rápido e eficiente, com suporte prioritário sempre que necessário.</li>
            <li><strong>Inclusão digital</strong> – Democratizar o acesso à internet em Angola, alcançando famílias, empresas e comunidades.</li>
            <li><strong>Crescimento colaborativo</strong> – Incentivamos revendedores, parceiros e equipes a crescerem juntos com a plataforma.</li>
          </ul>
        </div>
      </div>
      <!-- info-banner removido conforme solicitado -->
    </div>
  </div>
@endsection
