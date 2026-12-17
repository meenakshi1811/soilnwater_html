{{--
    A Back button: back to the previous page when the visitor came from this site, else to
    $fallback (a link opened directly, from outside, or after a form posted back to the same page).
    Optional: $class in place of the default look (Edu Exchange passes its own).
--}}
<a href="{{ $fallback }}" class="{{ $class ?? 'snw-back' }} js-snw-back" aria-label="Go back">
    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Back</span>
</a>

@once
    @push('styles')
        <style>
            .snw-back {
                display: inline-flex;
                flex: 0 0 auto;
                align-items: center;
                gap: 0.4rem;
                margin-right: 0.35rem;
                padding: 0.3rem 0.8rem;
                border: 1px solid #bbdfc7;
                border-radius: 999px;
                background: #fff;
                color: #166534;
                font-size: 0.82rem;
                font-weight: 600;
                line-height: 1.2;
                text-decoration: none;
                transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            }
            .snw-back:hover,
            .snw-back:focus-visible { border-color: #166534; background: #166534; color: #fff; }
            .snw-back i { font-size: 0.75rem; }
            .snw-back-line { margin-bottom: 0.75rem; }
        </style>
    @endpush
    @push('scripts')
        <script>
            document.addEventListener('click', function (event) {
                var link = event.target.closest('.js-snw-back');
                if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                var from = document.referrer;
                if (from && from.indexOf(window.location.origin + '/') === 0 && from !== window.location.href && window.history.length > 1) {
                    event.preventDefault();
                    window.history.back();
                }
            });
        </script>
    @endpush
@endonce
