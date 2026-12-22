<?php
$root=dirname(__DIR__);$source=$root.'/storage/app/security/design-assets';$dest=$root.'/public/brand';
if(!is_dir($dest))mkdir($dest,0755,true);
$manifest=[];
foreach(['menu-atlas-1','menu-atlas-2','menu-atlas-3','brand-hero'] as $name){
 $input=$source.'/'.$name.'.png';$output=$dest.'/'.$name.'.webp';$image=imagecreatefrompng($input);if(!$image)throw new RuntimeException('Generated asset missing');
 if(!imagewebp($image,$output,88))throw new RuntimeException('WebP export failed');
 $size=getimagesize($output);$manifest[$name]=['width'=>$size[0],'height'=>$size[1],'bytes'=>filesize($output),'sha256'=>hash_file('sha256',$output),'origin'=>'Original AI-generated FoodFast illustration; exact prompt retained in private design-assets/prompts.json'];
}
foreach(range(1,3)as $set){$input=$dest.'/menu-atlas-'.$set.'.webp';$shared=$root.'/public/upload/foodfast-bakery-source-'.$set.'.webp';if(!is_file($shared))copy($input,$shared);foreach(range(0,5)as $tile)foreach(range(1,4)as $view){$alias=$root.'/public/upload/foodfast-bakery-'.$set.'-'.$tile.'-view'.$view.'.webp';if(!is_file($alias)&&!link($shared,$alias)&&!copy($shared,$alias))throw new RuntimeException('Image alias creation failed');}}
file_put_contents($root.'/docs/bakery-assets.json',json_encode($manifest,JSON_PRETTY_PRINT));echo json_encode($manifest,JSON_PRETTY_PRINT).PHP_EOL;
