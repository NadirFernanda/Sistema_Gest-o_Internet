<footer class="site-footer" role="contentinfo" aria-label="Rodapé da loja">

  {{-- Accent bar --}}
  <div class="footer-top-accent" aria-hidden="true"></div>

  <div class="footer-inner">

    {{-- ── Coluna 1: Marca ──────────────────────────────── --}}
    <div class="footer-col footer-brand-col">
      <a href="/" class="footer-brand-link" aria-label="Voltar à página inicial">
        <span class="footer-brand-name">AngolaWiFi</span>
      </a>
      <p class="footer-tagline">Conectando vidas, lares e negócios em Angola.</p>
      <div class="footer-social" aria-label="Redes sociais">
        <a href="https://wa.me/244949364505" target="_blank" rel="noopener" aria-label="WhatsApp" class="social-link social-link--wa">
          <i class="bi bi-whatsapp" aria-hidden="true"></i>
        </a>
        <a href="#" aria-label="Facebook" class="social-link">
          <i class="bi bi-facebook" aria-hidden="true"></i>
        </a>
        <a href="#" aria-label="Instagram" class="social-link">
          <i class="bi bi-instagram" aria-hidden="true"></i>
        </a>
      </div>
    </div>

    {{-- ── Coluna 2: Catálogo ───────────────────────────── --}}
    <nav class="footer-col" aria-label="Catálogo">
      <h4>Catálogo</h4>
      <ul class="footer-links">
        <li><a href="/">Início</a></li>
        <li><a href="{{ route('equipment.index') }}">Equipamentos</a></li>
        <li><a href="/#planos">Planos Individuais</a></li>
        <li><a href="{{ route('family.request.show') }}">Planos Familiares</a></li>
      </ul>
    </nav>

    {{-- ── Coluna 3: Empresa ────────────────────────────── --}}
    <nav class="footer-col" aria-label="Empresa">
      <h4>Empresa</h4>
      <ul class="footer-links">
        <li><a href="/quem-somos">Quem Somos</a></li>
        <li><a href="/como-comprar">Como Comprar</a></li>
        <li><a href="{{ route('reseller.apply') }}">Torne-se Revendedor</a></li>
        <li><a href="{{ route('account.index') }}">Área do Cliente</a></li>
      </ul>
    </nav>

    {{-- ── Coluna 3b: Área do Cliente ─────────────────────── --}}
    <nav class="footer-col" aria-label="Área do Cliente">
      <h4>Área do Cliente</h4>
      <ul class="footer-links">
        <li><a href="{{ route('account.index') }}">A minha conta</a></li>
        <li><a href="{{ route('reseller.panel') }}">Painel Revendedor</a></li>
        <li><a href="{{ route('appointment.show') }}">Agendar Instala&ccedil;&atilde;o</a></li>
        <li><a href="{{ route('tickets.create') }}" style="font-weight:700;color:#f7b500;">Suporte / Tickets</a></li>
      </ul>
    </nav>

    {{-- ── Coluna 4: Contacto ───────────────────────────── --}}
    <div class="footer-col footer-contact-col">
      <h4>Fale Connosco</h4>
      <ul class="footer-contact-list">
        <li>
          <span class="footer-contact-icon">
            <i class="bi bi-telephone" aria-hidden="true"></i>
          </span>
          <a href="tel:+244949364505">+244 949 364 505</a>
        </li>
        <li>
          <span class="footer-contact-icon">
            <i class="bi bi-envelope" aria-hidden="true"></i>
          </span>
          <a href="mailto:suporte@angolawifi.ao">suporte@angolawifi.ao</a>
        </li>
        <li>
          <span class="footer-contact-icon">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>
          </span>
          <span>Luanda, Angola</span>
        </li>
      </ul>
    </div>

  </div>

  {{-- ── Legal bar ──────────────────────────────────────── --}}
  <div class="footer-legal">
    <div class="footer-legal-inner">
      <small>&copy; {{ date('Y') }} AngolaWiFi. Todos os direitos reservados.</small>
      <span class="footer-legal-sep" aria-hidden="true"></span>
      <small class="dev-credit">Desenvolvido por Fernanda Gonçalves</small>
      <span class="footer-legal-sep" aria-hidden="true"></span>
      <nav class="legal-nav" aria-label="Links legais">
        <a href="/privacy">Privacidade</a>
        <a href="/terms">Termos</a>
      </nav>
    </div>
  </div>

</footer>
