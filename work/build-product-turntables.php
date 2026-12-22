<?php
// Deterministic atlas slicing and WebP export. No database connection or business-data mutation.
$root=dirname(__DIR__);chdir($root);
$menu=require 'work/bakery-menu.php';$meals=array_column($menu['meals'],null,'id');$manifest=[];$report=[];
foreach(glob('storage/app/security/design-assets/turntable-*.json') as $metadata){
 $entry=json_decode(file_get_contents($metadata),true);$id=(int)$entry['id'];$key=sprintf('%02d',$id);$product='FF-MORNING-'.$key;
 if(!isset($meals[$product])||!preg_match('/exec-[a-f0-9-]+\.png/',$entry['output_hint'],$m))continue;
 $source='C:/Users/Nguyen Nhi/.codex/generated_images/01a2936b-f45c-7be3-afdc-9b588f1e56bd/'.$m[0];
 if(!is_file($source))continue;
 $local='storage/app/security/design-assets/turntable-'.$key.'.png';if(!is_file($local))copy($source,$local);
 $image=imagecreatefrompng($local);$width=imagesx($image);$height=imagesy($image);if(abs($width-$height)>4)throw new RuntimeException('Expected square atlas '.$key);
 $directory='public/media/products/'.$key;if(!is_dir($directory))mkdir($directory,0755,true);
 $frames=[];$hashes=[];
 for($frame=0;$frame<16;$frame++){
  $x=(int)round(($frame%4)*$width/4);$y=(int)round(intdiv($frame,4)*$height/4);$cw=(int)round((($frame%4)+1)*$width/4)-$x;$ch=(int)round((intdiv($frame,4)+1)*$height/4)-$y;
  $file=$directory.'/'.sprintf('%02d',$frame).'.webp';
  if(!is_file($file)){$cell=imagecreatetruecolor($cw,$ch);imagecopy($cell,$image,0,0,$x,$y,$cw,$ch);imagewebp($cell,$file,90);unset($cell);}
  $frames[]=sprintf('bepam-angle-%s-%02d.webp',$key,$frame);$hashes[]=hash_file('sha256',$file);
 }
 unset($image);
 $meal=$meals[$product];$original=isset($meal['set'])?'foodfast-bakery-'.$meal['set'].'-'.$meal['tile'].'-view1.webp':'foodfast-morning-'.$meal['tile'].'-view1.webp';
 $manifest[$original]=['product'=>$product,'frames'=>$frames];
 $report[]=['product'=>$product,'generated'=>true,'source'=>basename($local),'source_sha256'=>hash_file('sha256',$local),'atlas_width'=>$width,'atlas_height'=>$height,'frames'=>16,'distinct_frames'=>count(array_unique($hashes))];
}
if(!is_dir('public/media/products'))mkdir('public/media/products',0755,true);
file_put_contents('public/media/products/manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
file_put_contents('docs/product-gallery-assets.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo json_encode(['products'=>count($manifest),'frames'=>count($manifest)*16]).PHP_EOL;
