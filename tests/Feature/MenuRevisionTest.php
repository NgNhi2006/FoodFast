<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MenuRevisionTest extends TestCase
{
 use DatabaseTransactions;
 public function test_category_counts_and_search_keep_query_conditions(): void
 {
  $this->assertSame('foodfast_v2_test',DB::connection()->getDatabaseName());
  $this->get('/thuc-don?nhom_id=3242&timkiem=Hamberger')->assertOk()->assertSee('Loại món')->assertSee('name="timkiem" value="Hamberger"',false)->assertSee('name="nhom_id"',false)->assertSee('2 món phù hợp');
 }
 public function test_missing_product_in_old_cart_cannot_create_a_new_order(): void
 {
  $this->assertSame('foodfast_v2_test',DB::connection()->getDatabaseName());DB::table('taikhoan')->where('tendangnhap','bac11')->update(['enable'=>1,'password_change_required'=>0]);$count=DB::table('bill')->count();
  $this->withSession(['user'=>'bac11','auth_version'=>1,'cart'=>['__removed_product'=>['id'=>'__removed_product','name'=>'Món đã xóa','image'=>'a1.jpg','price'=>41,'quantity'=>1]]])->post('/dat-hang',['hoten'=>'Test','diachi'=>'Test address','dienthoai'=>'0900000000','email'=>'test@example.test'])->assertRedirect(route('cart'))->assertSessionHas('error');
  $this->assertSame($count,DB::table('bill')->count());
 }
 public function test_morning_asset_frame_metadata_does_not_affect_existing_uploads(): void
 {
  $this->assertNull(\App\Support\FoodImage::frame('a1.jpg'));$this->assertSame(2,\App\Support\FoodImage::frame('foodfast-morning-5-view4.webp')['column']);$this->assertSame(1,\App\Support\FoodImage::frame('foodfast-morning-5-view4.webp')['row']);
 }
}
