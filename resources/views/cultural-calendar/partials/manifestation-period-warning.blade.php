@if(! empty($periodConflicts ?? []))
    <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-sm">
        Neki termini povezanih događaja su van ručno definisanog perioda. Nacrt se može sačuvati, ali slanje na odobrenje i objava su onemogućeni dok se period i termini ne usklade.
        <ul class="list-disc list-inside mt-2">
            @foreach($periodConflicts as $conflict)
                <li>{{ \Illuminate\Support\Carbon::parse($conflict['datum'])->format('d.m.Y') }}</li>
            @endforeach
        </ul>
    </div>
@endif
