<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartPresentationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['enable'=>1, 'password_change_required'=>0, 'session_version'=>1]);
        $this->withSession(['user'=>'bac11', 'auth_version'=>1, 'cart'=>[
            '245'=>['id'=>'245','name'=>'Món thử','image'=>'foodfast-morning-0-view1.webp','price'=>41,'quantity'=>2],
            'another'=>['id'=>'another','name'=>'Món khác','image'=>'','price'=>10,'quantity'=>1],
        ]]);
    }

    public function test_quantity_json_uses_session_prices_and_returns_vnd_totals(): void
    {
        $this->postJson('/gio-hang/245/so-luong', ['soluong'=>3, 'price'=>1, 'total'=>1])
            ->assertOk()->assertExactJson(['quantity'=>3, 'subtotal'=>123000, 'total'=>133000, 'count'=>4])
            ->assertSessionHas('cart.245.quantity', 3)->assertSessionHas('cart.245.price', 41);
    }

    public function test_invalid_and_missing_items_do_not_report_a_successful_save(): void
    {
        $this->postJson('/gio-hang/245/so-luong', ['soluong'=>1000])->assertUnprocessable()->assertSessionHas('cart.245.quantity', 2);
        $this->postJson('/gio-hang/missing/so-luong', ['soluong'=>3])->assertStatus(409)->assertSessionMissing('cart.missing');
    }

    public function test_cart_renders_photographs_and_native_forms_still_work(): void
    {
        $this->get('/gio-hang')->assertOk()->assertSee('basket-photo', false)->assertSee('92.000')->assertSee('name="diachi"', false);
        $this->from('/gio-hang')->post('/gio-hang/245/so-luong', ['soluong'=>4])->assertRedirect('/gio-hang')->assertSessionHas('cart.245.quantity', 4);
        $this->post('/gio-hang/245/xoa')->assertRedirect(route('cart'))->assertSessionMissing('cart.245');
    }

    public function test_add_json_stays_on_the_page_and_merges_server_priced_items(): void
    {
        $this->postJson('/gio-hang', ['masp'=>'245', 'soluong'=>3, 'price'=>1])
            ->assertOk()->assertJsonPath('added', 3)->assertJsonPath('quantity', 5)->assertJsonPath('count', 6)
            ->assertSessionHas('cart.245.quantity', 5)->assertSessionHas('cart.245.price', 41);
        $this->from(route('catalog'))->post('/gio-hang', ['masp'=>'245', 'soluong'=>1])
            ->assertRedirect(route('catalog'))->assertSessionHas('cart.245.quantity', 6);
    }

    public function test_add_limit_and_guest_json_requests_do_not_navigate_or_modify_items(): void
    {
        $this->postJson('/gio-hang', ['masp'=>'245', 'soluong'=>999])->assertUnprocessable()->assertSessionHas('cart.245.quantity', 2);
        $this->withSession(['user'=>null])->postJson('/gio-hang', ['masp'=>'245', 'soluong'=>1])
            ->assertUnauthorized()->assertSessionHas('cart.245.quantity', 2);
    }
}
