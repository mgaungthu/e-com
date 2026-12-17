<?php

namespace Tests\Feature\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Services\OrderService;
use App\Models\Cart;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_order_store_the_same_totals_and_reserve_stock(): void
    {
        [$user, $address, $paymentMethod] = $this->checkoutContext();

        $product = $this->product([
            'price' => 10000,
            'stock_quantity' => 10,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            2,
        );

        /*
         * This address has no location_id.
         * The existing global shipping_fee setting must remain the fallback.
         */
        $this->setCommerceSettings(
            shippingFee: 1500,
            taxRate: 5,
        );

        Sanctum::actingAs($user);

        $preview = $this
            ->postJson(
                $this->apiUrl('/v1/checkout/preview'),
                $this->checkoutPayload(
                    $address,
                    $paymentMethod,
                ),
            )
            ->assertOk()
            ->assertJsonPath(
                'data.summary.subtotal',
                20000,
            )
            ->assertJsonPath(
                'data.summary.shipping_total',
                1500,
            )
            ->assertJsonPath(
                'data.summary.tax_rate',
                5,
            )
            ->assertJsonPath(
                'data.summary.tax_total',
                1000,
            )
            ->assertJsonPath(
                'data.summary.grand_total',
                22500,
            );

        Storage::fake('public');

        $orderResponse = $this
            ->post(
                $this->apiUrl('/v1/orders'),
                [
                    ...$this->checkoutPayload(
                        $address,
                        $paymentMethod,
                    ),

                    'payment_reference' => 'REF-123',

                    'payment_proof' =>
                        UploadedFile::fake()
                            ->image('proof.png'),
                ],
            )
            ->assertCreated();

        $order = Order::query()
            ->firstOrFail();

        $this->assertSame(
            (float) $preview->json(
                'data.summary.subtotal',
            ),
            (float) $order->subtotal,
        );

        $this->assertSame(
            (float) $preview->json(
                'data.summary.discount_total',
            ),
            (float) $order->discount_total,
        );

        $this->assertSame(
            (float) $preview->json(
                'data.summary.shipping_total',
            ),
            (float) $order->shipping_total,
        );

        $this->assertSame(
            (float) $preview->json(
                'data.summary.tax_total',
            ),
            (float) $order->tax_total,
        );

        $this->assertSame(
            (float) $preview->json(
                'data.summary.grand_total',
            ),
            (float) $order->grand_total,
        );

        $this->assertNotNull(
            $order->inventory_reserved_at,
        );

        $this->assertSame(
            8,
            $product->fresh()->stock_quantity,
        );

        $this->assertDatabaseCount(
            'order_items',
            1,
        );

        $this->assertDatabaseCount(
            'order_payments',
            1,
        );

        $this->assertDatabaseCount(
            'inventory_transactions',
            1,
        );

        $orderResponse->assertJsonPath(
            'data.order.grand_total',
            '22500.00',
        );
    }

    public function test_checkout_preview_uses_exact_location_shipping_fee(): void
    {
        [$user, $address, $paymentMethod] =
            $this->checkoutContext();

        $ward = Location::query()->create([
            'parent_id' => null,
            'name_en' => 'Ward 4',
            'name_mm' => 'အမှတ် (၄) ရပ်ကွက်',
            'type' => 'ward',
            'shipping_fee' => 2000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $address->update([
            'location_id' => $ward->id,
        ]);

        $product = $this->product([
            'price' => 10000,
            'stock_quantity' => 10,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            1,
        );

        /*
         * The location fee must win over the global fallback.
         */
        $this->setCommerceSettings(
            shippingFee: 5000,
            taxRate: 0,
        );

        Sanctum::actingAs($user);

        $this
            ->postJson(
                $this->apiUrl('/v1/checkout/preview'),
                $this->checkoutPayload(
                    $address,
                    $paymentMethod,
                ),
            )
            ->assertOk()
            ->assertJsonPath(
                'data.summary.subtotal',
                10000,
            )
            ->assertJsonPath(
                'data.summary.shipping_total',
                2000,
            )
            ->assertJsonPath(
                'data.summary.grand_total',
                12000,
            );
    }

    public function test_checkout_preview_falls_back_to_parent_location_shipping_fee(): void
    {
        [$user, $address, $paymentMethod] =
            $this->checkoutContext();

        $region = Location::query()->create([
            'parent_id' => null,
            'name_en' => 'Yangon Region',
            'name_mm' => 'ရန်ကုန်တိုင်းဒေသကြီး',
            'type' => 'region',
            'shipping_fee' => 3000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $city = Location::query()->create([
            'parent_id' => $region->id,
            'name_en' => 'Yangon',
            'name_mm' => 'ရန်ကုန်',
            'type' => 'city',
            'shipping_fee' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $township = Location::query()->create([
            'parent_id' => $city->id,
            'name_en' => 'South Okkalapa',
            'name_mm' => 'တောင်ဥက္ကလာပ',
            'type' => 'township',
            'shipping_fee' => 2500,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $ward = Location::query()->create([
            'parent_id' => $township->id,
            'name_en' => 'Ward 1',
            'name_mm' => 'အမှတ် (၁) ရပ်ကွက်',
            'type' => 'ward',
            'shipping_fee' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $address->update([
            'location_id' => $ward->id,
        ]);

        $product = $this->product([
            'price' => 10000,
            'stock_quantity' => 10,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            1,
        );

        /*
         * Ward 1 has no fee.
         * South Okkalapa is the nearest ancestor with a fee.
         */
        $this->setCommerceSettings(
            shippingFee: 5000,
            taxRate: 0,
        );

        Sanctum::actingAs($user);

        $this
            ->postJson(
                $this->apiUrl('/v1/checkout/preview'),
                $this->checkoutPayload(
                    $address,
                    $paymentMethod,
                ),
            )
            ->assertOk()
            ->assertJsonPath(
                'data.summary.subtotal',
                10000,
            )
            ->assertJsonPath(
                'data.summary.shipping_total',
                2500,
            )
            ->assertJsonPath(
                'data.summary.grand_total',
                12500,
            );
    }

    public function test_insufficient_stock_creates_no_order_payment_or_stock_change(): void
    {
        [$user, $address, $paymentMethod] =
            $this->checkoutContext();

        $product = $this->product([
            'stock_quantity' => 2,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            3,
        );

        Storage::fake('public');

        Sanctum::actingAs($user);

        $this
    ->post(
        $this->apiUrl('/v1/orders'),
        [
            ...$this->checkoutPayload(
                $address,
                $paymentMethod,
            ),

            'payment_proof' =>
                UploadedFile::fake()
                    ->image('proof.png'),
        ],
        [
            'Accept' => 'application/json',
        ],
    )
    ->assertUnprocessable()
    ->assertJsonValidationErrors(
        'cart',
    );

        $this->assertDatabaseCount(
            'orders',
            0,
        );

        $this->assertDatabaseCount(
            'order_payments',
            0,
        );

        $this->assertDatabaseCount(
            'inventory_transactions',
            0,
        );

        $this->assertSame(
            2,
            $product->fresh()->stock_quantity,
        );
    }

    public function test_payment_failure_rolls_back_the_order_and_stock_reservation(): void
    {
        [$user, $address, $paymentMethod] =
            $this->checkoutContext();

        $product = $this->product([
            'stock_quantity' => 5,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            3,
        );

        Storage::fake('public');

        Sanctum::actingAs($user);

        OrderPayment::creating(
            static function (): never {
                throw new \RuntimeException(
                    'Simulated payment persistence failure.',
                );
            },
        );

        try {
            $this
                ->withoutExceptionHandling()
                ->post(
                    $this->apiUrl('/v1/orders'),
                    [
                        ...$this->checkoutPayload(
                            $address,
                            $paymentMethod,
                        ),

                        'payment_proof' =>
                            UploadedFile::fake()
                                ->image('proof.png'),
                    ],
                );

            $this->fail(
                'The payment persistence failure should be rethrown.',
            );
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Simulated payment persistence failure.',
                $exception->getMessage(),
            );
        } finally {
            OrderPayment::flushEventListeners();
        }

        $this->assertDatabaseCount(
            'orders',
            0,
        );

        $this->assertDatabaseCount(
            'order_items',
            0,
        );

        $this->assertDatabaseCount(
            'order_payments',
            0,
        );

        $this->assertDatabaseCount(
            'inventory_transactions',
            0,
        );

        $this->assertSame(
            5,
            $product->fresh()->stock_quantity,
        );
    }

    public function test_customer_order_list_and_detail_are_scoped_to_the_owner(): void
    {
        [$user, $address, $paymentMethod] =
            $this->checkoutContext();

        $product = $this->product([
            'stock_quantity' => 4,
        ]);

        $this->cartWithItem(
            $user,
            $product,
            1,
        );

        Storage::fake('public');

        Sanctum::actingAs($user);

        $orderId = $this
            ->post(
                $this->apiUrl('/v1/orders'),
                [
                    ...$this->checkoutPayload(
                        $address,
                        $paymentMethod,
                    ),

                    'payment_proof' =>
                        UploadedFile::fake()
                            ->image('proof.png'),
                ],
            )
            ->assertCreated()
            ->json('data.order.id');

        $this
            ->getJson(
                $this->apiUrl('/v1/orders'),
            )
            ->assertOk()
            ->assertJsonPath(
                'data.orders.data.0.id',
                $orderId,
            )
            ->assertJsonPath(
                'data.orders.data.0.status',
                'pending',
            );

        $this
            ->getJson(
                $this->apiUrl(
                    "/v1/orders/{$orderId}",
                ),
            )
            ->assertOk()
            ->assertJsonPath(
                'data.order.items.0.quantity',
                1,
            )
            ->assertJsonPath(
                'data.order.latest_payment.status',
                'submitted',
            );

        Sanctum::actingAs(
            User::factory()->create(),
        );

        $this
            ->getJson(
                $this->apiUrl(
                    "/v1/orders/{$orderId}",
                ),
            )
            ->assertNotFound();
    }

    private function apiUrl(
        string $path,
    ): string {
        return 'http://'
            . config('app.api_domain')
            . $path;
    }

    private function pickupCart(bool $cash = true): array
    {
        [$user, $address, $method] = $this->checkoutContext();
        $address->delete();
        Sanctum::actingAs($user);
        $method->update(['type' => $cash ? 'cod' : 'ewallet', 'requires_proof' => !$cash]);
        $product = $this->product(['price' => 10000, 'stock_quantity' => 10]);
        $this->cartWithItem($user, $product, 2);
        $this->setCommerceSettings(6000, 5);
        foreach ([
            'pickup_enabled' => '1', 'pickup_shop_name' => 'BSC', 'pickup_shop_address' => 'Main Street',
            'pickup_shop_phone' => '0912345678', 'pickup_opening_hours' => '9am to 6pm',
            'checkout_discount_enabled' => '1', 'checkout_discount_percent' => '10',
        ] as $key => $value) {
            Setting::where('key', $key)->update(['value' => $value]);
        }

        return [$user, $product, [
            'fulfillment_method' => 'pickup', 'payment_method_id' => $method->id,
            'pickup_name' => 'Customer', 'pickup_phone' => '0912345678',
        ]];
    }

    public function test_pickup_without_address_preserves_discount_tax_and_contact_through_collection(): void
    {
        [$user, $product, $payload] = $this->pickupCart();
        $this->getJson($this->apiUrl('/v1/checkout/pickup'))->assertOk()->assertJsonPath('data.name', 'BSC');
        $this->postJson($this->apiUrl('/v1/checkout/preview'), $payload)
            ->assertOk()->assertJsonPath('data.shipping_address', null)
            ->assertJsonPath('data.summary.shipping_total', 0)
            ->assertJsonPath('data.summary.discount_total', 2000)
            ->assertJsonPath('data.summary.tax_total', 900)
            ->assertJsonPath('data.summary.grand_total', 18900);
        $this->postJson($this->apiUrl('/v1/orders'), $payload)->assertCreated()
            ->assertJsonPath('data.order.fulfillment_method', 'pickup')
            ->assertJsonPath('data.order.pickup_contact.phone', '0912345678');
        $order = Order::sole();
        foreach ([new \App\Mail\OrderConfirmationMail($order), new \App\Mail\AdminNewOrderMail($order)] as $mail) {
            $mail->assertSeeInHtml('Shop pickup');
            $mail->assertSeeInHtml('Main Street');
            $mail->assertSeeInHtml('Pay at Shop');
            $mail->assertDontSeeInHtml('Delivery Address');
        }
        $this->assertNull($order->billing_address);
        $this->assertNull($order->shipping_address);
        $this->assertSame('0.00', $order->shipping_total);
        $this->assertSame('18900.00', $order->grand_total);
        $this->assertSame(8, $product->refresh()->stock_quantity);
        Setting::where('key', 'pickup_shop_name')->update(['value' => 'New shop']);
        $this->assertSame('BSC', $order->refresh()->pickup_location['name']);
        $service = app(OrderService::class);
        $confirmed = $service->transitionStatus($order, OrderStatus::Confirmed, $user);
        $this->assertSame(['ready_for_pickup', 'cancelled'], $confirmed->available_statuses);
        $service->transitionStatus($order, OrderStatus::ReadyForPickup, $user);
        $service->transitionStatus($order, OrderStatus::PickedUp, $user);
        $service->transitionPayment($order, PaymentStatus::Paid);
        $this->assertNotNull($order->refresh()->picked_up_at);
        $this->assertDatabaseHas('customer_profiles', ['user_id' => $user->id, 'total_orders' => 1, 'total_spent' => 18900]);
    }

    public function test_pickup_enforces_availability_contact_and_delivery_address_validation(): void
    {
        [, , $payload] = $this->pickupCart();
        $orders = $this->apiUrl('/v1/orders');
        $preview = $this->apiUrl('/v1/checkout/preview');
        $this->postJson($preview, [])->assertJsonValidationErrors(['shipping_address_id', 'billing_address_id']);
        $this->postJson($orders, [...$payload, 'pickup_phone' => 'bad'])->assertJsonValidationErrors('pickup_phone');
        $this->postJson($preview, [...$payload, 'fulfillment_method' => 'other'])->assertJsonValidationErrors('fulfillment_method');
        Setting::where('key', 'pickup_enabled')->update(['value' => '0']);
        $this->getJson($this->apiUrl('/v1/checkout/pickup'))->assertJsonPath('data', null);
        $this->postJson($preview, $payload)->assertJsonValidationErrors('fulfillment_method');
        $this->postJson($orders, $payload)->assertJsonValidationErrors('fulfillment_method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pickup_wallet_requires_proof_and_cancellation_restores_stock(): void
    {
        Storage::fake('public');
        [$user, $product, $payload] = $this->pickupCart(false);
        $url = $this->apiUrl('/v1/orders');
        $this->postJson($url, $payload)->assertJsonValidationErrors('payment_proof');
        $this->post($url, [...$payload, 'payment_proof' => UploadedFile::fake()->image('proof.png')])->assertCreated();
        $order = Order::sole();
        $this->assertSame(8, $product->refresh()->stock_quantity);
        app(OrderService::class)->transitionStatus($order, OrderStatus::Cancelled, $user);
        $this->assertSame(10, $product->refresh()->stock_quantity);
    }

    private function checkoutContext(): array
    {
        $user =
            User::factory()->create();

        $address =
            Address::query()->create([
                'user_id' =>
                    $user->id,

                'recipient_name' =>
                    'Customer',

                'phone' =>
                    '0912345678',

                'address_line_one' =>
                    '1 Main Street',

                'city' =>
                    'Yangon',
            ]);

        $paymentMethod =
            PaymentMethod::query()->create([
                'name' =>
                    'KBZPay',

                'code' =>
                    'kbzpay',

                'is_active' =>
                    true,
            ]);

        return [
            $user,
            $address,
            $paymentMethod,
        ];
    }

    private function product(
        array $overrides = [],
    ): Product {
        return Product::query()->create([
            'name' =>
                'Checkout product',

            'slug' =>
                'checkout-product-'
                . uniqid(),

            'sku' =>
                'CHK-'
                . uniqid(),

            'price' =>
                10000,

            'stock_quantity' =>
                10,

            'is_active' =>
                true,

            ...$overrides,
        ]);
    }

    private function cartWithItem(
        User $user,
        Product $product,
        int $quantity,
    ): void {
        $cart =
            Cart::query()->create([
                'user_id' =>
                    $user->id,
            ]);

        $cart
            ->items()
            ->create([
                'product_id' =>
                    $product->id,

                'quantity' =>
                    $quantity,

                'unit_price' =>
                    $product->price,
            ]);
    }

    private function checkoutPayload(
        Address $address,
        PaymentMethod $paymentMethod,
    ): array {
        return [
            'shipping_address_id' =>
                $address->id,

            'billing_address_id' =>
                $address->id,

            'payment_method_id' =>
                $paymentMethod->id,
        ];
    }

    private function setCommerceSettings(
        float $shippingFee,
        float $taxRate,
    ): void {
        Setting::query()
            ->where(
                'key',
                'shipping_fee',
            )
            ->update([
                'value' =>
                    (string) $shippingFee,
            ]);

        Setting::query()
            ->where(
                'key',
                'tax_rate',
            )
            ->update([
                'value' =>
                    (string) $taxRate,
            ]);
    }
}