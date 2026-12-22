@php($shopPolicyLinks = \App\Support\ShopPolicies::publicLinks())
<!doctype html>
<html lang="uk" prefix="og: https://ogp.me/ns# article: https://ogp.me/ns/article#">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1c0803">
    @if(request()->routeIs('home'))
    <meta name="google-site-verification" content="HIs_jY0tZTaQfyGkUDXj6tzR4mqu9J9SgQommjWZcio" />
    @endif
    @include('partials.site-icons')
    <title>@yield('title', 'Рідна Віра — Духовний центр')</title>
    <meta name="description" content="@yield('description', 'Офіційний портал Духовного центру Рідна Віра')">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
    <style>
        @font-face {
            font-family: 'Shafarik';
            src: url('{{ asset('fonts/Shafarik-Regular.woff2') }}?v={{ @filemtime(public_path('fonts/Shafarik-Regular.woff2')) ?: 1 }}') format('woff2');
            font-style: normal;
            font-weight: 400;
            font-display: swap;
        }

        :root {
            --rv-font-display: 'Shafarik', 'Holos', 'Kyiv Region', sans-serif;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--rv-font-display) !important;
            font-weight: 400;
        }
    </style>
    @if(request()->routeIs('home'))
        @include('partials.home-latest-product-styles')
    @endif
    @if ($shopPolicyLinks)
        <style>
            .shop-policy-links{display:flex;flex-wrap:wrap;gap:6px 16px;margin:12px 0;font-size:.875rem}
            .shop-policy-links a{text-decoration:underline;text-underline-offset:3px}
            .site-footer.site-footer--shop-policies{height:auto}
            .site-footer--shop-policies .shop-policy-links{justify-content:center;margin:0 auto 12px;max-width:920px;font-size:inherit}
            .site-footer--shop-policies .footer-copy{position:static;white-space:normal;transform:none}
            @media (min-width:768px){.site-footer.site-footer--shop-policies{padding:320px 24px 24px}}
        </style>
    @endif
</head>
<body class="@yield('body-class')">
<div class="announcement" aria-label="Оголошення">
    <div class="announcement__track" data-ticker-track>
        <span>{{ \App\Models\SiteSetting::read('announcement', 'Духовний центр «Рідна Віра» — жива традиція українців') }}</span>
        <span>{{ \App\Models\SiteSetting::read('announcement', 'Духовний центр «Рідна Віра» — жива традиція українців') }}</span>
    </div>
</div>

<header class="site-header" data-site-header>
    <nav class="navbar navbar-expand-xl">
        <div class="container-fluid site-header__inner">
            <a class="navbar-brand" href="{{ route('home') }}" aria-label="Рідна Віра — головна">
                <img src="{{ \App\Models\SiteSetting::read('logo') ? Storage::disk('public')->url(\App\Models\SiteSetting::read('logo')) : asset('assets/figma/home/logo.png') }}" alt="Духовний центр Рідна Віра">
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Відкрити меню">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav site-nav ms-auto align-items-xl-center">
                    @foreach(\App\Support\Site::navigation() as $item)
                    <li class="nav-item {{ !empty($item['children']) ? 'dropdown' : '' }}">
                        <a class="nav-link {{ !empty($item['children']) ? 'dropdown-toggle' : '' }} {{ request()->getPathInfo() === $item['url'] ? 'active' : '' }}" href="{{ url($item['url']) }}" @if(!empty($item['children'])) role="button" data-bs-toggle="dropdown" aria-expanded="false" @endif>{{ $item['label'] }}</a>
                        @if(!empty($item['children']))<ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                            @foreach($item['children'] as $child)<li><a class="dropdown-item" href="{{ url($child['url']) }}">{{ $child['label'] }}</a></li>@endforeach
                        </ul>@endif
                    </li>
                    @endforeach
                    @foreach(\App\Support\Site::links('extra_links') as $item)<li class="nav-item"><a class="nav-link" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>@endforeach
                </ul>

                <div class="header-actions">
                    <a href="{{ auth()->check() ? route('account.index') : route('login') }}" aria-label="{{ auth()->check() ? 'Особистий кабінет' : 'Увійти до кабінету' }}" title="Особистий кабінет" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;flex-shrink:0">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/></svg>
                    </a>

                    <a class="basket-link" href="{{ url('/koshyk') }}" aria-label="Кошик, {{ array_sum(session('cart', [])) }} товарів">
                        <img class="basket-link__image" src="{{ asset('assets/figma/home/basket.png') }}" alt="">
                        <span class="basket-link__badge">
                            <img src="{{ asset('assets/figma/home/star.svg') }}" alt="">
                            <b>{{ array_sum(session('cart', [])) }}</b>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>

<main>
    @yield('content')
    @if(request()->routeIs('home') && !app()->bound('cms.importing'))
        <!-- cms-live:home-latest-products -->
        @include('partials.home-latest-products')
        <!-- /cms-live:home-latest-products -->
    @endif
</main>

<footer class="site-footer{{ $shopPolicyLinks ? ' site-footer--shop-policies' : '' }}">
    <div class="site-footer__ornament">
        <img src="{{ asset('assets/figma/home/ornament.png') }}" alt="">
    </div>

    <nav class="footer-nav" aria-label="Меню в підвалі">
        @foreach(\App\Support\Site::navigation() as $item)<a href="{{ url($item['url']) }}">{{ $item['label'] }}</a>@endforeach
        @foreach(\App\Support\Site::links('extra_links') as $item)<a href="{{ url($item['url']) }}">{{ $item['label'] }}</a>@endforeach
    </nav>

    <div class="footer-partners" aria-label="Ресурси Рідної Віри">
        @foreach(\App\Support\Site::links('partners', config('site_partners')) as $partner)
        <a class="footer-partner footer-partner--{{ $partner['style'] }}" href="{{ url($partner['url']) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $partner['name'] }}">
            <img src="{{ asset($partner['image']) }}" alt="{{ $partner['name'] }}" loading="lazy" decoding="async">
        </a>
        @endforeach
    </div>

    <div class="footer-utilities">
        <div class="footer-payments" aria-label="Підтримувані способи оплати">
            <span class="payment-mark" title="Visa" role="img" aria-label="Visa">
                <img src="{{ asset('assets/icons/payment/visa.svg') }}" alt="Visa">
            </span>
            <span class="payment-mark" title="Mastercard" role="img" aria-label="Mastercard">
                <img src="{{ asset('assets/icons/payment/mastercard.svg') }}" alt="Mastercard">
            </span>
            <span class="payment-mark payment-mark--apple" title="Apple Pay" role="img" aria-label="Apple Pay">
                <img src="{{ asset('assets/icons/payment/apple-pay.svg') }}" alt="Apple Pay">
            </span>
        </div>

        @if($socialLinks = \App\Support\Site::socialLinks())
        <div class="footer-socials" aria-label="Соціальні мережі">
            @foreach($socialLinks as $network => $social)
                <a class="footer-social-icon" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $social['label'] }}" aria-label="{{ $social['label'] }}">
                    @include('partials.social-icon', ['network' => $network])
                </a>
            @endforeach
        </div>
        @endif
    </div>

    <div class="footer-rule"><img src="{{ asset('assets/figma/home/footer-line.svg') }}" alt=""></div>
    <div class="footer-copy">
        @include('partials.shop-policy-links', ['links' => $shopPolicyLinks, 'label' => 'Документи крамниці'])
        <p class="m-0">© 2006–{{ date('Y') }} {{ \App\Models\SiteSetting::read('footer_text', 'РІДНА ВІРА — Всі права захищені') }} — <a href="{{ url('/umovy-kramnytsi') }}">Умови та конфіденційність</a></p>
    </div>
</footer>
<button class="back-to-top" type="button" data-back-to-top hidden>
    <span aria-hidden="true">↑</span>
    <span>Вгору</span>
</button>
@stack('scripts')
</body>
</html>
