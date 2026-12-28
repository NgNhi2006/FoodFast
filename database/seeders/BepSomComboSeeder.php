<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BepSomComboSeeder extends Seeder
{
    private const CATEGORY_ID = 91007;

    // Catalog prices are in thousands of dong.
    private const COMBOS = [
        ['FF-COMBO-01', 'Combo Tiết Kiệm', 'Combo Nắng Giòn', 'nang-gion', 55, [
            'FF-MORNING-01' => '1 chiếc',
            'FF-MORNING-06' => '1 ly',
        ]],
        ['FF-COMBO-02', 'Combo Ăn No', 'Combo Bữa Sớm Đầy Đặn', 'bua-som-day-dan', 95, [
            'FF-MORNING-07' => '1 ổ',
            'FF-MORNING-13' => '1 chiếc',
            'FF-MORNING-20' => '1 ly',
        ]],
        ['FF-COMBO-03', 'Combo Ngọt Ngào', 'Combo Dâu Hẹn Latte', 'dau-hen-latte', 75, [
            'FF-MORNING-31' => '1 chiếc',
            'FF-MORNING-18' => '1 ly',
        ]],
        ['FF-COMBO-04', 'Combo Giòn Mát', 'Combo Giòn Mát', 'gion-mat', 59, [
            'FF-MORNING-26' => '1 ổ',
            'FF-MORNING-43' => '1 ly',
        ]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::firstOrCreate(['id' => self::CATEGORY_ID], [
                'tennhom' => 'Combo',
                'ghichu' => 'Bánh và đồ uống bán theo set.',
                'visible' => true,
                'sort_order' => -1,
            ]);
            if ($category->tennhom !== 'Combo') {
                throw new RuntimeException('Mã danh mục combo đang được sử dụng.');
            }

            foreach (self::COMBOS as $index => [$code, $oldLabel, $label, $slug, $price, $portions]) {
                $images = ['img1' => null, 'img2' => null, 'img3' => null, 'img4' => null];
                foreach (range(0, count($portions)) as $position) {
                    $filename = $position === 0 ? "combo-{$slug}-poster.webp" : "combo-{$slug}-v2-{$position}.webp";
                    if (!is_file(public_path('upload/'.$filename))) {
                        throw new RuntimeException('Thiếu ảnh '.$filename);
                    }
                    $images['img'.($position + 1)] = $filename;
                }

                if ($existing = Product::query()->lockForUpdate()->find($code)) {
                    $oldPrefix = $oldLabel.' · ';
                    if ((int) $existing->nhom_id !== self::CATEGORY_ID || $existing->deleted_at) {
                        continue;
                    }
                    if (str_starts_with($existing->tensp, $oldPrefix)) {
                        $existing->update($images + [
                            'tensp' => $label.' · '.substr($existing->tensp, strlen($oldPrefix)),
                        ]);
                    } elseif (in_array($existing->img1, ["combo-{$slug}.webp", "combo-{$slug}-v2-0.webp"], true)) {
                        $existing->update($images);
                    }
                    continue;
                }

                $products = Product::sellable()->whereIn('masp', array_keys($portions))->get()->keyBy('masp');
                $regularPrice = (int) $products->sum('dongiamoi');
                if ($products->count() !== count($portions) || $regularPrice <= $price) {
                    throw new RuntimeException('Kiểm tra món thành phần và giá bán lẻ của '.$label.'.');
                }

                $names = $items = [];
                foreach ($portions as $id => $quantity) {
                    $product = $products->get($id);
                    $names[] = $product->tensp;
                    $items[] = $quantity.' '.$product->tensp;
                }

                // The order snapshots the product name, so the kitchen can read the set contents.
                Product::create($images + [
                    'masp' => $code,
                    'nhom_id' => $category->id,
                    'tensp' => $label.' · '.implode(' + ', $names),
                    'mota' => 'Một set gồm '.implode(', ', $items).'.',
                    'dongiacu' => $regularPrice,
                    'dongiamoi' => $price,
                    'enable' => true,
                    'unit' => 'set',
                    'kichthuoc' => '1 set',
                    'sort_order' => $index,
                    'ngaydang' => now()->toDateString(),
                    'nguoidang' => 'Bếp Sớm',
                ]);
            }
        });
    }
}
