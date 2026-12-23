<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BepSomJournalSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'slug' => 'vi-sao-tiem-mang-ten-bep-som',
                'title' => 'Vì sao tiệm mang tên Bếp Sớm?',
                'category' => 'chuyen-trong-bep',
                'excerpt' => 'Chữ “Bếp” gợi một bữa ăn có người chuẩn bị. Chữ “Sớm” nhắc mình dành thời gian cho bữa đầu ngày. Tên tiệm bắt đầu từ đó.',
                'featured' => true, 'cover' => null,
                'products' => ['Bánh mì trứng', 'Croissant bơ', 'Cà phê sữa đá'],
                'body' => <<<'BODY'
Có những buổi sáng, việc đầu tiên mình nghĩ tới là công việc đang chờ. Đến lúc ngồi xuống mới nhớ ra chưa ăn gì. Bếp Sớm chọn bắt đầu câu chuyện của tiệm từ chính bữa ăn hay bị bỏ qua ấy.

## Chữ “Bếp” là cảm giác có người để tâm

Nhắc đến bếp, chúng mình nghĩ tới một bữa ăn được chuẩn bị cho ai đó. Có thể rất đơn giản: ổ bánh mì kẹp trứng, một phần bánh đặt lên đĩa, ly cà phê vừa chọn đúng vị. Cái tên của tiệm muốn giữ sự gần gũi ấy, để lần đầu chọn món cũng có cảm giác dễ bắt chuyện.

## Chữ “Sớm” là dành một chỗ cho bữa sáng

“Sớm” với Bếp Sớm là lời nhắc đừng để bữa đầu ngày trở thành việc làm cho xong. Nếu hôm nay thích món quen, bạn có bánh mì trứng và cà phê sữa đá. Muốn đổi vị, thử croissant bơ cùng latte. Mỗi người có thể bắt đầu theo một cách khác nhau.

## Bánh Việt và bánh bơ cùng một thực đơn

Chúng mình thích việc một người chọn bánh mì, người đi cùng chọn croissant, còn người thứ ba chỉ muốn ly matcha. Một cuộc hẹn hay một đơn đặt chung vẫn có chỗ cho từng khẩu vị. Đó là lý do thực đơn có cả bánh mặn, bánh ngọt, món nhẹ và đồ uống.

## Điều tiệm mong bạn nhớ

Một cái tên sẽ trở nên thân quen qua những lần quay lại. Chúng mình mong khi cần tìm bữa sáng hoặc mua một phần bánh cho người bạn đang chờ, bạn nhớ được món mình thích ở Bếp Sớm. Nếu còn phân vân, cứ gửi lời nhắn hỏi tiệm trước khi chọn.
BODY,
            ],
            [
                'slug' => 'lan-dau-ghe-bep-som-thu-mon-nao',
                'title' => 'Lần đầu ghé Bếp Sớm, thử món nào?',
                'category' => 'an-gi-hom-nay',
                'excerpt' => 'Bắt đầu từ khẩu vị của bạn: một món mặn cho bữa sáng, bánh bơ bên ly cà phê hay một phần bánh kem để nhâm nhi.',
                'featured' => false, 'cover' => 'Bánh mì trứng',
                'products' => ['Bánh mì trứng', 'Croissant bơ', 'Tiramisu', 'Quiche rau củ'],
                'body' => <<<'BODY'
Mở một thực đơn lạ thường có hai kiểu phân vân: món nào nghe cũng muốn thử, hoặc chưa biết chọn từ đâu. Với Bếp Sớm, bạn có thể bắt đầu bằng câu hỏi đơn giản hơn: lúc này mình muốn ăn mặn, ăn ngọt hay chỉ uống một ly gì đó?

## Muốn một bữa sáng quen vị

Bánh mì trứng là điểm bắt đầu dễ hình dung: bánh mì, trứng và rau trong một phần ăn. Nếu muốn đổi cách thưởng thức trứng, xem thêm toast bơ trứng. Hai món cùng có trứng nhưng cảm giác cầm ăn và cách kết hợp với bánh khác nhau; hãy mở mô tả để chọn món hợp với bạn.

## Thích bánh bơ cùng cà phê

Croissant bơ cho bạn làm quen với nhóm bánh bơ của tiệm. Khi muốn có thêm vị, thực đơn còn croissant hạnh nhân và croissant chocolate. Dùng cùng latte nóng nếu thích cà phê có sữa, hoặc cà phê sữa đá nếu muốn một ly theo gu quen thuộc.

## Tìm một phần bánh cho giờ nghỉ

Tiramisu là gợi ý cho người thích cà phê và cacao trong món ngọt. Cheesecake việt quất hay bánh kem dâu là hướng khác nếu bạn đang nghĩ tới trái cây. Không nhất thiết phải chọn nhiều ngay lần đầu: một phần bánh và ly nước hợp ý đã đủ để biết mình muốn thử gì lần sau.

## Muốn một lựa chọn ngoài bánh ngọt

Bạn có thể xem quiche rau củ, salad gà nướng hoặc sữa chua granola trong nhóm Món nhẹ. Tên nhóm chỉ giúp tìm nhanh; thông tin từng món mới là chỗ để đọc trước khi đặt.

Giá và các món đang có nằm trong Thực đơn. Nếu cần hỏi thêm về thành phần hay có yêu cầu riêng, hãy nhắn tiệm trước khi gửi đơn. Bắt đầu bằng món gần với khẩu vị của mình thường dễ hơn chạy theo món người khác thích.
BODY,
            ],
            [
                'slug' => 'croissant-bo-nen-dung-cung-do-uong-gi',
                'title' => 'Croissant bơ nên dùng cùng đồ uống gì?',
                'category' => 'chuyen-trong-bep',
                'excerpt' => 'Latte nóng, cà phê sữa đá hay matcha latte? Ba cách ghép cùng croissant bơ, tùy bạn thích vị sữa, cà phê hay trà.',
                'featured' => false, 'cover' => 'Croissant bơ',
                'products' => ['Croissant bơ', 'Latte nóng', 'Cà phê sữa đá', 'Matcha latte'],
                'body' => <<<'BODY'
Croissant bơ có lớp vỏ mỏng và phần ruột bánh xốp. Khi chọn đồ uống đi cùng, điều đáng nghĩ là bạn muốn giữ sự chú ý ở bánh hay muốn có thêm một vị rõ rệt bên cạnh. Không có một cặp duy nhất hợp với tất cả mọi người.

## Latte nóng cho người thích vị cà phê có sữa

Latte là lựa chọn dễ bắt đầu nếu bạn thích mùi cà phê nhưng muốn vị sữa đi cùng. Thử một miếng bánh trước, sau đó uống một ngụm latte để cảm nhận sự thay đổi. Nếu cả bánh lẫn nước đều đúng gu, đây có thể trở thành cặp quen của bạn cho bữa sáng.

## Cà phê sữa đá cho buổi sáng theo gu quen

Nếu thường gọi cà phê sữa đá, bạn có thể giữ nguyên đồ uống ấy và đổi món đi cùng sang croissant. Vị cà phê, sữa và độ lạnh tạo trải nghiệm khác với latte nóng. Hãy dùng bánh và nước xen kẽ để tự chọn nhịp thưởng thức; không cần thêm món ngọt nếu chưa thật sự muốn.

## Matcha latte khi bạn nghiêng về vị trà

Matcha latte mở một hướng khác cho người thích trà và sữa. Khi bánh bơ đi cùng đồ uống có vị trà, bữa ăn cũng đổi cảm giác so với cà phê. Bạn có thể bắt đầu bằng croissant bơ trước khi thử các phiên bản bánh có chocolate hoặc hạnh nhân.

## Chọn cặp theo chính khẩu vị của mình

Gợi ý của tiệm là điểm xuất phát để thử. Người thích cà phê sẽ có lựa chọn khác người thích matcha; người thích đồ uống nóng cũng có thói quen khác người chọn đá. Xem mô tả và giá của cả hai món trước khi thêm vào giỏ, rồi chọn đúng số phần bạn cần.

Nếu có yêu cầu riêng về đồ uống, hãy trao đổi với Bếp Sớm để biết lựa chọn nào có thể đáp ứng trước khi đặt hàng.
BODY,
            ],
            [
                'slug' => 'banh-mi-trung-hay-toast-bo-trung-cho-bua-sang',
                'title' => 'Bánh mì trứng hay toast bơ trứng cho bữa sáng?',
                'category' => 'an-gi-hom-nay',
                'excerpt' => 'Cùng có trứng nhưng hai kiểu bánh mang lại cách ăn khác nhau. Chọn theo loại bánh bạn thích và cách bạn muốn dùng bữa.',
                'featured' => false, 'cover' => 'Toast bơ trứng',
                'products' => ['Bánh mì trứng', 'Toast bơ trứng', 'Cà phê sữa đá'],
                'body' => <<<'BODY'
Hai món cùng xuất hiện trong nhóm Bánh mặn nên đôi khi nhìn thực đơn bạn sẽ phân vân. Cách chọn dễ nhất là nghĩ tới phần bánh và cách ăn, rồi mới chọn đồ uống đi cùng.

## Bánh mì trứng: vị quen trong một ổ bánh

Bánh mì trứng hợp với người thích các thành phần nằm trong cùng một ổ bánh. Bánh, trứng và rau đi cùng trong từng miếng cắn, tạo cảm giác quen thuộc của bữa sáng với bánh mì. Nếu đây là kiểu món bạn thường chọn, cứ bắt đầu từ lựa chọn ấy.

## Toast bơ trứng: đổi sang một kiểu bánh khác

Toast bơ trứng là gợi ý khi bạn muốn đổi cách kết hợp bánh với trứng và bơ. Bạn có thể xem ảnh và mô tả trên trang món để hình dung phần ăn trước khi chọn. Đây cũng là cách thay đổi bữa sáng mà vẫn giữ nguyên nguyên liệu chính mình đang thích.

## Chọn một món rồi ghép đồ uống

Với cả hai món, cà phê sữa đá là gợi ý nếu bạn có thói quen uống cà phê vào buổi sáng. Nếu người đặt cùng muốn đồ uống khác, thực đơn còn latte, matcha và trà đào. Mỗi người có thể chọn riêng mà vẫn đặt chung trong một giỏ.

## Đọc mô tả trước khi quyết định

Ảnh giúp hình dung hình thức món; mô tả và giá giúp bạn xem lại lựa chọn cụ thể. Nếu có món không ăn được hoặc cần biết thêm thành phần, hãy hỏi tiệm trước. Những gợi ý ở đây dựa trên cách thưởng thức, không thay thế thông tin thành phần của từng món.

Lần đầu bạn có thể thử bánh mì trứng, lần sau đổi sang toast bơ trứng. Cặp món này đáng để so theo khẩu vị của chính mình hơn là cố tìm ra món nào “đúng” hơn cho tất cả bữa sáng.
BODY,
            ],
            [
                'slug' => 'ba-mon-banh-cho-nguoi-thich-chocolate',
                'title' => 'Ba món bánh cho người thích chocolate',
                'category' => 'an-gi-hom-nay',
                'excerpt' => 'Croissant chocolate, brownie chocolate và cookie chocolate chip: cùng một sở thích, ba kiểu bánh để đổi món.',
                'featured' => false, 'cover' => 'Brownie chocolate',
                'products' => ['Croissant chocolate', 'Brownie chocolate', 'Cookie chocolate chip'],
                'body' => <<<'BODY'
“Thích chocolate” vẫn có nhiều kiểu: có người muốn nó nằm trong lớp bánh bơ, có người tìm một phần brownie, có người chỉ cần chiếc cookie để nhâm nhi. Trong thực đơn Bếp Sớm, ba món dưới đây là ba điểm bắt đầu khác nhau.

## Croissant chocolate: khi vẫn muốn ăn bánh bơ

Nếu bạn thích kiểu bánh nhiều lớp nhưng muốn có thêm vị chocolate, hãy xem croissant chocolate. Món này nằm trong nhóm Bánh bơ, cùng croissant bơ và croissant hạnh nhân. Nó hợp với lần bạn muốn đổi khỏi croissant quen mà vẫn giữ kiểu bánh mình thích.

## Brownie chocolate: dành một phần riêng cho chocolate

Brownie là một hướng khác với bánh nhiều lớp. Thay vì chọn theo nhóm bánh bơ, bạn có thể tìm brownie trong Bánh ngọt và xem mô tả để hình dung phần bánh. Dùng riêng một phần trước, rồi quyết định có muốn thêm đồ uống hay món khác không.

## Cookie chocolate chip: một lựa chọn để nhâm nhi

Cookie chocolate chip phù hợp khi bạn đang nghĩ tới kiểu bánh quy có chocolate. Bạn có thể chọn cùng đồ uống mình thường gọi, hoặc ghép nhiều món khác nhau trong một đơn đặt chung. Số lượng có thể điều chỉnh trong giỏ trước khi gửi đơn.

## Chọn theo kiểu bánh, rồi mới ghép thành một phần ăn

Nếu chỉ mới thử một món, hãy chọn kiểu bánh gần với thói quen của bạn: croissant cho người thích bánh bơ, brownie khi muốn đổi kết cấu, cookie khi muốn bánh quy. Muốn thử cùng bạn bè, mỗi người chọn một món sẽ dễ so khẩu vị hơn đặt nhiều phần giống nhau.

Tên món chưa nói hết thành phần. Nếu bạn cần tránh một nguyên liệu hoặc muốn hỏi về món cụ thể, hãy liên hệ Bếp Sớm trước khi đặt. Danh sách và giá hiện tại của cả ba món có trong thực đơn.
BODY,
            ],
            [
                'slug' => 'goi-y-chon-banh-va-nuoc-khi-dat-cung-dong-nghiep',
                'title' => 'Gợi ý chọn bánh và nước khi đặt cùng đồng nghiệp',
                'category' => 'an-gi-hom-nay',
                'excerpt' => 'Chốt số người, hỏi khẩu vị rồi kiểm tra số phần. Một cách gom đơn bánh và nước gọn gàng cho giờ nghỉ cùng đồng nghiệp.',
                'featured' => false, 'cover' => 'Bánh cuộn quế',
                'products' => ['Bánh mì gà nướng', 'Bánh cuộn quế', 'Latte nóng', 'Trà đào'],
                'body' => <<<'BODY'
Đặt chung thường khó ở khâu gom ý hơn khâu chọn món: một người chưa ăn sáng, một người muốn bánh ngọt, người khác chỉ cần nước. Thử chia việc chọn thành ba câu hỏi: có mấy người, mỗi người ăn gì, mỗi người uống gì?

## Chốt món ăn trước

Hỏi ai cần món mặn và ai đang tìm món ngọt. Với nhóm muốn bữa sáng, có thể xem bánh mì trứng, bánh mì gà nướng hoặc toast bơ trứng. Với nhóm đặt cho giờ nghỉ, bánh cuộn quế, cookie chocolate chip hay một phần bánh kem mở thêm lựa chọn. Bạn chưa cần chọn giống nhau cho cả nhóm.

## Ghi đồ uống theo từng người

Cà phê sữa đá, latte nóng, matcha latte và trà đào có khẩu vị khác nhau. Ghi rõ món mỗi người chọn trước khi thêm số lượng vào giỏ, đặc biệt khi có nhiều ly cùng loại. Có yêu cầu riêng thì hỏi tiệm trước để biết có thể đáp ứng hay không.

## Kiểm tra số phần trong giỏ

Khi đã có danh sách, đối chiếu từng món với số người gọi. Một người có thể chỉ gọi bánh hoặc chỉ gọi nước; vì vậy số bánh và số ly không nhất thiết bằng nhau. Xem tổng tiền rồi thống nhất lại với cả nhóm trước khi gửi đơn.

## Dùng một đầu mối nhận hàng

Người đặt nên kiểm tra họ tên, số điện thoại và địa chỉ nhận hàng. Ghi chú rõ các thông tin cần trao đổi cho đơn để tiệm dễ theo dõi. Sau khi đặt, người dùng tài khoản đặt đơn có thể xem lại thông tin trong mục Đơn hàng.

Nếu bạn muốn thử một đơn nhỏ trước, hãy bắt đầu từ những món mỗi người đã biết mình thích. Lần sau mới đổi thêm một món mới để cả nhóm cùng khám phá. Giá từng món được hiển thị trong thực đơn và tổng tiền nằm trong giỏ hàng trước bước xác nhận.
BODY,
            ],
        ];
        $products = Product::sellable()->get()->keyBy('tensp');
        DB::transaction(function () use ($posts, $products) {
            foreach ($posts as $post) {
                if (DB::table('shop_posts')->where('slug', $post['slug'])->exists()) {
                    continue;
                }
                $related = collect($post['products'])->map(fn ($name) => $products->get($name)?->masp)->filter()->values()->all();
                DB::table('shop_posts')->insert([
                    'slug' => $post['slug'], 'title' => $post['title'], 'category' => $post['category'],
                    'excerpt' => $post['excerpt'], 'body' => $post['body'], 'featured' => $post['featured'],
                    'cover_image' => $post['cover'] ? $products->get($post['cover'])?->img1 : null,
                    'related_products' => json_encode($related), 'status' => 'published', 'actor' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}
