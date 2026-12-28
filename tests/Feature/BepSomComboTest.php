<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\BepSomComboSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BepSomComboTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fixed_combos_can_be_seeded_twice_and_added_at_the_set_price(): void
    {
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        $this->withoutVite();
        Category::firstOrCreate(['id' => 91001], ['tennhom' => 'Bánh mặn', 'visible' => true]);
        foreach ([1 => 32, 6 => 29, 7 => 45, 13 => 28, 18 => 35, 20 => 35, 31 => 48] as $number => $price) {
            Product::firstOrCreate(['masp' => sprintf('FF-MORNING-%02d', $number)], [
                'nhom_id' => 91001,
                'tensp' => 'Món thử '.$number,
                'dongiacu' => $price,
                'dongiamoi' => $price,
                'img1' => 'combo-test-dish-'.$number.'.webp',
                'enable' => true,
            ]);
        }

        $this->seed(BepSomComboSeeder::class);
        $this->seed(BepSomComboSeeder::class);
        $this->assertSame(3, Product::where('nhom_id', 91007)->count());
        $this->get('/thuc-don?nhom_id=91007')->assertOk()
            ->assertSee('Combo Nắng Giòn')->assertSee('Combo Bữa Sớm Đầy Đặn')->assertSee('Combo Dâu Hẹn Latte');

        $combo = Product::findOrFail('FF-COMBO-02');
        $this->assertSame([
            'combo-bua-som-day-dan-poster.webp',
            'combo-bua-som-day-dan-v2-1.webp',
            'combo-bua-som-day-dan-v2-2.webp',
            'combo-bua-som-day-dan-v2-3.webp',
        ], \App\Support\FoodImage::gallery($combo));

        // Verify that rerunning the seed upgrades a previously installed set.
        $combo->update([
            'tensp' => 'Combo Ăn No · Món thử 7 + Món thử 13 + Món thử 20',
            'img1' => 'combo-test-dish-7.webp',
            'img2' => 'combo-test-dish-13.webp',
            'img3' => 'combo-test-dish-20.webp',
            'img4' => null,
        ]);
        $this->seed(BepSomComboSeeder::class);
        $this->assertSame('Combo Bữa Sớm Đầy Đặn · Món thử 7 + Món thử 13 + Món thử 20', $combo->refresh()->tensp);
        $this->assertSame('combo-bua-som-day-dan-v2-3.webp', $combo->img4);

        DB::table('taikhoan')->insert([
            'tendangnhap' => 'combo-test',
            'matkhau' => Hash::make(bin2hex(random_bytes(16))),
            'hoten' => 'Kiểm thử combo',
            'email' => 'combo-test@example.test',
            'enable' => 1,
            'role' => 'customer',
        ]);
        $this->withSession(['user' => 'combo-test', 'auth_version' => 1])
            ->postJson('/gio-hang', ['masp' => 'FF-COMBO-02', 'soluong' => 2])
            ->assertOk()->assertJsonPath('quantity', 2)
            ->assertSessionHas('cart.FF-COMBO-02.price', 95);
        $this->get('/gio-hang')->assertOk()->assertSee('190.000');
    }
}
