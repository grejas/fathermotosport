<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reseñas de compras hechas fuera de la web: la API dice el canal y filtra las que tienen fotos. */
class ResenasOrigenTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_api_muestra_el_canal_y_filtra_las_que_tienen_fotos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'slug' => 'p-'.uniqid()]);
        $user = User::factory()->create();
        $conFoto = Review::create(['user_id' => $user->id, 'product_id' => $product->id, 'rating' => 5, 'comment' => 'Llegó perfecto', 'is_approved' => true, 'source' => 'tiktok_live']);
        ReviewImage::forceCreate(['review_id' => $conFoto->id, 'path' => 'resenas/a.webp', 'thumb_path' => 'resenas/a-t.webp', 'width' => 800, 'height' => 800, 'status' => ReviewImage::APROBADA]);
        Review::create(['user_id' => User::factory()->create()->id, 'product_id' => $product->id, 'rating' => 4, 'comment' => 'Bien', 'is_approved' => true, 'source' => 'tiktok_live']);

        $todas = $this->getJson('/api/v1/reviews')->assertOk()->json('data');
        $this->assertCount(2, $todas);
        $this->assertSame('tiktok_live', $todas[0]['source']);
        $this->assertFalse($todas[0]['verified']);

        $fotos = $this->getJson('/api/v1/reviews?with_images=1')->assertOk()->json('data');
        $this->assertCount(1, $fotos);
        $this->assertSame($conFoto->id, $fotos[0]['id']);
    }
}
