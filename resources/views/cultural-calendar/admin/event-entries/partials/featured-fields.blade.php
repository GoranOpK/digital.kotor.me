@php
    $entry = $entry ?? null;
    $featuredChecked = (string) old('featured', $entry?->featured ? '1' : '0') === '1';
    $featuredFormId = $featuredFormId ?? null;
    $proposalStatus = $entry?->featured_proposal_status;
    $badgeClass = match ($proposalStatus) {
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_PENDING => 'kk-featured-badge-pending',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED => 'kk-featured-badge-accepted',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_REJECTED => 'kk-featured-badge-rejected',
        default => '',
    };
@endphp
@include('cultural-calendar.partials.featured-control-styles')
<div class="kk-featured-block">
    <input type="hidden" name="featured" value="0" @if($featuredFormId) form="{{ $featuredFormId }}" @endif>
    <div class="kk-featured-block-row">
        <div class="kk-featured-block-main">
            @include('cultural-calendar.partials.featured-star')
            <div class="kk-featured-copy">
                <p class="kk-featured-title">Istakni događaj</p>
                <p class="kk-featured-help">Javni prikaz među istaknutim događajima počinje tek nakon objave i dok je događaj aktuelan.</p>
            </div>
        </div>
        <div class="kk-featured-side">
            @if($entry)
                <span class="kk-featured-badge {{ $badgeClass }}" aria-label="Predlog isticanja: {{ $entry->featuredProposalStatusLabel() }}">
                    {{ $entry->featuredProposalStatusLabel() }}
                </span>
            @endif
            <label class="kk-featured-switch">
                <input
                    type="checkbox"
                    role="switch"
                    name="featured"
                    value="1"
                    @checked($featuredChecked)
                    @if($featuredFormId) form="{{ $featuredFormId }}" @endif
                    aria-label="Istakni događaj"
                >
                <span class="kk-featured-switch-track" aria-hidden="true">
                    <span class="kk-featured-switch-thumb"></span>
                </span>
            </label>
        </div>
    </div>
</div>
