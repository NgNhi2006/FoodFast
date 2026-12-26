<?php

namespace App\Support;

class FoodImage
{
    public static function spinUrl(string $filename): string
    {
        if (preg_match('/^bepam-angle-([0-9]{2})-([0-9]{2})\.webp$/', $filename, $m)) {
            $path='media/products/'.$m[1].'/spin-clean/'.$m[2].'.webp';
            if (is_file(public_path($path))) return asset($path).'?v='.filemtime(public_path($path));
        }
        return self::url($filename);
    }
    /** Match only filenames shipped with the menu, leaving shop uploads untouched. */
    private static function menuNumber(?string $filename): ?int
    {
        if (preg_match('/^foodfast-morning-([0-5])-view1\.webp$/', (string) $filename, $m)) {
            return 1 + (int) $m[1];
        }
        if (preg_match('/^foodfast-bakery-([1-3])-([0-5])-view1\.webp$/', (string) $filename, $m)) {
            return 1 + 6 * (int) $m[1] + (int) $m[2];
        }
        if (preg_match('/^bep-som-(2[5-9]|[34]\d|5[0-4])\.webp$/', (string) $filename, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    public static function displayFile(?string $filename): ?string
    {
        $number = self::menuNumber($filename);
        if ($number && is_file(public_path(sprintf('media/menu/%02d-1-960.webp', $number)))) {
            return sprintf('menu-%02d-1.webp', $number);
        }

        return $filename;
    }

    public static function retinaUrl(?string $filename, int $width): ?string
    {
        if (!preg_match('/^menu-\d{2}-[1-4]\.webp$/', (string) $filename)) {
            return null;
        }

        return match ($width) {
            360 => self::url($filename, 960),
            960 => self::url($filename, 1920),
            default => null,
        };
    }

    public static function url(?string $filename, int $width = 720): string
    {
        $filename = self::displayFile($filename);
        if (preg_match('/^menu-(\d{2}-[1-4])\.webp$/', (string) $filename, $m)) {
            $size = match (true) {
                $width <= 0, $width > 960 => 1920,
                $width <= 200 => 200,
                $width <= 480 => 480,
                default => 960,
            };
            return asset("media/menu/{$m[1]}-{$size}.webp");
        }
        if (preg_match('/^bepam-angle-([0-9]{2})-([0-9]{2})\.webp$/', (string)$filename, $m)) {
            $path='media/products/'.$m[1].'/'.$m[2].'.webp';
            return asset($path).'?v='.(is_file(public_path($path))?filemtime(public_path($path)):1);
        }
        if($frame=self::frame($filename))return asset('upload/'.$frame['source']);
        $name = hash('sha256', (string) $filename).'-'.$width.'.webp';
        return is_file(public_path('food-images/'.$name)) ? asset('food-images/'.$name) : asset('upload/'.$filename);
    }

    /** One entry per actual photograph, never one per crop of an atlas cell. */
    public static function gallery(object $product): array
    {
        $number = self::menuNumber($product->img1 ?? null);
        $hasSet = $number && ($product->masp ?? '') === sprintf('FF-MORNING-%02d', $number)
            && is_file(public_path(sprintf('media/menu/%02d-3-1920.webp', $number)));

        if (!$hasSet && ($product->masp ?? '') === 'FF-MORNING-02' && self::turntable($product) && is_file(public_path('media/products/02/20.webp'))) return array_map(fn($i) => sprintf('bepam-angle-02-%02d.webp', $i), [20,21,22,23]);
        if (!$hasSet && ($sequence = self::turntable($product))) return array_merge([$product->img1], array_map(fn($i) => $sequence[$i], [4,8,12]));
        $images = []; $seen = [];
        foreach (['img1', 'img2', 'img3', 'img4'] as $field) {
            $filename = $product->$field ?? null;
            if (!$filename) continue;
            $frame = self::frame($filename);
            $path = public_path('upload/'.basename($filename));
            $key = $frame
                ? $frame['source'].':'.$frame['column'].':'.$frame['row']
                : (is_file($path) ? hash_file('sha256', $path) : $filename);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $images[] = $frame ? preg_replace('/-view[1-4]\.webp$/', '-view1.webp', $filename) : $filename;
        }
        if ($hasSet) {
            // Replace the old cover and its duplicate crops, keep extra shop photographs.
            array_shift($images);
            $angles = array_map(fn ($i) => sprintf('menu-%02d-%d.webp', $number, $i), [1, 2, 3]);
            if (is_file(public_path(sprintf('media/menu/%02d-4-1920.webp', $number)))) {
                $angles[] = sprintf('menu-%02d-4.webp', $number);
            }
            return array_merge($angles, $images);
        }

        return $images;
    }

    /** Only attach generated sets to their original catalog image, never to later admin uploads. */
    public static function turntable(object $product): array
    {
        $path = public_path('media/products/manifest.json');
        static $manifest = null;
        if ($manifest === null) $manifest = is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
        $entry = $manifest[$product->img1 ?? ''] ?? null;
        if (!$entry || ($product->masp ?? '') !== $entry['product']) return [];
        return $entry['frames'];
    }

    public static function frame(?string $filename): ?array
    {
        if(preg_match('/^foodfast-morning-([0-5])-view([1-4])\.webp$/',(string)$filename,$matches)){$tile=(int)$matches[1];$view=(int)$matches[2];$source='foodfast-morning-source.webp';}
        elseif(preg_match('/^foodfast-bakery-([1-3])-([0-5])-view([1-4])\.webp$/',(string)$filename,$matches)){$tile=(int)$matches[2];$view=(int)$matches[3];$source='foodfast-bakery-source-'.$matches[1].'.webp';}
        else return null;
        return ['source'=>$source,'column'=>$tile%3,'row'=>intdiv($tile,3),'zoom'=>[1=>1,2=>1.18,3=>1.35,4=>1.35][$view],'origin'=>[1=>'50% 50%',2=>'50% 50%',3=>'35% 50%',4=>'65% 50%'][$view]];
    }
}
