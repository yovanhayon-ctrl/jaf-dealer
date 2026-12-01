@extends('layouts.admin')

@section('title', 'Detail Booking Servis')

@php
    $service = $booking->service;
@endphp

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Booking Servis', 'url' => route('admin.service-bookings.index')],
        ['label' => $booking->user->name.' · '.$booking->preferred_date->translatedFormat('d M Y')],
    ]])
@endsection

@section('content')
    <x-admin.detail-header :title="'Booking Servis #'.$booking->id" :subtitle="'Masuk '.$booking->created_at->translatedFormat('d F Y H:i').' WIB'"
                           :back-url="route('admin.service-bookings.index')" back-label="Booking Servis">
        <x-status-badge :status="$booking->status" />
        @if ($booking->isOverdue())
            <x-status-badge status="rejected" label="Lewat jadwal" />
        @endif
        <a href="{{ route('admin.service-bookings.print-work-order', $booking) }}" target="_blank"
           class="btn btn-sm btn-outline-dark ms-2" title="Cetak Nota Checklist & SPK Servis">
            <i class="bi bi-printer me-1"></i>Cetak Nota Checklist
        </a>
    </x-admin.detail-header>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <dl class="admin-detail-list">
                        <dt>Jadwal</dt>
                        <dd>
                            {{ $booking->preferred_date->translatedFormat('l, d F Y') }} · {{ $booking->timeLabel() }} WIB
                            @if ($booking->reminded_at)
                                <div class="small text-muted">Pengingat H-1 terkirim {{ $booking->reminded_at->translatedFormat('d M Y H:i') }}</div>
                            @endif
                            @if (in_array($booking->status, $booking::openScheduleStatuses(), true) && ! $booking->preferred_date->isPast() && ($waUrl = $booking->whatsappReminderUrl()))
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 mt-1">
                                    <i class="bi bi-whatsapp"></i>Ingatkan via WhatsApp
                                </a>
                            @endif
                        </dd>

                        <dt>Layanan</dt>
                        <dd>
                            {{ $service->name }}
                            @if ($service->price_from)
                                <span class="text-muted">· mulai Rp {{ number_format($service->price_from, 0, ',', '.') }}</span>
                            @endif
                            @if ($service->duration_minutes)
                                <span class="text-muted">· ±{{ $service->duration_minutes }} menit</span>
                            @endif
                            @unless ($service->is_active)
                                <x-status-badge status="inactive" class="ms-1" />
                            @endunless
                        </dd>

                        <dt>Kendaraan</dt>
                        <dd>
                            {{ $booking->vehicle_model }}@if ($booking->vehicle_year) ({{ $booking->vehicle_year }})@endif
                        </dd>

                        <dt>Plat nomor</dt>
                        <dd>{{ $booking->plate_number }}</dd>

                        <dt>Kilometer</dt>
                        <dd>{{ $booking->mileage !== null ? number_format($booking->mileage, 0, ',', '.').' km' : '—' }}</dd>

                        <dt>Customer</dt>
                        <dd>
                            <a href="{{ route('admin.users.show', $booking->user) }}">{{ $booking->user->name }}</a>
                            <span class="text-muted">· <a href="mailto:{{ $booking->user->email }}" class="text-muted">{{ $booking->user->email }}</a></span>
                        </dd>

                        <dt>Nomor HP</dt>
                        <dd>
                            <a href="tel:{{ $booking->phone }}">{{ $booking->phone }}</a>
                            @if ($waUrl = $booking->whatsappContactUrl(auth()->user()))
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-success py-0 ms-2"><i class="bi bi-whatsapp"></i>WhatsApp</a>
                            @endif
                        </dd>

                        <dt>Keluhan</dt>
                        <dd>{{ $booking->complaint ?: '—' }}</dd>
                    </dl>
                </div>
            </div>

            @include('admin.service-bookings._work')

            @include('admin.service-bookings._spare_parts')

            @if ($booking->status === \App\Models\ServiceBooking::STATUS_CONFIRMED && $booking->preferred_date->isAfter(today()))
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i>Status <strong>Dikerjakan</strong> baru bisa dipilih pada tanggal jadwal servis (mulai 1 jam sebelum jadwal {{ $booking->timeLabel() }} WIB).
                </div>
            @elseif ($booking->status === \App\Models\ServiceBooking::STATUS_CONFIRMED && ! $booking->canBeStarted() && ($earliest = $booking->earliestStartAt()))
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i>Status <strong>Dikerjakan</strong> baru bisa dipilih mulai pukul <strong>{{ $earliest->format('H:i') }} WIB</strong> (1 jam sebelum jadwal {{ $booking->timeLabel() }} WIB).
                </div>
            @endif
        </div>

        <div class="col-xl-5">
            <div class="admin-sticky-panel d-flex flex-column gap-4">
                <div class="card">
                    <div class="card-body p-4">
                        <h3 class="admin-card-title">Status & Catatan Admin</h3>
                        @include('admin.partials.status-form', [
                            'action' => route('admin.service-bookings.update-status', $booking),
                            'currentLabel' => $booking->statusLabel(),
                            'allowed' => collect($booking->allowedTransitions())
                                ->mapWithKeys(fn ($status) => [$status => \App\Models\ServiceBooking::STATUS_LABELS[$status]])
                                ->all(),
                            'adminNote' => $booking->admin_note,
                            'noteTemplates' => $booking->noteTemplates(),
                            'noteHelp' => 'Wajib diisi saat membatalkan (alasan untuk customer). Catatan terisi otomatis saat status dipilih dan bisa diubah. Maksimal 1000 karakter.',
                        ])
                    </div>
                </div>
                @if ($booking->canBeRescheduled())
                    @php($rescheduleErrors = $errors->getBag('reschedule'))
                    <div class="card" id="jadwal-ulang">
                        <div class="card-body p-4">
                            <h3 class="admin-card-title">Jadwalkan Ulang</h3>
                            <p class="small text-muted">Untuk jadwal yang disepakati ulang dengan customer. Status menjadi <span class="fw-semibold">Dikonfirmasi</span> dan customer diberi tahu.</p>
                            <form method="POST" action="{{ route('admin.service-bookings.reschedule', $booking) }}" novalidate data-disable-on-submit>
                                @csrf
                                @method('PATCH')
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <label for="rs-date" class="form-label small">Tanggal baru</label>
                                        <input type="date" id="rs-date" name="preferred_date" required min="{{ \App\Http\Requests\ServiceBookingRequest::firstDate() }}" max="{{ \App\Http\Requests\ServiceBookingRequest::lastDate() }}"
                                               value="{{ $rescheduleErrors->any() ? old('preferred_date') : '' }}"
                                               @class(['form-control form-control-sm', 'is-invalid' => $rescheduleErrors->has('preferred_date')])>
                                        @if ($rescheduleErrors->has('preferred_date'))<div class="invalid-feedback">{{ $rescheduleErrors->first('preferred_date') }}</div>@endif
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="rs-time" class="form-label small">Jam baru (WIB)</label>
                                        <select id="rs-time" name="preferred_time" required @class(['form-select form-select-sm', 'is-invalid' => $rescheduleErrors->has('preferred_time')])>
                                            @foreach (\App\Models\ServiceBooking::TIME_SLOTS as $slot)
                                                <option value="{{ $slot }}" @selected(old('preferred_time', $booking->timeLabel()) === $slot)>{{ $slot }}</option>
                                            @endforeach
                                        </select>
                                        @if ($rescheduleErrors->has('preferred_time'))<div class="invalid-feedback">{{ $rescheduleErrors->first('preferred_time') }}</div>@endif
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline-primary btn-sm mt-3"><i class="bi bi-calendar2-week"></i>Simpan Jadwal Baru</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
