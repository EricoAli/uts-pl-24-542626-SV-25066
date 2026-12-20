<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleProduct(int $stock = 20): Product
    {
        return Product::create([
            'sku' => 'SKU-ADJ-'.uniqid(),
            'name' => 'Kopi Arabika Gayo',
            'category' => 'Minuman',
            'price' => 35000,
            'stock' => $stock,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_stock_adjustments(): void
    {
        $product = $this->createSampleProduct();

        $this->getJson("/api/products/{$product->id}/stock-adjustments")
            ->assertStatus(401);

        $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'in',
            'quantity' => 5,
            'reference_code' => 'ADJ-UNAUTH-01',
            'reason' => 'Restok pagi',
        ])->assertStatus(401);
    }

    public function test_stock_adjustment_updates_product_stock_and_returns_history(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->createSampleProduct(20);

        $inResponse = $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'in',
            'quantity' => 10,
            'reference_code' => 'ADJ-IN-001',
            'reason' => 'Restok dari gudang utama',
        ]);

        $inResponse->assertStatus(201)
            ->assertJsonPath('data.type', 'in')
            ->assertJsonPath('data.quantity', 10)
            ->assertJsonPath('data.reference_code', 'ADJ-IN-001')
            ->assertJsonPath('current_stock', 30);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 30,
        ]);

        $historyResponse = $this->getJson("/api/products/{$product->id}/stock-adjustments");
        $historyResponse->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'ADJ-IN-001');
    }

    public function test_outbound_adjustment_exceeding_stock_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->createSampleProduct(5);

        $response = $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'out',
            'quantity' => 8,
            'reference_code' => 'ADJ-OUT-OVER-01',
            'reason' => 'Koreksi barang rusak',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
        ]);
    }

    public function test_fourth_outbound_adjustment_same_day_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->createSampleProduct(50);

        for ($i = 1; $i <= 3; $i++) {
            $this->postJson("/api/products/{$product->id}/stock-adjustments", [
                'type' => 'out',
                'quantity' => 2,
                'reference_code' => "ADJ-OUT-DAY-0{$i}",
                'reason' => "Koreksi keluar ke-{$i}",
            ])->assertStatus(201);
        }

        $fourthResponse = $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'out',
            'quantity' => 1,
            'reference_code' => 'ADJ-OUT-DAY-04',
            'reason' => 'Koreksi keluar ke-4',
        ]);

        $fourthResponse->assertStatus(422);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 44,
        ]);
    }

    public function test_duplicate_reference_code_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->createSampleProduct(20);

        $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'in',
            'quantity' => 5,
            'reference_code' => 'ADJ-DUP-001',
            'reason' => 'Restok pertama',
        ])->assertStatus(201);

        $this->postJson("/api/products/{$product->id}/stock-adjustments", [
            'type' => 'in',
            'quantity' => 3,
            'reference_code' => 'ADJ-DUP-001',
            'reason' => 'Restok duplikat',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['reference_code']);
    }
}
