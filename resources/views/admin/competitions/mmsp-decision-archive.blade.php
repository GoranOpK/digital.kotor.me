@extends('layouts.app')

@section('content')
<div class="admin-page">
    <div class="container mx-auto px-4">
        <div style="background: #0b3d91; color: #fff; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
            <h1 style="font-size: 24px; font-weight: 700; margin: 0;">Odluka o dodjeli subvencija</h1>
        </div>

        <div style="background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 16px;">{{ $competition->title }}</h2>
            @if($document)
                <p style="margin-bottom: 12px;">Sačuvana Word odluka</p>
                <p style="margin-bottom: 20px;">Datum generisanja: {{ $document->generated_at?->format('d.m.Y. H:i:s') }}</p>
                <a href="{{ route('admin.competitions.mmsp-decision-archive.download', $competition) }}?v={{ $document->getKey() }}" data-testid="mmsp-decision-archive-download" style="display: inline-block; background: #0b3d91; color: #fff; padding: 12px 20px; border-radius: 8px; text-decoration: none; font-weight: 600;">Preuzmi Word odluku</a>
            @else
                <p role="alert" style="color: #92400e; margin-bottom: 16px;">{{ $error }}</p>
            @endif
            <p style="margin-top: 20px;"><a href="{{ route('admin.competitions.show', $competition) }}" style="color: #0b3d91; text-decoration: underline;">Nazad na konkurs</a></p>
        </div>
    </div>
</div>
@endsection
