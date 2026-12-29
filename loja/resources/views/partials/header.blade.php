<header class="store-header">
  <div class="store-header-inner">
    <a href="/" class="store-brand">
      <img src="{{ asset('img/logo2.jpeg') }}" alt="{{ config('app.name', 'Loja') }}" class="store-logo">
      <span class="store-title">{{ config('app.name', 'Loja') }}</span>
    </a>

    <div class="store-right">
      <nav id="store-nav" class="store-nav" aria-label="Navegação principal">
      <a href="/" class="{{ request()->is('/') ? 'store-link active' : 'store-link' }}">Início</a>

      @php
        $sobreActive = request()->is('quem-somos') || request()->is('como-comprar') || request()->is('quero-ser-revendedor');
      @endphp
      <div class="store-dropdown">
        <button type="button" class="store-link store-dropdown-toggle {{ $sobreActive ? 'active' : '' }}" aria-expanded="false" aria-controls="store-about-menu">Sobre</button>
        <div class="store-dropdown-menu" id="store-about-menu">
          <a href="/quem-somos" class="store-dropdown-item">Quem somos</a>
          <a href="/como-comprar" class="store-dropdown-item">Como comprar</a>
          <a href="{{ route('reseller.apply') }}" class="store-dropdown-item">Ser revendedor</a>
        </div>
      </div>

      <a href="{{ route('equipment.index') }}" class="{{ request()->is('equipamentos*') ? 'store-link active' : 'store-link' }}">Equipamentos</a>
      <a href="/minha-conta" class="{{ request()->is('minha-conta') ? 'store-link active' : 'store-link' }}">A minha conta</a>
      <a href="{{ route('tickets.create') }}" class="{{ request()->is('suporte*') ? 'store-link active' : 'store-link' }}">Suporte</a>
      <a href="/painel-revendedor" class="{{ request()->is('painel-revendedor*') ? 'store-link active' : 'store-link' }}">Painel do Revendedor</a>
      @unless(session('sg_admin_authenticated'))
        <a href="{{ route('appointment.show') }}" class="{{ request()->is('agendar-instalacao') ? 'store-link active' : 'store-link' }}">Agendar instalação</a>
      @endunless

      @if(session('sg_admin_authenticated'))
      <div class="store-dropdown">
        <button type="button" class="store-link store-link--muted store-dropdown-toggle {{ request()->is('admin*') ? 'active' : '' }}" aria-expanded="false" aria-controls="store-admin-menu">Administração</button>
        <div class="store-dropdown-menu" id="store-admin-menu">
          <a href="/admin" class="store-dropdown-item">Painel</a>
          <a href="/admin/recargas" class="store-dropdown-item">Gestão de recargas</a>
          <a href="/admin/relatorios" class="store-dropdown-item">Relatórios</a>
          <a href="{{ route('admin.hero-slides.index') }}" class="store-dropdown-item">Carrossel da página inicial</a>
          <a href="{{ route('admin.ads.index') }}" class="store-dropdown-item">Anúncios</a>
          <a href="{{ route('admin.equipment.products.index') }}" class="store-dropdown-item">Produtos</a>
          <a href="{{ route('admin.equipment.orders.index') }}" class="store-dropdown-item">Encomendas</a>
          <a href="{{ route('admin.appointments.index') }}" class="store-dropdown-item">Agendamentos</a>
        </div>
      </div>
      @endif
      <a href="/#planos" class="store-cta">Ver planos</a>
      </nav>
      <button id="mobile-menu-toggle" class="mobile-menu-toggle" type="button" aria-label="Abrir menu" aria-controls="store-nav" aria-expanded="false">
        <span class="mobile-menu-icon"></span>
      </button>
    </div>
  </div>

<script>
(function(){
  var btn = document.getElementById('mobile-menu-toggle');
  var menu = document.getElementById('store-nav');
  function closeMobileMenu() {
    menu.classList.remove('open');
    btn.setAttribute('aria-expanded', 'false');
    btn.setAttribute('aria-label', 'Abrir menu');
  }
  if (btn && menu) {
    btn.addEventListener('click', function(){
      var isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      btn.setAttribute('aria-label', isOpen ? 'Fechar menu' : 'Abrir menu');
    });
    menu.querySelectorAll('a[href]').forEach(function(link) {
      link.addEventListener('click', closeMobileMenu);
    });
    document.addEventListener('click', function(ev) {
      if (!ev.target.closest('#store-nav, #mobile-menu-toggle')) closeMobileMenu();
    });
    window.matchMedia('(min-width: 1100px)').addEventListener('change', function(ev) {
      if (ev.matches) closeMobileMenu();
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
    if (ev.key === 'Escape') {
      dropdowns.forEach(closeDropdown);
      if (btn && menu && menu.classList.contains('open')) {
        closeMobileMenu();
        btn.focus();
      }
    }
  });

})();
</script>
</header>
