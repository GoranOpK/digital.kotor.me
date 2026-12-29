{{--
  6A-08 — lista Održavanja na javnom detalju (TS-009 §7.3.3).
  PATCH-063 Phase 6 — Prvobitni termin / opcione napomene.
  @var \Illuminate\Support\Collection<int, \App\Models\CulturalOccurrence> $occurrences
--}}
@if($occurrences->isNotEmpty())
    <div class="kk-show-occurrences" role="list">
        @foreach($occurrences as $occurrence)
            @php
                $occLabel = $occurrence->publicDetailStatusLabel();
                $occLocation = $occurrence->publicLocationDisplayName();
                $occNavigationUrl = $occurrence->publicNavigationUrl();
                $occNotice = $occurrence->publicDetailNotice();
                $isPostponed = $occurrence->isPostponed();
                $dateLabel = $isPostponed ? 'Prvobitni termin' : 'Datum';
            @endphp
            <div class="kk-show-occurrence" role="listitem">
                <div class="kk-show-meta">
                    <strong>{{ $dateLabel }}:</strong>
                    {{ optional($occurrence->datum)->format('d.m.Y') }}
                    @if($occLabel)
                        <span class="kk-show-occ-status">{{ $occLabel }}</span>
                    @endif
                </div>

                @if($occurrence->cjelodnevno)
                    <div class="kk-show-meta">
                        <strong>Vrijeme:</strong> Cjelodnevno
                    </div>
                @elseif($occurrence->vrijeme_od)
                    <div class="kk-show-meta">
                        <strong>Vrijeme:</strong>
                        {{ substr((string) $occurrence->vrijeme_od, 0, 5) }}
                        @if($occurrence->vrijeme_do)
                            - {{ substr((string) $occurrence->vrijeme_do, 0, 5) }}
                        @endif
                    </div>
                @endif

                @if($occLocation)
                    <div class="kk-show-meta kk-show-location">
                        <strong>Lokacija:</strong> {{ $occLocation }}
                        @if($occNavigationUrl)
                            <a
                                href="{{ $occNavigationUrl }}"
                                class="kk-show-directions"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <svg class="kk-show-directions-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                                    <path fill="currentColor" d="M10 2a5 5 0 0 0-5 5c0 3.5 5 11 5 11s5-7.5 5-11a5 5 0 0 0-5-5zm0 7.2A2.2 2.2 0 1 1 10 4.8a2.2 2.2 0 0 1 0 4.4z"/>
                                </svg>
                                Uputstva za dolazak
                            </a>
                        @endif
                    </div>
                @endif

                @if($occNotice)
                    <div class="kk-show-meta kk-show-occ-notice">
                        <strong>Napomena:</strong> {{ $occNotice }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
