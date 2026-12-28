@if($entry->featuredProposalIsPending())
    @include('cultural-calendar.partials.featured-control-styles')
    <div class="kk-featured-actions">
        <form method="POST" action="{{ route('cultural-event-entries.featured-proposal.decision', $entry) }}" data-kk-draft-helper>
            @csrf
            <input type="hidden" name="decision" value="accept">
            <button type="submit" class="kk-featured-action-btn kk-featured-action-accept">
                Prihvati predlog
            </button>
        </form>
        <form method="POST" action="{{ route('cultural-event-entries.featured-proposal.decision', $entry) }}" data-kk-draft-helper>
            @csrf
            <input type="hidden" name="decision" value="reject">
            <button type="submit" class="kk-featured-action-btn kk-featured-action-muted">
                Odbij predlog
            </button>
        </form>
    </div>
@endif
