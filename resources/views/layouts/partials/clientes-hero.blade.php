@php
    $title      = $title ?? '';
    $subtitle   = $subtitle ?? '';
    $heroCtAs   = $heroCtAs ?? null;
    $heroSearch = $heroSearch ?? null;
@endphp

{{-- Define o título no topbar se a view ainda nao o definiu --}}
@if($title && !$__env->hasSection('page-title'))
    @section('page-title', $title)
@endif

<header class="sg-panel-header">
    <div class="sg-panel-header__copy">
        <span class="sg-panel-header__eyebrow">AngolaWiFi · Gestão</span>
        @if($title)<h1>{{ $title }}</h1>@endif
        @if($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @if($heroCtAs || $heroSearch)
        <div class="sg-panel-header__actions">
            @if($heroCtAs) {!! $heroCtAs !!} @endif
            @if($heroSearch) {!! $heroSearch !!} @endif
        </div>
    @endif
</header>
