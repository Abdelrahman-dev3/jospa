<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\BookingService;
use Modules\Package\Models\Package;
use Modules\Product\Models\Cart;
use Modules\Service\Models\Service;

class MobileCartController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $bookings = Booking::getUserIncompleteBookings($userId, 'cart', ['service.service', 'service.employee', 'services']);

        $products = Cart::with('product')
            ->where('user_id', $userId)
            ->get();

        $giftCards = GiftCard::where('user_id', $userId)
            ->where('payment_status', 0)
            ->get();

        $serviceTotal = (float) $bookings->sum(function ($booking) {
            return $booking->service ? ((float) ($booking->service->service_price ?? 0)) : 0;
        });

        $productTotal = (float) $products->sum(function ($item) {
            $price = (float) ($item->product->max_price ?? $item->product->min_price ?? 0);
            return $price * ((int) ($item->qty ?? 1));
        });

        $giftTotal = (float) $giftCards->sum(fn ($gift) => (float) ($gift->subtotal ?? 0));

        $discountTotal = (float) $bookings->sum(function ($booking) {
            return (float) $booking->services->sum(fn ($service) => (float) ($service->discount_amount ?? 0));
        });

        $cartTotal = $serviceTotal + $productTotal + $giftTotal;
        $finalTotal = $cartTotal - $discountTotal;

        return response()->json([
            'success' => true,
            'data' => [
                'bookings' => $bookings,
                'products' => $products,
                'gift_cards' => $giftCards,
                'summary' => [
                    'bookings_count' => $bookings->count(),
                    'products_count' => $products->count(),
                    'gift_cards_count' => $giftCards->count(),
                    'service_total' => $serviceTotal,
                    'product_total' => $productTotal,
                    'gift_total' => $giftTotal,
                    'discount_total' => $discountTotal,
                    'cart_total' => $cartTotal,
                    'final_total' => $finalTotal,
                ],
            ],
        ]);
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'branch' => ['required', 'integer'],
            'services' => ['required', 'array', 'min:1'],
            'services.*.subServices' => ['required', 'array', 'min:1'],
            'services.*.subServices.*.id' => ['required', 'integer', 'exists:services,id'],
            'services.*.subServices.*.date' => ['required', 'date_format:Y-m-d'],
            'services.*.subServices.*.time' => ['required', 'date_format:H:i'],
            'services.*.subServices.*.duration' => ['nullable', 'integer', 'min:1'],
            'services.*.subServices.*.staffId' => ['nullable', 'integer'],
            'customerName' => ['nullable', 'string'],
            'mobileNo' => ['nullable', 'string'],
            'neighborhood' => ['nullable', 'string'],
            'locationInput' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $branchId = (int) $validated['branch'];
        foreach ($validated['services'] as $serviceGroup) {
            foreach ($serviceGroup['subServices'] as $subService) {
                if (!\App\Services\BookingAvailabilityService::isDateAllowed($subService['date'])) {
                    return response()->json([
                        'success' => false,
                        'message' => \App\Services\BookingAvailabilityService::getRejectionMessage($subService['date']),
                    ], 422);
                }

                $serviceId = (int) $subService['id'];
                $startDateTime = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $subService['date'] . ' ' . $subService['time']);
                $duration = (int) (\Modules\Service\Models\Service::whereKey($serviceId)->value('duration_min') ?: ($subService['duration'] ?? 0));
                if (! \App\Services\CategoryBookingHoursService::allows($serviceId, $startDateTime, $duration, $branchId)) {
                    return response()->json([
                        'success' => false,
                        'message' => \App\Services\CategoryBookingHoursService::rejectionMessage($serviceId, $branchId),
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($validated, $user, $branchId, &$createdBookingIds) {
            foreach ($validated['services'] as $serviceGroup) {
                foreach ($serviceGroup['subServices'] as $subService) {
                    $startDateTime = \Carbon\Carbon::createFromFormat(
                        'Y-m-d H:i',
                        $subService['date'] . ' ' . $subService['time']
                    );

                    $booking = new Booking();

                    if ($branchId !== 0) {
                        $booking->note = 'Customer: ' . ($user->first_name ?? '') .
                            ', Mobile: ' . ($user->mobile ?? '') .
                            ', Service: ' . $subService['id'];
                    } else {
                        $booking->note = 'Customer Name: ' . ($validated['customerName'] ?? '') .
                            ', Customer Mobile: ' . ($validated['mobileNo'] ?? '') .
                            ', Neighborhood: ' . ($validated['neighborhood'] ?? '');
                        $booking->location = $validated['locationInput'] ?? null;
                    }

                    $booking->start_date_time = $startDateTime;
                    $booking->user_id = $user->id;
                    $booking->branch_id = $branchId ?: 1;
                    $booking->created_by = $user->id;
                    $booking->status = 'pending';
                    $booking->payment_type = 'cart';
                    $booking->save();

                    $bookingService = new BookingService();
                    $bookingService->booking_id = $booking->id;
                    $bookingService->service_id = $subService['id'];
                    $bookingService->employee_id = $subService['staffId'] ?? null;
                    $bookingService->start_date_time = $startDateTime;
                    $bookingService->service_price = Service::find($subService['id'])->default_price ?? 0;
                    $bookingService->duration_min = $subService['duration'] ?? null;
                    $bookingService->sequance = 1;
                    $bookingService->created_by = $user->id;
                    $bookingService->save();

                    $createdBookingIds[] = $booking->id;
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => __('messages.booking_added_to_cart'),
            'data' => [
                'booking_ids' => $createdBookingIds,
                'count' => count($createdBookingIds),
            ],
        ], 201);
    }

    public function storeGiftCard(Request $request)
    {
        $payload = $request->all();
        $isElectronicDelivery = $this->isElectronicGiftDelivery($payload['delivery_method'] ?? null);

        $validated = validator($payload, [
            'delivery_method' => ['required', 'in:center_pickup,electronic_card,استلام من المركز,بطاقة الكترونية,traditional,email'],
            'sender_name' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'sender_phone' => ['required', 'string', 'max:20'],
            'recipient_phone' => ['required', 'string', 'max:20'],
            'requested_services' => ['nullable', 'array'],
            'requested_services.*' => ['integer', 'exists:services,id'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:packages,id'],
            'coupons' => ['nullable', 'array'],
            'optional_services' => ['nullable', 'string', 'max:100'],
        ])->after(function ($validator) use ($payload, $isElectronicDelivery) {
            $selectedServices = $this->sanitizeIntegerSelections($payload['requested_services'] ?? []);

            if ($isElectronicDelivery) {
                if (! $this->hasGiftSelections($payload)) {
                    $validator->errors()->add('requested_services', __('messages.gift_card_selection_required'));
                }

                return;
            }

            if (count($selectedServices) < 1) {
                $validator->errors()->add('requested_services', __('messages.gift_card_service_required'));
            }
        })->validate();

        $validated['optional_services'] = $this->normalizeGiftMessage($validated['optional_services'] ?? null);
        $deliveryMethod = $this->normalizeGiftDeliveryMethod($validated['delivery_method']);

        $serviceIds = $this->sanitizeIntegerSelections($validated['requested_services'] ?? []);
        $servicesTotal = 0.0;

        if (! empty($serviceIds)) {
            $services = Service::whereIn('id', $serviceIds)
                ->where('status', 1)
                ->where('show_in_gift_card', 1)
                ->get();

            if ($services->count() !== count($serviceIds)) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.gift_card_validation_error'),
                ], 422);
            }

            $servicesTotal = (float) $services->sum('default_price');
        }

        $packagesTotal = 0.0;
        $packageIds = [];
        if (! empty($validated['package_ids']) && is_array($validated['package_ids'])) {
            $packageIds = $this->sanitizeIntegerSelections($validated['package_ids']);
            $packagesTotal = (float) Package::whereIn('id', $packageIds)->sum('package_price');
        }

        $couponsTotal = 0.0;
        $normalizedCoupons = [];
        if (! empty($validated['coupons']) && is_array($validated['coupons'])) {
            foreach ($validated['coupons'] as $coupon) {
                $couponData = is_string($coupon) ? json_decode($coupon, true) : $coupon;

                if (! is_array($couponData) || ! isset($couponData['name'], $couponData['price'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Coupon data is invalid',
                    ], 422);
                }

                preg_match('/\d+/', (string) $couponData['name'], $matches);
                if (! isset($matches[0])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Coupon name does not contain a numeric value',
                    ], 422);
                }

                $priceFromName = (float) $matches[0];
                $price = (float) $couponData['price'];
                if ($priceFromName !== $price) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Coupon price mismatch',
                    ], 422);
                }

                $couponsTotal += $price;
                $normalizedCoupons[] = [
                    'name' => $couponData['name'],
                    'price' => $price,
                ];
            }
        }

        $subtotal = $servicesTotal + $packagesTotal + $couponsTotal;

        $giftCard = GiftCard::create([
            'delivery_method' => $deliveryMethod,
            'user_id' => $request->user()->id,
            'sender_name' => $validated['sender_name'],
            'recipient_name' => $validated['recipient_name'],
            'sender_phone' => $validated['sender_phone'],
            'recipient_phone' => $validated['recipient_phone'],
            'message' => $validated['optional_services'] ?? null,
            'requested_services' => json_encode($serviceIds),
            'package_ids' => json_encode($packageIds),
            'coupons' => ! empty($normalizedCoupons) ? json_encode($normalizedCoupons) : null,
            'subtotal' => $subtotal,
            'payment_status' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('messages.gift_added_success'),
            'data' => [
                'gift_card_id' => $giftCard->id,
                'subtotal' => (float) $giftCard->subtotal,
            ],
        ], 201);
    }

    private function normalizeGiftMessage(?string $message): ?string
    {
        $message = trim((string) preg_replace('/\s+/u', ' ', trim((string) $message)));

        return $message !== '' ? $message : null;
    }

    private function normalizeGiftDeliveryMethod(?string $deliveryMethod): ?string
    {
        return match ($deliveryMethod) {
            'بطاقة الكترونية', 'email' => 'electronic_card',
            'استلام من المركز', 'traditional' => 'center_pickup',
            default => $deliveryMethod,
        };
    }

    private function isElectronicGiftDelivery(?string $deliveryMethod): bool
    {
        return $this->normalizeGiftDeliveryMethod($deliveryMethod) === 'electronic_card';
    }

    private function hasGiftSelections(array $data): bool
    {
        return ! empty($this->sanitizeFilledSelections($data['requested_services'] ?? []))
            || ! empty($this->sanitizeFilledSelections($data['package_ids'] ?? []))
            || ! empty($this->sanitizeFilledSelections($data['coupons'] ?? []));
    }

    private function sanitizeIntegerSelections(array $values): array
    {
        return collect($values)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => (int) $value)
            ->filter(fn (int $value) => $value > 0)
            ->values()
            ->all();
    }

    private function sanitizeFilledSelections(array $values): array
    {
        return collect($values)
            ->filter(function ($value) {
                if (is_string($value)) {
                    return trim($value) !== '';
                }

                return ! is_null($value);
            })
            ->values()
            ->all();
    }
}
