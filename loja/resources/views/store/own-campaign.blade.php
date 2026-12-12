@extends('layouts.app')

@section('title', $campaign->title . ' — AngolaWiFi')
@section('seo_description', $campaign->description ?: $campaign->title)

@section('content')
<main style="max-width:760px;margin:3rem auto;padding:0 1.25rem 4rem;color:#1a202c">
    <p style="font-size:.85rem;font-weight:700;color:#7c5a00">Oferta AngolaWiFi</p>
    <h1 style="line-height:1.2">{{ $campaign->title }}</h1>
    @if($campaign->image_path)
        <img src="{{ route('ads.sol-image', $campaign->id) }}" alt="{{ $campaign->title }}" style="display:block;width:100%;max-height:420px;object-fit:contain;margin:1.5rem 0;border-radius:12px">
    @endif
    @if($campaign->description)
        <p style="font-size:1.1rem;line-height:1.7">{{ $campaign->description }}</p>
    @endif
    @if($campaign->secondary_destination_url)
        <a href="{{ $campaign->secondary_destination_url }}" style="display:inline-block;margin-top:1.5rem;padding:.85rem 1.25rem;border-radius:8px;background:#f7b500;color:#1a202c;font-weight:700;text-decoration:none">{{ $campaign->secondary_button_text ?: 'Saber mais' }}</a>
    @endif
</main>
@endsection
