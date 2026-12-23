<?php

namespace App\Support;

use Illuminate\Support\Str;

class ShopJournal
{
    public const CATEGORIES = [
        'mon-moi' => 'Món mới của tiệm',
        'chuyen-trong-bep' => 'Chuyện trong bếp',
        'an-gi-hom-nay' => 'Ăn gì hôm nay',
        'thong-bao' => 'Thông báo & ưu đãi',
    ];

    public const METADATA = ['category', 'excerpt', 'cover_image', 'related_products', 'featured'];

    public static function decorate(object $article): object
    {
        $article->categoryLabel = self::CATEGORIES[$article->category ?? ''] ?? 'Chuyện trong bếp';
        $article->summary = $article->excerpt ?: Str::limit(preg_replace('/^##\s+/m', '', $article->body), 180);
        $article->readingMinutes = max(1, (int) ceil(mb_strlen($article->body) / 1100));
        $article->productIds = json_decode($article->related_products ?? '[]', true) ?: [];

        return $article;
    }

    public static function metadata(object $article): array
    {
        return array_intersect_key((array) $article, array_flip(self::METADATA));
    }

    public static function version(object $article): string
    {
        return hash('sha256', $article->title."\0".$article->body."\0".$article->status."\0".json_encode(self::metadata($article)));
    }
}
