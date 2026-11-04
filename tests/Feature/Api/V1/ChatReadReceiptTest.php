<?php

namespace Tests\Feature\Api\V1;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ChatReadReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function apiUrl(string $path): string
    {
        return 'https://'.config('app.api_domain').'/v1/'.$path;
    }

    public function test_customer_poll_exposes_admin_read_time_after_admin_reads(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::findOrCreate('chat.view', 'web'));
        $conversation = Conversation::query()->create([
            'user_id' => $customer->id,
            'status' => 'open',
        ]);

        Sanctum::actingAs($customer);
        $this->getJson($this->apiUrl('chat/conversation/messages'))
            ->assertOk()
            ->assertJsonPath('data.admin_last_read_at', null);

        Sanctum::actingAs($admin);
        $this->patchJson($this->apiUrl("chat/admin/conversations/{$conversation->id}/read"))
            ->assertOk();

        Sanctum::actingAs($customer);
        $readAt = $conversation->fresh()->admin_last_read_at;
        $this->assertNotNull($readAt);
        $this->getJson($this->apiUrl('chat/conversation/messages'))
            ->assertOk()
            ->assertJsonPath('data.admin_last_read_at', $readAt->toISOString());
    }

    public function test_admin_poll_exposes_customer_read_time_after_customer_reads(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::findOrCreate('chat.view', 'web'));
        $conversation = Conversation::query()->create([
            'user_id' => $customer->id,
            'status' => 'open',
        ]);
        $url = $this->apiUrl("chat/admin/conversations/{$conversation->id}/messages");

        Sanctum::actingAs($admin);
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.conversation.user_last_read_at', null);

        Sanctum::actingAs($customer);
        $this->postJson($this->apiUrl('chat/conversation/read'))->assertOk();

        Sanctum::actingAs($admin);
        $readAt = $conversation->fresh()->user_last_read_at;
        $this->assertNotNull($readAt);
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.conversation.user_last_read_at', $readAt->toISOString());
    }
}
