@php
    $entry = $entry ?? null;
    $proposalStatus = $entry?->featured_proposal_status;
    $badgeClass = match ($proposalStatus) {
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_PENDING => 'kk-featured-badge-pending',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED => 'kk-featured-badge-accepted',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_REJECTED => 'kk-featured-badge-rejected',
        default => '',
    };
@endphp
@if($entry)
    @include('cultural-calendar.partials.featured-control-styles')
    <div class="kk-featured-block">
        <div class="kk-featured-block-row">
            <div class="kk-featured-block-main">
                @include('cultural-calendar.partials.featured-star')
                <div class="kk-featured-copy">
                    <p class="kk-featured-title">Isticanje događaja</p>
                    <p class="kk-featured-help">Isticanje: {{ $entry->featuredDisplayLabel() }}</p>
                </div>
            </div>
            <div class="kk-featured-side">
                <span class="kk-featured-badge {{ $badgeClass }}" aria-label="Predlog isticanja: {{ $entry->featuredProposalStatusLabel() }}">
                    {{ $entry->featuredProposalStatusLabel() }}
                    @if($entry->featured_proposal_desired !== null)
                        · {{ $entry->featured_proposal_desired ? 'Isticanje' : 'Uklanjanje isticanja' }}
                    @endif
                </span>
            </div>
        </div>
    </div>
@endif
