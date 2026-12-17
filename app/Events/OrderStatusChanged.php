<?php

namespace App\Events;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderStatus|PaymentStatus $previous,
        public OrderStatus|PaymentStatus $status,
    ) {}

    public function title(): string
    {
        return match ($this->status) {
            OrderStatus::Confirmed => 'Order confirmed',
            OrderStatus::Delivering => 'Order out for delivery',
            OrderStatus::ReadyForPickup => 'Order ready for pickup',
            OrderStatus::PickedUp => 'Order picked up',
            OrderStatus::Delivered => 'Order delivered',
            OrderStatus::Cancelled => 'Order cancelled',
            PaymentStatus::Paid => 'Payment confirmed',
            PaymentStatus::Failed => 'Payment failed',
            PaymentStatus::Refunded => 'Payment refunded',
            PaymentStatus::Pending => 'Payment pending again',
            OrderStatus::Pending => 'Order received',
        };
    }

    public function message(): string
    {
        if ($this->status === OrderStatus::ReadyForPickup) {
            $shop = $this->order->pickup_location;
            return "Order {$this->order->order_number} is ready for pickup at {$shop['name']}, {$shop['address']}.";
        }
        if ($this->status === OrderStatus::PickedUp) {
            return "Order {$this->order->order_number} has been picked up.";
        }

        $subject = $this->status instanceof PaymentStatus ? 'Payment for order' : 'Order';

        return "{$subject} {$this->order->order_number} is now {$this->status->value}.";
    }
}
