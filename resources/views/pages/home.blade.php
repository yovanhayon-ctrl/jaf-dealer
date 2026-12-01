@extends('layouts.app')

@section('title', 'Beranda')
@section('meta_description', config('dealer.name').', Nissan Heritage & Performance: mobil Nissan baru dan heritage, promo, cicilan ringan, dan layanan servis.')

@php
    $dealer = config('dealer');
    $creditUrl = Route::has('credit.index') ? route('credit.index') : null;
    // Mobil unggulan: pilihan admin ("Jadikan unggulan", maks. 5); bila tidak ada, Nissan berfoto terbaru (lihat HomeController).
    // Hero memakai mobil pertama; bagian "Mobil Unggulan" menampilkan semuanya bergantian.
    $featuredCars = $chosenFeaturedCars->isNotEmpty() ? $chosenFeaturedCars : collect([$autoFeaturedCar])->filter();
    $featuredCar = $featuredCars->first();
    // Latar hero (Admin > Pengaturan): video, gambar banner unggahan, atau foto mobil unggulan.
    $heroBackground = $dealer['hero']['background'];
    $heroBanner = $heroBackground === 'image' && filled($dealer['hero']['image'])
        ? Storage::disk('public')->url($dealer['hero']['image'])
        : null;
    // Video latar hero (DEALER_HERO_VIDEOS): hanya file .mp4 yang benar-benar ada di folder public.
    $heroVideos = collect($heroBackground === 'video' ? config('dealer.hero_videos', []) : [])
        ->filter(fn ($path) => is_string($path) && str_ends_with(strtolower($path), '.mp4')
            && ! str_contains($path, '..') && is_file(public_path($path)))
        ->map(fn ($path) => \App\Support\Asset::url(ltrim($path, '/')))
        ->values();
    // Showcase 360 (kanan): video kustom unggahan admin atau 60 frame WebP interaktif bawaan
    $customShowcaseVideo = filled($dealer['hero']['showcase_video'] ?? null)
        ? Storage::disk('public')->url($dealer['hero']['showcase_video'])
        : null;
    $showcaseFrames = [];
    if ($heroBackground === 'showcase' && $customShowcaseVideo === null && is_file(public_path('images/gtr_360_frames/frame_00.webp'))) {
        for ($i = 0; $i < 60; $i++) {
            $showcaseFrames[] = \App\Support\Asset::url(sprintf('images/gtr_360_frames/frame_%02d.webp', $i));
        }
    }
    $hasShowcase = $heroBackground === 'showcase' && ($customShowcaseVideo !== null || count($showcaseFrames) > 0);
    $heroPhoto = $heroBanner ?? $featuredCar?->primaryImage?->url;
    $heroTitleText = trim((string) ($dealer['hero']['title'] ?: 'Nissan pilihan, dari klasik sampai terbaru.'));
    $lastSpacePos = mb_strrpos($heroTitleText, ' ');
    $heroTitlePrefix = $lastSpacePos !== false ? mb_substr($heroTitleText, 0, $lastSpacePos + 1) : '';
    $heroTitleAccent = $lastSpacePos !== false ? mb_substr($heroTitleText, $lastSpacePos + 1) : $heroTitleText;
@endphp

@section('content')
    {{--
        Hero: judul nilai jual + 2 tombol, rata kiri di bagian bawah.
        Latar: gambar banner unggahan (semua layar), video (layar lebar), foto mobil unggulan (HP / tanpa video),
        atau gradien + garis livery.
    --}}
    <section @class(['home-hero', 'hero-mode-showcase' => $hasShowcase, 'has-showcase' => $hasShowcase, 'has-video' => $heroVideos->isNotEmpty(), 'has-photo' => $heroPhoto, 'has-banner' => $heroBanner]) aria-labelledby="hero-title"
             @if ($heroPhoto) style="--hero-photo: url('{{ $heroPhoto }}')" @endif>
        @if ($heroVideos->isNotEmpty())
            {{-- Dekoratif: diputar app.js hanya di layar lebar & tanpa "reduce motion"; di HP tidak diunduh. --}}
            <video class="hero-video" muted playsinline preload="none" aria-hidden="true" tabindex="-1"
                   data-hero-videos='@json($heroVideos)'></video>
        @endif
        <div class="container home-hero-inner">
            <div class="row align-items-end g-4 w-100 mx-0">
                <div @class([$hasShowcase ? 'col-lg-5' : 'col-lg-7', 'px-0'])>
                    <p class="hero-kicker">{{ $dealer['hero']['kicker'] ?: ($dealer['tagline'] ?: 'Nissan Heritage & Performance') }}</p>
                    <h1 id="hero-title" class="hero-title">{{ $heroTitlePrefix }}<span class="hero-title-accent">{{ $heroTitleAccent }}</span></h1>
                    @if (filled($dealer['hero']['lead']))
                        <p class="hero-lead">{{ $dealer['hero']['lead'] }}</p>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('cars.index') }}" class="btn btn-accent btn-lg hero-btn-pill">
                            <i class="bi bi-car-front"></i>Lihat Mobil
                        </a>
                        @if ($creditUrl)
                            <a href="{{ $creditUrl }}" class="btn btn-outline-light btn-lg hero-btn-pill hero-btn-glass">
                                <i class="bi bi-calculator"></i>Simulasi Kredit
                            </a>
                        @endif
                    </div>
                </div>

                @if ($featuredCar && $heroVideos->isEmpty() && ! $heroBanner && ! $hasShowcase)
                    @php($featuredTitle = "{$featuredCar->brand->name} {$featuredCar->name} {$featuredCar->year}")
                    {{-- Hanya layar lebar: di HP foto mobil unggulan sudah menjadi latar hero. --}}
                    <div class="col-lg-5 d-none d-lg-block pe-0">
                        <a href="{{ route('cars.show', $featuredCar) }}" class="hero-feature d-block text-decoration-none"
                           aria-label="Mobil unggulan: {{ $featuredTitle }}">
                            <span class="hero-feature-badge"><i class="bi bi-star-fill"></i>Unggulan</span>
                            <img src="{{ $featuredCar->primaryImage->url }}" alt="{{ $featuredTitle }}" class="hero-feature-img">
                            <span class="hero-feature-body d-flex align-items-end justify-content-between gap-3">
                                <span class="min-w-0">
                                    <span class="d-block small text-muted">{{ $featuredCar->brand->name }} · {{ $featuredCar->condition_label }}</span>
                                    <span class="d-block fw-semibold text-body text-truncate">{{ $featuredCar->name }} {{ $featuredCar->year }}</span>
                                    @if ($featuredCar->hasPromoPrice())
                                        <del class="price-old small d-block"><x-price :amount="$featuredCar->price" /></del>
                                    @endif
                                    <x-price :amount="$featuredCar->finalPrice()" class="price-final" />
                                </span>
                                <span class="btn btn-accent btn-sm flex-shrink-0">Lihat Detail<i class="bi bi-arrow-right ms-1 me-0"></i></span>
                            </span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        @if ($hasShowcase)
            @if ($customShowcaseVideo)
                {{-- Showcase 360 Full-Bleed (Video Kustom): direct child dari section, absolute di desktop (z-index: 1), relative di HP --}}
                <div class="hero-showcase-stage" aria-label="Nissan GT-R 360 Showcase">
                    <video class="hero-showcase-video" autoplay loop muted playsinline preload="auto" aria-hidden="true" tabindex="-1">
                        <source src="{{ $customShowcaseVideo }}" type="video/mp4">
                    </video>
                    <div class="hero-showcase-fade" aria-hidden="true"></div>
                </div>
            @else
                {{-- Showcase 360 Interactive Drag-to-Spin (60 frame WebP) --}}
                <div class="hero-showcase-stage is-interactive"
                     data-showcase-360
                     data-frames='@json($showcaseFrames)'
                     aria-label="Nissan GT-R 360 Showcase Interaktif">
                    <img src="{{ $showcaseFrames[0] }}"
                         alt="Nissan GT-R 360 Showcase"
                         class="hero-showcase-frame"
                         draggable="false"
                         decoding="async">
                    <div class="hero-showcase-hint" aria-hidden="true">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Geser untuk putar 360°</span>
                    </div>
                    <div class="hero-showcase-fade" aria-hidden="true"></div>
                </div>
            @endif
        @endif
    </section>

    {{-- 1. Strip 4 Highlight Metrik di Bawah Hero --}}
    <section class="home-metrics-strip" aria-label="Keunggulan utama {{ $dealer['name'] }}">
        <div class="container">
            <div class="row g-0 home-metrics-grid">
                <div class="col-6 col-lg-3">
                    <div class="home-metric-item">
                        <span class="home-metric-icon" aria-hidden="true"><i class="bi bi-car-front"></i></span>
                        <div>
                            <span class="home-metric-value">{{ $activeCarCount }} Unit</span>
                            <span class="home-metric-label">Koleksi Mobil Pilihan</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="home-metric-item">
                        <span class="home-metric-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <span class="home-metric-value">100% Genuine</span>
                            <span class="home-metric-label">Suku Cadang Resmi &amp; Garansi</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="home-metric-item">
                        <span class="home-metric-icon" aria-hidden="true"><i class="bi bi-wrench-adjustable"></i></span>
                        <div>
                            <span class="home-metric-value">Same-Day</span>
                            <span class="home-metric-label">Servis &amp; SPK 80mm</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="home-metric-item">
                        <span class="home-metric-icon" aria-hidden="true"><i class="bi bi-calculator"></i></span>
                        <div>
                            <span class="home-metric-value">DP 20%-90%</span>
                            <span class="home-metric-label">Simulasi Kredit Transparan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Koleksi Mobil Bergaya "Choose Your Beast" --}}
    @if ($latestCars->isEmpty())
        <section class="container py-5" aria-label="Mobil">
            <x-empty-state icon="bi-car-front" title="Belum ada mobil" message="Mobil akan tampil di sini setelah ditambahkan oleh dealer." />
        </section>
    @else
        <section class="container home-section home-beast-section" aria-labelledby="latest-title">
            <div class="home-beast-header">
                <div class="home-beast-heading">
                    <p class="home-kicker mb-1">Koleksi Pilihan</p>
                    <h2 id="latest-title" class="home-section-display mb-0">Mobil Terbaru</h2>
                </div>
                <div class="home-beast-controls">
                    <a href="{{ route('cars.index') }}" class="home-section-link me-2">Lihat semua <i class="bi bi-arrow-right"></i></a>
                    <button type="button" class="home-circle-btn" data-beast-prev aria-label="Geser koleksi ke kiri">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="home-circle-btn" data-beast-next aria-label="Geser koleksi ke kanan">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            {{-- HP (<576px): satu baris yang bisa digeser; desktop: kartu motorsport 3 kolom dengan navigasi < >. --}}
            <div class="row g-4 car-scroller" data-beast-track tabindex="0" role="region" aria-label="Daftar mobil terbaru, geser untuk melihat lainnya">
                @foreach ($latestCars as $car)
                    @php($primaryColor = $car->primaryImage?->color_name)
                    @php($finalPrice = $car->finalPriceForColor($primaryColor))
                    @php($carTitle = "{$car->brand->name} {$car->name} {$car->year}")
                    <div class="col-12 col-sm-6 col-lg-4 home-beast-col">
                        <article class="home-beast-card h-100">
                            <div class="home-beast-card-top">
                                <span @class(['home-beast-badge', 'is-accent' => $car->hasPromoPrice()])>
                                    {{ $car->hasPromoPrice() ? 'Promo' : $car->condition_label }}
                                </span>
                                <h3 class="home-beast-title">
                                    <a href="{{ route('cars.show', $car) }}" class="stretched-link text-reset text-decoration-none">
                                        {{ $car->name }} {{ $car->year }}
                                    </a>
                                </h3>
                                <p class="home-beast-sub mb-0">{{ $car->brand->name }} · {{ $car->category->name }}</p>
                            </div>
                            <div class="home-beast-media">
                                @if ($car->primaryImage)
                                    <img src="{{ $car->primaryImage->thumb_url }}" alt="{{ $carTitle }}" class="home-beast-img" loading="lazy">
                                @else
                                    <div class="home-beast-img home-beast-img-empty" role="img" aria-label="Belum ada foto {{ $carTitle }}">
                                        <i class="bi bi-car-front"></i>
                                    </div>
                                @endif
                            </div>
                            <ul class="home-beast-specs list-unstyled mb-0">
                                <li><i class="bi bi-gear" aria-hidden="true"></i><span>{{ $car->transmission_label }}</span></li>
                                <li><i class="bi bi-fuel-pump" aria-hidden="true"></i><span>{{ $car->fuel_type_label }}</span></li>
                                @if (! $car->isNew())
                                    <li><i class="bi bi-speedometer2" aria-hidden="true"></i><span>{{ number_format($car->mileage, 0, ',', '.') }} km</span></li>
                                @else
                                    <li><i class="bi bi-calendar3" aria-hidden="true"></i><span>{{ $car->year }}</span></li>
                                @endif
                            </ul>
                            <div class="home-beast-footer">
                                <div class="home-beast-price">
                                    @if ($car->hasPromoPrice())
                                        <del class="price-old small d-block"><x-price :amount="$car->price" /></del>
                                    @endif
                                    <x-price :amount="$finalPrice" class="fw-bold" />
                                </div>
                                <span class="home-beast-link">Lihat Detail <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            @if ($latestCars->count() > 1)
                <p class="car-scroller-hint small text-muted mb-0 mt-2"><i class="bi bi-arrow-left-right me-1"></i>Geser untuk melihat mobil lainnya</p>
            @endif
        </section>
    @endif

    {{-- Mobil unggulan saat hero memakai video/showcase (tanpa video/showcase, mobil unggulan sudah tampil di hero). --}}
    @if ($featuredCars->isNotEmpty() && ($heroVideos->isNotEmpty() || $hasShowcase))
        @php($showcaseCars = $featuredCars->take(3))
        @php($isSlider = $showcaseCars->count() > 1)
        <section class="home-section scroll-showcase" aria-labelledby="showcase-title">
            <div class="scroll-showcase-bg" aria-hidden="true"></div>
            <div class="container position-relative">
                <div class="scroll-showcase-head text-center mx-auto mb-4">
                    <p class="home-kicker scroll-showcase-kicker justify-content-center mb-1">
                        <span class="scroll-showcase-kicker-line" aria-hidden="true"></span>
                        <span>Sorotan Utama</span>
                        <span class="scroll-showcase-kicker-line" aria-hidden="true"></span>
                    </p>
                    <h2 id="showcase-title" class="home-section-display mb-1">Mobil Unggulan</h2>
                    <p class="text-muted mb-0">
                        @if ($isSlider)
                            {{ $showcaseCars->count() }} mobil pilihan {{ $dealer['name'] }}.
                        @else
                            {{ $featuredCar->brand->name }} {{ $featuredCar->name }} {{ $featuredCar->year }}, {{ strtolower($featuredCar->condition_label) }}.
                        @endif
                    </p>
                </div>

                <div class="scroll-showcase-stage" data-showcase-stage>
                    <div @class(['scroll-showcase-track', 'is-pair' => $showcaseCars->count() === 2, 'is-single' => $showcaseCars->count() === 1]) data-showcase-coverflow>
                        @foreach ($showcaseCars as $car)
                            @php($showcaseTitle = "{$car->brand->name} {$car->name} {$car->year}")
                            @php($itemClass = $loop->first ? 'is-active' : ($isSlider && $loop->index === 1 ? 'is-next' : ($isSlider && $loop->last && $showcaseCars->count() > 2 ? 'is-prev' : 'is-hidden')))
                            <div @class(['scroll-showcase-item', $itemClass])
                                 @if ($isSlider) aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $loop->count }}" @endif
                                 data-showcase-item="{{ $loop->index }}">
                                <article class="scroll-showcase-card">
                                    {{-- Bagian Atas: Foto dominan full-bleed + badge kategori + gradasi bawah --}}
                                    <div class="scroll-showcase-media">
                                        <span class="scroll-showcase-pill-badge">
                                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                                            <span>{{ $car->category->name ?: 'Pilihan JAF' }}</span>
                                        </span>
                                        @unless ($car->inStock())
                                            <span class="badge rounded-pill badge-status-red text-uppercase scroll-showcase-sold-badge">TERJUAL</span>
                                        @endunless
                                        <img src="{{ $car->primaryImage->url }}" alt="{{ $showcaseTitle }}"
                                             width="1600" height="900" loading="eager" class="scroll-showcase-img">
                                    </div>

                                    {{-- Bagian Bawah: Info ringkas & padat --}}
                                    <div class="scroll-showcase-body">
                                        <h3 class="scroll-showcase-title mb-2">{{ $showcaseTitle }}</h3>

                                        <ul class="scroll-showcase-specs list-unstyled mb-0">
                                            <li>
                                                <i class="bi bi-people" aria-hidden="true"></i>
                                                <span>{{ $car->seats ? $car->seats.' Kursi' : $car->year }}</span>
                                            </li>
                                            <li>
                                                <i class="bi bi-gear" aria-hidden="true"></i>
                                                <span>{{ $car->transmission_label }}</span>
                                            </li>
                                            <li>
                                                <i class="bi bi-fuel-pump" aria-hidden="true"></i>
                                                <span>{{ $car->fuel_type_label }}</span>
                                            </li>
                                        </ul>

                                        <div class="scroll-showcase-meta">
                                            <span class="scroll-showcase-price"><x-price :amount="$car->finalPrice()" /></span>
                                            <span class="scroll-showcase-sep" aria-hidden="true">|</span>
                                            <span class="scroll-showcase-mileage">
                                                @if (! $car->isNew())
                                                    {{ number_format($car->mileage, 0, ',', '.') }} km
                                                @else
                                                    {{ $car->condition_label }}
                                                @endif
                                            </span>
                                        </div>

                                        <div class="scroll-showcase-actions">
                                            @if ($car->inStock())
                                                <a href="{{ Route::has('test-drives.create') ? route('test-drives.create', ['mobil' => $car->slug]) : route('cars.show', $car) }}"
                                                   class="btn btn-accent btn-sm rounded-pill px-3 scroll-showcase-btn-testdrive">
                                                    <i class="bi bi-car-front-fill me-1" aria-hidden="true"></i>Jadwalkan Test Drive
                                                </a>
                                            @else
                                                <button type="button"
                                                        class="btn btn-accent btn-sm rounded-pill px-3 scroll-showcase-btn-testdrive"
                                                        disabled
                                                        aria-disabled="true">
                                                    <i class="bi bi-car-front-fill me-1" aria-hidden="true"></i>Jadwalkan Test Drive
                                                </button>
                                            @endif
                                            <a href="{{ route('cars.show', $car) }}"
                                               class="btn scroll-showcase-btn-outline btn-sm rounded-pill px-3"
                                               aria-label="Lihat detail {{ $showcaseTitle }}">
                                                Lihat Detail <i class="bi bi-arrow-right ms-1 me-0" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($promos->isNotEmpty())
        <section class="bg-section home-section" aria-labelledby="promo-title">
            <div class="container">
                <div class="home-section-head">
                    <div>
                        <p class="home-kicker mb-1">Penawaran Terbatas</p>
                        <h2 id="promo-title" class="home-section-display mb-0">Promo Berjalan</h2>
                    </div>
                    @if (Route::has('promos.index'))
                        <a href="{{ route('promos.index') }}" class="home-section-link">Semua promo <i class="bi bi-arrow-right"></i></a>
                    @endif
                </div>
                <div class="row g-4">
                    @foreach ($promos as $promo)
                        <div class="col-12 col-md-4">
                            <x-promo-card :promo="$promo" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Kartu merek hanya bila ada lebih dari satu merek (dealer satu merek cukup kategori). --}}
    @php($showBrands = $brands->count() > 1)
    @if ($showBrands || $categories->isNotEmpty())
        <section class="container home-section" aria-labelledby="shortcut-title">
            <div class="home-section-head">
                <div>
                    <p class="home-kicker mb-1">Kategori &amp; Merek</p>
                    <h2 id="shortcut-title" class="home-section-display mb-0">Jelajahi Mobil</h2>
                </div>
            </div>
            <div class="row g-4">
                @if ($showBrands)
                    <div class="col-lg-6">
                        <div class="card h-100 shortcut-card">
                            <div class="card-body p-3 p-lg-4">
                        <h3 class="shortcut-card-title">Berdasarkan merek</h3>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($brands as $brand)
                                <a href="{{ route('cars.index', ['merek' => $brand->slug]) }}" class="shortcut-chip">
                                    {{ $brand->name }} <span class="shortcut-chip-count">{{ $brand->cars_count }}</span>
                                </a>
                            @endforeach
                        </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($categories->isNotEmpty())
                    <div @class(['col-lg-6' => $showBrands, 'col-12' => ! $showBrands])>
                        <div class="card h-100 shortcut-card">
                            <div class="card-body p-3 p-lg-4">
                        <h3 class="shortcut-card-title">Berdasarkan kategori</h3>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($categories as $category)
                                <a href="{{ route('cars.index', ['kategori' => $category->slug]) }}" class="shortcut-chip">
                                    {{ $category->name }} <span class="shortcut-chip-count">{{ $category->cars_count }}</span>
                                </a>
                            @endforeach
                        </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 3. Seksi Split "Keunggulan & Layanan JAF Service" (gaya Performance That Thrills) --}}
    <section class="bg-section home-section home-split-service" aria-labelledby="home-service-title">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-4">
                    <p class="home-kicker mb-2">JAF Service &amp; Bengkel Resmi</p>
                    <h2 id="home-service-title" class="home-section-display mb-3">Layanan Bengkel Resmi (JAF Service)</h2>
                    <p class="text-muted mb-4">Perawatan berkala, inspeksi menyeluruh, dan suku cadang resmi oleh mekanik bersertifikat untuk menjaga performa kendaraan Anda.</p>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <a href="{{ route('service-bookings.create') }}" class="btn btn-accent">
                            <i class="bi bi-wrench-adjustable me-1" aria-hidden="true"></i>Booking Servis
                        </a>
                        <a href="{{ route('spare-parts.index') }}" class="home-section-link">
                            Lihat Spare Part <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-8">
                    @php($serviceIcons = ['bi-wrench-adjustable', 'bi-speedometer2', 'bi-shield-check', 'bi-tools'])
                    @if ($services->isNotEmpty())
                        <div class="row g-4">
                            @foreach ($services as $service)
                                <div class="col-6 col-md-3">
                                    <div class="home-pillar-item h-100">
                                        <span class="home-pillar-icon" aria-hidden="true">
                                            <i class="bi {{ $serviceIcons[$loop->index % count($serviceIcons)] }}"></i>
                                        </span>
                                        <h3 class="home-pillar-title">{{ $service->name }}</h3>
                                        @if ($service->description)
                                            <p class="home-pillar-desc">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($service->description, "\n"), 75) }}</p>
                                        @endif
                                        <div class="home-pillar-meta mt-auto">
                                            @if ($service->price_from !== null)
                                                <x-price :amount="$service->price_from" class="fw-semibold text-accent d-block" />
                                            @endif
                                            @if ($service->duration_minutes)
                                                <span class="small text-muted">&plusmn;{{ $service->duration_minutes }} mnt</span>
                                            @endif
                                        </div>
                                        <a href="{{ route('service-bookings.create', ['layanan' => $service->slug]) }}" class="home-pillar-link">
                                            Booking <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="row g-4">
                            <div class="col-6 col-md-3">
                                <div class="home-pillar-item h-100">
                                    <span class="home-pillar-icon" aria-hidden="true"><i class="bi bi-palette"></i></span>
                                    <h3 class="home-pillar-title">Katalog &amp; Warna</h3>
                                    <p class="home-pillar-desc mb-0">Pilihan unit terkurasi dengan stok warna dan harga real-time.</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="home-pillar-item h-100">
                                    <span class="home-pillar-icon" aria-hidden="true"><i class="bi bi-calculator"></i></span>
                                    <h3 class="home-pillar-title">Kredit Transparan</h3>
                                    <p class="home-pillar-desc mb-0">Simulasi DP 20%-90% dan tenor fleksibel tanpa biaya tersembunyi.</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="home-pillar-item h-100">
                                    <span class="home-pillar-icon" aria-hidden="true"><i class="bi bi-calendar-check"></i></span>
                                    <h3 class="home-pillar-title">Bengkel Anti-Bentrok</h3>
                                    <p class="home-pillar-desc mb-0">Jadwal servis terstruktur dengan mekanik pilihan Anda.</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="home-pillar-item h-100">
                                    <span class="home-pillar-icon" aria-hidden="true"><i class="bi bi-tools"></i></span>
                                    <h3 class="home-pillar-title">Suku Cadang Asli</h3>
                                    <p class="home-pillar-desc mb-0">Ketersediaan spare part resmi untuk performa dan keamanan optimal.</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Cara Beli & Rawat di JAF Dealer (4 Langkah Ringkas) --}}
    <section class="container home-section" aria-labelledby="home-steps-title">
        <div class="home-section-head">
            <div>
                <p class="home-kicker mb-1">Proses Mudah</p>
                <h2 id="home-steps-title" class="home-section-display mb-1">Cara Beli &amp; Rawat di {{ $dealer['name'] }}</h2>
                <p class="text-muted small mb-0">Alur praktis dari memilih unit hingga perawatan berkala di bengkel resmi.</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 home-step-card">
                    <div class="card-body p-3 p-lg-4">
                        <span class="home-step-num">01</span>
                        <h3 class="h6 fw-semibold mt-2 mb-1">Pilih Unit &amp; Warna</h3>
                        <p class="small text-muted mb-0">Jelajahi katalog Nissan, cek stok varian warna, dan bandingkan hingga 3 mobil.</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 home-step-card">
                    <div class="card-body p-3 p-lg-4">
                        <span class="home-step-num">02</span>
                        <h3 class="h6 fw-semibold mt-2 mb-1">Hitung Simulasi Kredit</h3>
                        <p class="small text-muted mb-0">Atur DP 20%-90% dan tenor 12-60 bulan dengan estimasi cicilan transparan.</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 home-step-card">
                    <div class="card-body p-3 p-lg-4">
                        <span class="home-step-num">03</span>
                        <h3 class="h6 fw-semibold mt-2 mb-1">Test Drive / Ajukan Beli</h3>
                        <p class="small text-muted mb-0">Jadwalkan uji kendara atau ajukan pembelian Cash/Kredit langsung secara online.</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 home-step-card">
                    <div class="card-body p-3 p-lg-4">
                        <span class="home-step-num">04</span>
                        <h3 class="h6 fw-semibold mt-2 mb-1">Servis di JAF Service</h3>
                        <p class="small text-muted mb-0">Booking servis rutin, pilih mekanik resmi, dan pantau progres kendaraan Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        {{-- Ringkasan rating di kiri, ulasan berupa daftar bergaris tipis di kanan (tanpa kartu & ikon kutip). --}}
        <section class="bg-section home-section" aria-labelledby="testimonial-title">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <p class="home-kicker mb-1">Ulasan Terverifikasi</p>
                        <h2 id="testimonial-title" class="home-section-display mb-3">Kata Pelanggan</h2>
                        <p class="testimonial-score mb-1">
                            {{ number_format((float) $ratingSummary->average, 1, ',', '.') }}<span class="testimonial-score-max">/5</span>
                        </p>
                        <x-rating-stars :rating="round((float) $ratingSummary->average)" class="mb-2" />
                        <p class="text-muted small mb-0">Dari {{ $ratingSummary->total }} ulasan pembeli yang sudah menerima mobilnya.</p>
                    </div>
                    <div class="col-lg-8">
                        <ul class="testimonial-list list-unstyled mb-0">
                            @foreach ($testimonials as $testimonial)
                                @php($car = $testimonial->purchaseRequest->car)
                                <li class="testimonial-item">
                                    <figure class="mb-0">
                                        <blockquote class="mb-2">
                                            <p class="testimonial-quote mb-0 text-break">{{ \Illuminate\Support\Str::limit($testimonial->comment, 220) }}</p>
                                        </blockquote>
                                        <figcaption class="small d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-semibold">{{ \App\Models\Testimonial::publicName($testimonial->user->name) }}</span>
                                            <span class="text-muted">membeli {{ $car->brand->name }} {{ $car->name }} {{ $car->year }}</span>
                                            <x-rating-stars :rating="$testimonial->rating" class="testimonial-stars" />
                                        </figcaption>
                                    </figure>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ (Pertanyaan Umum) --}}
    @php($faqItems = [
        [
            'question' => 'Bagaimana cara menjadwalkan test drive di JAF Dealer?',
            'answer' => 'Pilih unit yang Anda minati di katalog Mobil atau klik menu Test Drive, lalu tentukan tanggal dan jam kunjungan. Tim sales kami akan mengonfirmasi jadwal dan menyiapkan unit sebelum Anda tiba di showroom.',
        ],
        [
            'question' => 'Apakah saya bisa menghitung cicilan dan mengajukan pembelian kredit langsung dari website?',
            'answer' => 'Bisa. Anda dapat menggunakan menu Simulasi Kredit untuk mengatur DP 20%-90% dan tenor 12-60 bulan secara transparan, lalu langsung mengajukan pembelian Cash atau Kredit dari halaman detail mobil.',
        ],
        [
            'question' => 'Apakah unit mobil bekas Nissan sudah melalui inspeksi dan bergaransi?',
            'answer' => 'Setiap unit bekas pilihan di JAF Dealer telah melewati inspeksi menyeluruh meliputi mesin, transmisi, kaki-kaki, kelistrikan, dan keabsahan dokumen agar siap pakai tanpa rasa khawatir.',
        ],
        [
            'question' => 'Bagaimana cara booking servis bengkel JAF Service dan mengecek ketersediaan spare part?',
            'answer' => 'Buka halaman Servis untuk memilih jenis layanan, tanggal, jam, serta mekanik resmi tanpa bentrok jadwal. Untuk mengecek stok dan harga suku cadang asli, Anda dapat membuka menu Spare Part.',
        ],
        [
            'question' => 'Apakah harga yang tampil di katalog sudah termasuk pilihan warna dan promo aktif?',
            'answer' => 'Di halaman detail mobil, harga otomatis menyesuaikan pilihan warna yang Anda klik beserta potongan promo aktif apabila unit tersebut sedang mengikuti program promo.',
        ],
    ])
    <section class="container home-section" aria-labelledby="home-faq-title">
        <div class="home-faq-wrap">
            <div class="home-section-head justify-content-center text-center">
                <div>
                    <p class="home-kicker mb-1">Pertanyaan Umum</p>
                    <h2 id="home-faq-title" class="home-section-display mb-0">Sering Ditanyakan</h2>
                </div>
            </div>
            <div class="accordion home-faq-accordion" id="homeFaqAccordion">
            @foreach ($faqItems as $item)
                @php($headingId = 'homeFaqHeading'.$loop->iteration)
                @php($collapseId = 'homeFaqCollapse'.$loop->iteration)
                <div class="accordion-item home-faq-item">
                    <h3 class="accordion-header" id="{{ $headingId }}">
                        <button class="accordion-button home-faq-btn collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="false"
                                aria-controls="{{ $collapseId }}">
                            {{ $item['question'] }}
                        </button>
                    </h3>
                    <div id="{{ $collapseId }}"
                         class="accordion-collapse collapse"
                         aria-labelledby="{{ $headingId }}"
                         data-bs-parent="#homeFaqAccordion">
                        <div class="accordion-body home-faq-body">
                            {{ $item['answer'] }}
                        </div>
                    </div>
                </div>
            @endforeach
            </div>
        </div>
    </section>

    @include('partials.help-band')
@endsection
