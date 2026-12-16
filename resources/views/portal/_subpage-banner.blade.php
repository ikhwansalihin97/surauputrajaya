@once
<style>
    .portal-sub-banner {
        position: relative;
        min-height: 225px;
        overflow: hidden;
        background-color: #0f2754;
    }

    .portal-sub-banner .sub-banner-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center center;
        z-index: 0;
    }

    .portal-sub-banner .sub-banner-scrim {
        position: absolute;
        inset: 0;
        z-index: 1;
    }

    .sub-banner-scrim-blue {
        background: linear-gradient(
            95deg,
            rgba(12, 34, 74, 0.90) 0%,
            rgba(15, 52, 108, 0.74) 48%,
            rgba(15, 52, 108, 0.28) 78%,
            rgba(15, 52, 108, 0.10) 100%
        );
    }

    .sub-banner-scrim-teal {
        background: linear-gradient(
            95deg,
            rgba(6, 52, 56, 0.90) 0%,
            rgba(11, 74, 82, 0.74) 48%,
            rgba(6, 52, 56, 0.26) 78%,
            rgba(6, 52, 56, 0.08) 100%
        );
    }

    .portal-sub-banner .sub-banner-content {
        position: relative;
        z-index: 2;
        min-height: 225px;
    }

    .sub-banner-breadcrumb {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.78rem;
        color: rgba(226, 232, 240, 0.82);
    }

    .sub-banner-breadcrumb a {
        color: rgba(226, 232, 240, 0.9);
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .sub-banner-breadcrumb a:hover {
        color: #ffffff;
        text-decoration: underline;
    }

    .sub-banner-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.36rem 0.85rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.30);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #ffffff;
    }

    .sub-banner-title {
        text-shadow: 0 2px 14px rgba(0, 0, 0, 0.22);
    }

    .sub-banner-desc {
        color: rgba(241, 245, 249, 0.92);
        font-size: 0.92rem;
        line-height: 1.6;
        max-width: 620px;
        text-shadow: 0 1px 8px rgba(0, 0, 0, 0.18);
    }

    @media (max-width: 767.98px) {
        .portal-sub-banner,
        .portal-sub-banner .sub-banner-content {
            min-height: 205px;
        }
        .sub-banner-scrim-blue {
            background: linear-gradient(180deg, rgba(12, 34, 74, 0.84) 0%, rgba(15, 52, 108, 0.76) 100%);
        }
        .sub-banner-scrim-teal {
            background: linear-gradient(180deg, rgba(6, 52, 56, 0.86) 0%, rgba(11, 74, 82, 0.78) 100%);
        }
    }
</style>
@endonce

<section class="portal-sub-banner text-white shadow-sm {{ $sectionClass ?? '' }}">
    <img src="{{ asset($image) }}" alt="{{ $imageAlt ?? $title }}" class="sub-banner-img">
    <div class="sub-banner-scrim {{ ($theme ?? 'blue') === 'teal' ? 'sub-banner-scrim-teal' : 'sub-banner-scrim-blue' }}"></div>

    <div class="container sub-banner-content d-flex align-items-center py-4">
        <div class="w-100 d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
            <div>
                <nav aria-label="breadcrumb" class="mb-2">
                    <div class="sub-banner-breadcrumb">
                        <a href="{{ route('portal') }}">
                            <i class="fa-solid fa-house fa-xs me-1"></i>Utama
                        </a>
                        <i class="fa-solid fa-chevron-right opacity-50" style="font-size: 0.62rem;"></i>
                        <span class="text-white fw-semibold">{{ $breadcrumb ?? $title }}</span>
                    </div>
                </nav>

                <div class="mb-2">
                    <span class="sub-banner-eyebrow">
                        <i class="fa-solid {{ $icon }}"></i> {{ $eyebrow }}
                    </span>
                </div>

                <h1 class="h2 fw-bold text-white sub-banner-title mb-1">{{ $title }}</h1>
                <p class="sub-banner-desc mb-0">{{ $description }}</p>
            </div>

            @if(!empty($ctaUrl) && !empty($ctaLabel))
                <div class="flex-shrink-0">
                    <a href="{{ $ctaUrl }}" class="btn btn-light fw-bold px-4 py-2 rounded-3 shadow-sm" style="color: #1e40af;">
                        @if(!empty($ctaIcon))
                            <i class="fa-solid {{ $ctaIcon }} me-1"></i>
                        @endif
                        {{ $ctaLabel }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
