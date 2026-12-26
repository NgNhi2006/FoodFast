<?php

namespace Tests\Feature;

use App\Support\OrderOperations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());

        $password = Hash::make('TEST profile password');
        foreach (['test-profile-a', 'test-profile-b'] as $username) {
            DB::table('taikhoan')->insert([
                'tendangnhap' => $username,
                'hoten' => $username,
                'matkhau' => $password,
                'email' => $username.'@example.test',
                'enable' => 1,
                'role' => 'customer',
                'session_version' => 1,
            ]);
        }
    }

    public function test_guest_must_sign_in_to_read_or_update_profile(): void
    {
        $this->get('/tai-khoan')->assertRedirect(route('login'));
        $this->get('/tai-khoan/chinh-sua')->assertRedirect(route('login'));
        $this->post('/tai-khoan', ['hoten' => 'TEST Khách'])->assertRedirect(route('login'));
    }

    public function test_profile_updates_only_the_signed_in_account_and_prefills_checkout(): void
    {
        $this->withSession(['user' => 'test-profile-a', 'auth_version' => 1, 'cart' => $this->cart()]);

        $this->get('/tai-khoan')
            ->assertOk()
            ->assertSee('Bạn chưa có đơn hàng')
            ->assertSee('href="'.route('account.profile.edit').'"', false)
            ->assertSee('href="'.route('orders').'"', false);
        $this->get('/tai-khoan/chinh-sua')->assertOk()->assertSee('href="'.route('account.security').'"', false);
        $this->get('/don-hang')->assertSee('href="'.route('account.profile').'"', false);
        $this->get('/tai-khoan/bao-mat')->assertSee('href="'.route('account.profile').'"', false);

        $this->post('/tai-khoan', [
            'hoten' => '  TEST Nguyễn An  ',
            'phone' => '+84 912-345-678',
            'default_address' => 'TEST Địa chỉ A',
            'tendangnhap' => 'test-profile-b',
            'email' => 'test-unwanted@example.test',
            'role' => 'admin',
        ])->assertRedirect(route('account.profile'));

        $this->assertDatabaseHas('taikhoan', [
            'tendangnhap' => 'test-profile-a', 'hoten' => 'TEST Nguyễn An', 'phone' => '+84912345678',
            'default_address' => 'TEST Địa chỉ A', 'email' => 'test-profile-a@example.test', 'role' => 'customer',
        ]);
        $this->get('/gio-hang')->assertOk()->assertSee('TEST Nguyễn An')->assertSee('+84912345678')->assertSee('TEST Địa chỉ A');
        $this->withSession(['user' => 'test-profile-b', 'auth_version' => 1])
            ->get('/gio-hang')->assertOk()->assertDontSee('+84912345678')->assertDontSee('TEST Địa chỉ A');
    }

    public function test_overview_links_to_the_latest_order_of_this_account_only(): void
    {
        $this->withSession(['user' => 'test-profile-a', 'auth_version' => 1]);
        $attributes = [
            'name' => 'TEST Khách', 'address' => 'TEST Địa chỉ', 'tel' => '0900000000',
            'email' => 'test-profile-a@example.test', 'total' => 40, 'pttt' => 0,
            'status' => 'confirmed', 'payment_status' => 'unpaid', 'created_at' => now(),
        ];
        $first = DB::table('bill')->insertGetId($attributes);
        $latest = DB::table('bill')->insertGetId($attributes);
        $foreign = DB::table('bill')->insertGetId($attributes);
        DB::table('order_accounts')->insert([
            ['bill_id' => $first, 'tendangnhap' => 'test-profile-a'],
            ['bill_id' => $latest, 'tendangnhap' => 'test-profile-a'],
            ['bill_id' => $foreign, 'tendangnhap' => 'test-profile-b'],
        ]);

        $code = fn ($id) => OrderOperations::orderCode(DB::table('bill')->find($id));
        $this->get('/tai-khoan')->assertOk()
            ->assertSee($code($latest))->assertSee('40.000đ')->assertSee('Đã xác nhận')
            ->assertSee(route('orders').'#don-'.$latest, false)
            ->assertDontSee($code($first))->assertDontSee($code($foreign));
        $this->get('/don-hang')->assertSee('id="don-'.$latest.'"', false);
    }

    public function test_profile_validation_and_clearing_defaults(): void
    {
        $this->withSession(['user' => 'test-profile-a', 'auth_version' => 1, 'cart' => $this->cart()]);
        DB::table('taikhoan')->where('tendangnhap', 'test-profile-a')
            ->update(['phone' => '0912345678', 'default_address' => 'TEST Địa chỉ cũ']);

        $this->from('/tai-khoan')->post('/tai-khoan', [
            'hoten' => '   ', 'phone' => 'TEST-abc', 'default_address' => str_repeat('a', 201),
        ])->assertRedirect(route('account.profile'))->assertSessionHasErrors(['hoten', 'phone', 'default_address']);
        $this->assertDatabaseHas('taikhoan', [
            'tendangnhap' => 'test-profile-a', 'phone' => '0912345678', 'default_address' => 'TEST Địa chỉ cũ',
        ]);

        $this->post('/tai-khoan', ['hoten' => 'TEST A', 'phone' => '', 'default_address' => ''])
            ->assertRedirect(route('account.profile'));
        $this->assertDatabaseHas('taikhoan', [
            'tendangnhap' => 'test-profile-a', 'phone' => null, 'default_address' => null,
        ]);
        $this->get('/gio-hang')->assertOk()->assertDontSee('TEST Địa chỉ cũ');
    }

    private function cart(): array
    {
        return [
            'TEST-MON' => ['id' => 'TEST-MON', 'name' => 'TEST Món', 'image' => '', 'price' => 40, 'quantity' => 1],
        ];
    }
}
