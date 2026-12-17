<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Delivering = 'delivering';
    case ReadyForPickup = 'ready_for_pickup';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function allowedTransitions(FulfillmentMethod $method = FulfillmentMethod::Delivery): array
    {
        return match ($this) {
            self::Pending => [
                self::Confirmed,
                self::Cancelled,
            ],

            self::Confirmed => [
                $method === FulfillmentMethod::Pickup ? self::ReadyForPickup : self::Delivering,
                self::Cancelled,
            ],

            self::ReadyForPickup => [self::PickedUp, self::Cancelled],
            self::Delivering => [
                self::Delivered,
                self::Cancelled,
            ],

            self::Delivered,
            self::PickedUp,
            self::Cancelled => [],
        };
    }

    public static function completed(): array
    {
        return [self::Delivered, self::PickedUp];
    }

    public function canTransitionTo(self $status, FulfillmentMethod $method = FulfillmentMethod::Delivery): bool
    {
        return in_array(
            $status,
            $this->allowedTransitions($method),
            true,
        );
    }
}