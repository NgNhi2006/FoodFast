<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Mail\Events\MessageSent;
use App\Models\Account;
use Tests\TestCase;

class RegistrationVerificationTest extends TestCase
{
    use DatabaseTransactions;
    private array $codes=[];
    private const NAME='__email_verification_test';
    private const PASSWORD='Registration test passphrase 2026';

    protected function setUp(): void
    {
        parent::setUp();$this->assertSame('foodfast_v2_test',DB::connection()->getDatabaseName());
        config(['mail.default'=>'array']);
        Event::listen(MessageSent::class,function($event) {
            if ($event->message->getSubject()==='Mã xác nhận đăng ký Bếp Sớm') {
                $this->assertSame('verify@example.test',$event->message->getTo()[0]->getAddress());
                preg_match('/\b([0-9]{6})\b/',$event->message->getTextBody(),$matches);
                $this->codes[]=$matches[1];
                $html=$event->message->getHtmlBody();
                $this->assertStringContainsString('>'.$matches[1].'</p>',$html);
                $this->assertStringContainsString('lang="vi"',$html);
                $this->assertStringNotContainsString('<script',$html);
                $this->assertStringNotContainsString('Bản xem mẫu',$html);
            }
        });
    }
    private function data(): array {return ['tendangnhap'=>self::NAME,'matkhau'=>self::PASSWORD,'matkhau_confirmation'=>self::PASSWORD,'email'=>'verify@example.test','role'=>'admin','enable'=>1,'email_verified_at'=>now()];}
    private function begin(): object
    {
        $this->post('/dang-ky',$this->data())->assertRedirect(route('register'));
        return DB::table('registration_verifications')->where('id',session('registration_pending'))->first();
    }
    public function test_email_is_required_and_no_account_exists_until_correct_code(): void
    {
        $this->post('/dang-ky',array_replace($this->data(),['email'=>'']))->assertSessionHasErrors('email');
        $row=$this->begin();$this->assertCount(1,$this->codes);$this->assertTrue(Hash::check($this->codes[0],$row->code_hash));$this->assertNotSame($this->codes[0],$row->code_hash);
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>self::NAME]);
        $this->post('/dang-nhap',['tendangnhap'=>self::NAME,'matkhau'=>self::PASSWORD])->assertSessionMissing('user');
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0],'role'=>'admin','enable'=>0])->assertRedirect(route('login'));
        $account=Account::findOrFail(self::NAME);$this->assertSame('customer',$account->role);$this->assertTrue($account->isEnabled());$this->assertNotNull($account->email_verified_at);$this->assertTrue(Hash::check(self::PASSWORD,$account->matkhau));
        $this->assertDatabaseMissing('registration_verifications',['id'=>$row->id]);
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0]])->assertSessionHasErrors('code');
        $this->post('/dang-nhap',['tendangnhap'=>self::NAME,'matkhau'=>self::PASSWORD])->assertSessionHas('user',self::NAME);
    }
    public function test_wrong_codes_count_persistently_and_five_attempts_block_correct_code(): void
    {
        $row=$this->begin();
        for($i=0;$i<5;$i++)$this->post('/dang-ky/xac-nhan-email',['code'=>'000000'])->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');
        $this->assertSame(5,(int)DB::table('registration_verifications')->where('id',$row->id)->value('attempts'));
        $this->travel(61)->seconds();
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0]])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>self::NAME]);
    }
    public function test_expiry_resend_cooldown_and_old_code_invalidation(): void
    {
        $row=$this->begin();$old=$this->codes[0];
        $this->post('/dang-ky/gui-lai-ma')->assertSessionHasErrors('code');$this->assertCount(1,$this->codes);
        $this->travel(11)->minutes();
        $this->post('/dang-ky/xac-nhan-email',['code'=>$old])->assertSessionHasErrors('code');
        $this->post('/dang-ky/gui-lai-ma')->assertSessionHas('success');$this->assertCount(2,$this->codes);
        // Check the persisted code against the exact newly delivered value.
        $new=DB::table('registration_verifications')->where('id',$row->id)->first();$this->assertTrue(Hash::check($this->codes[1],$new->code_hash));
        if($old!==$this->codes[1])$this->post('/dang-ky/xac-nhan-email',['code'=>$old])->assertSessionHasErrors('code');
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[1]])->assertRedirect(route('login'));
    }
    public function test_code_is_bound_to_browser_session_and_does_not_change_existing_accounts(): void
    {
        $before=DB::table('taikhoan')->orderBy('tendangnhap')->get()->toJson();$row=$this->begin();
        $this->withSession(['registration_pending'=>null])->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0],'id'=>$row->id,'tendangnhap'=>self::NAME])->assertSessionHasErrors('code');
        $this->assertSame($before,DB::table('taikhoan')->orderBy('tendangnhap')->get()->toJson());
    }
    public function test_mail_failure_does_not_create_an_account_or_pending_registration(): void
    {
        \Illuminate\Support\Facades\Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Test delivery failure'));
        $this->post('/dang-ky',$this->data())->assertSessionHasErrors('email')->assertSessionMissing('_old_input.matkhau');
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>self::NAME]);$this->assertDatabaseMissing('registration_verifications',['username'=>self::NAME]);
    }
    public function test_failed_resend_preserves_previous_valid_code(): void
    {
        $row=$this->begin();$this->travel(61)->seconds();
        \Illuminate\Support\Facades\Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Test resend failure'));
        $this->post('/dang-ky/gui-lai-ma')->assertSessionHas('error');
        $current=DB::table('registration_verifications')->where('id',$row->id)->first();
        $this->assertSame($row->code_hash,$current->code_hash);$this->assertSame($row->expires_at,$current->expires_at);
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0]])->assertRedirect(route('login'));
    }
    public function test_username_claimed_while_pending_cannot_overwrite_account(): void
    {
        $this->begin();
        DB::table('taikhoan')->insert(['tendangnhap'=>self::NAME,'matkhau'=>Hash::make('Another account password'),'role'=>'customer','enable'=>0]);
        $before=Account::findOrFail(self::NAME)->getRawOriginal();
        $this->post('/dang-ky/xac-nhan-email',['code'=>$this->codes[0]])->assertSessionHasErrors('code');
        $this->assertSame($before,Account::findOrFail(self::NAME)->getRawOriginal());
    }

    public function test_inline_json_registration_resumes_on_the_same_page_and_never_returns_secrets(): void
    {
        $response=$this->postJson('/dang-ky',$this->data())->assertOk()->assertJsonPath('sent',true)
            ->assertJsonPath('maskedEmail','ve***@example.test')->assertJsonPath('retryAfter',60);
        $this->assertStringNotContainsString($this->codes[0],$response->getContent());
        $this->assertStringNotContainsString(self::PASSWORD,$response->getContent());
        $response->assertJsonMissingPath('password_hash')->assertJsonMissingPath('code_hash');
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>self::NAME]);
        $page=$this->get('/dang-ky')->assertOk()->assertViewHas('showVerification',true)->assertSee('data-verify-form',false)->assertDontSee(self::PASSWORD);
        $this->assertStringContainsString('no-store',$page->headers->get('Cache-Control'));
        $this->get('/dang-ky?edit=1')->assertOk()->assertViewHas('showVerification',false);
        $this->get('/dang-ky/xac-nhan-email')->assertRedirect(route('register'));
        $this->get('/login.php')->assertOk()->assertSee('css/account.css')->assertSee('account-footer',false);
        $this->get('/dangki.php')->assertOk()->assertSee('js/registration.js')->assertViewHas('showVerification',true);
        $this->postJson('/dang-ky/xac-nhan-email',['code'=>'000000'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/dang-ky/xac-nhan-email',['code'=>$this->codes[0]])->assertOk()->assertJsonPath('verified',true)
            ->assertJsonPath('loginUrl',route('login'))->assertJsonStructure(['csrfToken'])->assertSessionMissing('registration_pending')->assertSessionMissing('user');
        $this->assertSame('customer',Account::findOrFail(self::NAME)->role);
    }

    public function test_inline_resend_obeys_cooldown_and_invalidates_the_previous_code(): void
    {
        $this->postJson('/dang-ky',$this->data())->assertOk();$old=$this->codes[0];
        $this->postJson('/dang-ky/gui-lai-ma')->assertUnprocessable()->assertJsonPath('retryAfter',60);
        $this->assertCount(1,$this->codes);$this->travel(61)->seconds();
        $this->postJson('/dang-ky/gui-lai-ma')->assertOk()->assertJsonPath('sent',true)->assertJsonPath('retryAfter',60);
        $this->assertCount(2,$this->codes);
        $this->postJson('/dang-ky/xac-nhan-email',['code'=>$old])->assertUnprocessable();
        $this->postJson('/dang-ky/xac-nhan-email',['code'=>$this->codes[1]])->assertOk()->assertJsonPath('verified',true);
    }

    public function test_inline_delivery_failure_does_not_create_an_account_or_pending_state(): void
    {
        \Illuminate\Support\Facades\Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Test delivery failure'));
        $this->postJson('/dang-ky',$this->data())->assertStatus(503)->assertJsonPath('errors.email.0','Chưa gửi được email xác nhận. Vui lòng kiểm tra địa chỉ và thử lại sau.')
            ->assertSessionMissing('registration_pending');
        $this->assertDatabaseMissing('taikhoan',['tendangnhap'=>self::NAME]);
        $this->assertDatabaseMissing('registration_verifications',['username'=>self::NAME]);
    }
}
