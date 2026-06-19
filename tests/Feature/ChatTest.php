<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_access_chat_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('chat.index'));

        $response->assertOk();
    }

    public function test_guests_are_redirected_from_chat(): void
    {
        $response = $this->get(route('chat.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_can_create_conversation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('chat.conversations.store'), [
            'model' => 'openai/gpt-4o-mini',
            'temperature' => 0.7,
            'max_tokens' => 1024,
        ]);

        $response->assertCreated()
            ->assertJsonPath('conversation.model', 'openai/gpt-4o-mini');

        $this->assertDatabaseHas('conversations', [
            'user_id' => $user->id,
            'model' => 'openai/gpt-4o-mini',
        ]);
    }

    public function test_user_cannot_access_other_users_conversation(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $conversation = Conversation::query()->create([
            'user_id' => $owner->id,
            'title' => 'Privada',
            'model' => 'openai/gpt-4o-mini',
            'temperature' => 0.7,
            'max_tokens' => 1024,
        ]);

        $response = $this->actingAs($otherUser)->getJson(
            route('chat.conversations.show', $conversation),
        );

        $response->assertForbidden();
    }

    public function test_sending_message_requires_openrouter_api_key(): void
    {
        config(['services.openrouter.key' => null]);

        $user = User::factory()->create();
        $conversation = Conversation::query()->create([
            'user_id' => $user->id,
            'title' => 'Teste',
            'model' => 'openai/gpt-4o-mini',
            'temperature' => 0.7,
            'max_tokens' => 1024,
        ]);

        $response = $this->actingAs($user)->postJson(
            route('chat.messages.store', $conversation),
            [
                'content' => 'Olá',
                'model' => 'openai/gpt-4o-mini',
                'temperature' => 0.7,
                'max_tokens' => 1024,
            ],
        );

        $response->assertStatus(503);
    }
}
