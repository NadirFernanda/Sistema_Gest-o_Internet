@extends('layouts.app')

@section('title', ($campaign->exists ? 'Editar' : 'Nova') . ' campanha — Admin')

@section('content')
<style>
.ads-admin{background:#f4f6f9;min-height:60vh;padding:2rem 0 4rem;color:#1a202c;font-family:Inter,system-ui,sans-serif}.ads-wrap{max-width:760px;margin:auto;padding:0 1.25rem}.ads-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem}.ads-head h1{margin:0;font-size:1.4rem}.ads-sub{margin:.25rem 0 0;color:#64748b;font-size:.85rem}.ads-card{padding:1.25rem;background:white;border:1px solid #dde2ea;border-radius:10px}.ads-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}.ads-field{min-width:0}.ads-full{grid-column:1/-1}.ads-label{display:block;margin-bottom:.3rem;font-size:.8rem;font-weight:700}.ads-control{width:100%;box-sizing:border-box;padding:.58rem .7rem;border:1px solid #cbd5e1;border-radius:7px;background:#fff;font:inherit;font-size:.86rem}.ads-control:focus{outline:2px solid rgba(247,181,0,.3);border-color:#f7b500}.ads-control option:checked{background:#f7b500;color:#1a202c}.ads-check{display:flex;align-items:center;gap:.55rem;font-size:.86rem;font-weight:700}.ads-error{color:#b91c1c;font-size:.78rem;margin:.2rem 0 0}.ads-actions{display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem;padding-top:1rem;border-top:1px solid #eef1f5}.ads-btn{display:inline-block;border:0;border-radius:7px;padding:.55rem .9rem;background:#f7b500;color:#1a202c;text-decoration:none;font-weight:700;font-size:.84rem;cursor:pointer}.ads-muted{background:#e2e8f0}.ads-help{grid-column:1/-1;margin:0;padding:.75rem;background:#fffbeb;border:1px solid #fde68a;border-radius:7px;color:#78350f;font-size:.82rem;line-height:1.5}.ads-plan-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.5rem}.ads-plan-option{display:flex;align-items:center;gap:.5rem;padding:.55rem;border:1px solid #e2e8f0;border-radius:7px;font-size:.84rem}.ads-plan-list input{accent-color:#f7b500}@media(max-width:600px){.ads-grid{grid-template-columns:1fr}.ads-full,.ads-help{grid-column:auto}}
.ads-file-picker{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}.ads-file-native{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.ads-file-native:focus-visible+.ads-file-button{outline:2px solid #f7b500;outline-offset:2px}.ads-file-button{display:inline-block;padding:.55rem .85rem;border-radius:7px;background:#f7b500;color:#1a202c;font-size:.84rem;font-weight:700;cursor:pointer}.ads-file-name{color:#64748b;font-size:.82rem}.ads-field[hidden]{display:none}
.ads-image-preview{margin:.8rem 0 0;padding:.75rem;border:1px solid #dde2ea;border-radius:8px;background:#f8fafc}.ads-image-preview[hidden],.ads-image-preview img[hidden],.ads-image-preview p[hidden]{display:none}.ads-image-preview figcaption{margin-bottom:.5rem;font-size:.8rem;font-weight:700}.ads-image-preview a{display:inline-block;max-width:100%}.ads-image-preview img{display:block;max-width:100%;max-height:320px;width:auto;height:auto;object-fit:contain}.ads-image-preview p{margin:.5rem 0 0;color:#b91c1c;font-size:.8rem}
.ads-select-wrap{position:relative}.ads-select-trigger{display:none;align-items:center;justify-content:space-between;text-align:left;cursor:pointer}.ads-select-wrap.is-enhanced .ads-native-select{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.ads-select-wrap.is-enhanced .ads-select-trigger{display:flex}.ads-select-trigger:after{content:"";width:.5rem;height:.5rem;margin-left:.75rem;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg) translateY(-2px)}.ads-select-trigger:disabled{cursor:not-allowed;opacity:.6}.ads-select-menu{position:absolute;top:calc(100% + .25rem);right:0;left:0;z-index:20;max-height:220px;overflow:auto;padding:.25rem;border:1px solid #cbd5e1;border-radius:7px;background:#fff;box-shadow:0 8px 20px rgba(15,23,42,.14)}.ads-select-option{padding:.55rem .7rem;border-radius:5px;cursor:pointer}.ads-select-option:hover,.ads-select-option[aria-selected=true],.ads-select-option:focus{outline:0;background:#f7b500;color:#1a202c}.ads-select-trigger:focus-visible{outline:2px solid #f7b500;outline-offset:1px}.ads-select-trigger[aria-invalid=true]{border-color:#b91c1c}
</style>
<div class="ads-admin"><div class="ads-wrap">
  <header class="ads-head"><div><h1>{{ $campaign->exists ? 'Editar campanha' : 'Nova campanha' }}</h1><p class="ads-sub">Campanha própria AngolaWiFi.@if($commercialAuthorized) Também pode gerir publicidade de anunciante.@endif</p></div>
    <a class="ads-btn ads-muted" href="{{ route('admin.ads.index') }}">Voltar</a></header>
  @if($errors->any())<div class="ads-card" role="alert" style="margin-bottom:1rem;color:#991b1b"><strong>Verifique os seguintes campos:</strong><ul style="padding-left:1.2rem;margin:.5rem 0 0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <form method="POST" enctype="multipart/form-data" action="{{ $campaign->exists ? route('admin.ads.update', $campaign->id) : route('admin.ads.store') }}" class="ads-card">
    @csrf @if($campaign->exists) @method('PUT') @endif
    <div class="ads-grid">
      <div class="ads-field ads-full"><label class="ads-label" for="campaign_type">Tipo de campanha *</label><select class="ads-control" id="campaign_type" name="campaign_type" required>@foreach($campaignTypes as $key => $label)<option value="{{ $key }}" @selected(old('campaign_type', $campaign->campaign_type ?: 'own') === $key)>{{ $label }}</option>@endforeach</select></div>
      <p class="ads-help ads-full" id="campaign_type_help">Campanhas próprias divulgam ofertas da AngolaWiFi, como um bónus associado à compra de um plano. @if($commercialAuthorized) Publicidade de anunciantes é para empresas externas. @endif</p>
      <div class="ads-field ads-full" id="advertiser_field" @if(!$commercialAuthorized) hidden @endif><label class="ads-label" for="advertiser_name">Nome do anunciante *</label><input class="ads-control" id="advertiser_name" name="advertiser_name" maxlength="120" value="{{ old('advertiser_name', $campaign->advertiser_name) }}"></div>
      <div class="ads-field"><label class="ads-label" for="placement">Posição *</label><select class="ads-control" id="placement" name="placement" required>@foreach(\App\Models\AdCampaign::PLACEMENTS as $key => $label)<option value="{{ $key }}" @selected(old('placement', $campaign->placement) === $key)>{{ $label }}</option>@endforeach</select></div>
      <div class="ads-field ads-full"><label class="ads-label" for="title">Título *</label><input class="ads-control" id="title" name="title" maxlength="160" required value="{{ old('title', $campaign->title) }}"></div>
      <div class="ads-field ads-full"><label class="ads-label" for="description">Descrição</label><textarea class="ads-control" id="description" name="description" maxlength="500" rows="3">{{ old('description', $campaign->description) }}</textarea><small class="ads-sub">No Portal WiFi, o título e esta descrição aparecem abaixo da imagem. Escreva uma mensagem curta e directa.</small></div>
      <div class="ads-field ads-full" id="description_suggestion" hidden><p class="ads-help" style="margin-bottom:.5rem" id="description_suggestion_text" aria-live="polite"></p><button class="ads-btn ads-muted" type="button" id="use_description_suggestion">Usar descrição sugerida</button></div>
      <div class="ads-field"><label class="ads-label" for="frequency_period">Limite de exibições</label><select class="ads-control" id="frequency_period" name="frequency_period"><option value="">Sem limite</option>@foreach(\App\Models\AdCampaign::FREQUENCY_PERIODS as $key => $label)<option value="{{ $key }}" @selected(old('frequency_period', $campaign->frequency_period) === $key)>Máximo por {{ strtolower($label) }}</option>@endforeach</select><small class="ads-sub">Obrigatório para o placement Portal WiFi / SOL.</small></div>
      <div class="ads-field" id="frequency_limit_field"><label class="ads-label" for="frequency_limit">Número máximo no período</label><input class="ads-control" id="frequency_limit" name="frequency_limit" type="number" min="1" max="1000000" step="1" value="{{ old('frequency_limit', $campaign->frequency_limit) }}" placeholder="Ex.: 1000"><small class="ads-sub">Ao atingir o limite, a campanha deixa de aparecer até ao próximo período. Conta uma impressão quando pelo menos metade do anúncio fica visível; nas páginas com sessão, a mesma campanha só conta uma vez por sessão a cada 30 minutos.</small></div>
      <div class="ads-field ads-full" id="bonus_toggle_field">
        <label class="ads-check"><input type="checkbox" id="has_bonus" name="has_bonus" value="1" @checked(old('has_bonus', $campaign->bonus_plan_slug ? '1' : ''))> A campanha oferece um voucher WiFi gratuito após uma compra</label>
      </div>
      <div class="ads-field ads-full" id="bonus_fields">
        <label class="ads-label">Planos de compra elegíveis *</label>
        <div class="ads-plan-list">
          @php $selectedPurchasePlans = old('purchase_plan_slugs', $campaign->qualifyingPlans->pluck('slug')->all()); @endphp
          @foreach($voucherPlans as $voucherPlan)
            <label class="ads-plan-option"><input type="checkbox" name="purchase_plan_slugs[]" value="{{ $voucherPlan->slug }}" data-plan-name="{{ $voucherPlan->name }}" @checked(in_array($voucherPlan->slug, $selectedPurchasePlans, true))> {{ $voucherPlan->name }}</label>
          @endforeach
        </div>
        <label class="ads-label" for="bonus_plan_slug" style="margin-top:.85rem">Voucher WiFi gratuito a entregar *</label>
        <select class="ads-control" id="bonus_plan_slug" name="bonus_plan_slug">
          <option value="">Escolha o plano de bónus</option>
          @foreach($voucherPlans as $voucherPlan)
            <option value="{{ $voucherPlan->slug }}" data-plan-name="{{ $voucherPlan->name }}" data-validity="{{ $voucherPlan->validity_label }}" @selected(old('bonus_plan_slug', $campaign->bonus_plan_slug) === $voucherPlan->slug)>{{ $voucherPlan->name }} — {{ $voucherPlan->validity_label }}</option>
          @endforeach
        </select>
        <p class="ads-help" style="margin-top:.5rem">Ao confirmar o pagamento de um plano elegível, o cliente recebe também um segundo código WiFi do plano de bónus. É necessário ter códigos desse plano em stock.</p>
      </div>
      <div class="ads-field ads-full">
        <span class="ads-label">Imagem {{ $campaign->exists ? '(opcional para manter a actual)' : '*' }}</span>
        <div class="ads-file-picker">
          <input class="ads-file-native" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="image_file_name image_help">
          <label class="ads-file-button" for="image">Escolher ficheiro</label>
          <span class="ads-file-name" id="image_file_name" aria-live="polite">{{ $campaign->exists ? 'Imagem actual: ' . basename($campaign->image_path) : 'Nenhum ficheiro seleccionado' }}</span>
        </div>
        <small class="ads-sub" id="image_help">Formatos aceites: JPG, PNG ou WebP. Tamanho máximo: 5 MB. No Portal WiFi, a imagem mantém a proporção em telemóveis e computadores, sem cortes. Qualquer proporção é aceite; para boa nitidez, use pelo menos 1200 px no lado maior.</small>
        <figure class="ads-image-preview" id="image_preview_box" @if(! $campaign->exists) hidden @endif>
          <figcaption id="image_preview_label">Imagem actual</figcaption>
          <a id="image_preview_link" @if($campaign->exists) href="{{ route('admin.ads.image', $campaign->id) }}" @endif target="_blank" rel="noopener" aria-label="Abrir imagem em tamanho completo">
            <img id="image_preview" @if($campaign->exists) src="{{ route('admin.ads.image', $campaign->id) }}" @endif alt="Pré-visualização da imagem da campanha" @if(! $campaign->exists) hidden @endif>
          </a>
          <p id="image_preview_error" role="status" hidden>Não foi possível mostrar esta imagem. Verifique o ficheiro no servidor.</p>
        </figure>
      </div>
      <div class="ads-field ads-full" id="destination_field"><label class="ads-label" for="destination_url">Link do botão principal <span id="destination_required" hidden>*</span></label><input class="ads-control" id="destination_url" name="destination_url" type="url" maxlength="2048" value="{{ old('destination_url', $campaign->destination_url) }}"><small class="ads-sub" id="destination_help">Indique a página relacionada com esta campanha.</small><div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.5rem"><button class="ads-btn ads-muted" type="button" data-destination-url="{{ url('/').'#planos-familiares' }}">Planos Familiares</button><button class="ads-btn ads-muted" type="button" data-destination-url="{{ route('reseller.apply') }}">Agente Revendedor</button></div></div>
      <div class="ads-field"><label class="ads-label" for="button_text">Texto do botão principal *</label><input class="ads-control" id="button_text" name="button_text" maxlength="40" required value="{{ old('button_text', $campaign->button_text ?: 'Comprar agora') }}"></div>
      <p class="ads-help ads-full" id="sol_own_actions_help" hidden>No Portal WiFi, escolha um botão principal que corresponda ao destino: por exemplo, «Quero ser revendedor» para a candidatura ou «Ver planos familiares» para essa secção. Só aparece um segundo botão se configurar abaixo outro link.</p>
      <div class="ads-field ads-full" id="secondary_action_fields" hidden><p class="ads-help" style="margin-bottom:.75rem">O segundo botão só aparece quando tem um link diferente do principal. Deixe este campo vazio se houver apenas uma acção útil.</p><div class="ads-grid"><div class="ads-field"><label class="ads-label" for="secondary_button_text">Texto do segundo botão</label><input class="ads-control" id="secondary_button_text" name="secondary_button_text" maxlength="40" value="{{ old('secondary_button_text', $campaign->secondary_button_text) }}" placeholder="Ex.: Conhecer planos"></div><div class="ads-field"><label class="ads-label" for="secondary_destination_url">Link do segundo botão</label><input class="ads-control" id="secondary_destination_url" name="secondary_destination_url" type="url" maxlength="2048" value="{{ old('secondary_destination_url', $campaign->secondary_destination_url) }}" placeholder="https://..."></div></div></div>
      <div class="ads-field"><label class="ads-label" for="starts_at">Início da campanha</label><input class="ads-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $campaign->starts_at?->format('Y-m-d\TH:i')) }}"></div>
      <div class="ads-field"><label class="ads-label" for="ends_at">Fim da campanha</label><input class="ads-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $campaign->ends_at?->format('Y-m-d\TH:i')) }}"></div>
      <div class="ads-field ads-full"><label class="ads-check"><input type="checkbox" name="active" value="1" @checked(old('active', $campaign->exists ? $campaign->active : false))> Campanha activa</label></div>
    </div>
    <div class="ads-actions"><a class="ads-btn ads-muted" href="{{ route('admin.ads.index') }}">Cancelar</a><button class="ads-btn" type="submit">Guardar campanha</button></div>
  </form>
</div></div>
<script>
  (function () {
    var type = document.getElementById('campaign_type');
    var advertiser = document.getElementById('advertiser_field');
    var input = document.getElementById('advertiser_name');
    var hasBonus = document.getElementById('has_bonus');
    var bonusToggle = document.getElementById('bonus_toggle_field');
    var bonusFields = document.getElementById('bonus_fields');
    var bonusPlan = document.getElementById('bonus_plan_slug');
    var purchasePlans = document.querySelectorAll('input[name="purchase_plan_slugs[]"]');
    var description = document.getElementById('description');
    var descriptionSuggestion = document.getElementById('description_suggestion');
    var descriptionSuggestionText = document.getElementById('description_suggestion_text');
    var useDescriptionSuggestion = document.getElementById('use_description_suggestion');
    var generatedDescription = null;
    var descriptionEdited = description.value.trim() !== '';
    var destination = document.getElementById('destination_url');
    var buttonText = document.getElementById('button_text');
    var placement = document.getElementById('placement');
    var secondaryActionFields = document.getElementById('secondary_action_fields');
    var ownActionsHelp = document.getElementById('sol_own_actions_help');
    var destinationRequired = document.getElementById('destination_required');
    var destinationHelp = document.getElementById('destination_help');
    document.querySelectorAll('[data-destination-url]').forEach(function (button) {
      button.addEventListener('click', function () {
        destination.value = button.dataset.destinationUrl;
        destination.dispatchEvent(new Event('input', { bubbles: true }));
        destination.focus();
      });
    });
    var frequencyPeriod = document.getElementById('frequency_period');
    var frequencyLimit = document.getElementById('frequency_limit');
    var frequencyLimitField = document.getElementById('frequency_limit_field');
    var imageInput = document.getElementById('image');
    var imageName = document.getElementById('image_file_name');
    var imageExistingName = @json($campaign->exists ? basename($campaign->image_path) : null);
    var imageExistingUrl = @json($campaign->exists ? route('admin.ads.image', $campaign->id) : null);
    var imagePreviewBox = document.getElementById('image_preview_box');
    var imagePreviewLabel = document.getElementById('image_preview_label');
    var imagePreviewLink = document.getElementById('image_preview_link');
    var imagePreview = document.getElementById('image_preview');
    var imagePreviewError = document.getElementById('image_preview_error');
    var imagePreviewUrl = null;
    var customSelects = [];
    document.querySelectorAll('.ads-admin select.ads-control').forEach(function (select) {
      var wrapper = document.createElement('div');
      wrapper.className = 'ads-select-wrap';
      select.parentNode.insertBefore(wrapper, select);
      wrapper.appendChild(select);
      var label = document.querySelector('label[for="' + select.id + '"]');
      var trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'ads-control ads-select-trigger';
      trigger.id = select.id + '_custom';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');
      var selectedText = document.createElement('span');
      selectedText.id = trigger.id + '_value';
      trigger.setAttribute('aria-labelledby', (label ? label.id || (label.id = select.id + '_label') : '') + ' ' + selectedText.id);
      trigger.appendChild(selectedText);
      wrapper.appendChild(trigger);
      var menu = document.createElement('div');
      menu.className = 'ads-select-menu';
      menu.id = trigger.id + '_menu';
      menu.setAttribute('role', 'listbox');
      menu.hidden = true;
      wrapper.appendChild(menu);
      var options = Array.from(select.options).map(function (option) {
        var item = document.createElement('div');
        item.className = 'ads-select-option';
        item.setAttribute('role', 'option');
        item.tabIndex = -1;
        item.dataset.value = option.value;
        item.textContent = option.textContent;
        if (option.disabled) item.setAttribute('aria-disabled', 'true');
        menu.appendChild(item);
        return item;
      });
      if (label) label.htmlFor = trigger.id;
      wrapper.classList.add('is-enhanced');
      select.classList.add('ads-native-select');
      select.dataset.customRequired = String(select.required);
      select.required = false;
      select.setAttribute('aria-hidden', 'true');
      select.tabIndex = -1;

      function sync() {
        var selected = select.options[select.selectedIndex];
        selectedText.textContent = selected ? selected.textContent : '';
        trigger.disabled = select.disabled;
        trigger.setAttribute('aria-required', select.dataset.customRequired);
        trigger.setAttribute('aria-invalid', 'false');
        options.forEach(function (item) {
          item.setAttribute('aria-selected', String(item.dataset.value === select.value));
        });
      }
      function close(returnFocus) {
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) trigger.focus();
      }
      function open() {
        if (trigger.disabled) return;
        menu.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        var selected = options.find(function (item) { return item.dataset.value === select.value; });
        (selected || options[0])?.focus();
      }
      function choose(item) {
        if (item.getAttribute('aria-disabled') === 'true') return;
        select.value = item.dataset.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        close(true);
      }
      trigger.addEventListener('click', function () {
        if (menu.hidden) open();
        else close(false);
      });
      trigger.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          open();
        }
      });
      options.forEach(function (item) {
        item.addEventListener('click', function () { choose(item); });
        item.addEventListener('keydown', function (event) {
          var index = options.indexOf(item);
          if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            options[(index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length].focus();
          } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            options[event.key === 'Home' ? 0 : options.length - 1].focus();
          } else if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            choose(item);
          } else if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
          } else if (event.key === 'Tab') {
            close(false);
          }
        });
      });
      select.addEventListener('change', sync);
      sync();
      customSelects.push({ select: select, trigger: trigger, open: open, sync: sync });
    });
    document.addEventListener('click', function (event) {
      customSelects.forEach(function (custom) {
        var wrapper = custom.trigger.parentNode;
        if (wrapper.contains(event.target)) return;
        var menu = wrapper.querySelector('.ads-select-menu');
        menu.hidden = true;
        custom.trigger.setAttribute('aria-expanded', 'false');
      });
    });
    document.querySelector('form.ads-card').addEventListener('submit', function (event) {
      var invalid = customSelects.find(function (custom) {
        return custom.select.dataset.customRequired === 'true' && !custom.select.value;
      });
      if (!invalid) return;
      event.preventDefault();
      invalid.trigger.setAttribute('aria-invalid', 'true');
      invalid.trigger.focus();
      invalid.open();
    });
    function planName(value) {
      return value.replace(/^Plano\s+/i, '').trim();
    }
    function buildDescriptionSuggestion() {
      var selectedPlans = Array.from(purchasePlans)
        .filter(function (plan) { return plan.checked; })
        .map(function (plan) { return planName(plan.dataset.planName || ''); });
      var selectedBonus = bonusPlan.options[bonusPlan.selectedIndex];
      if (!selectedPlans.length || !selectedBonus || !selectedBonus.value) return '';

      var purchaseNames = selectedPlans.length > 1
        ? selectedPlans.slice(0, -1).join(', ') + ' ou ' + selectedPlans[selectedPlans.length - 1]
        : selectedPlans[0];
      var bonusName = planName(selectedBonus.dataset.planName || '');
      var validity = selectedBonus.dataset.validity || '';
      return 'Na compra de um plano ' + purchaseNames + ', recebe um voucher WiFi ' + bonusName +
        (validity ? ' de ' + validity : '') + '.';
    }
    function updateDescriptionSuggestion() {
      var suggestion = buildDescriptionSuggestion();
      var visible = type.value !== 'sponsored' && hasBonus.checked && Boolean(suggestion);
      descriptionSuggestion.hidden = !visible;
      if (!visible) return;

      descriptionSuggestionText.textContent = 'Sugestão: ' + suggestion;
      if (!descriptionEdited || description.value === generatedDescription) {
        description.value = suggestion;
        generatedDescription = suggestion;
      }
    }
    description.addEventListener('input', function () {
      if (description.value !== generatedDescription) descriptionEdited = true;
    });
    useDescriptionSuggestion.addEventListener('click', function () {
      var suggestion = buildDescriptionSuggestion();
      if (!suggestion) return;
      description.value = suggestion;
      generatedDescription = suggestion;
      descriptionEdited = false;
    });
    purchasePlans.forEach(function (plan) {
      plan.addEventListener('change', updateDescriptionSuggestion);
    });
    bonusPlan.addEventListener('change', updateDescriptionSuggestion);
    frequencyPeriod.addEventListener('change', function () {
      var hasFrequencyLimit = frequencyPeriod.value !== '';
      frequencyLimitField.hidden = !hasFrequencyLimit;
      frequencyLimit.required = hasFrequencyLimit;
      if (!hasFrequencyLimit) frequencyLimit.value = '';
    });
    function updateTypeFields() {
      var isSponsored = type.value === 'sponsored';
      var isSolPortal = placement.value === 'sol_portal';
      secondaryActionFields.hidden = !isSolPortal;
      ownActionsHelp.hidden = isSponsored || !isSolPortal;
      advertiser.hidden = !isSponsored;
      input.required = isSponsored;
      input.disabled = !isSponsored;
      bonusToggle.hidden = isSponsored;
      if (isSponsored) hasBonus.checked = false;
      var showBonus = !isSponsored && hasBonus.checked;
      bonusFields.hidden = !showBonus;
      bonusPlan.dataset.customRequired = String(showBonus);
      bonusPlan.disabled = !showBonus;
      customSelects.find(function (custom) { return custom.select === bonusPlan; }).sync();
      purchasePlans.forEach(function (plan) { plan.disabled = !showBonus; });
      destination.required = !showBonus;
      buttonText.required = true;
      destinationRequired.hidden = !destination.required;
      destinationHelp.textContent = showBonus
        ? 'Opcional. Se ficar vazio, o botão abrirá o checkout do primeiro plano elegível.'
        : 'Obrigatório. Escolha a página relacionada com esta campanha ou use o atalho abaixo.';
      updateDescriptionSuggestion();
      frequencyPeriod.dispatchEvent(new Event('change'));
    }
    type.addEventListener('change', updateTypeFields);
    placement.addEventListener('change', updateTypeFields);
    hasBonus.addEventListener('change', updateTypeFields);
    function setImagePreview(src, label) {
      imagePreviewBox.hidden = !src;
      imagePreviewLabel.textContent = label;
      imagePreviewError.hidden = true;
      imagePreview.hidden = !src;
      if (src) {
        imagePreview.src = src;
        imagePreviewLink.href = src;
      } else {
        imagePreview.removeAttribute('src');
        imagePreviewLink.removeAttribute('href');
      }
    }
    imagePreview.addEventListener('load', function () {
      imagePreviewError.hidden = true;
      imagePreview.hidden = false;
    });
    imagePreview.addEventListener('error', function () {
      imagePreview.hidden = true;
      imagePreviewError.hidden = false;
    });
    imageInput.addEventListener('change', function () {
      var file = imageInput.files[0];
      imageName.textContent = file
        ? file.name
        : (imageExistingName ? 'Imagem actual: ' + imageExistingName : 'Nenhum ficheiro seleccionado');
      if (imagePreviewUrl) URL.revokeObjectURL(imagePreviewUrl);
      imagePreviewUrl = file ? URL.createObjectURL(file) : null;
      setImagePreview(imagePreviewUrl || imageExistingUrl, file ? 'Nova imagem (ainda não guardada)' : 'Imagem actual');
    });
    window.addEventListener('pagehide', function () {
      if (imagePreviewUrl) URL.revokeObjectURL(imagePreviewUrl);
    });
    updateTypeFields();
  })();
</script>
@endsection
