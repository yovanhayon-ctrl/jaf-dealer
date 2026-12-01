@php
    // Menu hanya tampil jika route-nya sudah dibuat (halaman menyusul di phase berikutnya).
    $menu = [
        ['route' => 'home', 'label' => 'Beranda', 'active' => 'home'],
        ['route' => 'cars.index', 'label' => 'Mobil', 'active' => 'cars.*'],
        ['route' => 'promos.index', 'label' => 'Promo', 'active' => 'promos.*'],
        ['route' => 'credit.index', 'label' => 'Simulasi Kredit', 'active' => 'credit.*'],
        ['route' => 'test-drives.create', 'label' => 'Test Drive', 'active' => 'test-drives.*'],
        ['route' => 'services.index', 'label' => 'Servis', 'active' => ['services.*', 'service-bookings.*']],
        ['route' => 'spare-parts.index', 'label' => 'Spare Part', 'active' => 'spare-parts.*'],
        ['route' => 'about', 'label' => 'Tentang Kami', 'active' => 'about'],
        ['route' => 'contact', 'label' => 'Kontak', 'active' => 'contact'],
    ];
@endphp

{{-- 9 menu publik: kapsul mengambang dengan overlay di Beranda dan sticky di halaman lain. --}}
<header @class(['navbar-shell', 'is-hero-overlay' => request()->routeIs('home'), 'sticky-top' => ! request()->routeIs('home')])>
    <div class="container">
        <nav class="navbar navbar-expand-xl navbar-dark navbar-dealer" aria-label="Menu utama" data-navbar>
            <div class="container-fluid px-3 px-xl-4">
                <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('home') }}">
                    <x-brand-logo :size="36" /> {{ config('dealer.name') }}
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                        aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka menu">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    {{-- Desktop: menu dalam "pil" dengan lampu merah di menu aktif; app.js membuat lampunya mengikuti kursor. --}}
                    <ul class="navbar-nav navbar-tubelight me-auto mb-2 mb-xl-0 text-nowrap" data-tubelight>
                        @foreach ($menu as $item)
                            @continue(! Route::has($item['route']))

                            @php($isActive = request()->routeIs($item['active']))
                            <li class="nav-item">
                                <a @class(['nav-link', 'active' => $isActive]) href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif>{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>

                    {{-- Area akun: tombol bulat rapi tanpa garis pemisah | dan tanpa panah dropdown v. --}}
                    <div class="navbar-actions">
                        <button type="button" class="btn btn-outline-light btn-sm theme-toggle btn-icon-circle" data-theme-toggle aria-pressed="false"
                                aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap">
                            <i class="bi bi-moon-stars theme-icon-moon" aria-hidden="true"></i><i class="bi bi-sun theme-icon-sun" aria-hidden="true"></i><span class="theme-toggle-label d-xl-none" data-theme-label>Mode gelap</span>
                        </button>
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                                <i class="bi bi-box-arrow-in-right"></i>Masuk
                            </a>
                            <a href="{{ route('register') }}" class="btn btn-accent btn-sm rounded-pill px-3">
                                <i class="bi bi-person-plus"></i>Daftar
                            </a>
                        @else
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="btn btn-accent btn-sm rounded-pill px-3" title="Dashboard Admin">
                                    <i class="bi bi-speedometer2"></i>Admin
                                </a>
                            @elseif (auth()->user()->isMechanic() && Route::has('mechanic.jobs.index'))
                                <a href="{{ route('mechanic.jobs.index') }}" class="btn btn-accent btn-sm rounded-pill px-3">
                                    <i class="bi bi-wrench-adjustable"></i>Pekerjaan
                                </a>
                            @endif
                            @if (! auth()->user()->isStaff() && Route::has('account.notifications.index'))
                                @php($unreadNotifications = auth()->user()->unreadNotifications()->count())
                                <a href="{{ route('account.notifications.index') }}"
                                   data-notification-bell
                                   data-count="{{ $unreadNotifications }}"
                                   @class(['btn btn-outline-light btn-sm notification-bell btn-icon-circle', 'active' => request()->routeIs('account.notifications.*')])
                                   aria-label="Notifikasi{{ $unreadNotifications ? ", {$unreadNotifications} belum dibaca" : '' }}">
                                    <i class="bi bi-bell{{ $unreadNotifications ? '-fill' : '' }}"></i>
                                    <span class="badge rounded-pill bg-danger{{ $unreadNotifications ? '' : ' d-none' }}" data-notification-badge aria-hidden="true">{{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}</span>
                                </a>
                            @endif
                            <div class="dropdown navbar-account">
                                <button class="btn btn-sm dropdown-toggle navbar-avatar-btn" type="button"
                                        data-bs-toggle="dropdown" aria-expanded="false" title="{{ auth()->user()->name }}">
                                    <span class="navbar-avatar-circle" aria-hidden="true">{{ strtoupper(mb_substr(trim(auth()->user()->name), 0, 1)) ?: 'U' }}</span>
                                    <span class="d-xl-none ms-2 fw-semibold">{{ auth()->user()->name }}</span>
                                    <span class="visually-hidden d-none d-xl-inline">{{ auth()->user()->name }}</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end navbar-dropdown-menu">
                                    <li class="navbar-dropdown-header mb-2">
                                        <span class="navbar-dropdown-avatar" aria-hidden="true">{{ strtoupper(mb_substr(trim(auth()->user()->name), 0, 1)) ?: 'U' }}</span>
                                        <div class="min-w-0">
                                            <span class="fw-semibold small d-block text-truncate">{{ auth()->user()->name }}</span>
                                            <span class="d-block small text-muted text-truncate">{{ auth()->user()->email }}</span>
                                        </div>
                                    </li>
                                    @if (auth()->user()->isAdmin())
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('admin.*')]) href="{{ route('admin.dashboard') }}">
                                                <i class="bi bi-speedometer2"></i>Dashboard Admin
                                            </a>
                                        </li>
                                    @elseif (auth()->user()->isMechanic() && Route::has('mechanic.jobs.index'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('mechanic.*')]) href="{{ route('mechanic.jobs.index') }}">
                                                <i class="bi bi-wrench-adjustable"></i>Pekerjaan Saya
                                            </a>
                                        </li>
                                    @endif
                                    @if (! auth()->user()->isStaff() && Route::has('account.favorites.index'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('account.favorites.*')]) href="{{ route('account.favorites.index') }}">
                                                <i class="bi bi-heart"></i>Favorit Saya
                                            </a>
                                        </li>
                                    @endif
                                    @if (! auth()->user()->isStaff() && Route::has('account.test-drives.index'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('account.test-drives.*')]) href="{{ route('account.test-drives.index') }}">
                                                <i class="bi bi-calendar-check"></i>Test Drive Saya
                                            </a>
                                        </li>
                                    @endif
                                    @if (! auth()->user()->isStaff() && Route::has('account.service-bookings.index'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('account.service-bookings.*')]) href="{{ route('account.service-bookings.index') }}">
                                                <i class="bi bi-wrench-adjustable"></i>Servis Saya
                                            </a>
                                        </li>
                                    @endif
                                    @if (! auth()->user()->isStaff() && Route::has('account.purchase-requests.index'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('account.purchase-requests.*')]) href="{{ route('account.purchase-requests.index') }}">
                                                <i class="bi bi-card-checklist"></i>Pengajuan Saya
                                            </a>
                                        </li>
                                    @endif
                                    @if (Route::has('account.profile'))
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('account.profile*')]) href="{{ route('account.profile') }}">
                                                <i class="bi bi-person-gear"></i>Profil
                                            </a>
                                        </li>
                                    @endif
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item navbar-dropdown-logout">
                                                <i class="bi bi-box-arrow-right"></i>Keluar
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        @endguest
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>
