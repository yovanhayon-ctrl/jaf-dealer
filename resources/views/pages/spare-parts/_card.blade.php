@props(['part'])

@php
    $detailUrl = route('spare-parts.show', $part);
@endphp

<article class="card car-card spare-part-card card-hover h-100">
    <div @class(['spare-part-card-media', 'has-image' => (bool) $part->image])>
        <a href="{{ $detailUrl }}" class="spare-part-card-link" tabindex="-1" aria-hidden="true">
            @if ($part->image)
                <img src="{{ $part->imageUrl() }}" alt="{{ $part->name }}" class="spare-part-card-img" loading="lazy" referrerpolicy="no-referrer">
            @else
                <div class="spare-part-card-img-empty" role="img" aria-label="Belum ada foto {{ $part->name }}">
                    <i class="bi bi-box-seam"></i>
                </div>
            @endif
        </a>

        @if ($part->isOutOfStock())
            <div class="car-card-badges">
                <span class="badge rounded-pill badge-status-red">Stok Habis</span>
            </div>
        @endif
    </div>

    <div class="card-body d-flex flex-column p-3">
        <p class="small text-muted mb-1 text-truncate">
            <span class="font-monospace">{{ $part->part_number }}</span> &middot; {{ $part->categoryLabel() }}
        </p>
        <h3 class="h6 mb-2 car-card-title">
            <a href="{{ $detailUrl }}" class="stretched-link text-reset text-decoration-none">{{ $part->name }}</a>
        </h3>

        @if ($part->compatibility)
            <p class="small text-muted mb-3 text-truncate" title="{{ $part->compatibility }}">
                <i class="bi bi-car-front"></i> {{ $part->compatibility }}
            </p>
        @else
            <p class="small text-muted mb-3 text-truncate">
                <i class="bi bi-shield-check"></i> 100% Genuine Part
            </p>
        @endif

        <div class="mt-auto">
            <div class="d-flex align-items-baseline justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-baseline gap-1 text-truncate">
                    <span class="price-final">{{ $part->formattedPrice() }}</span>
                    <span class="small text-muted">/ {{ $part->unit }}</span>
                </div>
                <span @class(['small text-nowrap', 'text-danger fw-semibold' => $part->isOutOfStock(), 'text-muted' => ! $part->isOutOfStock()])>
                    @if ($part->isOutOfStock())
                        Stok habis
                    @else
                        Stok <span class="fw-semibold text-body">{{ $part->stock }}</span>
                    @endif
                </span>
            </div>

            <a href="{{ $detailUrl }}" class="btn btn-accent btn-sm w-100">Detail</a>
        </div>
    </div>
</article>
