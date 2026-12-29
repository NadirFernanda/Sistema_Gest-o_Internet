<header class="store-header">
  <div class="store-header-inner">
    <a href="/" class="store-brand">
      <img src="{{ asset('img/logo2.jpeg') }}" alt="{{ config('app.name', 'Loja') }}" class="store-logo">
      <span class="store-title">{{ config('app.name', 'Loja') }}</span>
    </a>

    <div class="store-right">
      <nav class="store-nav" aria-label="Main navigation">
      <a href="/" class="{{ request()->is('/') ? 'store-link active' : 'store-link' }}">Início</a>

      @php
        $sobreActive = request()->is('quem-somos') || request()->is('como-comprar') || request()->is('quero-ser-revendedor');
      @endphp
      <div class="store-dropdown">
        <button type="button" class="store-link store-dropdown-toggle {{ $sobreActive ? 'active' : '' }}" aria-expanded="false" aria-controls="store-about-menu">Sobre <i class="bi bi-chevron-down" aria-hidden="true"></i></button>
        <div class="store-dropdown-menu" id="store-about-menu">
          <a href="/quem-somos" class="store-dropdown-item">Quem somos</a>
          <a href="/como-comprar" class="store-dropdown-item">Como comprar</a>
          <a href="{{ route('reseller.apply') }}" class="store-dropdown-item">Ser revendedor</a>
        </div>
      </div>

      <a href="{{ route('equipment.index') }}" class="{{ request()->is('equipamentos*') ? 'store-link active' : 'store-link' }}">Equipamentos</a>
      <a href="/minha-conta" class="{{ request()->is('minha-conta') ? 'store-link active' : 'store-link' }}">A minha conta</a>
      <a href="{{ route('tickets.create') }}" class="{{ request()->is('suporte*') ? 'store-link active' : 'store-link' }}">Suporte</a>

      @if(session('sg_admin_authenticated'))
      <div class="store-dropdown">
        <button type="button" class="store-link store-link--muted store-dropdown-toggle {{ request()->is('admin*') ? 'active' : '' }}" aria-expanded="false" aria-controls="store-admin-menu">Administração <i class="bi bi-chevron-down" aria-hidden="true"></i></button>
        <div class="store-dropdown-menu" id="store-admin-menu">
          <a href="/admin" class="store-dropdown-item">Painel</a>
          <a href="/admin/recargas" class="store-dropdown-item">Gestão de recargas</a>
          <a href="/admin/relatorios" class="store-dropdown-item">Relatórios</a>
          <a href="{{ route('admin.hero-slides.index') }}" class="store-dropdown-item">Carrossel da página inicial</a>
          <a href="{{ route('admin.equipment.products.index') }}" class="store-dropdown-item">Produtos</a>
          <a href="{{ route('admin.equipment.orders.index') }}" class="store-dropdown-item">Encomendas</a>
          <a href="{{ route('admin.appointments.index') }}" class="store-dropdown-item">Agendamentos</a>
        </div>
      </div>
      @endif
      </nav>

      <div class="store-actions">
        <a href="/{{ request()->is('/') ? '#planos' : '#planos' }}" class="store-cta" aria-label="Ver planos individuais e começar a comprar">Ver planos</a>
        <a href="/painel-revendedor" class="store-cta" aria-label="Aceder ao painel do revendedor">Painel do Revendedor</a>
        @unless(session('sg_admin_authenticated'))
          <a href="{{ route('appointment.show') }}" class="store-cta" aria-label="Agendar instalação">Agendar instalação</a>
        @endunless
        <button id="mobile-menu-toggle" class="mobile-menu-toggle" aria-label="Abrir menu" aria-expanded="false">
          <span class="mobile-menu-icon"></span>
        </button>
      </div>
    </div>
  </div>

  <!-- Mobile menu -->
  <div id="store-mobile-menu" class="store-mobile-menu">
    <a href="/{{ request()->is('/') ? '#planos' : '#planos' }}" class="store-mobile-link store-mobile-cta">Ver planos</a>
    <a href="/painel-revendedor" class="store-mobile-link store-mobile-cta">Painel do Revendedor</a>
    @unless(session('sg_admin_authenticated'))
      <a href="{{ route('appointment.show') }}" class="store-mobile-link store-mobile-cta">Agendar instalação</a>
    @endunless
    <a href="/" class="store-mobile-link">Início</a>
    <a href="/quem-somos" class="store-mobile-link">Quem Somos</a>
    <a href="/como-comprar" class="store-mobile-link">Como Comprar</a>
    <a href="{{ route('reseller.apply') }}" class="store-mobile-link">Quero ser revendedor</a>
    <a href="{{ route('equipment.index') }}" class="store-mobile-link">Equipamentos</a>
    <a href="/minha-conta" class="store-mobile-link">A minha conta</a>
    @if(session('sg_admin_authenticated'))
    <a href="/admin" class="store-mobile-link">Administração</a>
    <div class="store-mobile-submenu">
      <a href="/admin/recargas" class="store-mobile-link">Gestão de recargas</a>
      <a href="/admin/relatorios" class="store-mobile-link">Relatórios</a>
      <a href="{{ route('admin.equipment.products.index') }}" class="store-mobile-link">Catálogo</a>
      <a href="{{ route('admin.ads.index') }}" class="store-mobile-link">Anúncios</a>
      <a href="{{ route('admin.hero-slides.index') }}" class="store-mobile-link">Carrossel</a>
      <a href="{{ route('admin.equipment.orders.index') }}" class="store-mobile-link">Encomendas</a>
      <a href="{{ route('admin.appointments.index') }}" class="store-mobile-link">Agendamentos</a>
    </div>
    @endif
  </div>

<script>
(function(){
  var btn = document.getElementById('mobile-menu-toggle');
  var menu = document.getElementById('store-mobile-menu');
  if (btn && menu) {
    btn.addEventListener('click', function(){
      var isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  var dropdowns = Array.from(document.querySelectorAll('.store-dropdown'));
  function closeDropdown(dropdown) {
    dropdown.classList.remove('is-open');
    dropdown.querySelector('.store-dropdown-toggle')?.setAttribute('aria-expanded', 'false');
  }
  dropdowns.forEach(function(dropdown) {
    var toggle = dropdown.querySelector('.store-dropdown-toggle');
    if (!toggle) return;
    toggle.addEventListener('click', function() {
      dropdowns.forEach(closeDropdown);
      dropdown.classList.add('is-open');
      toggle.setAttribute('aria-expanded', 'true');
    });
    dropdown.addEventListener('mouseenter', function() {
      dropdowns.forEach(closeDropdown);
      dropdown.classList.add('is-open');
      toggle.setAttribute('aria-expanded', 'true');
    });
    dropdown.addEventListener('mouseleave', function() { closeDropdown(dropdown); });
    dropdown.addEventListener('focusout', function(ev) {
      if (!dropdown.contains(ev.relatedTarget)) closeDropdown(dropdown);
    });
  });
  document.addEventListener('click', function(ev) {
    if (!ev.target.closest('.store-dropdown')) dropdowns.forEach(closeDropdown);
  });
  document.addEventListener('keydown', function(ev) {
    if (ev.key === 'Escape') dropdowns.forEach(closeDropdown);
  });

})();
</script>
</header>
