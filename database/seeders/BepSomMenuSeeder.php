<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BepSomMenuSeeder extends Seeder
{
    // Prices use the legacy catalog unit of 1,000 VND.
    private const MENU = [
        [1, 'Toast giăm bông phô mai', 42, 'Bánh mì nướng giòn kẹp giăm bông và phô mai tan chảy.'],
        [1, 'Bánh mì heo quay', 39, 'Heo quay da giòn với dưa leo, đồ chua và rau mùi.'],
        [1, 'Bagel cá hồi xông khói', 69, 'Bagel kẹp cá hồi, kem phô mai, hành tím và thì là.'],
        [1, 'Sandwich cá ngừ', 42, 'Bánh mì mềm kẹp cá ngừ trộn sốt và xà lách.'],
        [1, 'Burger bò trứng', 59, 'Bò áp chảo, trứng ốp la và phô mai trên bánh brioche.'],
        [1, 'Panini gà sốt pesto', 55, 'Bánh ép nóng với thịt gà, ớt chuông và sốt húng quế.'],
        [2, 'Croissant kem dâu', 48, 'Bánh sừng bò kẹp kem tươi và dâu tây cắt lát.'],
        [2, 'Croissant hạt dẻ cười', 52, 'Kem hạt dẻ cười và hạt rang trên lớp bánh bơ giòn.'],
        [2, 'Bánh xoắn chocolate', 39, 'Bột ngàn lớp cuộn chocolate đen, nướng vàng.'],
        [2, 'Danish việt quất', 45, 'Bánh ngàn lớp nhân kem trứng và quả việt quất.'],
        [2, 'Bánh táo tam giác', 38, 'Vỏ bánh xếp lớp bọc táo nấu quế.'],
        [2, 'Bánh tai voi bơ', 32, 'Bánh palmier giòn phủ đường caramel.'],
        [4, 'Bánh chuối óc chó', 35, 'Bánh chuối chín nướng với hạt óc chó.'],
        [4, 'Bánh bơ chanh vàng', 35, 'Cốt bánh bơ mềm phủ đường và vỏ chanh vàng.'],
        [4, 'Muffin chocolate', 32, 'Bánh muffin cacao phủ chocolate miếng.'],
        [3, 'Cà phê dừa đá', 39, 'Cà phê đậm vị với sữa dừa và cơm dừa rang.'],
        [3, 'Nước cam ép', 35, 'Cam ép dùng lạnh với lát cam tươi.'],
        [3, 'Sữa dâu tươi', 39, 'Sữa tươi lạnh với dâu tây nghiền và dâu cắt lát.'],
        [3, 'Trà chanh bạc hà', 29, 'Trà đen ủ với chanh tươi và lá bạc hà.'],
        [3, 'Cacao sữa đá', 36, 'Cacao pha sữa và đá viên, phủ vụn chocolate.'],
        [3, 'Sinh tố xoài', 42, 'Xoài chín xay mịn với sữa, thêm xoài cắt hạt lựu.'],
        [5, 'Bánh kem chocolate', 52, 'Ba lớp bánh cacao xen kẽ kem chocolate.'],
        [5, 'Mousse matcha', 49, 'Kem mousse trà xanh trên đế bánh matcha.'],
        [5, 'Cheesecake xoài', 52, 'Bánh phô mai đế quy, phủ sốt xoài và xoài tươi.'],
        [5, 'Bánh cà rốt óc chó', 48, 'Bánh cà rốt nướng xen kem phô mai và hạt óc chó.'],
        [5, 'Flan caramel', 25, 'Bánh trứng sữa hấp mềm với caramel.'],
        [5, 'Panna cotta dâu', 39, 'Kem sữa đông mềm với sốt dâu và dâu tươi.'],
        [6, 'Salad tôm bơ', 65, 'Tôm áp chảo, bơ tươi, cà chua bi và xà lách.'],
        [6, 'Salad Hy Lạp', 55, 'Dưa leo, cà chua, ô liu và phô mai feta.'],
        [6, 'Toast cá hồi bơ', 69, 'Bánh mì nướng phủ bơ nghiền, cá hồi xông khói và hành tím.'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $groups = DB::table('sanpham_nhom')->whereBetween('id', [91001, 91006])->orderBy('id')->lockForUpdate()->pluck('id');
            if ($groups->count() !== 6) {
                throw new \RuntimeException('Cần nhập sáu nhóm món gốc của Bếp Sớm trước.');
            }
            foreach (self::MENU as $index => [$group, $name, $price, $description]) {
                $number = $index + 25;
                $id = 'FF-MORNING-'.$number;
                $photo = 'bep-som-'.$number.'.webp';
                if (!is_file(public_path('upload/'.$photo))) {
                    throw new \RuntimeException('Thiếu ảnh '.$photo);
                }
                if (DB::table('sanpham1')->where('masp', $id)->orWhere('tensp', $name)->exists()) {
                    continue;
                }
                $unit = $group === 3 ? 'ly' : 'phần';
                DB::table('sanpham1')->insert([
                    'masp'=>$id, 'tensp'=>$name, 'nhom_id'=>91000+$group, 'mota'=>$description,
                    'dongiacu'=>$price, 'dongiamoi'=>$price, 'img1'=>$photo, 'enable'=>1,
                    'kichthuoc'=>'1 '.$unit, 'unit'=>$unit, 'ngaydang'=>now()->toDateString(),
                    'nguoidang'=>'Bếp Sớm', 'ghichu'=>'Ảnh minh họa món ăn.',
                ]);
            }
        });
    }
}
