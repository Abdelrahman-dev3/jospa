<?php

namespace App\Http\Controllers\Backend;

use App\Exports\InvoicesExport;
use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Booking\Models\BookingService;
use Modules\Product\Models\OrderItem;

class InvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_invoice')->only(['index']);
        $this->middleware('permission:delete_invoice')->only(['destroy']);
    }

    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public function index(Request $request)
    {
        $module_action = 'List';
        $module_title  = 'Invoice Cards';

        $perPage = (int) $request->get('per_page', self::PER_PAGE_OPTIONS[0]);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        // استعلام الفلاتر الأساسي (بدون ترتيب) — يُستخدم للإحصائيات وللصفحة الحالية
        $filteredQuery = Invoice::query();
        $this->applyFilters($filteredQuery, $request);

        // الإحصائيات تُحسب على جميع النتائج المطابقة للفلاتر وليس الصفحة الحالية فقط
        $stats = $this->calculateStats(clone $filteredQuery);

        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = in_array(strtolower($request->get('sort_dir', 'desc')), ['asc', 'desc']) ? strtolower($request->get('sort_dir', 'desc')) : 'desc';

        $query = (clone $filteredQuery)->with('user');

        if ($sortBy === 'customer_invoices_count') {
            $query->orderBy(
                Invoice::query()
                    ->from('invoices as invoice_counts')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('invoice_counts.user_id', 'invoices.user_id'),
                $sortDir
            );
        } elseif (in_array($sortBy, ['final_total', 'discount_amount', 'id'])) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('created_at', $sortDir);
        }

        // ترتيب ثانوي ثابت حتى لا تتكرر أو تختفي فواتير بين الصفحات
        if ($sortBy !== 'id') {
            $query->orderBy('id', $sortDir);
        }

        $invoices = $query->paginate($perPage)->withQueryString();

        // إذا كانت الصفحة المطلوبة بعد آخر صفحة، انتقل إلى آخر صفحة مع الحفاظ على الفلاتر
        if ($invoices->isEmpty() && $invoices->currentPage() > 1 && $invoices->total() > 0) {
            return redirect()->to($invoices->url($invoices->lastPage()));
        }

        $pageTotals = $this->resolveDisplayTotals($invoices->getCollection());
        $invoices->getCollection()->each(function (Invoice $invoice) use ($pageTotals) {
            $invoice->setAttribute('display_total', $pageTotals[$invoice->id] ?? (float) ($invoice->final_total ?? 0));
        });

        $perPageOptions = self::PER_PAGE_OPTIONS;

        return view('backend.invoice.index_datatable', compact('module_action', 'invoices', 'module_title', 'stats', 'perPage', 'perPageOptions'));
    }

    /**
     * إحصائيات جميع الفواتير المطابقة للفلاتر (تُعالج على دفعات لتوفير الذاكرة).
     */
    private function calculateStats(\Illuminate\Database\Eloquent\Builder $query): array
    {
        $stats = ['count' => 0, 'revenue' => 0.0, 'discount' => 0.0, 'tax' => 0.0];

        $query->setEagerLoads([])
            ->select(['id', 'final_total', 'discount_amount', 'taxs_service', 'cart_ids', 'gift_ids', 'product_ids'])
            ->chunkById(1000, function ($chunk) use (&$stats) {
                $totals = $this->resolveDisplayTotals($chunk);
                foreach ($chunk as $invoice) {
                    $stats['count']++;
                    $stats['revenue']  += $totals[$invoice->id] ?? (float) ($invoice->final_total ?? 0);
                    $stats['discount'] += (float) ($invoice->discount_amount ?? 0);
                    $stats['tax']      += (float) ($invoice->taxs_service ?? 0);
                }
            });

        return $stats;
    }

    /**
     * يحسب الإجمالي المعروض لمجموعة فواتير باستعلامات مجمّعة
     * (3 استعلامات لكل دفعة بدلاً من استعلامات لكل فاتورة).
     *
     * @return array<int, float> invoice_id => display_total
     */
    private function resolveDisplayTotals(\Illuminate\Support\Collection $invoices): array
    {
        $bookingIdsByInvoice = [];
        $giftIdsByInvoice    = [];
        $groupIdsByInvoice   = [];

        foreach ($invoices as $invoice) {
            $bookingIdsByInvoice[$invoice->id] = array_values(array_unique($this->normalizeIds($invoice->cart_ids ?? [])));
            $giftIdsByInvoice[$invoice->id]    = array_values(array_unique($this->normalizeIds($invoice->gift_ids ?? [])));
            $groupIdsByInvoice[$invoice->id]   = array_values(array_unique($this->normalizeIds($invoice->product_ids ?? [])));
        }

        $allBookingIds = array_values(array_unique(array_merge([], ...array_values($bookingIdsByInvoice))));
        $allGiftIds    = array_values(array_unique(array_merge([], ...array_values($giftIdsByInvoice))));
        $allGroupIds   = array_values(array_unique(array_merge([], ...array_values($groupIdsByInvoice))));

        $bookingSubtotals = empty($allBookingIds) ? collect() : BookingService::query()
            ->whereIn('booking_id', $allBookingIds)
            ->groupBy('booking_id')
            ->selectRaw('booking_id, SUM(GREATEST(COALESCE(service_price, 0) - COALESCE(discount_amount, 0), 0)) as subtotal')
            ->pluck('subtotal', 'booking_id');

        $giftSubtotals = empty($allGiftIds) ? collect() : GiftCard::query()
            ->whereIn('id', $allGiftIds)
            ->pluck('subtotal', 'id');

        $groupSubtotals = empty($allGroupIds) ? collect() : OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.order_group_id', $allGroupIds)
            ->groupBy('orders.order_group_id')
            ->selectRaw('orders.order_group_id as group_id, SUM(COALESCE(order_items.total_price, COALESCE(order_items.unit_price, 0) * COALESCE(order_items.qty, 1))) as subtotal')
            ->pluck('subtotal', 'group_id');

        $totals = [];
        foreach ($invoices as $invoice) {
            $subtotal = 0.0;
            foreach ($bookingIdsByInvoice[$invoice->id] as $id) {
                $subtotal += (float) ($bookingSubtotals[$id] ?? 0);
            }
            foreach ($giftIdsByInvoice[$invoice->id] as $id) {
                $subtotal += (float) ($giftSubtotals[$id] ?? 0);
            }
            foreach ($groupIdsByInvoice[$invoice->id] as $id) {
                $subtotal += (float) ($groupSubtotals[$id] ?? 0);
            }

            $storedTotal = (float) ($invoice->final_total ?? 0);

            if ($subtotal <= 0) {
                $totals[$invoice->id] = $storedTotal;
                continue;
            }

            $computedTotal = max(
                $subtotal + (float) ($invoice->taxs_service ?? 0) - (float) ($invoice->discount_amount ?? 0),
                0
            );

            $totals[$invoice->id] = max($storedTotal, $computedTotal);
        }

        return $totals;
    }

    public function export(Request $request)
    {
        $this->middleware('permission:view_invoice');

        $filters = $request->only([
            'invoice_id',
            'customer_name',
            'mobile',
            'date',
            'date_from',
            'date_to',
            'payment_method',
            'has_coupon',
            'min_total',
            'max_total',
            'min_discount',
            'invoice_type',
            'min_invoices_count',
            'sort_by',
            'sort_dir',
        ]);

        $fileName = 'invoices_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new InvoicesExport($filters), $fileName);
    }

    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->delete();

        return redirect()->back()->with('success', __('messages.deleted_successfully'));
    }

    /**
     * Apply all search/filter conditions to the given query.
     */
    private function applyFilters(\Illuminate\Database\Eloquent\Builder $query, Request $request): void
    {
        // رقم الفاتورة
        if ($request->filled('invoice_id')) {
            $query->where('id', $request->invoice_id);
        }

        // اسم العميل
        if ($request->filled('customer_name')) {
            $search = '%' . $request->customer_name . '%';
            $query->whereHas('user', function ($q) use ($search) {
                $q->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$search]);
            });
        }

        // الجوال
        if ($request->filled('mobile')) {
            $mobile = $request->mobile;
            $mobile = strtr($mobile, [
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            ]);

            $candidates = \App\Support\SaudiPhoneNumber::lookupDigits($mobile);
            if (!empty($candidates)) {
                $query->whereHas('user', fn($q) => $q->whereIn('mobile', $candidates));
            } else {
                $query->whereHas('user', function ($q) use ($mobile) {
                    $q->where('mobile', 'like', '%' . $mobile . '%');
                    if (str_starts_with($mobile, '+')) {
                        $q->orWhere('mobile', 'like', '%' . substr($mobile, 1) . '%');
                    }
                    if (str_starts_with($mobile, '05')) {
                        $suffix = substr($mobile, 1);
                        $q->orWhere('mobile', 'like', '%+966' . $suffix . '%')
                          ->orWhere('mobile', 'like', '%966' . $suffix . '%');
                    }
                });
            }
        }

        // تاريخ محدد
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // من تاريخ
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        // إلى تاريخ
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // طريقة الدفع
        if ($request->filled('payment_method')) {
            $pm = $request->payment_method;
            $query->where('payment_method', 'like', '%' . $pm . '%');
        }

        // فلتر الكوبون
        if ($request->filled('has_coupon') && $request->has_coupon === '1') {
            $query->whereNotNull('coupon_code')->where('coupon_code', '!=', '');
        }

        // الحد الأدنى للإجمالي
        if ($request->filled('min_total')) {
            $query->where('final_total', '>=', (float) $request->min_total);
        }

        // الحد الأقصى للإجمالي
        if ($request->filled('max_total')) {
            $query->where('final_total', '<=', (float) $request->max_total);
        }

        // الحد الأدنى للخصم
        if ($request->filled('min_discount')) {
            $query->where('discount_amount', '>=', (float) $request->min_discount);
        }

        // نوع الفاتورة
        if ($request->filled('invoice_type')) {
            switch ($request->invoice_type) {
                case 'booking':
                    $query->whereNotNull('cart_ids')
                          ->where('cart_ids', '!=', '[]')
                          ->where('cart_ids', '!=', 'null');
                    break;
                case 'gift':
                    $query->whereNotNull('gift_ids')
                          ->where('gift_ids', '!=', '[]')
                          ->where('gift_ids', '!=', 'null');
                    break;
                case 'product':
                    $query->whereNotNull('product_ids')
                          ->where('product_ids', '!=', '[]')
                          ->where('product_ids', '!=', 'null');
                    break;
            }
        }

        // العملاء الذين لديهم أكثر من عدد معين من الفواتير
        if ($request->filled('min_invoices_count')) {
            $minCount = (int) $request->min_invoices_count;
            $userIds = Invoice::select('user_id')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) >= ?', [$minCount])
                ->pluck('user_id');
            $query->whereIn('user_id', $userIds);
        }
    }

    private function normalizeIds(array|string|null $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, fn ($item) => $item !== null && $item !== ''));
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded, fn ($item) => $item !== null && $item !== ''));
            }

            return array_values(array_filter(explode(',', $value), fn ($item) => trim((string) $item) !== ''));
        }

        return [];
    }
}
