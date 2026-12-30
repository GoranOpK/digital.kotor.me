@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Događaji</h1>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('cultural-event-entries.index', ['featured_queue' => 1]) }}" class="px-3 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                Na čekanju
            </a>
            <a href="{{ route('cultural-event-entries.create') }}" style="display:inline-block; background:#b91c1c; color:#fff; text-decoration:none; padding:10px 14px; border-radius:8px; font-weight:600;">
                + Novi događaj
            </a>
        </div>
    </div>

    @if(!empty($activeFilters['status']) || !empty($activeFilters['organizer']) || !empty($activeFilters['featured_proposal_status']) || !empty($activeFilters['featured_queue']))
        <div class="mb-4 rounded-md bg-blue-50 border border-blue-200 text-blue-900 px-4 py-3 text-sm flex flex-wrap gap-3 items-center justify-between">
            <div>
                Aktivni filter:
                @if(!empty($activeFilters['status']))
                    @if($activeFilters['status'] === \App\Models\CulturalEventEntry::STATUS_DRAFT && ($activeFilters['organizer'] ?? null) === 'none')
                        status = <strong>U pripremi</strong>
                    @else
                        status = <strong>{{ \App\Models\CulturalEventEntry::STATUS_LABELS[$activeFilters['status']] ?? $activeFilters['status'] }}</strong>
                    @endif
                @endif
                @if(!empty($activeFilters['organizer']) && $activeFilters['organizer'] === 'none' && ($activeFilters['status'] ?? null) !== \App\Models\CulturalEventEntry::STATUS_DRAFT)
                    · bez Organizatora
                @endif
                @if(!empty($activeFilters['featured_proposal_status']))
                    predlog isticanja = <strong>Čeka odluku</strong>
                @endif
                @if(!empty($activeFilters['featured_queue']))
                    isticanje = <strong>Na čekanju</strong>
                @endif
            </div>
            <a href="{{ route('cultural-event-entries.index') }}" class="underline">Ukloni filter</a>
        </div>
    @endif

    @if(session('status'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50">
                    <tr class="text-left text-gray-600">
                        <th class="px-4 py-3">Naslov</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Organizator</th>
                        <th class="px-4 py-3">Kategorija</th>
                        <th class="px-4 py-3">Održavanja</th>
                        <th class="px-4 py-3">Isticanje</th>
                        <th class="px-4 py-3">Predlog</th>
                        <th class="px-4 py-3">Kreiran</th>
                        <th class="px-4 py-3 text-right">Akcije</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($entries as $entry)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $entry->naslov ?: '— bez naslova —' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->editorialStatusLabel() }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->organizer?->naziv ?? ($entry->organizer_manual_name ?: '—') }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->category?->naziv ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->occurrences_count }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->featuredDisplayLabel() }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->featuredProposalStatusLabel() }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $entry->created_at?->format('d.m.Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2 flex-wrap items-center">
                                    @if($entry->isDraft())
                                        <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            Uredi
                                        </a>
                                        @if($entry->organizer_id === null)
                                            <form method="POST" action="{{ route('cultural-event-entries.publish', $entry) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 border border-green-600 rounded-md text-green-800 hover:bg-green-50">
                                                    Objavi
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('cultural-event-entries.publish', $entry) }}">
                                                @csrf
                                                <input type="hidden" name="publish_without_featuring" value="1">
                                                <button type="submit" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                                    Objavi bez isticanja
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('cultural-event-entries.destroy', $entry) }}" onsubmit="return confirm('Da li ste sigurni da želite trajno obrisati ovaj događaj? Ova radnja se ne može poništiti.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 border border-red-300 rounded-md text-red-700 hover:bg-red-50">
                                                    Obriši
                                                </button>
                                            </form>
                                        @endif
                                    @elseif($entry->isPendingApproval())
                                        @php
                                            $eligibility = app(\App\Services\CulturalEventDomain\PendingEventRejectionEligibility::class);
                                            $eligibleForRejection = $eligibility->isEligibleForRejection($entry);
                                            $rejectionBadge = $eligibility->listBadge($entry);
                                        @endphp
                                        @if($rejectionBadge)
                                            <span class="px-2 py-1 text-xs text-gray-500">{{ $rejectionBadge }}</span>
                                        @endif
                                        <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            Pregled
                                        </a>
                                        @unless($eligibleForRejection)
                                            @if($eligibility->canApprove($entry))
                                                @include('cultural-calendar.admin.event-entries.partials.pending-approve-actions', [
                                                    'entry' => $entry,
                                                    'compact' => true,
                                                ])
                                            @endif
                                            <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-amber-300 rounded-md text-amber-800 hover:bg-amber-50">
                                                Vrati na doradu
                                            </a>
                                        @endunless
                                    @elseif($entry->isRejected())
                                        <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            Pregled
                                        </a>
                                    @elseif($entry->isPublished())
                                        <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            {{ $entry->organizer_id === null ? 'Uredi' : 'Upravljaj' }}
                                        </a>
                                    @elseif($entry->isCancelled())
                                        <a href="{{ route('cultural-event-entries.edit', $entry) }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            Razlog otkazivanja
                                        </a>
                                    @else
                                        <span class="px-3 py-1.5 text-gray-400">{{ $entry->statusLabel() }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                Nema događaja.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-100">
            {{ $entries->links() }}
        </div>
    </div>
</div>
@endsection
