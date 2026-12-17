<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\FulfillmentMethod;
use App\Models\Address;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait FulfillmentRules
{
    public function fulfillmentMethod(): FulfillmentMethod
    {
        return FulfillmentMethod::from($this->validated('fulfillment_method', 'delivery'));
    }

    /** @return array{?Address, ?Address} */
    public function deliveryAddresses(): array
    {
        if ($this->fulfillmentMethod() === FulfillmentMethod::Pickup) {
            return [null, null];
        }

        $ids = $this->safe()->only(['shipping_address_id', 'billing_address_id']);
        $owned = Address::where('user_id', $this->user()->id)->whereKey(array_values($ids))->get()->keyBy('id');
        foreach ($ids as $key => $id) {
            if (!$owned->has($id)) {
                throw ValidationException::withMessages([$key => 'The selected address is invalid.']);
            }
        }

        return [$owned[$ids['shipping_address_id']], $owned[$ids['billing_address_id']]];
    }

    private function fulfillmentRules(): array
    {
        $address = ['prohibited_if:fulfillment_method,pickup', 'required_unless:fulfillment_method,pickup', 'integer', 'exists:addresses,id'];

        return [
            'fulfillment_method' => ['sometimes', Rule::enum(FulfillmentMethod::class)],
            'shipping_address_id' => $address,
            'billing_address_id' => $address,
        ];
    }
}
