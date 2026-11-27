{{--
    شريط تنقل صفحات الفواتير (Server-side pagination).
    المتغيرات: $paginator (LengthAwarePaginator), $perPage (int), $perPageOptions (array)
--}}
@php
    $current  = $paginator->currentPage();
    $last     = $paginator->lastPage();
    $window   = 2; // عدد الصفحات المعروضة حول الصفحة الحالية

    // بناء قائمة الصفحات مع "..." عند وجود عدد كبير من الصفحات
    $pages = [];
    if ($last <= 7) {
        $pages = range(1, $last);
    } else {
        $start = max(2, $current - $window);
        $end   = min($last - 1, $current + $window);

        // إبقاء عدد الأزرار ثابتاً قرب البداية والنهاية
        if ($current <= 1 + $window + 1) {
            $start = 2;
            $end   = max($end, 2 + $window * 2);
        }
        if ($current >= $last - $window - 1) {
            $end   = $last - 1;
            $start = min($start, $last - 1 - $window * 2);
        }

        $pages[] = 1;
        if ($start > 2) {
            $pages[] = '...';
        }
        foreach (range($start, $end) as $p) {
            $pages[] = $p;
        }
        if ($end < $last - 1) {
            $pages[] = '...';
        }
        $pages[] = $last;
    }
@endphp

@if($paginator->total() > 0)
<nav class="invoice-pagination" aria-label="{{ __('invoice.pagination_nav') }}">
    <div class="invoice-pagination__length">
        <label for="invoicePerPage">{{ __('invoice.pagination_show') }}</label>
        <select id="invoicePerPage" class="invoice-pagination__select">
            @foreach($perPageOptions as $option)
                <option value="{{ $option }}"
                        data-url="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => null]) }}"
                        {{ (int) $perPage === (int) $option ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
        <span>{{ __('invoice.pagination_entries') }}</span>
    </div>

    <div class="invoice-pagination__info">
        {{ __('invoice.pagination_showing', [
            'from'  => number_format($paginator->firstItem() ?? 0),
            'to'    => number_format($paginator->lastItem() ?? 0),
            'total' => number_format($paginator->total()),
        ]) }}
    </div>

    <ul class="invoice-pagination__pages">
        {{-- السابق --}}
        @if($paginator->onFirstPage())
            <li><span class="invoice-page invoice-page--nav is-disabled" aria-disabled="true">
                <i class="fas fa-chevron-left invoice-page__arrow"></i>{{ __('invoice.pagination_prev') }}
            </span></li>
        @else
            <li><a class="invoice-page invoice-page--nav" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                <i class="fas fa-chevron-left invoice-page__arrow"></i>{{ __('invoice.pagination_prev') }}
            </a></li>
        @endif

        @foreach($pages as $page)
            @if($page === '...')
                <li><span class="invoice-page invoice-page--dots">&hellip;</span></li>
            @elseif($page === $current)
                <li><span class="invoice-page is-active" aria-current="page">{{ number_format($page) }}</span></li>
            @else
                <li><a class="invoice-page" href="{{ $paginator->url($page) }}">{{ number_format($page) }}</a></li>
            @endif
        @endforeach

        {{-- التالي --}}
        @if($paginator->hasMorePages())
            <li><a class="invoice-page invoice-page--nav" href="{{ $paginator->nextPageUrl() }}" rel="next">
                {{ __('invoice.pagination_next') }}<i class="fas fa-chevron-right invoice-page__arrow"></i>
            </a></li>
        @else
            <li><span class="invoice-page invoice-page--nav is-disabled" aria-disabled="true">
                {{ __('invoice.pagination_next') }}<i class="fas fa-chevron-right invoice-page__arrow"></i>
            </span></li>
        @endif
    </ul>
</nav>

<style>
    .invoice-pagination {
        --jp-gold: #BF9456;
        --jp-gold-dark: #a87e43;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px 20px;
        margin-top: 22px;
        padding: 14px 18px;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: var(--shadow-1, 0 12px 30px rgba(15, 23, 42, 0.12));
        font-size: 13px;
        color: var(--slate, #334155);
    }
    .invoice-pagination__length {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        order: 1;
    }
    .invoice-pagination__select {
        min-width: 70px;
        padding: 6px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background-color: #fff;
        font-weight: 700;
        color: var(--ink, #0f172a);
        cursor: pointer;
        transition: border-color .2s ease, box-shadow .2s ease;
    }
    .invoice-pagination__select:focus {
        outline: none;
        border-color: var(--jp-gold);
        box-shadow: 0 0 0 3px rgba(191, 148, 86, .2);
    }
    .invoice-pagination__info {
        color: var(--muted, #64748b);
        font-weight: 500;
        order: 2;
    }
    .invoice-pagination__pages {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        list-style: none;
        margin: 0;
        padding: 0;
        order: 3;
        margin-inline-start: auto;
    }
    .invoice-page {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-width: 36px;
        height: 36px;
        padding: 0 10px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
        color: var(--slate, #334155);
        font-weight: 600;
        text-decoration: none;
        transition: background .2s ease, color .2s ease, border-color .2s ease, transform .2s ease;
        user-select: none;
    }
    a.invoice-page:hover {
        border-color: var(--jp-gold);
        color: var(--jp-gold-dark);
        background: rgba(191, 148, 86, .08);
        transform: translateY(-1px);
    }
    .invoice-page.is-active {
        background: var(--jp-gold);
        border-color: var(--jp-gold);
        color: #fff;
        box-shadow: 0 6px 16px rgba(191, 148, 86, .35);
        cursor: default;
    }
    .invoice-page.is-disabled {
        opacity: .45;
        cursor: not-allowed;
        background: #f8fafc;
    }
    .invoice-page--dots {
        border-color: transparent;
        background: transparent;
        min-width: 24px;
        padding: 0 2px;
        cursor: default;
    }
    .invoice-page__arrow {
        font-size: 10px;
    }
    [dir="rtl"] .invoice-page__arrow {
        transform: scaleX(-1);
    }

    @media (max-width: 768px) {
        .invoice-pagination {
            justify-content: center;
            text-align: center;
            padding: 12px;
        }
        .invoice-pagination__info {
            order: 1;
            width: 100%;
        }
        .invoice-pagination__length {
            order: 2;
        }
        .invoice-pagination__pages {
            order: 3;
            width: 100%;
            justify-content: center;
            margin-inline-start: 0;
        }
        .invoice-page {
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
        }
    }
</style>

<script>
    (function () {
        var select = document.getElementById('invoicePerPage');
        if (!select) return;
        select.addEventListener('change', function () {
            var option = select.options[select.selectedIndex];
            var hidden = document.getElementById('filterPerPage');
            if (hidden) hidden.value = select.value;
            window.location.href = option.getAttribute('data-url');
        });
    })();
</script>
@endif
