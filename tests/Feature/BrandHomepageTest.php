<?php
namespace Tests\Feature;
use Tests\TestCase;
class BrandHomepageTest extends TestCase
{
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
