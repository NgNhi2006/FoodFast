<?php
namespace Tests\Feature;
use App\Models\Account;
use App\Support\AccountManager;
use App\Support\LegacyPasswords;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use OTPHP\TOTP;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use DatabaseTransactions;
    private const PASSWORD='A long test passphrase 2026';
    protected function setUp(): void
    {
        parent::setUp();$this->assertSame('foodfast_v2_test',DB::connection()->getDatabaseName());
        DB::table('taikhoan')->update(['role'=>'customer']);
        foreach(['secadmin'=>'admin','secuser'=>'customer'] as $name=>$role) DB::table('taikhoan')->insert(['tendangnhap'=>$name,'matkhau'=>Hash::make(self::PASSWORD),'hoten'=>'Test','email'=>$name.'@example.test','enable'=>1,'role'=>$role]);
    }
    private function asUser(string $name='secuser',int $version=1): static {return $this->withSession(['user'=>$name,'auth_version'=>$version]);}
    private function edit(string $name,bool $enabled): array {return ['tendangnhap'=>$name,'hoten'=>'Test','enable'=>$enabled?1:0];}

    public function test_successful_login_displays_a_toast_for_one_request(): void
    {
        $this->post('/dang-nhap', ['tendangnhap' => 'secuser', 'matkhau' => self::PASSWORD])
            ->assertRedirect(route('home'))
            ->assertSessionHas('auth_toast', 'Đăng nhập thành công.')
            ->assertSessionMissing('success');

        $this->get('/')->assertOk()->assertSee('data-auth-toast', false)->assertSeeText('Đăng nhập thành công.');
        $this->get('/')->assertOk()->assertDontSee('data-auth-toast', false);
    }

    public function test_logout_displays_a_toast_for_one_request(): void
    {
        $this->asUser()->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('auth_toast', 'Đã đăng xuất.')
            ->assertSessionMissing('user')
            ->assertSessionMissing('success');

        $this->get('/')->assertOk()->assertSee('data-auth-toast', false)->assertSeeText('Đã đăng xuất.');
        $this->get('/')->assertOk()->assertDontSee('data-auth-toast', false);
    }

    public function test_registration_password_policy_confirmation_and_activation_are_server_owned(): void
    {
        foreach(['123','           ','12345678901',str_repeat('x',129)] as $password) $this->post('/dang-ky',['tendangnhap'=>'secnew','matkhau'=>$password,'matkhau_confirmation'=>$password])->assertSessionHasErrors('matkhau');
        $this->post('/dang-ky',['tendangnhap'=>'secnew','matkhau'=>self::PASSWORD,'matkhau_confirmation'=>'different'])->assertSessionHasErrors('matkhau');
        $this->post('/dangki.php',['tendangnhap'=>'secnew','email'=>'secnew@example.test','matkhau'=>str_repeat('ế',50),'matkhau_confirmation'=>str_repeat('ế',50),'role'=>'admin','enable'=>0])->assertRedirect(route('register'));
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>'secnew']);$this->completeRegistration();
        $account=Account::findOrFail('secnew');$this->assertSame('customer',$account->role);$this->assertTrue($account->isEnabled());$this->assertTrue(password_verify(str_repeat('ế',50),$account->matkhau));$this->assertFalse(password_verify(str_repeat('ế',49).'a',$account->matkhau));
    }
    public function test_plaintext_is_converted_without_changing_original_password_and_rejected_at_runtime(): void
    {
        DB::table('taikhoan')->where('tendangnhap','secuser')->update(['matkhau'=>'old-123']);
        $this->post('/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>'old-123'])->assertSessionHasErrors('tendangnhap');
        LegacyPasswords::upgrade();$a=Account::find('secuser');$this->assertTrue(password_verify('old-123',$a->matkhau));$this->assertTrue((bool)$a->password_change_required);
        $this->post('/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>'old-123'])->assertRedirect(route('account.security'));
        $this->get('/gio-hang')->assertRedirect(route('account.security'));
        $this->post('/tai-khoan/mat-khau',['current_password'=>'old-123','matkhau'=>self::PASSWORD,'matkhau_confirmation'=>self::PASSWORD])->assertRedirect(route('account.security'));
        $this->get('/gio-hang')->assertOk();$this->assertFalse((bool)$a->fresh()->password_change_required);
    }
    public function test_disabled_account_cannot_login_or_keep_session(): void
    {
        DB::table('taikhoan')->where('tendangnhap','secuser')->update(['enable'=>0]);
        $this->post('/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>self::PASSWORD])->assertSessionMissing('user')->assertSessionHasErrors('tendangnhap');
        $this->asUser()->post('/dat-hang',[])->assertRedirect(route('login'))->assertSessionMissing('user')->assertSessionMissing('cart');
        $this->asUser()->get('/')->assertRedirect(route('login'));
    }
    public function test_unlocking_does_not_revive_an_old_session(): void
    {
        AccountManager::mutate('secuser',['enable'=>0]);AccountManager::mutate('secuser',['enable'=>1]);
        $this->asUser()->get('/gio-hang')->assertRedirect(route('login'));
        $this->post('/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>self::PASSWORD])->assertSessionHas('auth_version',3);
    }
    public function test_last_active_admin_cannot_be_deleted_or_locked_including_legacy_edit(): void
    {
        $this->asUser('secadmin')->post('/quan-tri/accounts/secadmin/xoa')->assertSessionHasErrors('enable');
        $this->post('/quan-tri/accounts/secadmin/sua',$this->edit('secadmin',false))->assertSessionHasErrors('enable');
        $this->post('/suataikhoan.php?tendangnhap=secadmin',$this->edit('secadmin',false))->assertSessionHasErrors('enable');
        $this->assertDatabaseHas('taikhoan',['tendangnhap'=>'secadmin','enable'=>1,'role'=>'admin']);
        DB::table('taikhoan')->where('tendangnhap','secuser')->update(['role'=>'admin','enable'=>0]);
        $this->post('/quan-tri/accounts/secadmin/xoa')->assertSessionHasErrors('enable');
    }
    public function test_admin_can_lock_another_admin_but_that_session_stops(): void
    {
        DB::table('taikhoan')->where('tendangnhap','secuser')->update(['role'=>'admin']);
        $this->asUser('secadmin')->post('/quan-tri/accounts/secuser/sua',$this->edit('secuser',false))->assertSessionHasNoErrors();
        $this->asUser()->get('/quan-tri')->assertRedirect(route('login'));
    }
    public function test_password_change_and_session_revocation_require_current_password(): void
    {
        $this->asUser()->post('/tai-khoan/mat-khau',['current_password'=>'wrong','matkhau'=>'Another long password','matkhau_confirmation'=>'Another long password'])->assertSessionHasErrors('current_password');
        $this->post('/tai-khoan/phien-dang-nhap',['current_password'=>'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/tai-khoan/mat-khau',['current_password'=>self::PASSWORD,'matkhau'=>'Another long password','matkhau_confirmation'=>'Another long password'])->assertSessionHasNoErrors()->assertSessionHas('auth_version',2);
        $this->assertTrue(password_verify('Another long password',Account::find('secuser')->matkhau));
        $this->asUser()->get('/gio-hang')->assertRedirect(route('login'));
        $this->asUser('secuser',2)->post('/tai-khoan/phien-dang-nhap',['current_password'=>'Another long password'])->assertSessionHas('auth_version',3);
    }
    public function test_sensitive_fields_are_never_flashed_after_validation_error(): void
    {
        $this->asUser()->post('/tai-khoan/mat-khau',['current_password'=>self::PASSWORD,'matkhau'=>'short','matkhau_confirmation'=>'mismatch'])->assertSessionHasErrors('matkhau')->assertSessionMissing('_old_input.matkhau')->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.matkhau_confirmation');
    }
    public function test_reset_mail_uses_saved_email_and_token_is_hashed_expiring_single_use(): void
    {
        Mail::fake();$this->post('/quen-mat-khau',['tendangnhap'=>'secuser','email'=>'wrong@example.test'])->assertRedirect();$this->assertDatabaseMissing('account_reset_tokens',['username'=>'secuser']);
        $this->post('/quen-mat-khau',['tendangnhap'=>'secuser','email'=>'secuser@example.test'])->assertRedirect();$this->assertDatabaseHas('account_reset_tokens',['username'=>'secuser']);
        $token=bin2hex(random_bytes(32));DB::table('account_reset_tokens')->where('username','secuser')->update(['token_hash'=>hash('sha256',$token)]);
        $data=['tendangnhap'=>'secuser','token'=>$token,'matkhau'=>'A newly reset password','matkhau_confirmation'=>'A newly reset password'];
        $this->post('/dat-lai-mat-khau',$data)->assertRedirect(route('login'));$this->assertTrue(password_verify($data['matkhau'],Account::find('secuser')->matkhau));
        $this->post('/dat-lai-mat-khau',$data)->assertSessionHasErrors('token')->assertSessionMissing('_old_input.token');
        DB::table('account_reset_tokens')->insert(['username'=>'secuser','token_hash'=>hash('sha256',$token),'created_at'=>now()->subMinutes(31)]);
        $this->post('/dat-lai-mat-khau',$data)->assertSessionHasErrors('token');
    }
    public function test_two_factor_enrollment_challenge_replay_recovery_and_disable(): void
    {
        $this->asUser('secadmin')->post('/tai-khoan/hai-buoc/bat-dau',['current_password'=>self::PASSWORD])->assertSessionHas('two_factor_setup');
        $secret=Crypt::decryptString(session('two_factor_setup.secret'));$otp=TOTP::createFromSecret($secret);
        $response=$this->post('/tai-khoan/hai-buoc/xac-nhan',['code'=>$otp->now()])->assertSessionHas('recovery_codes');$codes=session('recovery_codes');
        $account=Account::find('secadmin');$this->assertNotSame($secret,$account->two_factor_secret);$this->assertSame($secret,Crypt::decryptString($account->two_factor_secret));
        $this->post('/dang-xuat');$this->post('/dang-nhap',['tendangnhap'=>'secadmin','matkhau'=>self::PASSWORD])->assertRedirect(route('two-factor.challenge'))->assertSessionMissing('user');
        $this->get('/quan-tri')->assertRedirect(route('login'));
        $this->post('/xac-thuc-hai-buoc',['code'=>$otp->now()])->assertSessionHasErrors('code');
        $this->post('/xac-thuc-hai-buoc',['code'=>$codes[0]])->assertRedirect(route('home'))->assertSessionHas('user','secadmin');
        $this->post('/tai-khoan/hai-buoc/tat',['current_password'=>self::PASSWORD,'code'=>$codes[0]])->assertRedirect()->assertSessionHasErrors('code');
        $this->post('/tai-khoan/hai-buoc/tat',['current_password'=>self::PASSWORD,'code'=>$codes[1]])->assertSessionHasNoErrors();$this->assertNull($account->fresh()->two_factor_secret);
    }
    public function test_two_factor_challenge_expires_and_cannot_bypass_lock(): void
    {
        $this->withSession(['pending_login'=>['username'=>'secadmin','version'=>1,'expires'=>time()-1]])->post('/xac-thuc-hai-buoc',['code'=>'123456'])->assertRedirect(route('login'));
        DB::table('taikhoan')->where('tendangnhap','secadmin')->update(['enable'=>0]);
        $this->withSession(['pending_login'=>['username'=>'secadmin','version'=>1,'expires'=>time()+300]])->post('/xac-thuc-hai-buoc',['code'=>'123456'])->assertSessionHasErrors('code')->assertSessionMissing('user');
    }
    public function test_logs_are_admin_only_append_only_and_do_not_contain_secrets(): void
    {
        $this->asUser()->get('/quan-tri/audit')->assertForbidden();
        $this->asUser('secadmin')->post('/quan-tri/accounts/secuser/sua',['tendangnhap'=>'secuser','hoten'=>'Updated','enable'=>1,'matkhau'=>'A changed long password'])->assertSessionHasNoErrors();
        $log=DB::table('admin_audit_logs')->where('record_id','secuser')->first();$this->assertNotNull($log);$this->assertStringNotContainsString('A changed long password',json_encode($log));
        $this->get('/quan-tri/audit')->assertOk();$this->post('/quan-tri/audit/'.$log->id.'/xoa')->assertNotFound();
    }
    public function test_server_search_and_pagination_keep_query_and_do_not_search_passwords(): void
    {
        for($i=0;$i<30;$i++)DB::table('sanpham_nhom')->insert(['id'=>900000+$i,'tennhom'=>'Security paging '.$i,'ghichu'=>'Test']);
        $this->asUser('secadmin')->get('/quan-tri/categories?q=Security%20paging')->assertViewHas('rows',fn($rows)=>$rows->total()===30&&$rows->count()===25)->assertSee('q=Security');
        $this->get('/quan-tri/categories?q=Security%20paging&page=2')->assertViewHas('rows',fn($rows)=>$rows->count()===5);
        $this->get('/quan-tri/accounts?q='.urlencode(self::PASSWORD))->assertViewHas('rows',fn($rows)=>$rows->total()===0);
    }
    public function test_referenced_category_and_account_cannot_be_deleted(): void
    {
        $this->asUser('secadmin')->post('/quan-tri/categories/3242/xoa')->assertSessionHasErrors('id');
        $bill=DB::table('bill')->first();DB::table('order_accounts')->insert(['bill_id'=>$bill->id,'tendangnhap'=>'secuser']);
        $this->post('/quan-tri/accounts/secuser/xoa')->assertSessionHasErrors('tendangnhap');
    }
    public function test_fresh_totp_finishes_login_and_cannot_be_replayed(): void
    {
        $otp=TOTP::generate();$codes=[hash('sha256','unused-recovery')];
        DB::table('taikhoan')->where('tendangnhap','secadmin')->update(['two_factor_secret'=>Crypt::encryptString($otp->getSecret()),'two_factor_recovery_codes'=>Crypt::encryptString(json_encode($codes))]);
        $this->post('/dang-nhap',['tendangnhap'=>'secadmin','matkhau'=>self::PASSWORD])->assertRedirect(route('two-factor.challenge'));
        $this->post('/xac-thuc-hai-buoc',['code'=>$otp->now()])->assertRedirect(route('home'))->assertSessionHas('user','secadmin');
        $this->post('/dang-xuat');$this->post('/dang-nhap',['tendangnhap'=>'secadmin','matkhau'=>self::PASSWORD]);
        $this->post('/xac-thuc-hai-buoc',['code'=>$otp->now()])->assertSessionHasErrors('code')->assertSessionMissing('user');
    }
    public function test_login_limits_are_shared_with_legacy_alias_by_account(): void
    {
        for($i=0;$i<10;$i++)$this->post($i%2?'/login.php':'/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>'wrong'])->assertSessionHasErrors('tendangnhap');
        $this->post('/dang-nhap',['tendangnhap'=>'secuser','matkhau'=>self::PASSWORD])->assertStatus(429)->assertSessionMissing('user');
    }
    public function test_old_session_without_version_is_rejected(): void
    {
        $this->withSession(['user'=>'secadmin'])->get('/quan-tri/products')->assertRedirect(route('login'))->assertSessionMissing('user');
    }
    public function test_weak_customer_still_gets_403_for_admin_paths_before_password_rotation(): void
    {
        DB::table('taikhoan')->where('tendangnhap','secuser')->update(['password_change_required'=>1]);
        $this->asUser()->get('/quan-tri')->assertForbidden();
        $this->post('/formsanpham.php')->assertForbidden();
        $this->get('/gio-hang')->assertRedirect(route('account.security'));
    }
}
