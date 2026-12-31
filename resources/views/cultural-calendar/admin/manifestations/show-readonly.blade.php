@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6 max-w-3xl">
    <h1 style="font-size:28px; font-weight:700; margin:0 0 8px; color:#111827;">{{ $manifestation->naziv }}</h1>
    <p class="text-sm text-gray-600 mb-4">Status: <strong>{{ $manifestation->statusLabel() }}</strong> — samo pregled.</p>

    @if(session('status'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if(($mode ?? '') === 'archived')
        <p class="mb-4 text-sm text-gray-700">Nacrt ili događaj na odobrenju može se izdvojiti. Javni program se time ne mijenja. Objava takvog događaja nije dozvoljena dok veza nije riješena.</p>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-4 space-y-2 text-sm">
        <p><strong>Organizator:</strong> {{ $manifestation->organizer?->naziv ?? '— platformska —' }}</p>
        <p><strong>Opis:</strong> {{ $manifestation->opis ?: '—' }}</p>
        <p><strong>Web:</strong> {{ $manifestation->web_stranica ?: '—' }}</p>
        <p><strong>Događaji:</strong> {{ $manifestation->events->count() }}</p>
        @if($period)
            <p><strong>Period:</strong> {{ $period['start']->format('d.m.Y') }} – {{ $period['end']->format('d.m.Y') }}</p>
        @endif
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden mb-4">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr class="text-left text-gray-600"><th class="px-4 py-2">Naslov</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Organizator</th>@if(($mode ?? '') === 'archived')<th class="px-4 py-2">Veza</th>@endif</tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($manifestation->events as $event)
                    <tr>
                        <td class="px-4 py-2">{{ $event->naslov ?: '—' }}</td>
                        <td class="px-4 py-2">{{ $event->statusLabel() }}</td>
                        <td class="px-4 py-2">{{ $event->organizer?->naziv ?? '—' }}</td>
                        @if(($mode ?? '') === 'archived' && in_array($event->status, ['draft', 'pending_approval'], true))
                            <td class="px-4 py-2">
                                <form method="POST" action="{{ route('cultural-manifestations.events.detach', $manifestation) }}">
                                    @csrf
                                    <input type="hidden" name="event_entry_id" value="{{ $event->id }}">
                                    <button type="submit" class="px-2 py-1 border border-gray-300 rounded text-gray-700">Izdvoji</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <a href="{{ route('cultural-manifestations.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700">Nazad</a>
</div>
@endsection
