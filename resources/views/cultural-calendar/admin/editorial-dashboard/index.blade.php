@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="margin-bottom:20px;">
        <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Kontrolna tabla</h1>
        <p class="text-sm text-gray-600 mt-1 mb-0">Klik otvara postojeće liste sa filterom. Red čekanja za isticanje može se ukloniti ovdje.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-5xl">
        @foreach($cards as $card)
            <a
                href="{{ $card['url'] }}"
                class="block bg-white rounded-lg border border-gray-200 p-5 hover:border-red-300 hover:shadow-sm transition"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1">{{ $card['id'] }}</p>
                        <h2 class="text-lg font-semibold text-gray-900 mb-1">{{ $card['title'] }}</h2>
                        <p class="text-sm text-gray-600 mb-0">{{ $card['description'] }}</p>
                    </div>
                    <div
                        class="shrink-0 min-w-[3rem] text-center rounded-md px-3 py-2"
                        style="background:#fef2f2; color:#991b1b; font-size:22px; font-weight:700;"
                    >
                        {{ $card['count'] }}
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <section class="mt-8 max-w-5xl bg-white rounded-lg border border-gray-200 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-1">Isticanje događaja</h2>
                <p class="text-sm text-gray-600 mb-0">Popunjena mjesta: {{ $featuredCount }} / {{ \App\Models\CulturalEventEntry::MAX_FEATURED }}</p>
            </div>
            <a href="{{ route('cultural-event-entries.index', ['featured_queue' => 1]) }}" class="text-sm underline text-gray-700">
                Prikaži listu na čekanju
            </a>
        </div>

        @if($featuredQueue->isEmpty())
            <p class="text-sm text-gray-600 mb-0">Nema događaja u redu čekanja.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr class="text-left text-gray-600">
                            <th class="px-3 py-2">Pozicija</th>
                            <th class="px-3 py-2">Naziv</th>
                            <th class="px-3 py-2">Naredno održavanje</th>
                            <th class="px-3 py-2 text-right">Akcija</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($featuredQueue as $row)
                            @php
                                $next = $row['next'];
                                $nextLabel = '—';
                                if ($next) {
                                    $nextLabel = $next->datum instanceof \DateTimeInterface
                                        ? $next->datum->format('d.m.Y')
                                        : \Illuminate\Support\Carbon::parse((string) $next->datum)->format('d.m.Y');
                                    $time = trim((string) ($next->vrijeme_od ?? ''));
                                    $nextLabel .= $next->cjelodnevno || $time === '' ? ' · cjelodnevno' : ' · '.substr($time, 0, 5);
                                }
                            @endphp
                            <tr>
                                <td class="px-3 py-2">{{ $row['position'] }}</td>
                                <td class="px-3 py-2 font-medium">
                                    <a href="{{ route('cultural-event-entries.edit', $row['entry']) }}" class="underline">
                                        {{ $row['entry']->naslov ?: '— bez naslova —' }}
                                    </a>
                                </td>
                                <td class="px-3 py-2">{{ $nextLabel }}</td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ route('cultural-event-entries.featured-queue.remove', $row['entry']) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                            Ukloni iz reda
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
