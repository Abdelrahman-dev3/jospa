<?php

namespace App\Services;

use App\Models\BranchBookingHour;
use Carbon\Carbon;
use Modules\Category\Models\Category;
use Modules\Service\Models\Service;

/**
 * Booking window per service or category (e.g. Massage only at night): restricts the
 * hours in which a service may be booked, independent of staff hours.
 *
 * Resolution order: the service itself, then its sub-category, then its category,
 * then that category's parent. At every level a window set for the booking's branch
 * (branch_booking_hours) wins over the general window of that level. The first level
 * with a window wins. Windows are within a single day (start < end), consistent with
 * staff/branch working hours.
 */
class CategoryBookingHoursService
{
    /** @var array<string, array{start:string,end:string}|null> */
    private static array $cache = [];

    /**
     * @return array{start:string,end:string}|null  Times as "H:i", or null when unrestricted.
     */
    public static function windowForService(int $serviceId, int $branchId = 0): ?array
    {
        if ($serviceId <= 0) {
            return null;
        }

        $branchId = max(0, $branchId);
        $cacheKey = $serviceId . ':' . $branchId;

        if (array_key_exists($cacheKey, self::$cache)) {
            return self::$cache[$cacheKey];
        }

        $service = Service::query()
            ->select(['id', 'category_id', 'sub_category_id', 'booking_start_time', 'booking_end_time'])
            ->find($serviceId);

        if (! $service) {
            return self::$cache[$cacheKey] = null;
        }

        $categoryIds = array_values(array_filter([
            (int) $service->sub_category_id,
            (int) $service->category_id,
        ]));

        $categories = $categoryIds
            ? Category::query()->whereIn('id', $categoryIds)
                ->get(['id', 'parent_id', 'booking_start_time', 'booking_end_time'])
                ->keyBy('id')
            : collect();

        $chain = [];
        foreach ($categoryIds as $id) {
            if ($categories->has($id)) {
                $chain[] = $categories->get($id);
            }
        }

        $parentId = (int) ($categories->get((int) $service->category_id)?->parent_id ?? 0);
        if ($parentId > 0 && ! $categories->has($parentId)) {
            $parent = Category::query()->find($parentId, ['id', 'parent_id', 'booking_start_time', 'booking_end_time']);
            if ($parent) {
                $chain[] = $parent;
            }
        }

        $branchServiceWindow = null;
        $branchCategoryWindows = [];
        if ($branchId > 0) {
            $branchRows = BranchBookingHour::query()
                ->where('branch_id', $branchId)
                ->where(function ($q) use ($serviceId, $chain) {
                    $q->where('service_id', $serviceId)
                        ->orWhereIn('category_id', array_map(fn ($c) => (int) $c->id, $chain));
                })
                ->get(['service_id', 'category_id', 'booking_start_time', 'booking_end_time']);

            foreach ($branchRows as $row) {
                $window = self::normalize($row->booking_start_time, $row->booking_end_time);
                if ((int) $row->service_id === $serviceId) {
                    $branchServiceWindow = $window;
                } elseif ($row->category_id) {
                    $branchCategoryWindows[(int) $row->category_id] = $window;
                }
            }
        }

        // The service level wins over any category level.
        $window = $branchServiceWindow
            ?? self::normalize($service->booking_start_time, $service->booking_end_time);

        if (! $window) {
            foreach ($chain as $category) {
                $window = ($branchCategoryWindows[(int) $category->id] ?? null)
                    ?? self::normalize($category->booking_start_time, $category->booking_end_time);
                if ($window) {
                    break;
                }
            }
        }

        return self::$cache[$cacheKey] = $window;
    }

    /**
     * Narrows a working window ("H:i" strings) to the service's category window.
     *
     * @return array{start:string,end:string}|null  null when the two windows do not overlap.
     */
    public static function clampWorkingWindow(int $serviceId, string $start, string $end, int $branchId = 0): ?array
    {
        $window = self::windowForService($serviceId, $branchId);
        if (! $window) {
            return ['start' => $start, 'end' => $end];
        }

        $clampedStart = max(self::toMinutes($start), self::toMinutes($window['start']));
        $clampedEnd = min(self::toMinutes($end), self::toMinutes($window['end']));

        if ($clampedEnd <= $clampedStart) {
            return null;
        }

        return ['start' => self::fromMinutes($clampedStart), 'end' => self::fromMinutes($clampedEnd)];
    }

    /** True when the whole appointment [start, start+duration] lies inside the category window. */
    public static function allows(int $serviceId, Carbon $startDateTime, int $durationMinutes, int $branchId = 0): bool
    {
        $window = self::windowForService($serviceId, $branchId);
        if (! $window) {
            return true;
        }

        $start = $startDateTime->hour * 60 + $startDateTime->minute;
        $end = $start + max(1, $durationMinutes);

        return $start >= self::toMinutes($window['start']) && $end <= self::toMinutes($window['end']);
    }

    public static function rejectionMessage(int $serviceId, int $branchId = 0): string
    {
        $window = self::windowForService($serviceId, $branchId);
        $range = $window
            ? Carbon::createFromFormat('H:i', $window['start'])->format('h:i A') . ' - ' . Carbon::createFromFormat('H:i', $window['end'])->format('h:i A')
            : '';

        return app()->getLocale() === 'ar'
            ? 'هذه الخدمة متاحة للحجز فقط من ' . $range . '، يرجى اختيار موعد آخر.'
            : 'This service can only be booked between ' . $range . '. Please choose another time.';
    }

    private static function normalize($start, $end): ?array
    {
        if (! $start || ! $end) {
            return null;
        }

        $startMinutes = self::toMinutes((string) $start);
        $endMinutes = self::toMinutes((string) $end);

        if ($endMinutes <= $startMinutes) {
            return null;
        }

        return ['start' => self::fromMinutes($startMinutes), 'end' => self::fromMinutes($endMinutes)];
    }

    private static function toMinutes(string $time): int
    {
        $parts = explode(':', trim($time));

        return ((int) ($parts[0] ?? 0)) * 60 + (int) ($parts[1] ?? 0);
    }

    private static function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
