<?php
namespace Tests\Feature;
use Tests\TestCase;
class BrandHomepageTest extends TestCase
{
 use \Illuminate\Foundation\Testing\DatabaseTransactions;

 public function test_home_film_accepts_range_requests_for_the_two_video_sizes(): void
 {
  foreach (['binh-minh-v4.mp4', 'binh-minh-v4-small.mp4'] as $file) {
   $this->get('/banner/'.$file, ['Range' => 'bytes=0-1'])
    ->assertStatus(206)->assertHeader('Content-Type', 'video/mp4')
    ->assertHeader('Content-Length', '2')
    ->assertHeader('Content-Range', 'bytes 0-1/'.filesize(public_path('brand/'.$file)));
  }
  $this->get('/banner/binh-minh-v4.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
  $this->get('/banner/other.mp4')->assertNotFound();
 }

 public function test_home_uses_the_responsive_film_unless_the_shop_selects_a_photo(): void
 {
  $this->assertSame('foodfast_v2_test', \Illuminate\Support\Facades\DB::connection()->getDatabaseName());
  $this->withoutVite();
  \App\Support\ShopSettings::put('content', []);
  $this->get('/')->assertOk()
   ->assertSee('Nắng còn mơ,')->assertSee('bơ đã thức.')
   ->assertSee('Vàng ươm một góc ban mai,')->assertSee('Bếp vừa nướng nắng, mời ai ăn cùng.')
   ->assertSee('autoplay muted playsinline loop', false)
   ->assertSeeInOrder(['binh-minh-v4.webp', 'binh-minh-v4-small.mp4', 'binh-minh-v4.mp4'], false)
   ->assertSee('aria-controls="sunrise-video"', false)
   ->assertDontSee('data-bakery-hero', false);

  \App\Support\ShopSettings::put('content', [
   'hero_title' => 'Bánh hôm nay', 'hero_image' => 'shop.webp', 'hero_phone_image' => 'phone.webp',
  ]);
  $this->get('/')->assertOk()->assertSee('Bánh hôm nay')
   ->assertSee('upload/shop.webp', false)->assertSee('upload/phone.webp', false)
   ->assertDontSee('binh-minh-v4', false)->assertDontSee('home-video.js', false);
 }

 public function test_home_introduces_foodfast_with_new_identity_and_limited_product_selection():void
 {
  $this->get('/')->assertOk()->assertSee('brand/bep-som-logo.svg',false)->assertSee('brand/brand-hero.webp',false)->assertSee('id="foodfast-story"',false)->assertSee('Hôm nay, bạn thích gì?')->assertSee('Hỏi đáp về đặt hàng')->assertDontSee('class="food-opening"',false);
 }
 public function test_extended_food_images_resolve_correct_sheet_and_frame():void
 {
  $frame=\App\Support\FoodImage::frame('foodfast-bakery-3-5-view4.webp');$this->assertSame('foodfast-bakery-source-3.webp',$frame['source']);$this->assertSame(2,$frame['column']);$this->assertSame(1,$frame['row']);$this->assertSame(1.35,$frame['zoom']);
 }
 public function test_identity_assets_are_valid_and_menu_plan_has_balanced_real_types():void
 {
  foreach(['mark.svg','favicon.svg']as $file){$dom=new \DOMDocument();$this->assertTrue($dom->load(public_path('brand/'.$file)));$this->assertSame(1,$dom->getElementsByTagName('path')->length);}
  $menu=require base_path('work/bakery-menu.php');$this->assertCount(24,$menu['meals']);$this->assertCount(6,$menu['groups']);$counts=array_count_values(array_column($menu['meals'],'group'));foreach($counts as $count)$this->assertSame(4,$count);
 }
}
