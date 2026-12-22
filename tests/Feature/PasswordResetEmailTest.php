<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Events\MessageSent;
use Tests\TestCase;

class PasswordResetEmailTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();$this->assertSame('foodfast_v2_test',DB::connection()->getDatabaseName());
        config(['mail.default'=>'array']);
        DB::table('taikhoan')->insert(['tendangnhap'=>'__reset_email','matkhau'=>Hash::make('Email rendering test password'),'enable'=>1,'role'=>'customer','email'=>'reset@example.test']);
    }
    public function test_html_button_fallback_and_plain_text_use_the_same_real_reset_url(): void
    {
        $message=null;Event::listen(MessageSent::class,function($event)use(&$message){$message=$event->message;});
        $this->post('/quen-mat-khau',['tendangnhap'=>'__reset_email','email'=>'reset@example.test'])->assertSessionHas('success');
        $this->assertNotNull($message);$this->assertSame('reset@example.test',$message->getTo()[0]->getAddress());
        $html=$message->getHtmlBody();$text=$message->getTextBody();
        preg_match('~https?://[^\s]+~',$text,$match);$url=$match[0];
        $dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$links=$dom->getElementsByTagName('a');
        $this->assertSame(2,$links->length);$this->assertSame('Đặt lại mật khẩu',trim($links->item(0)->textContent));
        foreach($links as $link)$this->assertSame($url,$link->getAttribute('href'));
        $this->assertStringContainsString('30 phút',$html);$this->assertStringNotContainsString('<script',$html);$this->assertStringNotContainsString('Bản xem mẫu',$html);
        parse_str(parse_url($url,PHP_URL_QUERY),$query);$this->assertSame('__reset_email',$query['tendangnhap']);$this->assertSame(64,strlen($query['token']));
        $this->assertSame(hash('sha256',$query['token']),DB::table('account_reset_tokens')->where('username','__reset_email')->value('token_hash'));
        $this->get($url)->assertOk()->assertSee('Lưu mật khẩu mới');
    }
    public function test_smtp_failure_removes_reset_token_without_exposing_account(): void
    {
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Test SMTP failure'));
        $this->post('/quen-mat-khau',['tendangnhap'=>'__reset_email','email'=>'reset@example.test'])->assertSessionHas('success');
        $this->assertDatabaseMissing('account_reset_tokens',['username'=>'__reset_email']);
    }
}
