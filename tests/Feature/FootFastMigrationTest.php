<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FootFastMigrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        DB::table('taikhoan')->update(['password_change_required'=>0,'enable'=>1]);
    }

    private function signedIn(): static
    {
        return $this->withSession(['user' => 'bac11', 'auth_version'=>1]);
    }

    private function adminIn(): static
    {
        $account = Account::findOrFail('bac11');
        $account->role = 'admin';
        $account->save();
        return $this->signedIn();
    }

    public function test_import_command_refuses_to_overwrite_existing_business_data(): void
    {
        $before = DB::table('sanpham1')->count();
        $this->artisan('foodfast:import')
            ->expectsOutput('Business tables already exist. Import refused; no data was replaced.')
            ->assertExitCode(1);
        $this->assertSame($before, DB::table('sanpham1')->count());
    }

    public function test_public_pages_and_legacy_urls_render(): void
    {
        foreach (['/', '/index.php', '/index.html', '/thuc-don', '/fullsp.php', '/cat.php?nhom_id=3242', '/timkiemsp.php?timkiem=burger', '/mon/245', '/chitiet.php?masp=245', '/chitiet1.php?masp=245', '/tin-tuc', '/tintuc.php', '/lien-he', '/lienhe.php', '/contact.php', '/gioi-thieu', '/about.html', '/dang-nhap', '/login.php', '/dang-ky', '/dangki.php'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_filters_and_search_use_the_existing_catalog(): void
    {
        $this->get('/thuc-don?nhom_id=3242')->assertViewHas('products', fn ($products) => $products->count() === 2 && $products->every(fn ($p) => $p->nhom_id == 3242));
        $this->get('/thuc-don?timkiem=ph%C3%B4%20mai')->assertViewHas('products', fn ($products) => $products->count() === 2);
        $this->get('/thuc-don?timkiem=not-a-real-meal')->assertSee('Chưa tìm thấy món phù hợp.');
        $this->get('/mon/missing')->assertNotFound();
    }

    public function test_guests_must_sign_in_before_cart_and_management(): void
    {
        foreach (['/gio-hang', '/don-hang', '/quan-tri/products', '/taikhoan.php'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post('/gio-hang', ['masp' => '245', 'soluong' => 1])->assertRedirect(route('login'));
    }

    public function test_legacy_password_still_logs_in_and_is_upgraded_only_in_v2(): void
    {
        $account = Account::findOrFail('bac11');
        $legacyPassword = 'old-short';
        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['matkhau'=>$legacyPassword]);
        \App\Support\LegacyPasswords::upgrade();
        $this->post('/dang-nhap', ['tendangnhap' => 'bac11', 'matkhau' => $legacyPassword])->assertRedirect(route('account.security'))->assertSessionHas('user', 'bac11');
        $this->assertTrue(Hash::check($legacyPassword, $account->fresh()->matkhau));
        $this->post('/dang-xuat')->assertRedirect(route('home'))->assertSessionMissing('user');
    }

    public function test_wrong_password_and_registration_validation(): void
    {
        $this->post('/dang-nhap', ['tendangnhap' => 'bac11', 'matkhau' => 'wrong-password'])->assertSessionHasErrors('tendangnhap')->assertSessionMissing('user');
        $this->post('/dang-ky', ['tendangnhap' => 'bac11', 'matkhau' => 'abc'])->assertSessionHasErrors('tendangnhap');
        $this->post('/dang-ky', ['tendangnhap' => 'test-register', 'matkhau' => 'test-password', 'matkhau_confirmation'=>'test-password', 'hoten' => 'Khách kiểm thử', 'email' => 'test@example.test', 'enable' => 1])->assertRedirect(route('register'));
        $this->completeRegistration();
        $this->assertTrue(Hash::check('test-password', Account::findOrFail('test-register')->matkhau));
        $this->post('/dang-nhap', ['tendangnhap' => 'test-register', 'matkhau' => 'test-password'])->assertSessionHas('user', 'test-register');
    }

    public function test_cart_merges_quantities_and_uses_server_price(): void
    {
        $this->signedIn()->from(route('catalog'))->post('/gio-hang', ['masp' => '245', 'soluong' => 2, 'dongiamoi' => 1])->assertRedirect(route('catalog'))->assertSessionHas('cart.245.price', 41)->assertSessionHas('cart.245.quantity', 2);
        $this->post('/gio-hang', ['masp' => '245', 'soluong' => 3])->assertSessionHas('cart.245.quantity', 5);
        $this->get('/gio-hang')->assertOk()->assertSee('205.000');
        $this->post('/gio-hang/245/so-luong', ['soluong' => 4])->assertSessionHas('cart.245.quantity', 4);
        $this->post('/gio-hang/245/xoa')->assertSessionMissing('cart.245');
    }

    public function test_legacy_cart_post_resolves_existing_product(): void
    {
        $this->signedIn()->from(route('catalog'))->post('/cart.php', ['tensp' => 'Hamberger phô mai', 'soluong' => 1, 'dongiamoi' => '1 000 VNĐ', 'addcart' => 'Buy Now'])->assertRedirect(route('catalog'))->assertSessionHas('cart.245.price', 41);
        $this->post('/gio-hang/xoa-tat-ca')->assertSessionMissing('cart');
    }

    public function test_invalid_quantity_is_rejected(): void
    {
        $this->signedIn()->post('/gio-hang', ['masp' => '245', 'soluong' => 0])->assertSessionHasErrors('soluong');
        $this->post('/gio-hang', ['masp' => '245', 'soluong' => 1000])->assertSessionHasErrors('soluong');
    }

    public function test_checkout_preserves_legacy_price_units_and_order_ownership(): void
    {
        $before = DB::table('bill')->count();
        $this->signedIn()->post('/gio-hang', ['masp' => '245', 'soluong' => 2]);
        $quote = $this->get('/gio-hang')->viewData('checkoutQuote');
        $this->post('/dat-hang', ['hoten' => 'Tên người nhận khác tài khoản', 'diachi' => '12 Đường thử nghiệm', 'dienthoai' => '0901234567', 'email' => 'order@example.test', 'checkout_quote' => json_encode($quote)])->assertRedirect(route('orders'))->assertSessionMissing('cart');
        $this->assertSame($before + 1, DB::table('bill')->count());
        $order = DB::table('bill')->orderByDesc('id')->first();
        $this->assertSame(82, (int) $order->total);
        $this->assertDatabaseHas('cart', ['idbill' => $order->id, 'dongia' => 41, 'soluong' => 2, 'thanhtien' => 82000]);
        $this->assertDatabaseHas('order_accounts', ['bill_id' => $order->id, 'tendangnhap' => 'bac11']);
        $this->get('/don-hang')->assertOk()->assertSee('Tên người nhận khác tài khoản')->assertSee('82.000');
        $this->post('/dat-hang', ['hoten' => 'Duplicate', 'diachi' => 'Address', 'dienthoai' => '0901234567', 'email' => 'order@example.test'])->assertRedirect(route('cart'));
        $this->assertSame($before + 1, DB::table('bill')->count());
        $this->post('/don-hang/'.$order->id.'/huy')->assertRedirect(route('orders'));
        $this->assertDatabaseHas('bill', ['id' => $order->id,'status'=>'cancelled']);
        $this->assertDatabaseHas('cart', ['idbill' => $order->id]);
        $this->assertDatabaseHas('order_accounts', ['bill_id' => $order->id]);
    }

    public function test_another_customer_cannot_cancel_or_view_a_mapped_order(): void
    {
        $this->signedIn()->post('/gio-hang', ['masp' => '245', 'soluong' => 1]);
        $quote = $this->get('/gio-hang')->viewData('checkoutQuote');
        $this->post('/dat-hang', ['hoten' => 'Private receiver', 'diachi' => 'Private address', 'dienthoai' => '0901234567', 'email' => 'private@example.test', 'checkout_quote' => json_encode($quote)])->assertRedirect(route('orders'));
        $id = DB::table('bill')->max('id');
        $this->withSession(['user' => 'vuthibac', 'auth_version'=>1])->get('/don-hang')->assertDontSee('Private receiver');
        $this->post('/don-hang/'.$id.'/huy')->assertNotFound();
        $this->assertDatabaseHas('bill', ['id' => $id]);
    }

    public function test_checkout_validation_does_not_create_partial_orders(): void
    {
        $before = DB::table('bill')->count();
        $this->signedIn()->post('/gio-hang', ['masp' => '245', 'soluong' => 1]);
        $this->post('/dat-hang', ['hoten' => 'Test'])->assertSessionHasErrors(['diachi', 'dienthoai', 'email']);
        $this->assertSame($before, DB::table('bill')->count());
        $this->get('/gio-hang')->assertSee('Hamberger phô mai');
    }

    public function test_contact_submission_validation_and_management(): void
    {
        $this->post('/lien-he', ['hoten' => 'Khách thử', 'sdt' => '0901234567', 'email' => 'contact@example.test', 'noidung' => 'Nội dung thử nghiệm'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lienhe', ['email' => 'contact@example.test']);
        $this->post('/lien-he', ['hoten' => 'Test', 'sdt' => 'abc', 'email' => 'bad', 'noidung' => ''])->assertSessionHasErrors(['sdt', 'email', 'noidung']);
        $contactId=DB::table('lienhe')->where('email','contact@example.test')->value('id');
        $this->adminIn()->post('/quan-tri/contacts/'.$contactId.'/xoa')->assertRedirect();
        $this->assertDatabaseHas('lienhe', ['email' => 'contact@example.test','status'=>'trash']);
    }

    public function test_all_management_lists_and_forms_render(): void
    {
        $this->adminIn();
        foreach (['products', 'categories', 'accounts', 'contacts', 'orders', 'items'] as $section) {
            $this->get('/quan-tri/'.$section)->assertOk();
        }
        foreach (['products', 'categories', 'accounts'] as $section) {
            $this->get('/quan-tri/'.$section.'/them')->assertOk();
        }
        foreach (['/quan-tri/products/245/sua', '/quan-tri/categories/3242/sua', '/quan-tri/accounts/bac11/sua', '/suasanpham.php?masp=245', '/suataikhoan.php?tendangnhap=bac11', '/suasanpham_nhom.php?id=3242', '/sanpham.php', '/sanpham_nhom.php', '/bill_admin.php', '/cart_admin.php', '/lienhe1.php'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/quan-tri/not-a-section')->assertNotFound();
    }

    public function test_category_crud_preserves_all_fields(): void
    {
        $this->adminIn()->post('/quan-tri/categories/them', ['id' => 987654, 'tennhom' => 'Nhóm thử', 'ghichu' => 'Ghi chú thử'])->assertSessionHasNoErrors()->assertRedirect(route('admin.index', 'categories'));
        $this->assertDatabaseHas('sanpham_nhom', ['id' => 987654, 'ghichu' => 'Ghi chú thử']);
        $this->post('/quan-tri/categories/987654/sua', ['id' => 987654, 'tennhom' => 'Nhóm đã sửa', 'ghichu' => 'Đã sửa'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sanpham_nhom', ['id' => 987654, 'tennhom' => 'Nhóm đã sửa']);
        $this->post('/quan-tri/categories/987654/xoa')->assertRedirect();
        $this->assertDatabaseMissing('sanpham_nhom', ['id' => 987654]);
    }

    public function test_product_update_keeps_four_existing_photos_and_all_legacy_fields(): void
    {
        $product = Product::findOrFail('245');
        $photos = $product->only('img1', 'img2', 'img3', 'img4');
        $data = $product->getAttributes();
        unset($data['img1'],$data['img2'],$data['img3'],$data['img4']);
        $data['tensp'] = 'Món đã sửa';
        $this->adminIn()->post('/quan-tri/products/245/sua', $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.index', 'products'));
        $this->assertSame($photos, $product->fresh()->only('img1', 'img2', 'img3', 'img4'));
        $this->assertSame('Món đã sửa', $product->fresh()->tensp);
        $this->assertSame($data['dieukienchamsoc'], $product->fresh()->dieukienchamsoc);
    }

    public function test_product_create_four_uploads_and_delete(): void
    {
        $data = ['masp' => 'TEST-MEAL', 'nhom_id' => 3242, 'tensp' => 'Món thử nghiệm', 'dongiacu' => 50, 'dongiamoi' => 40, 'enable' => 1];
        foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
            $data[$key] = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        }
        try {
            $this->adminIn()->post('/quan-tri/products/them', $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.index', 'products'));
            $product = Product::findOrFail('TEST-MEAL');
            foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
                $this->assertFileExists(public_path('upload/'.$product->$key));
            }
            $this->post('/quan-tri/products/TEST-MEAL/xoa')->assertRedirect();
            $this->assertNotNull($product->fresh()->deleted_at);
        } finally {
            if (isset($product)) {
                foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
                    @unlink(public_path('upload/'.$product->$key));
                }
            }
        }
    }

    public function test_account_create_edit_password_and_delete(): void
    {
        $this->adminIn()->post('/quan-tri/accounts/them', ['tendangnhap' => 'test-admin-crud', 'matkhau' => 'test-password', 'matkhau_confirmation'=>'test-password', 'hoten' => 'Tên thử', 'email' => 'crud@example.test', 'enable' => 1])->assertSessionHasNoErrors();
        $hash = Account::findOrFail('test-admin-crud')->matkhau;
        $this->post('/quan-tri/accounts/test-admin-crud/sua', ['tendangnhap' => 'test-admin-crud', 'matkhau' => '', 'hoten' => 'Tên đã sửa', 'email' => 'crud@example.test'])->assertSessionHasNoErrors();
        $account = Account::findOrFail('test-admin-crud');
        $this->assertSame($hash, $account->matkhau);
        $this->assertSame(0, (int) $account->enable);
        $this->post('/quan-tri/accounts/test-admin-crud/xoa')->assertRedirect();
        $this->assertDatabaseMissing('taikhoan', ['tendangnhap' => 'test-admin-crud']);
    }

    public function test_management_preserves_order_and_item_history(): void
    {
        $this->adminIn();
        $id = DB::table('bill')->insertGetId(['name' => 'test', 'address' => 'test', 'tel' => 'test', 'email' => 'test@example.test', 'total' => 41, 'pttt' => 0]);
        $item = DB::table('cart')->insertGetId(['tensp' => 'test', 'img' => 'a1.jpg', 'dongia' => 41, 'soluong' => 1, 'thanhtien' => 41000, 'idbill' => $id]);
        $this->post('/quan-tri/items/'.$item.'/xoa')->assertRedirect();
        $this->assertDatabaseHas('cart', ['id' => $item]);
        $this->assertDatabaseHas('bill', ['id' => $id]);
        $this->post('/quan-tri/orders/'.$id.'/xoa')->assertRedirect();
        $this->assertDatabaseHas('bill', ['id' => $id]);
    }

    public function test_delete_links_do_not_mutate_on_get(): void
    {
        $this->adminIn()->get('/xoasanpham.php?masp=245')->assertRedirect(route('admin.index', 'products'));
        $this->assertDatabaseHas('sanpham1', ['masp' => '245']);
    }
}
