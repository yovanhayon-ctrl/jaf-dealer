{{--
    Kartu promo publik: <x-promo-card :promo="$promo" />
    Promo khusus mobil memerlukan eager load `car.brand`.
    :show-remaining="true" menampilkan sisa waktu promo (mis. "Berakhir dalam 3 hari").
--}}
@props(['promo', 'showRemaining' => false])

@php
    $detailUrl = Route::has('promos.show') ? route('promos.show', $promo) : null;
    // Nominal ringkas untuk blok pengganti banner: Rp 15 jt, Rp 1,2 M.
    $discount = (int) $promo->discount_amount;
    $shortDiscount = match (true) {
        $discount >= 1_000_000_000 => 'Rp '.str_replace('.', ',', rtrim(rtrim(number_format($discount / 1_000_000_000, 1, '.', ''), '0'), '.')).' M',
        $discount >= 1_000_000 => 'Rp '.str_replace('.', ',', rtrim(rtrim(number_format($discount / 1_000_000, 1, '.', ''), '0'), '.')).' jt',
        $discount > 0 => 'Rp '.number_format($discount, 0, ',', '.'),
        default => null,
    };
@endphp

<article {{ $attributes->class(['card promo-card card-hover h-100 overflow-hidden']) }}>
    <div class="promo-card-media">
        @if ($promo->image_url)
            <img src="{{ $promo->image_url }}" alt="{{ $promo->title }}" class="promo-card-img" loading="lazy">
        @else
            {{-- Tanpa banner: blok bergaya JAF berisi nilai hemat (bukan kotak abu kosong). --}}
            <div class="promo-card-img promo-card-placeholder" role="img" aria-label="Banner {{ $promo->title }}">
                <span class="promo-card-placeholder-label"><i class="bi bi-percent"></i>{{ $shortDiscount ? 'Hemat' : 'Promo' }}</span>
                <span class="promo-card-placeholder-value">{{ $shortDiscount ?? \Illuminate\Support\Str::limit($promo->title, 28) }}</span>
            </div>
        @endif
    </div>

    <div class="card-body d-flex flex-column p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            @if ($promo->isGeneral())
                <span class="badge rounded-pill badge-status-muted">Promo umum</span>
            @else
                <span class="badge rounded-pill badge-status-red"><i class="bi bi-percent"></i> Khusus mobil</span>
            @endif
            @if ($showRemaining && ($remaining = $promo->remainingLabel()))
                <span class="small fw-semibold text-accent"><i class="bi bi-hourglass-split me-1"></i>{{ $remaining }}</span>
            @endif
        </div>

        <h3 class="h6 mb-2 promo-card-title">
            @if ($detailUrl)
                <a href="{{ $detailUrl }}" class="stretched-link text-reset text-decoration-none">{{ $promo->title }}</a>
            @else
                {{ $promo->title }}
            @endif
        </h3>
        <p class="small text-muted mb-3">
            <i class="bi bi-calendar-event me-1"></i>{{ $promo->start_date->translatedFormat('d M Y') }} - {{ $promo->end_date->translatedFormat('d M Y') }}
        </p>

        <div class="mt-auto promo-card-footer d-flex align-items-end justify-content-between gap-2">
            @if ($promo->isGeneral())
                <span class="small text-muted">Penawaran umum dealer</span>
            @else
                <p class="small mb-0 min-w-0">
                    <span class="d-block text-muted text-truncate">{{ $promo->car->brand->name }} {{ $promo->car->name }} {{ $promo->car->year }}:</span>
                    <span class="fw-semibold text-accent">hemat <x-price :amount="$promo->discount_amount" /></span>
                </p>
            @endif
            @if ($detailUrl)
                <span class="promo-card-more text-nowrap flex-shrink-0" aria-hidden="true">Detail <i class="bi bi-arrow-right ms-1"></i></span>
            @endif
        </div>
    </div>
</article>
