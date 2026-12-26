<?php

namespace App\Http\Controllers;

use App\Models\Order;

class PublicTrackingController extends Controller
{
    public function show(string $token)
    {
        $order = Order::with(['customer', 'items.menuItem', 'payments'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        $paid = $order->paidAmount();
        $remaining = $order->remainingAmount();
        $paymentStatus = $order->paymentStatus();
        $percent = (float) $order->total_amount > 0
            ? bcmul(bcdiv($paid, (string) $order->total_amount, 6), '100', 1)
            : '0.0';

        $customerName = $order->customer->name;
        if ($order->customer->customer_type === 'personal') {
            $parts = preg_split('/\s+/', trim($customerName));
            $customerName = count($parts) > 1 ? $parts[0].' '.mb_substr($parts[count($parts) - 1], 0, 1).'.' : $customerName;
        }

        $phone = $order->customer->phone;
        $maskedPhone = strlen($phone) >= 7
            ? substr($phone, 0, 4).'****'.substr($phone, -3)
            : '****';

        $dto = [
            'order_code' => $order->order_code,
            'customer_name' => $customerName,
            'phone' => $maskedPhone,
            'event_date' => $order->event_date->format('d/m/Y'),
            'event_time' => $order->event_time,
            'status' => $order->status,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->menuItem->name,
                'quantity' => $item->quantity,
            ])->all(),
            'payment_status' => $paymentStatus,
            'payment_percent' => $percent,
            'remaining_amount' => $remaining,
        ];

        return view('tracking.public', compact('dto'));
    }
}
