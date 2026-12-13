<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchBookingHour extends Model
{
    protected $table = 'branch_booking_hours';

    protected $fillable = ['branch_id', 'service_id', 'category_id', 'booking_start_time', 'booking_end_time'];

    protected $casts = [
        'branch_id' => 'integer',
        'service_id' => 'integer',
        'category_id' => 'integer',
    ];

    /**
     * Rows for the service/category edit form: [{branch_id, booking_start_time, booking_end_time}].
     */
    public static function rowsFor(string $column, int $id): array
    {
        return self::query()
            ->where($column, $id)
            ->orderBy('id')
            ->get(['branch_id', 'booking_start_time', 'booking_end_time'])
            ->map(fn (self $row) => [
                'branch_id' => $row->branch_id,
                'booking_start_time' => substr((string) $row->booking_start_time, 0, 5),
                'booking_end_time' => substr((string) $row->booking_end_time, 0, 5),
            ])
            ->values()
            ->all();
    }

    /**
     * Replaces all branch rows of a service or category with the submitted ones.
     * $rows is already validated by validateRows().
     */
    public static function syncFor(string $column, int $id, array $rows): void
    {
        self::query()->where($column, $id)->delete();

        foreach ($rows as $row) {
            self::query()->create([
                'branch_id' => $row['branch_id'],
                $column => $id,
                'booking_start_time' => $row['booking_start_time'],
                'booking_end_time' => $row['booking_end_time'],
            ]);
        }
    }

    /**
     * Parses the JSON field sent by the dashboard form.
     *
     * @return array{rows: array, errors: array<int, string>}|null  null when the field was not sent.
     */
    public static function parseRequest($raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            $decoded = [];
        }

        $isAr = app()->getLocale() === 'ar';
        $rows = [];
        $errors = [];
        $seen = [];
        $validBranchIds = Branch::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (array_values($decoded) as $index => $row) {
            $branchId = (int) ($row['branch_id'] ?? 0);
            $start = trim((string) ($row['booking_start_time'] ?? ''));
            $end = trim((string) ($row['booking_end_time'] ?? ''));

            // Fully empty rows are ignored (user added a row and left it blank).
            if ($branchId <= 0 && $start === '' && $end === '') {
                continue;
            }

            $line = $index + 1;

            if ($branchId <= 0 || ! in_array($branchId, $validBranchIds, true)) {
                $errors[] = $isAr ? "السطر {$line}: اختر الفرع." : "Row {$line}: select a branch.";
                continue;
            }

            if (isset($seen[$branchId])) {
                $errors[] = $isAr ? "السطر {$line}: هذا الفرع مكرر." : "Row {$line}: this branch is repeated.";
                continue;
            }

            if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                $errors[] = $isAr ? "السطر {$line}: حدد وقت البداية والنهاية معًا." : "Row {$line}: set both start and end time.";
                continue;
            }

            if ($end <= $start) {
                $errors[] = $isAr ? "السطر {$line}: وقت النهاية لازم يكون بعد وقت البداية." : "Row {$line}: end time must be after start time.";
                continue;
            }

            $seen[$branchId] = true;
            $rows[] = ['branch_id' => $branchId, 'booking_start_time' => $start, 'booking_end_time' => $end];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }
}
