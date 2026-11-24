<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Services\Notifications\ExpoPushService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderStatusPush implements ShouldQueue
{
    public function handle(OrderPlaced|OrderStatusChanged $event): void
    {
        $order = $event->order;
        if (! $order->customer) {
            return;
        }

        $placed = $event instanceof OrderPlaced;
        $status = $placed ? OrderStatus::Pending : $event->status;

        app(ExpoPushService::class)->sendToUser(
            $order->customer,
            $placed ? 'Order received' : $event->title(),
            $placed ? "We received your order {$order->order_number}." : $event->message(),
            [
                'type' => $status instanceof OrderStatus ? 'order_status' : 'payment_status',
                'order_id' => $order->id,
                'status' => $status->value,
            ],
        );
    }
}
