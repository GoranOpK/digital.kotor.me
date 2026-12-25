@php
    $inbox = $kkEditorPendingInbox ?? null;
    $total = (int) ($inbox['total'] ?? 0);
    $visible = $inbox['visible'] ?? [];
    $variant = $variant ?? 'desktop';
@endphp
@if($total > 0)
    <details
        class="kk-editor-pending-inbox kk-editor-pending-inbox--{{ $variant }}"
        data-kk-pending-inbox="{{ $variant }}"
        data-kk-pending-total="{{ $total }}"
    >
        <summary
            class="kk-editor-pending-count"
            aria-label="Predmeti koji čekaju postupanje Urednika: {{ $total }}"
        >{{ $total }}</summary>
        <div class="kk-editor-pending-panel" role="list">
            @foreach($visible as $category)
                <a
                    href="{{ $category['url'] }}"
                    class="kk-editor-pending-category"
                    role="listitem"
                    data-kk-pending-category="{{ $category['id'] }}"
                >
                    <span class="kk-editor-pending-category-title">{{ $category['title'] }}</span>
                    <span class="kk-editor-pending-category-meta">
                        <strong>{{ $category['count'] }}</strong>
                        <span class="kk-editor-pending-category-arrow" aria-hidden="true">›</span>
                    </span>
                </a>
            @endforeach
        </div>
    </details>
@endif
