@extends('layouts.app')

@section('content')
<div class="page-hero page-hero--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Navegação">
      <a href="{{ route('equipment.index') }}">Equipamentos</a>
      <span class="breadcrumb__sep" aria-hidden="true">›</span>
      <span class="breadcrumb__current">{{ $product->name }}</span>
    </nav>
    <h1 class="page-hero__title">{{ $product->name }}</h1>
  </div>
</div>

<section class="page-body">
  <div class="container">
    <div class="product-detail">

      {{-- Left: Image --}}
      <div class="product-detail__gallery">
        <div class="product-detail__image-wrap">
          @if ($product->image_path)
            <img src="{{ asset($product->image_path) }}"
                 alt="{{ $product->name }}"
                 class="product-detail__img"
                 loading="eager">
          @else
            <div class="product-detail__placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
          @endif
        </div>
        @if ($product->category)
          <span class="product-detail__cat-badge">{{ $product->category }}</span>
        @endif
      </div>

      {{-- Right: Info --}}
      <div class="product-detail__info">

        <div class="product-detail__price-block">
          @if ($product->price_aoa > 0)
            <span class="product-detail__price">{{ number_format($product->price_aoa, 0, ',', '.') }}</span>
            <span class="product-detail__currency">Kz</span>
          @else
            <span class="product-detail__price product-detail__price--quote">Preço sob consulta</span>
          @endif
        </div>

        @if ($product->description)
          <p class="product-detail__desc">{{ $product->description }}</p>
        @endif

        @if ($product->price_aoa <= 0)
          <p class="product-detail__quote-note">A equipa confirma o preço antes de concluir a encomenda. Nenhum pagamento é cobrado agora.</p>
        @endif

        {{-- Stock status --}}
        @if ($product->isInStock())
          <div class="product-detail__stock product-detail__stock--in">
            <i class="bi bi-check-circle" aria-hidden="true" style="font-size:18px"></i>
            Em armazém — entrega em ~2 dias úteis
          </div>
        @else
          <div class="product-detail__stock product-detail__stock--out">
            <i class="bi bi-clock" aria-hidden="true" style="font-size:18px"></i>
            Disponível por encomenda — 2 a 30 dias úteis
          </div>
        @endif

        {{-- Add to cart --}}
        <form method="POST" action="{{ route('equipment.cart.add') }}" class="product-detail__form">
          @csrf
          <input type="hidden" name="product_id" value="{{ $product->id }}">
          <input type="hidden" name="order_type" value="{{ $product->isInStock() ? 'immediate' : 'backorder' }}">

          <div class="product-detail__qty">
            <label for="qty" class="product-detail__qty-label">Quantidade</label>
            <input id="qty" type="number" name="quantity" value="1" min="1" max="99" class="product-detail__qty-input">
          </div>

          <button type="submit" class="{{ $product->isInStock() ? 'btn-buy-now' : 'btn-order' }} product-detail__cta">
            {{ $product->price_aoa <= 0 ? 'Pedir orçamento' : ($product->isInStock() ? 'Adicionar ao carrinho' : 'Encomendar') }}
          </button>
        </form>

        @if ($errors->any())
          <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        {{-- Back link --}}
        <a href="{{ route('equipment.index') }}" class="product-detail__back">
          <i class="bi bi-arrow-left" aria-hidden="true" style="font-size:16px"></i>
          Voltar ao catálogo
        </a>
      </div>

    </div>
  </div>
</section>
@endsection
