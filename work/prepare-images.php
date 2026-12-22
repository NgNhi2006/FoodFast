<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$names=['a1.jpg','a3.jpg'];
foreach(App\Models\Product::all() as $product) foreach(['img1','img2','img3','img4'] as $field) if($product->$field) $names[]=$product->$field;
foreach(Illuminate\Support\Facades\DB::table('cart')->pluck('img') as $name) if($name) $names[]=$name;
$dir=public_path('food-images');if(!is_dir($dir))mkdir($dir,0755,true);
$manifest=[];
foreach(array_unique($names) as $name) {
    $source=public_path('upload/'.$name);if(!is_file($source))continue;
    $image=@imagecreatefromstring(file_get_contents($source));if(!$image)continue;
    $w=imagesx($image);$h=imagesy($image);
    foreach([360,720] as $size) {
        $newW=min($w,$size);$newH=(int)round($h*$newW/$w);
        $copy=imagecreatetruecolor($newW,$newH);imagealphablending($copy,false);imagesavealpha($copy,true);
        imagecopyresampled($copy,$image,0,0,0,0,$newW,$newH,$w,$h);
        $target=hash('sha256',$name).'-'.$size.'.webp';imagewebp($copy,$dir.'/'.$target,82);
        $manifest[]=['file'=>'food-images/'.$target,'origin'=>'Existing V2 upload/'.$name,'source_sha256'=>hash_file('sha256',$source),'source_bytes'=>filesize($source),'bytes'=>filesize($dir.'/'.$target),'width'=>$newW,'height'=>$newH];
    }
}
file_put_contents(base_path('docs/image-provenance.json'),json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo count($manifest)." derived images; originals unchanged.\n";
