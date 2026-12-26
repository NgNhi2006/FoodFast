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

 public function test_catalog_has_unique_zoom_images_and_ingredients_for_each_dish(): void
 {
  foreach (range(1, 54) as $number) {
   $id = sprintf('FF-MORNING-%02d', $number);
   $cover = match (true) {
    $number < 7 => 'foodfast-morning-'.($number-1).'-view1.webp',
    $number < 25 => sprintf('foodfast-bakery-%d-%d-view1.webp', intdiv($number-1, 6), ($number-1)%6),
    default => "bep-som-$number.webp",
   };
   $photos = FoodImage::gallery((object)['masp'=>$id, 'img1'=>$cover]);
   $this->assertNotEmpty(array_values(config("menu_ingredients.$id"))[0]);
   $this->assertSame(FoodImage::url($cover), FoodImage::url($photos[0]));
   $hashes = [];
   foreach ($photos as $photo) {
    foreach ([200, 960, 1920] as $width) {
     $path = public_path(parse_url(FoodImage::url($photo, $width), PHP_URL_PATH));
     $this->assertSame([$width, $width], array_slice(getimagesize($path), 0, 2), $id);
    }
    $hashes[] = hash_file('sha256', $path);
   }
   $this->assertGreaterThanOrEqual(3, count(array_unique($hashes)), $id);
  }
 }

 public function test_custom_shop_photos_are_preserved(): void
 {
  $dish = (object)['masp'=>'FF-MORNING-25','img1'=>'bep-som-25.webp','img2'=>'shop-photo.jpg'];
  $this->assertContains('shop-photo.jpg', FoodImage::gallery($dish));
  $dish->img1 = 'new-cover.jpg';
  $this->assertSame(['new-cover.jpg','shop-photo.jpg'], FoodImage::gallery($dish));
 }
}
