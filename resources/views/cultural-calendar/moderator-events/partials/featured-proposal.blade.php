@php
    $entry = $entry ?? null;
    $showActions = $showActions ?? true;
    $showStatus = $showStatus ?? true;
    $canAct = $showActions && ($entry === null || $entry->isDraft());
    $isCreate = $entry === null;
    $proposalStatus = $entry?->featured_proposal_status;
    $badgeClass = match ($proposalStatus) {
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_PENDING => 'kk-featured-badge-pending',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED => 'kk-featured-badge-accepted',
        \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_REJECTED => 'kk-featured-badge-rejected',
        default => '',
    };
    $title = $isCreate || $canAct
        ? 'Predloži isticanje događaja'
        : 'Isticanje događaja';
    $help = 'Isticanje na naslovnoj strani odobrava Urednik.';
@endphp
@include('cultural-calendar.partials.featured-control-styles')
<div class="kk-featured-block">
    <div class="kk-featured-block-row">
        <div class="kk-featured-block-main">
            @include('cultural-calendar.partials.featured-star')
            <div class="kk-featured-copy">
                <p class="kk-featured-title">{{ $title }}</p>
                <p class="kk-featured-help">{{ $help }}@if($entry) Isticanje: {{ $entry->featuredDisplayLabel() }}.@endif</p>
            </div>
        </div>
        <div class="kk-featured-side">
            @if($isCreate && $canAct)
                <label class="kk-featured-switch">
                    <input
                        type="checkbox"
                        role="switch"
                        name="propose_featured"
                        value="1"
                        @checked(old('propose_featured'))
                        aria-label="Predloži isticanje događaja"
                    >
                    <span class="kk-featured-switch-track" aria-hidden="true">
                        <span class="kk-featured-switch-thumb"></span>
                    </span>
                </label>
            @elseif($showStatus && $entry)
                <span class="kk-featured-badge {{ $badgeClass }}" aria-label="Predlog isticanja: {{ $entry->featuredProposalStatusLabel() }}">
                    {{ $entry->featuredProposalStatusLabel() }}
                    @if($entry->featured_proposal_desired !== null)
                        · {{ $entry->featured_proposal_desired ? 'Isticanje' : 'Uklanjanje isticanja' }}
                    @endif
                </span>
            @endif
        </div>
    </div>

    @if($canAct && ! $isCreate)
        <div class="kk-featured-actions">
            @if($entry->featuredProposalIsPending())
                <form method="POST" action="{{ route('cultural-moderator-events.featured-proposal.withdraw', $entry) }}" data-kk-draft-helper>
                    @csrf
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-muted">
                        Povuci predlog
                    </button>
                </form>
            @elseif($entry->featured_proposal_status === \App\Models\CulturalEventEntry::FEATURED_PROPOSAL_REJECTED)
                <form method="POST" action="{{ route('cultural-moderator-events.featured-proposal', $entry) }}" data-kk-draft-helper>
                    @csrf
                    <input type="hidden" name="desired" value="{{ $entry->featured_proposal_desired ? '1' : '0' }}">
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-primary">
                        Ponovo podnesi odbijeni predlog
                    </button>
                </form>
            @elseif($entry->featured)
                <form method="POST" action="{{ route('cultural-moderator-events.featured-proposal', $entry) }}" data-kk-draft-helper>
                    @csrf
                    <input type="hidden" name="desired" value="0">
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-muted">
                        Predloži uklanjanje već odobrenog isticanja
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('cultural-moderator-events.featured-proposal', $entry) }}" data-kk-draft-helper>
                    @csrf
                    <input type="hidden" name="desired" value="1">
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-primary">
                        Predloži isticanje
                    </button>
                </form>
            @endif
        </div>
    @endif
</div>
