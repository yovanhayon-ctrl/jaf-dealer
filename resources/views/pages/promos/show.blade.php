@extends('layouts.app')

@section('title', $promo->title)
@section('meta_description', \Illuminate\Support\Str::limit($promo->description ?: 'Promo '.$promo->title.' di '.config('dealer.name').'.', 155))

@php
    $car = $promo->car;
    $remaining = $promo->remainingLabel();
    $shareImage = $promo->image_url ?? $car?->primaryImage?->url;
@endphp

@if ($shareImage)
    @section('og_image', $shareImage)
@endif

@section('content')
    <div class="container py-4">
        @include('partials.public-breadcrumb', ['items' => [
            ['label' => 'Promo', 'url' => route('promos.index')],
            ['label' => $promo->title],
        ]])

        <div class="row g-4 align-items-start">
            <div @class([$car ? 'col-lg-7' : 'col-lg-7 mx-auto'])>
                <article class="card promo-card promo-detail-card overflow-hidden">
                    <div class="promo-detail-media">
                        @if ($promo->image_url)
                            <img src="{{ $promo->image_url }}" alt="{{ $promo->title }}" class="promo-card-img">
                        @elseif ($car?->primaryImage)
                            <img src="{{ $car->primaryImage->url }}" alt="{{ $car->brand->name }} {{ $car->name }} {{ $car->year }}" class="promo-card-img promo-detail-car-img">
                        @else
                            <div class="promo-card-img promo-card-placeholder" role="img" aria-label="Banner {{ $promo->title }}">
                                <span class="promo-card-placeholder-label"><i class="bi bi-percent"></i>Promo</span>
                                <span class="promo-card-placeholder-value">{{ \Illuminate\Support\Str::limit($promo->title, 40) }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            @if ($promo->isGeneral())
                                <span class="badge rounded-pill badge-status-muted">Promo umum</span>
                            @else
                                <span class="badge rounded-pill badge-status-red"><i class="bi bi-percent"></i> Khusus mobil</span>
                            @endif
                            @if ($isEnded)
                                <x-status-badge status="ended" />
                            @endif
                        </div>

                        <h1 class="home-section-display promo-detail-title mb-2">{{ $promo->title }}</h1>
                        <p class="small text-muted mb-3">
                            <i class="bi bi-calendar-event me-1"></i>
                            {{ $promo->start_date->translatedFormat('d F Y') }} - {{ $promo->end_date->translatedFormat('d F Y') }}
                            @if ($remaining)
                                <span class="fw-semibold text-accent ms-2"><i class="bi bi-hourglass-split"></i> {{ $remaining }}</span>
                            @endif
                        </p>

                        @if ($isEnded)
                            <div class="alert alert-secondary small d-flex align-items-center" role="status">
                                <i class="bi bi-info-circle me-2"></i>
                                <div>Promo ini sudah berakhir pada {{ $promo->end_date->translatedFormat('d F Y') }}. Lihat promo lain yang masih berjalan.</div>
                            </div>
                        @endif

                        @if ($promo->description)
                            <p class="promo-detail-desc mb-0" style="white-space: pre-line">{{ $promo->description }}</p>
                        @endif

                        @if ($car)
                            <p class="mt-4 mb-0">
                                <span class="fw-semibold">Potongan harga</span> untuk {{ $car->brand->name }} {{ $car->name }} {{ $car->year }}:
                                <span class="fw-bold text-accent">hemat <x-price :amount="$promo->discount_amount" /></span>
                            </p>
                        @endif

                        @unless ($isEnded)
                            {{-- Dua tombol utama; test drive, simulasi kredit, dan WhatsApp berupa tautan teks. --}}
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                @if ($car)
                                    @if ($car->canBePurchased() && Route::has('purchase-requests.create'))
                                        <a href="{{ route('purchase-requests.create', $car) }}" class="btn btn-accent">
                                            <i class="bi bi-cart-check"></i>Ajukan Pembelian
                                        </a>
                                    @endif
                                    <a href="{{ route('cars.show', $car) }}" class="btn promo-btn-secondary">
                                        <i class="bi bi-car-front"></i>Lihat Detail Mobil
                                    </a>
                                @else
                                    <a href="{{ route('cars.index') }}" class="btn btn-accent">
                                        <i class="bi bi-car-front"></i>Lihat Semua Mobil
                                    </a>
                                @endif
                            </div>

                            @if (($car && $car->canBeTestDriven() && Route::has('test-drives.create')) || ($car && Route::has('credit.index')) || $whatsappUrl)
                                <div class="d-flex flex-wrap gap-3 mt-3">
                                    @if ($car && $car->canBeTestDriven() && Route::has('test-drives.create'))
                                        <a href="{{ route('test-drives.create', ['mobil' => $car->slug]) }}" class="car-detail-link">
                                            <i class="bi bi-calendar-check me-1"></i>Booking Test Drive
                                        </a>
                                    @endif
                                    @if ($car && Route::has('credit.index'))
                                        <a href="{{ route('credit.index', ['mobil' => $car->slug]) }}" class="car-detail-link">
                                            <i class="bi bi-calculator me-1"></i>Simulasi Kredit
                                        </a>
                                    @endif
                                    @if ($whatsappUrl)
                                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="car-detail-link">
                                            <i class="bi bi-whatsapp me-1"></i>Tanya via WhatsApp
                                        </a>
                                    @endif
                                </div>
                            @endif
                        @endunless
                    </div>
                </article>
            </div>

            @if ($car)
                <div class="col-lg-5">
                    <p class="home-kicker mb-1">Unit Terkait</p>
                    <h2 class="h5 font-heading fw-bold mb-3">Mobil promo</h2>
                    <x-car-card :car="$car" class="h-auto" />
                </div>
            @endif
        </div>

        <section class="mt-5 pt-2" aria-labelledby="promo-others-heading">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                <div>
                    <p class="home-kicker mb-1">Penawaran Lainnya</p>
                    <h2 id="promo-others-heading" class="h4 font-heading fw-bold mb-0">Promo lainnya</h2>
                </div>
                <a href="{{ route('promos.index') }}" class="car-detail-link small fw-semibold text-nowrap">Semua promo <i class="bi bi-arrow-right ms-1"></i></a>
            </div>

            @if ($otherPromos->isNotEmpty())
                @php($otherColClass = $otherPromos->count() === 2 ? 'col-12 col-md-6 col-lg-6' : 'col-12 col-md-6 col-lg-4')
                <div class="row g-4">
                    @foreach ($otherPromos as $other)
                        <div class="{{ $otherColClass }}">
                            <x-promo-card :promo="$other" :show-remaining="true" />
                        </div>
                    @endforeach
                </div>
            @else
                <p class="small text-muted mb-0">Belum ada promo lain yang sedang berjalan.</p>
            @endif
        </section>
    </div>
@endsection
