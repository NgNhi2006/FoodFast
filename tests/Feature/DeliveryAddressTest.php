<?php

namespace Tests\Feature;

use App\Models\DeliveryAddress;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryAddressTest extends TestCase
{
    use DatabaseTransactions;

    private array $address = [
        'recipient' => 'TEST Nhận hàng', 'phone' => '+84 900 000 000', 'label' => 'office',
        'area' => 'TEST Hà Nội', 'detail' => 'TEST Số 1', 'latitude' => 21.03, 'longitude' => 105.84,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        foreach (['TEST_BOOK_A', 'TEST_BOOK_B'] as $user) {
            DB::table('taikhoan')->insert([
                'tendangnhap' => $user, 'hoten' => $user, 'email' => $user.'@example.test',
                'matkhau' => bcrypt('TEST address'), 'role' => 'customer', 'enable' => 1, 'session_version' => 1,
            ]);
        }
    }

    public function test_manage_book_and_keep_one_default_across_profile_edits(): void
    {
        $this->get(route('account.addresses'))->assertRedirect(route('login'));
        $this->withSession(['user'=>'TEST_BOOK_A','auth_version'=>1]);
        $this->get('/')->assertSee('href="'.route('orders').'"', false);
        $this->get(route('orders'))->assertOk()->assertSee('Điều hướng tài khoản');
        $this->post(route('account.addresses.store'), $this->address)->assertSessionHasNoErrors();
        $first = DeliveryAddress::forAccount('TEST_BOOK_A')->firstOrFail();
        $this->assertTrue($first->is_default);
        $this->post(route('account.addresses.store'), ['detail'=>'TEST Số 2', 'return_to'=>'cart'] + $this->address)
            ->assertSessionHasNoErrors();
        $second = DeliveryAddress::forAccount('TEST_BOOK_A')->get()->last();
        $this->assertFalse($second->is_default);
        $this->get(route('cart',['address'=>$second->id]))->assertViewHas('selectedAddress', fn ($row) => $row->is($second));
        $this->patch(route('account.addresses.default',$second->id))->assertSessionHasNoErrors();
        $this->put(route('account.addresses.update',$second->id), ['detail'=>'TEST Số 3'] + $this->address)->assertSessionHasNoErrors();
        $this->post(route('account.profile.update'), ['hoten'=>'TEST Tên mới'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('taikhoan', ['tendangnhap'=>'TEST_BOOK_A','default_address'=>'TEST Số 3, TEST Hà Nội']);
        $this->assertTrue($second->refresh()->is_default);
        $this->assertFalse($first->refresh()->is_default);
        $this->delete(route('account.addresses.destroy',$second->id))->assertSessionHasNoErrors();
        $this->assertTrue($first->refresh()->is_default);
        $this->delete(route('account.addresses.destroy',$first->id))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('taikhoan', ['tendangnhap'=>'TEST_BOOK_A','default_address'=>null]);
    }

    public function test_private_addresses_validation_and_owner_scoping(): void
    {
        $this->withSession(['user'=>'TEST_BOOK_A','auth_version'=>1]);
        $this->post(route('account.addresses.store'),['latitude'=>91,'phone'=>'abc']+$this->address)
            ->assertSessionHasErrors(['phone','latitude']);
        $this->post(route('account.addresses.store'),$this->address)->assertSessionHasNoErrors();
        $id = DeliveryAddress::forAccount('TEST_BOOK_A')->firstOrFail()->id;
        $this->withSession(['user'=>'TEST_BOOK_B','auth_version'=>1]);
        $this->get(route('account.addresses'))->assertOk()->assertDontSee('TEST Số 1');
        $this->get(route('cart',['address'=>$id]))->assertViewHas('selectedAddress', null);
        $this->put(route('account.addresses.update',$id),$this->address)->assertNotFound();
        $this->patch(route('account.addresses.default',$id))->assertNotFound();
        $this->delete(route('account.addresses.destroy',$id))->assertNotFound();
        $this->post(route('checkout'),['address_id'=>$id])->assertSessionHasErrors('address_id');
    }

    public function test_optional_profile_fields_and_private_photo(): void
    {
        Storage::fake('local');
        $this->withSession(['user'=>'TEST_BOOK_A','auth_version'=>1]);
        $this->post(route('account.profile.update'), [
            'hoten'=>'TEST A','gender'=>'other','birth_date'=>'2000-07-01',
            'avatar'=>UploadedFile::fake()->image('test.png', 120, 120),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('taikhoan', ['tendangnhap'=>'TEST_BOOK_A','gender'=>'other','birth_date'=>'2000-07-01']);
        $this->get(route('account.avatar'))->assertOk();
        $this->get('/')->assertSee('class="header-avatar"', false);
        $this->withSession(['user'=>'TEST_BOOK_B','auth_version'=>1])->get(route('account.avatar'))->assertNotFound();
        $this->get('/')->assertDontSee('class="header-avatar"', false);

        $this->withSession(['user'=>'TEST_BOOK_A','auth_version'=>1])
            ->post(route('account.profile.update'), ['hoten'=>'TEST A','remove_avatar'=>1])
            ->assertRedirect(route('account.profile'));
        $this->get('/')->assertDontSee('class="header-avatar"', false);
    }
}
