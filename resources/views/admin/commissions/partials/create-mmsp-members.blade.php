@php
    $mmspCards = [
        ['title' => 'Predsjednik Komisije', 'subtitle' => \App\Support\CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
        ['title' => 'Sekretar Komisije', 'subtitle' => \App\Support\CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
        ['title' => 'Član Komisije', 'subtitle' => \App\Support\CommissionProfileConfig::MMSP_ASSOCIATION_AFFILIATION],
    ];
@endphp
<div style="background: #f0f9ff; border-left: 4px solid var(--primary); padding: 16px; border-radius: 8px; margin: 24px 0;">
    <h3 style="font-size: 16px; font-weight: 600; color: var(--primary); margin: 0 0 12px;">Sastav komisije za podršku mikro, malim i srednjim preduzećima</h3>
    <p style="font-size: 14px; color: #374151; margin: 0;">Pri kreiranju moraju biti popunjena sva 3 redovna mjesta. Predsjednik Komisije i sekretar Komisije su predstavnici Opštine Kotor. Organizaciju člana Komisije unosi administrator. Funkciju i mjesto dodjeljuje server. Mjesta 4 i 5 nijesu dozvoljena.</p>
</div>
<div style="margin-top: 32px; padding-top: 24px; border-top: 2px solid #e5e7eb;">
    <h2 style="font-size: 20px; font-weight: 700; color: var(--primary); margin: 0 0 20px;">Članovi komisije</h2>
    @foreach($mmspCards as $idx => $card)
        @php $seat = $idx + 1; @endphp
        <div style="background: #f9fafb; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h3 style="font-size: 16px; font-weight: 600; color: #111827; margin: 0 0 {{ $idx === 2 ? '16px' : '4px' }};">{{ $card['title'] }}</h3>
            @if($idx !== 2)
                <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">{{ $card['subtitle'] }}</p>
            @endif
            <input type="hidden" name="members[{{ $idx }}][canonical_seat_no]" value="{{ $seat }}">
            <div class="form-group">
                <label class="form-label">Ime i prezime</label>
                <input type="text" name="members[{{ $idx }}][name]" class="form-control @error('members.'.$idx.'.name') error @enderror" value="{{ old('members.'.$idx.'.name') }}" required>
                @error('members.'.$idx.'.name')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label class="form-label">E-mail</label>
                <input type="email" name="members[{{ $idx }}][email]" class="form-control @error('members.'.$idx.'.email') error @enderror" value="{{ old('members.'.$idx.'.email') }}" required>
                @error('members.'.$idx.'.email')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="members[{{ $idx }}][password]" class="form-control @error('members.'.$idx.'.password') error @enderror" minlength="8">
                @error('members.'.$idx.'.password')
                    <div class="error-message">{{ $message }}</div>
                @enderror
            </div>
            @if($idx === 2)
                <div class="form-group">
                    <label class="form-label">Organizacija</label>
                    <input type="text" name="members[{{ $idx }}][organization]" class="form-control @error('members.'.$idx.'.organization') error @enderror" value="{{ old('members.'.$idx.'.organization', $card['subtitle']) }}" maxlength="255">
                    @error('members.'.$idx.'.organization')
                        <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>
            @endif
        </div>
    @endforeach
</div>
