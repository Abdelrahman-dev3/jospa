@php
use App\Models\GiftCard;
@endphp
@extends('backend.layouts.app')

@section('title')
{{ __('invoice.page_title') }}
@endsection

@push('after-styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --ink: #0f172a;
            --slate: #334155;
            --muted: #64748b;
            --paper: #f8fafc;
            --ice: #eef2f7;
            --gold: #fbbf24;
            --teal: #0ea5a4;
            --rose: #ef4444;
            --emerald: #22c55e;
            --shadow-1: 0 12px 30px rgba(15, 23, 42, 0.12);
            --shadow-2: 0 20px 50px rgba(15, 23, 42, 0.18);
        }

        .invoice-dashboard {
            border: 0;
            background: radial-gradient(1200px 400px at 20% -10%, rgba(14, 165, 164, 0.15), transparent 60%),
                        radial-gradient(1200px 500px at 90% -20%, rgba(251, 191, 36, 0.18), transparent 60%),
                        linear-gradient(180deg, #f9fbff 0%, #ffffff 100%);
        }

        .invoice-dashboard .card-body {
            font-family: "Space Grotesk", "Manrope", sans-serif;
            color: var(--ink);
        }

        .invoice-hero {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            padding: 28px;
            margin-bottom: 24px;
            color: #ffffff;
            background: linear-gradient(135deg, #0f172a 0%, #1f2937 45%, #0f766e 100%);
            box-shadow: var(--shadow-2);
        }

        .invoice-hero::after {
            content: "";
            position: absolute;
            inset: -80px -40px auto auto;
            width: 320px;
            height: 320px;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.4), transparent 60%);
            opacity: 0.8;
        }

        .invoice-hero h2 {
            font-family: "Playfair Display", serif;
            font-size: 30px;
            margin: 0 0 8px;
            letter-spacing: 0.3px;
        }

        .invoice-hero p {
            margin: 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .invoice-hero-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 18px;
            align-items: center;
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 14px;
            padding: 12px 14px;
            backdrop-filter: blur(6px);
        }

        .stat-label {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 6px;
        }

        .stat-value {
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
        }

        .invoice-filter {
            background: #ffffff;
            border-radius: 16px;
            padding: 16px;
            box-shadow: var(--shadow-1);
            margin-bottom: 22px;
        }

        .invoice-filter .form-control {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            font-weight: 600;
        }

        .invoice-filter .btn {
            border-radius: 12px;
            font-weight: 700;
        }

        .invoice-list {
            display: grid;
            gap: 14px;
        }

        .invoice-card {
            position: relative;
            border-radius: 18px;
            padding: 18px 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: var(--shadow-1);
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            animation: cardRise 0.45s ease both;
        }

        .invoice-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-2);
        }

        .invoice-card-header {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr 0.5fr;
            gap: 12px;
            align-items: center;
        }

        .invoice-id {
            font-size: 12px;
            font-weight: 700;
            color: var(--teal);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .invoice-customer {
            font-size: 18px;
            font-weight: 700;
        }

        .invoice-meta {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
        }

        .invoice-total {
            text-align: right;
        }

        .invoice-total .amount {
            font-size: 20px;
            font-weight: 700;
        }

        .invoice-total .label {
            font-size: 11px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .invoice-toggle {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .invoice-toggle .arrow {
            display: inline-flex;
            width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--ice);
            color: var(--ink);
            transition: transform 0.2s ease;
        }

        .invoice-card.is-open .invoice-toggle .arrow {
            transform: rotate(180deg);
        }

        .invoice-details {
            max-height: 0;
            opacity: 0;
            overflow: hidden;
            transition: max-height 0.35s ease, opacity 0.25s ease;
        }

        .invoice-details.is-open {
            max-height: 3000px;
            opacity: 1;
            margin-top: 16px;
        }

        .invoice-detail-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-top: 12px;
        }

        .detail-card {
            background: var(--paper);
            border-radius: 16px;
            padding: 16px;
            border: 1px solid #e2e8f0;
        }

        .detail-card h5 {
            margin: 0 0 12px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--slate);
        }

        .line-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-top: 1px dashed #e2e8f0;
        }

        .line-item:first-of-type {
            border-top: 0;
            padding-top: 0;
        }

        .line-title {
            font-weight: 600;
            color: var(--ink);
        }

        .line-meta {
            font-size: 12px;
            color: var(--muted);
        }

        .line-amount {
            font-weight: 700;
            color: var(--ink);
        }

        .chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 8px 0 0;
            padding: 0;
            list-style: none;
        }

        .chip {
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(14, 165, 164, 0.12);
            color: #0f766e;
            font-size: 12px;
            font-weight: 600;
        }

        .invoice-summary {
            margin-top: 16px;
            padding: 14px;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-top: 1px dashed #e2e8f0;
            font-size: 14px;
        }

        .summary-row:first-of-type {
            border-top: 0;
        }

        .summary-row strong {
            color: var(--ink);
        }

        .summary-row.total {
            font-size: 16px;
            font-weight: 700;
            border-top: 1px solid #e2e8f0;
            margin-top: 8px;
            padding-top: 10px;
        }

        .delete-invoice {
            border-radius: 10px;
        }

        .invoice-empty {
            padding: 30px;
            text-align: center;
            color: var(--muted);
            background: #ffffff;
            border-radius: 16px;
            border: 1px dashed #cbd5f5;
        }

        @keyframes cardRise {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 992px) {
            .invoice-hero-grid {
                grid-template-columns: 1fr;
            }
            .invoice-card-header {
                grid-template-columns: 1fr;
                text-align: left;
            }
            .invoice-total,
            .invoice-toggle {
                justify-content: flex-start;
                text-align: left;
            }
            .invoice-detail-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ===== فلاتر متقدمة ===== */
        .filter-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate);
            margin-bottom: 4px;
            display: block;
        }
        .invoice-filter .form-control,
        .invoice-filter select {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            font-size: 13px;
            padding: 7px 10px;
        }
        .invoice-filter select {
            cursor: pointer;
        }
        .btn-export {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #fff;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.2s ease;
        }
        .btn-export:hover {
            opacity: 0.88;
            color: #fff;
        }
    </style>
@endpush

@section('content')
@php
    // الإحصائيات محسوبة على جميع النتائج المطابقة للفلاتر (وليس الصفحة الحالية فقط)
    $invoiceCount = $stats['count'];
    $totalRevenue = $stats['revenue'];
    $totalDiscount = $stats['discount'];
    $totalTax = $stats['tax'];
@endphp
<div class="card invoice-dashboard">
    <div class="card-body">
        <div class="invoice-hero">
            <div class="invoice-hero-grid">
                <div>
                    <h2>{{ __('invoice.page_title') }}</h2>
                    <p>{{ __('invoice.hero_subtitle') }}</p>
                </div>
                <div class="hero-stats">
                    <div class="stat-card">
                        <div class="stat-label">{{ __('invoice.invoices') }}</div>
                        <div class="stat-value">{{ number_format($invoiceCount) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('invoice.revenue') }}</div>
                        <div class="stat-value">{{ number_format($totalRevenue, 2) }} {{ __('invoice.currency') }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('invoice.discounts') }}</div>
                        <div class="stat-value">{{ number_format($totalDiscount, 2) }} {{ __('invoice.currency') }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('invoice.tax_service') }}</div>
                        <div class="stat-value">{{ number_format($totalTax, 2) }} {{ __('invoice.currency') }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ======= Ù†Ù…ÙˆØ°Ø¬ Ø§Ù„ÙÙ„Ø§ØªØ± Ø§Ù„Ù…ØªÙ‚Ø¯Ù…Ø© ======= --}}
        <form method="GET" action="" id="filterForm" class="invoice-filter">
            <input type="hidden" name="per_page" id="filterPerPage" value="{{ $perPage }}">
            {{-- صف 1: بحث أساسي --}}
            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.invoice_number') }}</label>
                    <input type="number" name="invoice_id" class="form-control" placeholder="{{ __('invoice.invoice_number_ph') }}" value="{{ request('invoice_id') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.customer_name') }}</label>
                    <input type="text" name="customer_name" class="form-control" placeholder="{{ __('invoice.customer_name') }}" value="{{ request('customer_name') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.mobile') }}</label>
                    <input type="text" name="mobile" class="form-control" placeholder="05xxxxxxxx" value="{{ request('mobile') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.specific_date') }}</label>
                    <input type="date" name="date" class="form-control" value="{{ request('date') }}">
                </div>
            </div>
            {{-- صف 2: نطاق التاريخ والمبلغ --}}
            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.date_from') }}</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.date_to') }}</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.min_total') }}</label>
                    <input type="number" step="0.01" name="min_total" class="form-control" placeholder="0.00" value="{{ request('min_total') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.max_total') }}</label>
                    <input type="number" step="0.01" name="max_total" class="form-control" placeholder="9999.00" value="{{ request('max_total') }}">
                </div>
            </div>
            {{-- صف 3: فلاتر متنوعة --}}
            <div class="row g-2 mb-3">
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.payment_method') }}</label>
                    <select name="payment_method" class="form-control">
                        <option value="">{{ __('invoice.all_option') }}</option>
                        <option value="card"   {{ request('payment_method') === 'card'   ? 'selected' : '' }}>{{ __('invoice.pm_card') }}</option>
                        <option value="cash"   {{ request('payment_method') === 'cash'   ? 'selected' : '' }}>{{ __('invoice.pm_cash') }}</option>
                        <option value="wallet" {{ request('payment_method') === 'wallet' ? 'selected' : '' }}>{{ __('invoice.pm_wallet') }}</option>
                        <option value="tabby"  {{ request('payment_method') === 'tabby'  ? 'selected' : '' }}>{{ __('invoice.pm_tabby') }}</option>
                        <option value="tamara" {{ request('payment_method') === 'tamara' ? 'selected' : '' }}>{{ __('invoice.pm_tamara') }}</option>
                        <option value="urpay"  {{ request('payment_method') === 'urpay'  ? 'selected' : '' }}>{{ __('invoice.pm_urpay') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.invoice_type') }}</label>
                    <select name="invoice_type" class="form-control">
                        <option value="">{{ __('invoice.all_option') }}</option>
                        <option value="booking" {{ request('invoice_type') === 'booking' ? 'selected' : '' }}>{{ __('invoice.type_booking') }}</option>
                        <option value="gift"    {{ request('invoice_type') === 'gift'    ? 'selected' : '' }}>{{ __('invoice.type_gift') }}</option>
                        <option value="product" {{ request('invoice_type') === 'product' ? 'selected' : '' }}>{{ __('invoice.type_product') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.min_discount') }}</label>
                    <input type="number" step="0.01" name="min_discount" class="form-control" placeholder="0.00" value="{{ request('min_discount') }}">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">
                        <i class="fas fa-users" style="color:var(--teal);margin-inline-end:4px;"></i>
                        {{ __('invoice.top_customers') }}
                    </label>
                    <input type="number" min="1" name="min_invoices_count" class="form-control" placeholder="{{ __('invoice.top_customers_ph') }}" value="{{ request('min_invoices_count') }}">
                </div>
            </div>
            {{-- صف 4: خيارات الترتيب والأزرار --}}
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="filter-label">{{ __('invoice.sort_by') }}</label>
                    <select name="sort_by" class="form-control">
                        <option value="created_at"              {{ request('sort_by') === 'created_at'              ? 'selected' : '' }}>{{ __('invoice.sort_created_at') }}</option>
                        <option value="customer_invoices_count" {{ request('sort_by') === 'customer_invoices_count' ? 'selected' : '' }}>{{ __('invoice.sort_customer_count') }}</option>
                        <option value="final_total"             {{ request('sort_by') === 'final_total'             ? 'selected' : '' }}>{{ __('invoice.sort_total') }}</option>
                        <option value="discount_amount"         {{ request('sort_by') === 'discount_amount'         ? 'selected' : '' }}>{{ __('invoice.sort_discount') }}</option>
                        <option value="id"                      {{ request('sort_by') === 'id'                      ? 'selected' : '' }}>{{ __('invoice.sort_id') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label">{{ __('invoice.direction') }}</label>
                    <select name="sort_dir" class="form-control">
                        <option value="desc" {{ request('sort_dir', 'desc') === 'desc' ? 'selected' : '' }}>{{ __('invoice.dir_desc') }}</option>
                        <option value="asc"  {{ request('sort_dir') === 'asc'  ? 'selected' : '' }}>{{ __('invoice.dir_asc') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="filter-label">{{ __('invoice.has_coupon') }}</label>
                    <select name="has_coupon" class="form-control">
                        <option value="">{{ __('invoice.all') }}</option>
                        <option value="1" {{ request('has_coupon') === '1' ? 'selected' : '' }}>{{ __('invoice.with_coupon') }}</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2 align-items-center justify-content-end flex-wrap">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-search me-1"></i>{{ __('messages.search') }}
                    </button>
                    <button type="button" id="resetButton" class="btn btn-secondary px-3">
                        <i class="fas fa-undo me-1"></i>{{ __('messages.reset') }}
                    </button>
                    @hasPermission('view_invoice')
                    <a href="{{ route('app.invoice.export') . '?' . http_build_query(request()->except(['_token', 'page', 'per_page'])) }}"
                       class="btn btn-export px-4"
                       title="{{ __('invoice.export_title') }}">
                        <i class="fas fa-file-excel me-1"></i> {{ __('invoice.export_excel') }}
                    </a>
                    @endhasPermission
                </div>
            </div>
        </form>

        <div class="invoice-list">
            @forelse($invoices as $invoice)
                @php
                    $cartIds = $invoice->cart_ids;
                    
                    if (is_string($cartIds)) {
                        $cartIds = json_decode($cartIds, true);
                        if (is_string($cartIds)) $cartIds = json_decode($cartIds, true);
                    }
                    $cartIds = is_array($cartIds) ? $cartIds : [];
                    $bookings = Modules\Booking\Models\Booking::whereIn('id', $cartIds)
                        ->with('services.employee', 'branch')
                        ->get();
                    $giftIds = $invoice->gift_ids ?? [];
                    if (is_string($giftIds)) {
                        $giftIds = json_decode($giftIds, true);
                        if (is_string($giftIds)) $giftIds = json_decode($giftIds, true); 
                    }
                    $bookingsGift = GiftCard::whereIn('id', $giftIds)->get();
                    $productItems = $invoice->product_items;
                    $couponCode = $invoice->coupon_code ?? null;
                    $couponAmount = (float) ($invoice->coupon_discount_amount ?? 0);
                    $serviceDiscountAmount = (float) $bookings->sum(fn ($booking) =>
                        $booking->services->sum(fn ($service) => (float) ($service->discount_amount ?? 0))
                    );
                    $gatewayAmount = (float) ($invoice->payment_gateway_discount_amount ?? 0);
                    $gatewayLabel = $invoice->payment_gateway_discount_label
                        ?: ($invoice->payment_gateway_discount_method ? ucfirst($invoice->payment_gateway_discount_method) : null);
                    $couponLabel = $couponCode ?: ($couponAmount > 0 ? __('invoice.coupon_applied') : '---');
                @endphp

                <div class="invoice-card" id="invoice-card-{{ $invoice->id }}" onclick="toggleInvoiceDetails({{ $invoice->id }})">
                    <div class="invoice-card-header">
                        <div>
                            <div class="invoice-id">INV-{{ $invoice->id }}</div>
                            <div class="invoice-customer">{{ $invoice->user->first_name }} {{ $invoice->user->last_name }}</div>
                            <div class="invoice-meta">{{ $invoice->created_at->format('Y-m-d H:i') }}</div>
                        </div>
                        <div class="invoice-total">
                            <div class="amount">{{ number_format($invoice->display_total, 2) }} {{ __('invoice.currency') }}</div>
                            <div class="label">{{ __('messages.total') }}</div>
                        </div>
                        <div class="invoice-toggle">
                            <span>{{ __('invoice.details') }}</span>
                            <span class="arrow">&#9660;</span>
                        </div>
                    </div>
                </div>

                <div id="invoice-details-{{ $invoice->id }}" class="invoice-details">
                    <div class="d-flex justify-content-end">
                        @hasPermission('delete_invoice')
                            <a href="{{ route('invoices.destroy', $invoice->id) }}" class="btn btn-soft-danger btn-sm delete-invoice" title="{{ __('messages.delete') }}">
                                <i class="fas fa-trash"></i>
                            </a>
                        @endhasPermission
                    </div>

                    <div class="invoice-detail-grid">
                        <div class="detail-card">
                            <h5>{{ __('messages.bookings') }}</h5>
                            @forelse($bookings as $booking)
                                @foreach($booking->services as $service)
                                    @php
                                        $price = (float) ($service->service_price ?? 0);
                                        $discount = (float) ($service->discount_amount ?? 0);
                                        $net = max($price - $discount, 0);
                                        $employeeName = trim(($service->employee->full_name ?? '') . ' ' . ($service->employee->last_name ?? ''));
                                    @endphp
                                    <div class="line-item">
                                        <div>
                                            <div class="line-title">{{ $service->service_name ?? __('messages.booking_id') }}</div>
                                            <div class="line-meta">
                                                #{{ $booking->id }} | {{ $booking->branch->name ?? '-' }} | {{ $employeeName ?: '-' }}
                                            </div>
                                        </div>
                                        <div class="line-amount">
                                            {{ number_format($price, 2) }} {{ __('invoice.currency') }}
                                            @if($discount > 0)
                                                <div class="line-meta">{{ __('invoice.after_service_discount') }}: {{ number_format($net, 2) }} {{ __('invoice.currency') }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @empty
                                <div class="line-meta">{{ __('invoice.no_bookings') }}</div>
                            @endforelse
                        </div>

                        <div class="detail-card">
                            <h5>{{ __('messages.gift_cards_list') }}</h5>
                            @forelse($bookingsGift as $gift)
                                <div class="line-item">
                                    <div>
                                        <div class="line-title">{{ $gift->sender_name }} -> {{ $gift->recipient_name }}</div>
                                        <div class="line-meta">{{ $gift->sender_phone }} | {{ $gift->recipient_phone }}</div>
                                        <div class="line-meta">{{ __('invoice.delivery_method') }}: {{ in_array($gift->delivery_method, ['electronic_card', 'email'], true) ? __('messagess.email_delivery') : __('messagess.traditional_gift_card') }}</div>
                                        @php
                                            $packageIds = json_decode($gift->package_ids, true);
                                        @endphp
                                        @if(!empty($gift->services_list))
                                            <ul class="chip-list">
                                                @foreach($gift->services_list as $service)
                                                    <li class="chip">{{ $service->name }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if(!empty($packageIds))
                                            <ul class="chip-list">
                                                @foreach($packageIds as $packageId)
                                                    @php
                                                        $package = Modules\Package\Models\Package::find($packageId);
                                                    @endphp
                                                    @if($package)
                                                        <li class="chip">{{ $package->name }}</li>
                                                    @endif
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                    <div class="line-amount">{{ number_format($gift->subtotal ?? 0, 2) }} {{ __('invoice.currency') }}</div>
                                </div>
                            @empty
                                <div class="line-meta">{{ __('invoice.no_gift_cards') }}</div>
                            @endforelse
                        </div>

                        <div class="detail-card">
                            <h5>{{ __('invoice.products') }}</h5>
                            @forelse($productItems as $item)
                                @php
                                    $product = $item->product;
                                    $qty = (int) ($item->qty ?? 0);
                                    $unit = (float) ($item->unit_price ?? 0);
                                    $total = (float) ($item->total_price ?? ($unit * $qty));
                                @endphp
                                <div class="line-item">
                                    <div>
                                        <div class="line-title">{{ $product->name ?? __('invoice.product') }}</div>
                                        <div class="line-meta">{{ __('invoice.qty') }}: {{ $qty }} | {{ __('invoice.unit') }}: {{ number_format($unit, 2) }} {{ __('invoice.currency') }}</div>
                                    </div>
                                    <div class="line-amount">{{ number_format($total, 2) }} {{ __('invoice.currency') }}</div>
                                </div>
                            @empty
                                <div class="line-meta">{{ __('invoice.no_products') }}</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="invoice-summary">
                        <div class="summary-row">
                            <div>{{ __('messagess.coupon_code') }}</div>
                            <div>{{ $couponLabel }}</div>
                        </div>
                        @if($serviceDiscountAmount > 0)
                            <div class="summary-row">
                                <div>{{ __('invoice.service_discount') }}</div>
                                <div style="color: var(--rose);">- {{ number_format($serviceDiscountAmount, 2) }} {{ __('invoice.currency') }}</div>
                            </div>
                        @endif
                        @if($gatewayAmount > 0)
                            <div class="summary-row">
                                <div>{{ __('invoice.gateway_discount') }}{{ $gatewayLabel ? ' (' . $gatewayLabel . ')' : '' }}</div>
                                <div style="color: var(--rose);">- {{ number_format($gatewayAmount, 2) }} {{ __('invoice.currency') }}</div>
                            </div>
                        @endif
                        @if(($invoice->gift_amount ?? 0) > 0 || !empty($invoice->gift_code))
                            <div class="summary-row">
                                <div>{{ __('messages.gift_card_code') }}</div>
                                <div>{{ $invoice->gift_code ?: '---' }}</div>
                            </div>
                            <div class="summary-row">
                                <div>{{ __('messages.gift_card_amount') }}</div>
                                <div style="color: var(--teal);">{{ number_format($invoice->gift_amount ?? 0, 2) }} {{ __('invoice.currency') }}</div>
                            </div>
                        @endif
                        <div class="summary-row">
                            <div>{{ __('messages.invoice_discount') }}</div>
                            <div style="color: var(--rose);">- {{ number_format(max((float) $invoice->discount_amount - $gatewayAmount, 0), 2) }} {{ __('invoice.currency') }}</div>
                        </div>
                        <div class="summary-row">
                            <div>{{ __('invoice.tax_service') }}</div>
                            <div style="color: var(--emerald);">{{ number_format($invoice->taxs_service, 2) }} {{ __('invoice.currency') }}</div>
                        </div>
                        <div class="summary-row total">
                            <div>{{ __('messages.total') }}</div>
                            <div>{{ number_format($invoice->display_total, 2) }} {{ __('invoice.currency') }}</div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="invoice-empty">{{ __('invoice.no_invoices') }}</div>
            @endforelse
        </div>

        @include('backend.invoice.partials.pagination', ['paginator' => $invoices, 'perPage' => $perPage, 'perPageOptions' => $perPageOptions])
    </div>
</div>
<script>
    document.getElementById('resetButton').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        form.querySelectorAll('input:not([name="per_page"])').forEach(function (el) { el.value = ''; });
        form.querySelectorAll('select').forEach(function (el) { el.selectedIndex = 0; });
        form.submit();
    });

    function toggleInvoiceDetails(id) {
        const detailsDiv = document.getElementById(`invoice-details-${id}`);
        const card = document.getElementById(`invoice-card-${id}`);
        if (!detailsDiv || !card) return;
        detailsDiv.classList.toggle('is-open');
        card.classList.toggle('is-open');
    }
</script>

@endsection
