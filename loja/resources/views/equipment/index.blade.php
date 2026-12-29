@extends('layouts.app')

@section('seo_title', 'Equipamentos & Redes WiFi | AngolaWiFi')
@section('seo_description', 'Compre routers, repetidores, antenas e acessórios WiFi na AngolaWiFi. Equipamentos compatíveis com todos os planos. Encomende online e receba em casa em Angola.')

@section('content')
<div class="page-hero">
  <div class="container">
    <span class="page-hero__eyebrow">Catálogo</span>
    <h1 class="page-hero__title">Equipamentos &amp; Produtos</h1>
    <p class="page-hero__desc">Routers, repetidores, antenas e acessórios para a sua rede WiFi. Encomende online e receba em casa.</p>
  </div>
</div>

<div class="page-body">
  <div class="container">

    @if (session('success'))
      <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- Filtro por categoria --}}
    @if ($categories->isNotEmpty())
      <div class="category-filter" role="group" aria-label="Filtrar por categoria">
        <a href="{{ route('equipment.index') }}" class="{{ $selectedCategory === '' ? 'is-active' : '' }}" @if($selectedCategory === '') aria-current="page" @endif>Todos</a>
        @foreach ($categories as $cat)
          <a href="{{ route('equipment.index', ['categoria' => $cat]) }}"
             class="{{ mb_strtolower($selectedCategory) === mb_strtolower($cat) ? 'is-active' : '' }}" @if(mb_strtolower($selectedCategory) === mb_strtolower($cat)) aria-current="page" @endif>{{ $cat }}</a>
        @endforeach
      </div>
    @endif

    @include('partials.ad-slot', ['placement' => 'equipment_list'])

    {{-- Grid de produtos --}}
    @if ($products->isEmpty())
      <div class="equip-empty">
        <i class="bi bi-box-seam" aria-hidden="true" style="font-size:64px"></i>
        <p>Nenhum produto disponível de momento.</p>
      </div>
    @else
      <div class="equipment-grid">
        @foreach ($products as $product)
          <article class="equipment-card">

            {{-- Visual area: imagem + badges sobrepostos --}}
            <a href="{{ route('equipment.show', $product->slug) }}" class="equipment-card__visual" tabindex="-1" aria-hidden="true">
              @if ($product->image_path)
                <img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" class="equipment-card__img" loading="lazy">
              @else
                <div class="equipment-card__placeholder">
                  <i class="bi bi-box-seam" aria-hidden="true" style="font-size:52px"></i>
                </div>
              @endif
              <div class="equipment-card__overlay"></div>
              <div class="equipment-card__badges">
                @if ($product->category)
                  <span class="equipment-card__cat-badge">{{ $product->category }}</span>
                @else
                  <span></span>
                @endif
                @if ($product->stock > 0)
                  <span class="equipment-card__stock-badge equipment-card__stock-badge--in">
                    <span class="equipment-card__stock-dot"></span>Em armazém
                  </span>
                @else
                  <span class="equipment-card__stock-badge equipment-card__stock-badge--out">
                    <span class="equipment-card__stock-dot"></span>Encomenda
                  </span>
                @endif
              </div>
            </a>

            {{-- Corpo: nome + preço + CTA --}}
            <div class="equipment-card__body">
              <h3 class="equipment-card__name">
                <a href="{{ route('equipment.show', $product->slug) }}">{{ $product->name }}</a>
              </h3>
              <div class="equipment-card__footer">
                <div class="equipment-card__price-wrap">
                  @if ($product->price_aoa > 0)
                    <span class="equipment-card__price">{{ number_format($product->price_aoa, 0, ',', '.') }}</span>
                    <span class="equipment-card__kz">Kz</span>
                  @else
                    <span class="equipment-card__price equipment-card__price--quote">Sob consulta</span>
                  @endif
                </div>
                <a href="{{ route('equipment.show', $product->slug) }}" class="equipment-card__cta" aria-label="Ver detalhes de {{ $product->name }}">Ver detalhes</a>
              </div>
            </div>

          </article>
        @endforeach
      </div>
    @endif

  </div>
</div>
@endsection
