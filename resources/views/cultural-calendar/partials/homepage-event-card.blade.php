@php
    $href = $href ?? null;
    $showBadge = $showBadge ?? true;
    $postponedInfo = $postponedInfo ?? false;
    $additionalCount = (int) ($additionalCount ?? 0);
    $datum = $datum ?? null;
    $vrijeme = $vrijeme ?? null;
    $lokacija = $lokacija ?? null;
@endphp
<div class="kk-home-event-card kk-upcoming-item">
    @if($href)
        <a href="{{ $href }}" class="kk-home-event-link kk-upcoming-link">
    @else
        <div class="kk-home-event-link kk-upcoming-link">
    @endif
        <div class="kk-home-event-photo kk-upcoming-photo kk-public-status-photo">
            <img
                src="{{ $event->imageUrl() }}"
                alt="{{ $event->naslov }}"
                class="kk-home-event-image kk-upcoming-image"
            >
            @if($showBadge)
                @include('cultural-calendar.partials.public-status-badge', ['event' => $event, 'variant' => 'card'])
            @endif
        </div>
        <div class="kk-home-event-body kk-upcoming-body">
            <div class="kk-home-event-meta kk-upcoming-meta">
                @if($postponedInfo)
                    <span>Odgođeno</span>
                    <span>• Prvobitni termin: {{ optional($datum)->format('d.m.Y') }}</span>
                @else
                    {{ optional($datum)->format('d.m.Y') }}
                    @if($vrijeme)
                        • {{ substr((string) $vrijeme, 0, 5) }}
                    @endif
                    @if($lokacija)
                        • {{ $lokacija }}
                    @endif
                @endif
            </div>
            <div class="kk-home-event-name kk-upcoming-name">{{ $event->naslov }}</div>
            @if($additionalCount > 0)
                <div class="kk-home-event-meta kk-upcoming-meta">+ još {{ $additionalCount }} {{ $additionalCount === 1 ? 'termin' : 'termina' }}</div>
            @endif
        </div>
    @if($href)
        </a>
    @else
        </div>
    @endif
</div>
