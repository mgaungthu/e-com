<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Services\Notifications\ExpoPushService;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_manager_filters_pickup_orders_and_cannot_mix_delivery_and_pickup_steps(): void
    {
        $manager = $this->userWithRole('order_manager');
        $customer = $this->userWithRole('customer');
        $delivery = $this->order($customer, ['status' => OrderStatus::Confirmed]);
        $pickup = $this->order($customer, [
            'status' => OrderStatus::Confirmed,
            'fulfillment_method' => 'pickup',
            'pickup_location' => ['name' => 'Shop', 'address' => 'Main Street'],
        ]);
        $this->actingAs($manager)->getJson('/admin/orders?fulfillment_method=pickup')
            ->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.id', $pickup->id);
        $this->patchJson("/admin/orders/{$delivery->id}/status", ['status' => 'ready_for_pickup'])->assertUnprocessable();
        $this->patchJson("/admin/orders/{$pickup->id}/status", ['status' => 'delivering'])->assertUnprocessable();
        $this->patchJson("/admin/orders/{$pickup->id}/status", ['status' => 'ready_for_pickup'])
            ->assertOk()->assertJsonPath('data.order.available_statuses', ['picked_up', 'cancelled']);
    }

    public function test_order_manager_can_list_filter_and_view_orders(): void
    {
        $manager = $this->userWithRole('order_manager');
        $customer = $this->userWithRole('customer');
        $order = $this->order($customer, ['status' => OrderStatus::Confirmed]);
        $this->addItem($order, $this->product());

        $this
            ->actingAs($manager)
            ->getJson('/admin/orders?status=confirmed&search='.$order->order_number)
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.order_number', $order->order_number);

        $this
            ->actingAs($manager)
            ->getJson("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.order.items');
    }

    public function test_confirming_does_not_double_reserve_stock_and_cancelling_restores_once(): void
    {
        $manager = $this->userWithRole('order_manager');
        $customer = $this->userWithRole('customer');
        $product = $this->product(['stock_quantity' => 10]);
        $order = $this->order($customer);
        $this->addItem($order, $product, 3);
        $product->update(['stock_quantity' => 7]);
        $order->update(['inventory_reserved_at' => now()]);

        $this
            ->actingAs($manager)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.order.status', 'confirmed');

        $this->assertSame(7, $product->fresh()->stock_quantity);

        $this
            ->actingAs($manager)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.order.status', 'cancelled');

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_transactions', 1);
        $this->assertDatabaseCount('order_status_histories', 2);

        $this
            ->actingAs($manager)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertUnprocessable();

        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_confirming_legacy_order_does_not_change_stock(): void
    {
        $manager = $this->userWithRole('order_manager');
        $customer = $this->userWithRole('customer');
        $available = $this->product(['stock_quantity' => 10]);
        $insufficient = $this->product([
            'name' => 'Limited product',
            'slug' => 'limited-product',
            'sku' => 'LIMITED-001',
            'stock_quantity' => 1,
        ]);
        $order = $this->order($customer);
        $this->addItem($order, $available, 2);
        $this->addItem($order, $insufficient, 2);

        $this->actingAs($manager)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertOk();

        $this->assertSame(10, $available->fresh()->stock_quantity);
        $this->assertSame(1, $insufficient->fresh()->stock_quantity);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_delivery_and_refund_keep_customer_totals_in_sync(): void
    {
        $manager = $this->userWithRole('order_manager');
        $customer = $this->userWithRole('customer');
        $product = $this->product(['stock_quantity' => 20]);
        $order = $this->order($customer, ['grand_total' => 30000]);
        $this->addItem($order, $product, 2, 15000);

        foreach (['confirmed', 'delivering', 'delivered'] as $status) {
            $this->actingAs($manager)->patchJson("/admin/orders/{$order->id}/status", ['status' => $status])->assertOk();
        }

        $profile = $customer->customerProfile()->firstOrFail();
        $this->assertSame(1, $profile->total_orders);
        $this->assertSame('0.00', $profile->total_spent);

        $this->actingAs($manager)->patchJson("/admin/orders/{$order->id}/payment", ['payment_status' => 'paid'])->assertOk();

        $profile->refresh();
        $this->assertSame('30000.00', $profile->total_spent);

        $this->actingAs($manager)->patchJson("/admin/orders/{$order->id}/payment", ['payment_status' => 'refunded'])->assertOk();

        $profile->refresh();
        $this->assertSame(1, $profile->total_orders);
        $this->assertSame('0.00', $profile->total_spent);
    }

    public function test_invalid_transitions_and_missing_permissions_are_rejected(): void
    {
        $manager = $this->userWithRole('order_manager');
        $support = $this->userWithRole('customer_support');
        $productManager = $this->userWithRole('product_manager');
        $customer = $this->userWithRole('customer');
        $order = $this->order($customer);

        $this
            ->actingAs($manager)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable();

        $this->actingAs($support)->getJson('/admin/orders')->assertOk();
        $this
            ->actingAs($support)
            ->patchJson("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertForbidden();
        $this->actingAs($productManager)->getJson('/admin/orders')->assertForbidden();
    }

    public static function notificationTransitions(): array
    {
        return [
            ['status', 'pending', 'confirmed', null],
            ['status', 'confirmed', 'delivering', null],
            ['status', 'delivering', 'delivered', 'Order delivered'],
            ['status', 'pending', 'cancelled', 'Order cancelled'],
            ['payment_status', 'pending', 'paid', 'Payment Confirmed'],
            ['payment_status', 'failed', 'paid', 'Payment Confirmed'],
            ['payment_status', 'pending', 'failed', 'Payment failed'],
            ['payment_status', 'paid', 'refunded', 'Payment refunded'],
            ['payment_status', 'failed', 'pending', 'Payment pending again'],
        ];
    }

    #[DataProvider('notificationTransitions')]
    public function test_status_change_notifies_owner_once(string $field, string $from, string $to, ?string $subject): void
    {
        $customer = $this->userWithRole('customer');
        $order = $this->order($customer, [$field => $from]);
        $this->addItem($order, $this->product());
        $this->actingAs($this->userWithRole('super_admin'));

        $this->mock(ExpoPushService::class)->shouldReceive('sendToUser')->once()
            ->withArgs(fn ($user, $title, $body, $data) => $user->is($customer)
                && $data['order_id'] === $order->id && $data['status'] === $to
                && $data['type'] === ($field === 'status' ? 'order_status' : 'payment_status'));
        $emails = [];
        $htmlBodies = [];
        Event::listen(MessageSent::class, function ($event) use (&$emails, &$htmlBodies) {
            $htmlBodies[] = $event->message->getHtmlBody();
            $emails[] = [$event->message->getTo()[0]->getAddress(), $event->message->getSubject()];
        });

        $action = $field === 'status' ? 'status' : 'payment';
        $url = "/admin/orders/{$order->id}/{$action}";
        $this->patchJson($url, [$field => $to])->assertOk();
        $this->patchJson($url, [$field => $to])->assertUnprocessable();
        $this->assertSame($subject ? [[$customer->email, $subject.' - '.$order->order_number]] : [], $emails);

        if ($subject !== null) {
            $this->assertIsString($htmlBodies[0]);
            $this->assertStringContainsString('<!DOCTYPE html>', $htmlBodies[0]);
            $this->assertStringContainsString('assets/logo-white.png', $htmlBodies[0]);
            $this->assertStringContainsString($subject, $htmlBodies[0]);
            $this->assertStringContainsString($order->order_number, $htmlBodies[0]);
            if ($to !== 'paid') {
                $this->assertStringContainsString("is now {$to}.", $htmlBodies[0]);
                $this->assertStringNotContainsString('Amount Paid', $htmlBodies[0]);
            }
        }
    }

    public function test_order_placement_sends_one_pending_order_push(): void
    {
        $customer = $this->userWithRole('customer');
        $order = $this->order($customer);
        $this->mock(ExpoPushService::class)->shouldReceive('sendToUser')->once()
            ->withArgs(fn ($user, $title, $body, $data) => $user->is($customer)
                && $data === ['type' => 'order_status', 'order_id' => $order->id, 'status' => 'pending']);
        OrderPlaced::dispatch($order);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    private function product(array $overrides = []): Product
    {
        return Product::query()->create([
            'name' => 'Order product', 'slug' => 'order-product', 'sku' => 'ORDER-001',
            'price' => 15000, 'stock_quantity' => 10, 'low_stock_threshold' => 2,
            'is_active' => true, 'is_featured' => false,
            ...$overrides,
        ]);
    }

    private function order(User $customer, array $overrides = []): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'subtotal' => 15000,
            'grand_total' => 15000,
            ...$overrides,
        ]);
    }

    private function addItem(Order $order, Product $product, int $quantity = 1, int $unitPrice = 15000): void
    {
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => $unitPrice * $quantity,
        ]);
    }
}
