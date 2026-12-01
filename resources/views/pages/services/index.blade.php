@extends('layouts.app')

@section('title', 'Servis & Perawatan')
@section('meta_description', 'Layanan servis '.config('dealer.name').': servis berkala, inspeksi, perawatan ringan, ban & aki, detailing, dan suku cadang. Booking jadwal servis secara online.')

@php
    $whatsapp = config('dealer.whatsapp');
    $slots = \App\Models\ServiceBooking::TIME_SLOTS;
@endphp

@section('content')
    <section class="home-hero py-5" aria-labelledby="service-title">
        <div class="container py-lg-3">
            <div class="row">
                <div class="col-lg-8">
                    <p class="hero-kicker">JAF Service</p>
                    <h1 id="service-title" class="display-6 fw-bold text-white mb-3">Servis & Perawatan Kendaraan</h1>
                    <p class="lead mb-4">
                        Layanan yang menemani Anda setelah pembelian: jaga kendaraan tetap prima dengan servis berkala,
                        inspeksi, dan perawatan oleh tim bengkel kami.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('service-bookings.create') }}" class="btn btn-accent btn-lg">
                            <i class="bi bi-calendar-plus"></i>Booking Servis
                        </a>
                        @if ($whatsapp)
                            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Halo, saya ingin konsultasi servis kendaraan.') }}"
                               target="_blank" rel="noopener" class="btn btn-outline-light btn-lg">
                                <i class="bi bi-whatsapp"></i>Konsultasi Servis
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-5">
        @include('partials.public-breadcrumb', ['items' => [['label' => 'Servis']]])

        <p class="home-kicker mb-1">Bengkel Resmi</p>
        <h2 class="home-section-display mb-1">Layanan Kami</h2>
        <p class="text-muted mb-4">Harga adalah estimasi awal; biaya akhir mengikuti pemeriksaan dan komponen yang dibutuhkan.</p>

        @if ($services->isEmpty())
            <div class="card">
                <x-empty-state icon="bi-tools" title="Layanan belum tersedia"
                               message="Silakan hubungi dealer untuk informasi servis." />
            </div>
        @else
            <div class="row g-4">
                @php
                    $serviceIconMap = [
                        'servis-berkala' => 'bi-wrench',
                        'inspeksi-kendaraan' => 'bi-shield-check',
                        'perawatan-ringan' => 'bi-tools',
                        'ban-aki' => 'bi-battery-charging',
                        'detailing' => 'bi-stars',
                        'suku-cadang' => 'bi-box-seam',
                    ];
                @endphp
                @foreach ($services as $service)
                    @php
                        $iconClass = $serviceIconMap[$service->slug] ?? 'bi-wrench-adjustable';
                        $rawDescription = trim((string) $service->description);
                        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $rawDescription) ?: [])));
                        if (count($lines) <= 1 && $rawDescription !== '') {
                            $lines = collect(preg_split('/(?<=[.!?])\s+/', $rawDescription) ?: [])
                                ->flatMap(function (string $sentence) {
                                    $parts = preg_split('/,\s*(?:serta|dan)\s+|,\s*/i', rtrim(trim($sentence), '.')) ?: [];
                                    $parts = array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));
                                    if (count($parts) > 1 && collect($parts)->every(fn ($p) => str_word_count($p) >= 2)) {
                                        return $parts;
                                    }

                                    return [rtrim(trim($sentence), '.')];
                                })
                                ->filter()
                                ->map(fn (string $item) => \Illuminate\Support\Str::ucfirst($item))
                                ->values()
                                ->all();
                        }
                    @endphp
                    <div class="col-12 col-md-6 col-lg-4">
                        <article class="card h-100 service-card">
                            <div class="card-body d-flex flex-column p-4 position-relative">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                    <span class="service-card-badge-icon" aria-hidden="true">
                                        <i class="bi {{ $iconClass }}"></i>
                                    </span>
                                    @if ($service->duration_minutes)
                                        <span class="service-duration-pill">
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>±{{ $service->duration_minutes }} menit
                                        </span>
                                    @endif
                                </div>

                                <h3 class="h5 fw-bold mb-3">{{ $service->name }}</h3>

                                @if (! empty($lines))
                                    <ul class="service-card-checklist list-unstyled mb-3">
                                        @foreach ($lines as $line)
                                            <li>
                                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                                <span>{{ $line }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <div class="mt-auto service-card-footer-block">
                                    @if ($service->price_from)
                                        <span class="service-card-price-label d-block">Estimasi Mulai</span>
                                        <span class="fs-5 fw-bold d-block mb-3">Rp {{ number_format($service->price_from, 0, ',', '.') }}</span>
                                    @else
                                        <p class="small text-muted mb-3">Harga sesuai kebutuhan, hubungi dealer</p>
                                    @endif
                                    <a href="{{ route('service-bookings.create', ['layanan' => $service->slug]) }}"
                                       class="btn btn-accent btn-sm w-100 service-book-btn d-inline-flex align-items-center justify-content-center gap-2">
                                        <span><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Booking Layanan Ini</span>
                                        <i class="bi bi-arrow-right me-0" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Dua kolom teks (tanpa kartu). --}}
        <div class="row g-4 g-lg-5 mt-4">
            <div class="col-lg-6">
                <h2 class="h5 mb-3">Cara Booking Servis</h2>
                <ol class="mb-0 ps-3">
                    <li class="mb-1">Masuk atau daftar akun customer.</li>
                    <li class="mb-1">Pilih layanan, isi data kendaraan, lalu pilih tanggal dan jam.</li>
                    <li class="mb-1">Tim kami mengonfirmasi jadwal lewat WhatsApp.</li>
                    <li>Pantau status servis di menu <strong>Servis Saya</strong>.</li>
                </ol>
            </div>
            <div class="col-lg-6">
                <h2 class="h5 mb-3">Layanan Pendukung</h2>
                <ul class="mb-0 ps-3">
                    <li class="mb-1">Konsultasi kebutuhan servis sesuai kondisi dan pemakaian kendaraan.</li>
                    <li class="mb-1">Informasi estimasi pekerjaan dan komponen yang perlu diperiksa.</li>
                    <li class="mb-1">Riwayat servis tersimpan di akun Anda.</li>
                    <li>Jadwal bengkel: hari ini (jeda min. 1 jam) s/d 30 hari ke depan (Senin-Sabtu), pukul {{ reset($slots) }}-{{ end($slots) }} WIB.</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
