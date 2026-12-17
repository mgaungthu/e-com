<?php

namespace App\Http\Requests\Api\V1\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutPreviewRequest extends FormRequest
{
    use \App\Http\Requests\Api\V1\FulfillmentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->fulfillmentRules(),
            'payment_method_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:payment_methods,id',
            ],
        ];
    }
}