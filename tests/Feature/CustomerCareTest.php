<?php

namespace Tests\Feature;

use App\Support\ShopSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerCareTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
    }

    private function message(array $overrides = []): array
    {
        return $overrides + ['hoten' => 'Khách chăm sóc', 'sdt' => '0337674824', 'email' => 'care@example.test', 'topic' => 'don-hang', 'order_reference' => '#123', 'noidung' => str_repeat('Cần kiểm tra món trong đơn. ', 20)];
    }

    public function test_contact_page_has_zalo_customer_care_and_order_prefill(): void
    {
        ShopSettings::put('content', []);
        $this->get('/lien-he?topic=don-hang&order_reference=%23123')->assertOk()->assertSee('Chăm sóc khách hàng')->assertSee('https://zalo.me/0337674824', false)->assertSee('0337 674 824')->assertSee('value="#123"', false)->assertViewHas('contactTopic', 'don-hang');
        $this->get('/contact.php')->assertOk()->assertSee('Gửi yêu cầu hỗ trợ');
    }

    public function test_customer_care_message_preserves_phone_topic_reference_and_long_content(): void
    {
        $data = $this->message();
        $this->post('/lien-he', $data + ['bill_id' => 999999, 'status' => 'resolved'])->assertRedirect(route('contact'))->assertSessionHasNoErrors()->assertSessionHas('success');
        $record = DB::table('lienhe')->where('email', 'care@example.test')->first();
        $this->assertSame('0337674824', $record->sdt);
        $this->assertSame(trim($data['noidung']), $record->noidung);
        $this->assertSame('don-hang', $record->topic);
        $this->assertSame('#123', $record->order_reference);
        $this->assertSame('new', $record->status);
        $this->assertNull($record->bill_id);
    }

    public function test_invalid_messages_are_rejected_and_input_is_retained(): void
    {
        $count = DB::table('lienhe')->count();
        $data = $this->message(['sdt' => 'abc', 'email' => 'bad', 'topic' => 'not-a-topic', 'noidung' => str_repeat('x', 2001)]);
        $this->from('/lien-he')->post('/lien-he', $data)->assertRedirect('/lien-he')->assertSessionHasErrors(['sdt', 'email', 'topic', 'noidung'])->assertSessionHasInput('hoten', 'Khách chăm sóc');
        $this->assertSame($count, DB::table('lienhe')->count());
    }

    public function test_legacy_messages_without_topic_still_work(): void
    {
        $this->post('/lien-he', ['hoten' => 'Khách cũ', 'sdt' => '0901234567', 'email' => 'legacy-care@example.test', 'noidung' => 'Gửi lời nhắn thông thường'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lienhe', ['email' => 'legacy-care@example.test', 'topic' => 'khac', 'sdt' => '0901234567']);
    }

    public function test_customer_message_accepts_full_unicode_text(): void
    {
        $this->post('/lien-he', $this->message(['noidung' => 'Mình muốn hỏi về bánh 🍞 và cà phê ☕']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lienhe', ['email' => 'care@example.test', 'noidung' => 'Mình muốn hỏi về bánh 🍞 và cà phê ☕']);
    }

    public function test_staff_can_filter_and_search_the_customer_reference(): void
    {
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['role' => 'admin', 'operational_role' => null, 'enable' => 1, 'session_version' => 1, 'password_change_required' => 0]);
        $this->withSession(['user' => 'bac11', 'auth_version' => 1]);
        DB::table('lienhe')->insert($this->message() + ['status' => 'new', 'created_at' => now()]);
        DB::table('lienhe')->insert($this->message(['hoten' => 'Một phản hồi khác', 'email' => 'feedback@example.test', 'topic' => 'phan-hoi', 'order_reference' => null]) + ['status' => 'new', 'created_at' => now()]);
        $this->get('/quan-tri/contacts?topic=don-hang&q=%23123')->assertOk()->assertSee('Khách chăm sóc')->assertSee('Mã đơn khách cung cấp: #123')->assertDontSee('Một phản hồi khác');
    }

    public function test_support_channels_can_use_published_content_configuration(): void
    {
        ShopSettings::put('content', ['support_zalo' => '0901234567', 'support_email' => 'support@example.test', 'support_hours' => '08:00–18:00']);
        $this->get('/lien-he')->assertOk()->assertSee('https://zalo.me/0901234567', false)->assertSee('mailto:support@example.test',false)->assertSee('08:00–18:00');
    }
}
