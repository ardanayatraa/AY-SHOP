<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class StoreChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_chat_receives_the_signed_in_sellers_store_token_and_revokes_it_on_logout(): void
    {
        $user = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $user->id, 'store_name' => 'Token Store', 'slug' => 'token-store', 'city' => 'Denpasar']);

        $response = $this->actingAs($user)->get('/seller-center/store')->assertOk();
        $plainTextToken = session('hub_store_chat.token');
        $token = PersonalAccessToken::findToken($plainTextToken);

        $response->assertSee('#host='.rawurlencode($plainTextToken), false);
        $this->assertSame($user->id, $token->tokenable_id);
        $this->assertSame(['read', 'store:read', 'store:write'], $token->abilities);
        $this->assertFalse($token->can('write'));
        $this->assertNotNull($token->expires_at);

        $this->post('/logout')->assertRedirect('/');
        $this->assertNull(PersonalAccessToken::findToken($plainTextToken));
    }

    /** @return array{0: User, 1: Product} */
    private function seller(string $slug): array
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $user->id, 'store_name' => ucfirst($slug), 'slug' => $slug, 'city' => 'Denpasar']);
        $category = Category::firstOrCreate(['slug' => 'kaos'], ['name' => 'Kaos']);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name' => 'Kaos '.$slug,
            'slug' => 'kaos-'.$slug, 'description' => 'Kaos', 'price' => 100000, 'stock' => 5, 'is_active' => true]);

        return [$user, $product];
    }

    public function test_sellers_use_the_one_login_chat_with_a_write_token_that_ends_on_logout(): void
    {
        [$user] = $this->seller('admin-store');

        $response = $this->actingAs($user)->get('/seller-center/store')->assertOk();
        $plainTextToken = session('hub_chat.token');
        $token = PersonalAccessToken::findToken($plainTextToken);

        // One Login chat: the Hub learns from /api/me that this is a seller and gives them the admin assistant.
        $this->assertSame(1, substr_count($response->getContent(), 'data-widget="'));
        $response->assertSee('data-widget="'.config('mcp-hub.embed.widget').'" data-token="'.$plainTextToken.'"', false);
        $response->assertSee('data-lang="id"', false);
        $response->assertSee('&lang=id', false);
        $this->assertSame(['read', 'store:read', 'store:write'], $token->abilities);

        $this->post('/logout')->assertRedirect('/');
        $this->assertNull(PersonalAccessToken::findToken($plainTextToken));
    }

    public function test_the_identity_endpoint_tells_the_hub_who_the_user_is(): void
    {
        [$user] = $this->seller('me-store');
        $token = $user->createToken('r', ['read', 'store:read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertOk()
            ->assertJson(['id' => $user->id, 'name' => $user->name, 'role' => 'seller', 'is_seller' => true]);
    }

    public function test_buyers_get_the_same_chat_with_a_read_only_token(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($buyer)->get('/')->assertOk();
        $token = PersonalAccessToken::findToken(session('hub_chat.token'));

        $this->assertSame(1, substr_count($response->getContent(), 'data-widget="'));
        $this->assertSame(['read'], $token->abilities);
        $this->assertFalse($token->can('store:write'));
    }

    public function test_a_store_write_token_changes_only_its_own_products_stock_and_visibility(): void
    {
        [$user, $product] = $this->seller('own-store');
        [, $other] = $this->seller('other-store');
        $write = $user->createToken('t', ['read', 'store:read', 'store:write'])->plainTextToken;
        $read = $user->createToken('r', ['read', 'store:read'])->plainTextToken;

        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['stock' => 12, 'active' => false])
            ->assertOk()->assertJson(['data' => ['id' => $product->id, 'stock' => 12, 'active' => false]]);
        $this->assertSame(12, $product->fresh()->stock);
        $this->assertFalse($product->fresh()->is_active);

        $this->withToken($write)->patchJson("/api/store/products/{$other->id}", ['stock' => 0])->assertNotFound();
        $this->assertSame(5, $other->fresh()->stock);
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['stock' => -1])->assertStatus(422);
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", [])->assertStatus(422);

        app('auth')->forgetGuards();
        $this->withToken($read)->patchJson("/api/store/products/{$product->id}", ['stock' => 1])->assertForbidden();
        $this->assertSame(12, $product->fresh()->stock);
    }

    public function test_a_store_write_token_edits_a_products_details_and_keeps_its_link(): void
    {
        [$user, $product] = $this->seller('edit-store');
        $write = $user->createToken('t', ['read', 'store:read', 'store:write'])->plainTextToken;
        $slug = $product->slug;

        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", [
            'name' => 'Gamis Ayla Baru', 'description' => 'Bahan adem.', 'price' => 250000, 'discount_price' => 199000,
            'material' => 'Silk', 'featured' => true,
        ])->assertOk()->assertJson(['data' => ['name' => 'Gamis Ayla Baru', 'price' => 250000, 'discount_price' => 199000,
            'material' => 'Silk', 'featured' => true]]);
        $fresh = $product->fresh();
        $this->assertSame('Gamis Ayla Baru', $fresh->name);
        $this->assertSame($slug, $fresh->slug);
        $this->assertTrue($fresh->is_featured);

        // A discount must stay below the price, whichever of the two changes; 0 removes it.
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['price' => 150000])->assertStatus(422);
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['discount_price' => 260000])->assertStatus(422);
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['price' => 500])->assertStatus(422);
        $this->withToken($write)->patchJson("/api/store/products/{$product->id}", ['discount_price' => 0])
            ->assertOk()->assertJson(['data' => ['discount_price' => null]]);
        $this->assertSame(250000, $product->fresh()->price);
    }

    public function test_a_store_write_token_deletes_only_its_own_products(): void
    {
        [$user, $product] = $this->seller('delete-store');
        [, $other] = $this->seller('keep-store');
        $write = $user->createToken('t', ['read', 'store:read', 'store:write'])->plainTextToken;
        $read = $user->createToken('r', ['read', 'store:read'])->plainTextToken;

        $this->withToken($read)->deleteJson("/api/store/products/{$product->id}")->assertForbidden();
        app('auth')->forgetGuards();
        $this->withToken($write)->deleteJson("/api/store/products/{$other->id}")->assertNotFound();
        $this->assertNotNull($other->fresh());

        $this->withToken($write)->deleteJson("/api/store/products/{$product->id}")
            ->assertOk()->assertJson(['data' => ['id' => $product->id, 'deleted' => true]]);
        $this->assertNull($product->fresh());
        $this->withToken($write)->deleteJson("/api/store/products/{$product->id}")->assertNotFound();
    }
}
