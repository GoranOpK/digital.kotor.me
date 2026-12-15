{{-- FT-004 Obavještenja panel — same content for guests and authenticated users --}}
<style>
    .obavjestenja-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    .obavjestenja-panel .obavjestenja-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 4px;
    }
    .obavjestenja-panel .obavjestenja-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: #111827;
    }
    .obavjestenja-panel .obavjestenja-viewport {
        overflow: hidden;
    }
    .obavjestenja-panel .obavjestenja-viewport:focus-visible {
        outline: 2px solid #0B3D91;
        outline-offset: 2px;
        border-radius: 8px;
    }
    .obavjestenja-panel .obavjestenja-track {
        display: flex;
        align-items: flex-start;
        transition: transform 320ms ease;
    }
    .obavjestenja-panel .obavjestenja-page {
        flex: 0 0 100%;
        width: 100%;
        min-width: 0;
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
    }
    .obavjestenja-panel .obavjestenja-item {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        column-gap: 14px;
        align-items: center;
        padding: 14px 0;
        border-top: 1px solid #e5e7eb;
    }
    .obavjestenja-panel .obavjestenja-item:first-child {
        border-top: 0;
    }
    .obavjestenja-panel .obavjestenja-date {
        margin: 0;
        min-width: 78px;
        padding: 8px 10px;
        border-radius: 8px;
        background: #e8edf5;
        color: #4b5563;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        line-height: 1.25;
    }
    .obavjestenja-panel .obavjestenja-item > h3 {
        margin: 0;
        min-width: 0;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.35;
        color: #0B3D91;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .obavjestenja-panel .obavjestenja-item > h3 a {
        color: #0B3D91;
        text-decoration: none;
        font-weight: 700;
    }
    .obavjestenja-panel .obavjestenja-item > h3 a:hover {
        text-decoration: underline;
    }
    .obavjestenja-panel .obavjestenja-item:not(:has(.obavjestenja-date)) {
        grid-template-columns: minmax(0, 1fr);
    }
    .obavjestenja-panel .obavjestenja-empty {
        margin: 8px 0 0;
        color: #6b7280;
        font-size: 14px;
    }
    .obavjestenja-panel .obavjestenja-pager {
        display: flex;
        width: fit-content;
        align-items: stretch;
        margin: 12px auto 0;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }
    .obavjestenja-panel .obavjestenja-pager-pages {
        display: flex;
        align-items: stretch;
    }
    .obavjestenja-panel .obavjestenja-pager button {
        appearance: none;
        border: 0;
        border-radius: 0;
        background: #fff;
        color: #1e3a5f;
        min-width: 32px;
        height: 30px;
        padding: 0 9px;
        box-shadow: inset 1px 0 0 #e5e7eb;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        line-height: 1;
        cursor: pointer;
    }
    .obavjestenja-panel .obavjestenja-pager > button:first-of-type {
        box-shadow: none;
    }
    .obavjestenja-panel .obavjestenja-pager button:hover:not(:disabled):not(.is-active) {
        background: #f4f7fb;
        color: #0B3D91;
    }
    .obavjestenja-panel .obavjestenja-pager button.is-active,
    .obavjestenja-panel .obavjestenja-pager button.is-active:hover {
        background: #0B3D91;
        color: #fff;
    }
    .obavjestenja-panel .obavjestenja-pager button:disabled {
        opacity: 0.35;
        cursor: default;
    }
    .obavjestenja-panel .obavjestenja-pager button:focus-visible {
        outline: 2px solid #0B3D91;
        outline-offset: -2px;
        position: relative;
        z-index: 1;
    }
    @media (prefers-reduced-motion: reduce) {
        .obavjestenja-panel .obavjestenja-track {
            transition: none;
        }
    }
</style>
<section class="obavjestenja-panel" aria-labelledby="obavjestenja-heading" data-obavjestenja-panel>
    <div class="obavjestenja-head">
        <h2 id="obavjestenja-heading" class="obavjestenja-title">Obavještenja</h2>
    </div>

    @if(($activeNotices ?? collect())->isEmpty())
        <p class="obavjestenja-empty">
            Trenutno nema aktivnih Obavještenja.
        </p>
    @else
        @php
            $noticePages = collect($activeNotices)->values()->chunk(3)->values();
            $noticePageCount = $noticePages->count();
        @endphp
        <div class="obavjestenja-viewport" tabindex="0" aria-label="Obavještenja">
            <div class="obavjestenja-track">
                @foreach($noticePages as $pageIndex => $pageNotices)
                    <ul class="obavjestenja-page" data-page="{{ $pageIndex }}" @if($pageIndex > 0) aria-hidden="true" inert @endif>
                        @foreach($pageNotices as $notice)
                            @php
                                $publicContentUrl = route('notices.public-content', $notice);
                                $opensPdf = in_array($notice->content_delivery, [
                                    'competition_decision_signed_copy',
                                    \App\Services\Notices\StandalonePdfNoticePublisher::CONTENT_DELIVERY,
                                ], true);
                            @endphp
                            <li class="obavjestenja-item">
                                @if($notice->public_display_date)
                                    <p class="obavjestenja-date">
                                        Datum objave: <time datetime="{{ $notice->public_display_date->toDateString() }}">{{ $notice->public_display_date->format('d.m.Y') }}</time>
                                    </p>
                                @endif
                                <h3>
                                    <a href="{{ $publicContentUrl }}" @if($opensPdf) target="_blank" rel="noopener noreferrer" @endif>
                                        {{ $notice->title }}
                                    </a>
                                </h3>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
        @if($noticePageCount > 1)
            <nav class="obavjestenja-pager" aria-label="Stranice obavještenja">
                <button type="button" class="obavjestenja-pager-arrow" data-dir="prev" aria-label="Novija obavještenja" disabled>‹</button>
                <div class="obavjestenja-pager-pages">
                    @for($pageNumber = 0; $pageNumber < $noticePageCount; $pageNumber++)
                        <button
                            type="button"
                            class="obavjestenja-pager-page{{ $pageNumber === 0 ? ' is-active' : '' }}"
                            data-page="{{ $pageNumber }}"
                            @if($pageNumber === 0) aria-current="page" @endif
                            aria-label="Stranica {{ $pageNumber + 1 }}"
                        >{{ $pageNumber + 1 }}</button>
                    @endfor
                </div>
                <button type="button" class="obavjestenja-pager-arrow" data-dir="next" aria-label="Starija obavještenja">›</button>
            </nav>
        @endif
        <script>
            (function () {
                var root = document.currentScript && document.currentScript.closest('[data-obavjestenja-panel]');
                if (!root || root.dataset.obavjestenjaReady === '1') {
                    return;
                }
                root.dataset.obavjestenjaReady = '1';

                var viewport = root.querySelector('.obavjestenja-viewport');
                var track = root.querySelector('.obavjestenja-track');
                var pager = root.querySelector('.obavjestenja-pager');
                if (!viewport || !track) {
                    return;
                }

                var pages = Array.prototype.slice.call(track.children);
                var index = 0;
                var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function go(next) {
                    var target = Math.max(0, Math.min(pages.length - 1, next));
                    if (target === index) {
                        return;
                    }
                    index = target;
                    track.style.transition = reduceMotion ? 'none' : '';
                    track.style.transform = 'translateX(' + (-index * 100) + '%)';
                    pages.forEach(function (page, pageIndex) {
                        var visible = pageIndex === index;
                        page.hidden = false;
                        if (visible) {
                            page.removeAttribute('aria-hidden');
                            page.inert = false;
                        } else {
                            page.setAttribute('aria-hidden', 'true');
                            page.inert = true;
                        }
                    });
                    if (!pager) {
                        return;
                    }
                    pager.querySelectorAll('[data-page]').forEach(function (button) {
                        var active = Number(button.getAttribute('data-page')) === index;
                        button.classList.toggle('is-active', active);
                        if (active) {
                            button.setAttribute('aria-current', 'page');
                        } else {
                            button.removeAttribute('aria-current');
                        }
                    });
                    var prev = pager.querySelector('[data-dir="prev"]');
                    var nextButton = pager.querySelector('[data-dir="next"]');
                    if (prev) {
                        prev.disabled = index === 0;
                    }
                    if (nextButton) {
                        nextButton.disabled = index === pages.length - 1;
                    }
                }

                if (pager) {
                    pager.addEventListener('click', function (event) {
                        var button = event.target.closest('button');
                        if (!button || button.disabled) {
                            return;
                        }
                        if (button.hasAttribute('data-page')) {
                            go(Number(button.getAttribute('data-page')));
                        } else if (button.getAttribute('data-dir') === 'prev') {
                            go(index - 1);
                        } else if (button.getAttribute('data-dir') === 'next') {
                            go(index + 1);
                        }
                    });
                }

                root.addEventListener('keydown', function (event) {
                    if (pages.length < 2 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
                        return;
                    }
                    var target = event.target;
                    if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable)) {
                        return;
                    }
                    if (event.key === 'ArrowLeft' || event.key === 'Home') {
                        event.preventDefault();
                        go(event.key === 'Home' ? 0 : index - 1);
                    } else if (event.key === 'ArrowRight' || event.key === 'End') {
                        event.preventDefault();
                        go(event.key === 'End' ? pages.length - 1 : index + 1);
                    }
                });

                var startX = 0;
                var startY = 0;
                var tracking = false;
                viewport.addEventListener('touchstart', function (event) {
                    if (event.touches.length !== 1) {
                        tracking = false;
                        return;
                    }
                    startX = event.touches[0].clientX;
                    startY = event.touches[0].clientY;
                    tracking = true;
                }, { passive: true });
                viewport.addEventListener('touchend', function (event) {
                    if (!tracking || !event.changedTouches.length) {
                        return;
                    }
                    tracking = false;
                    var touch = event.changedTouches[0];
                    var deltaX = touch.clientX - startX;
                    var deltaY = touch.clientY - startY;
                    if (pages.length < 2 || Math.abs(deltaX) < 48 || Math.abs(deltaX) <= Math.abs(deltaY)) {
                        return;
                    }
                    go(deltaX < 0 ? index + 1 : index - 1);
                }, { passive: true });
                viewport.addEventListener('touchcancel', function () {
                    tracking = false;
                }, { passive: true });
            })();
        </script>
    @endif
</section>
