<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class StoreChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_chat_receives_the_signed_in_sellers_read_token_and_revokes_it_on_logout(): void
    {
        $user = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $user->id, 'store_name' => 'Token Store', 'slug' => 'token-store', 'city' => 'Denpasar']);

        $response = $this->actingAs($user)->get('/seller-center/store')->assertOk();
        $plainTextToken = session('hub_store_chat.token');
        $token = PersonalAccessToken::findToken($plainTextToken);

        $response->assertSee('#host='.rawurlencode($plainTextToken), false);
        $this->assertSame($user->id, $token->tokenable_id);
        $this->assertSame(['read', 'store:read'], $token->abilities);
        $this->assertFalse($token->can('write'));
        $this->assertNotNull($token->expires_at);

        $this->post('/logout')->assertRedirect('/');
        $this->assertNull(PersonalAccessToken::findToken($plainTextToken));
    }
}
