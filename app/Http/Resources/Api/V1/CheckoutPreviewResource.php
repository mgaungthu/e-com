<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'fulfillment_method' => $this['fulfillment_method'],
            'pickup_location' => $this['pickup_location'],
            'cart' => $this['cart'],
            'shipping_address' => $this['shipping_address'],
            'billing_address' => $this['billing_address'],
            'payment_method' => $this['payment_method'],

            'summary' => [
                'subtotal' => $this['subtotal'],
                'discount_percentage' => $this['discount_percentage'],
                'discount_total' => $this['discount_total'],
                'total' => $this['total'],
                'shipping_total' => $this['shipping_total'],
                'tax_rate' => $this['tax_rate'],
                'tax_total' => $this['tax_total'],
                'grand_total' => $this['grand_total'],
            ],
        ];
    }
}