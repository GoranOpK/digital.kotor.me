@php
    $compact = $compact ?? false;
    $hasPendingProposal = $entry->featuredProposalIsPending();
    $approveClass = $compact
        ? 'px-3 py-1.5 border border-green-300 rounded-md text-green-800 hover:bg-green-50'
        : '';
    $approveStyle = $compact
        ? ''
        : 'background:#15803d; color:#fff; padding:10px 16px; border-radius:8px; font-weight:600; border:0;';
    $withoutClass = $compact
        ? 'px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50'
        : 'px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50';
@endphp
@if($hasPendingProposal)
    <form method="POST" action="{{ route('cultural-event-entries.approve', $entry) }}">
        @csrf
        <input type="hidden" name="approve_with_featuring" value="1">
        <button type="submit" class="{{ $approveClass }}" @if($approveStyle !== '') style="{{ $approveStyle }}" @endif>
            Odobri sa isticanjem
        </button>
    </form>
    <form method="POST" action="{{ route('cultural-event-entries.approve', $entry) }}">
        @csrf
        <input type="hidden" name="publish_without_featuring" value="1">
        <button type="submit" class="{{ $withoutClass }}">
            Odobri bez isticanja
        </button>
    </form>
@else
    <form method="POST" action="{{ route('cultural-event-entries.approve', $entry) }}">
        @csrf
        <button type="submit" class="{{ $approveClass }}" @if($approveStyle !== '') style="{{ $approveStyle }}" @endif>
            Odobri
        </button>
    </form>
    @unless($compact)
        <form method="POST" action="{{ route('cultural-event-entries.approve', $entry) }}">
            @csrf
            <input type="hidden" name="publish_without_featuring" value="1">
            <button type="submit" class="{{ $withoutClass }}">
                Objavi bez isticanja
            </button>
        </form>
    @endunless
@endif
