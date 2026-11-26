<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminStartChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_find_a_customer_and_start_their_support_thread(): void
    {
        $base = 'https://'.config('app.api_domain').'/v1/chat';
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $admin->givePermissionTo(Permission::findOrCreate('chat.view', 'web'));
        Sanctum::actingAs($admin);
        $start = "$base/admin/customers/{$customer->id}/messages";

        $this->getJson("$base/admin/customers")->assertForbidden();
        $this->postJson($start, ['message' => 'Hello'])->assertForbidden();
        $admin->givePermissionTo(Permission::findOrCreate('chat.reply', 'web'));
        $this->getJson("$base/admin/customers")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer->id)->assertJsonPath('data.0.conversation_id', null);
        $this->postJson("$base/admin/customers/{$admin->id}/messages", ['message' => 'Hello'])->assertNotFound();
        $this->postJson($start, ['message' => ' '])->assertUnprocessable();
        $this->assertDatabaseCount('conversations', 0);
        $id = $this->postJson($start, ['message' => 'Hello'])->assertCreated()->json('conversation_id');
        $this->getJson("$base/admin/customers")->assertJsonPath('data.0.conversation_id', $id);
        Sanctum::actingAs($customer);
        $this->getJson("$base/conversation")->assertOk()->assertJsonPath('data.conversation.unread_count', 1);
        $this->postJson("$base/conversation/messages", ['type' => 'text', 'message' => 'Hi'])->assertCreated();
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 2);
    }
}
