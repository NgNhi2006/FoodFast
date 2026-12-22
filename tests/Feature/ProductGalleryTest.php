<?php
namespace Tests\Feature;
use App\Support\FoodImage;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
class ProductGalleryTest extends TestCase
{
 use DatabaseTransactions;
 public function test_four_crops_of_one_dish_are_one_photo():void
 {
  $p=(object)array_combine(['img1','img2','img3','img4'],array_map(fn($n)=>"foodfast-bakery-2-4-view$n.webp",range(1,4)));
  $this->assertSame(['foodfast-bakery-2-4-view1.webp'],FoodImage::gallery($p));
 }
 public function test_distinct_photographs_remain_available_and_repeated_names_are_removed():void
 {
  $this->assertSame(['first-unique.jpg','second-unique.jpg'],FoodImage::gallery((object)['img1'=>'first-unique.jpg','img2'=>'second-unique.jpg','img3'=>'first-unique.jpg','img4'=>null]));
 }
 public function test_detail_uses_honest_gallery_and_accessible_zoom_without_changing_product():void
 {
  $product=Product::firstOrFail();$original=$product->getAttributes();
  $product->update(array_combine(['img1','img2','img3','img4'],array_map(fn($n)=>"foodfast-morning-1-view$n.webp",range(1,4))));
  $this->get('/mon/'.$product->getKey())->assertOk()->assertSee('data-image-open',false)->assertSee('<dialog id="product-image-viewer"',false)->assertSee('Phóng to ảnh')->assertDontSee('data-gallery-file=',false)->assertDontSee('cận cảnh từ cùng một ảnh');
  $this->assertSame($original['dongiamoi'],$product->fresh()->dongiamoi);
 }
}
