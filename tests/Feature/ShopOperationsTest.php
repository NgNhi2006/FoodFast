<?php

namespace Tests\Feature;

use App\Http\Controllers\OperationsController;
use App\Models\Account;
use App\Support\OperationsReport;
use App\Support\OrderOperations as Orders;
use App\Support\ShopSettings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopOperationsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['role' => 'admin', 'operational_role' => null, 'enable' => 1, 'session_version' => 1, 'password_change_required' => 0]);
        $this->withSession(['user' => 'bac11', 'auth_version' => 1]);
        ShopSettings::put('operations', []);
        $this->product('OPS-TEST', 5);
    }

    private function product(string $id, ?int $stock): void
    {
        DB::table('sanpham_nhom')->where('id', 3242)->update(['visible' => 1]);
        DB::table('sanpham1')->insert(['masp' => $id, 'nhom_id' => 3242, 'tensp' => 'Món kiểm thử vận hành', 'dongiacu' => 40, 'dongiamoi' => 40, 'img1' => 'a1.jpg', 'enable' => 1, 'stock' => $stock]);
    }

    private function data(): array
    {
        return ['name' => 'Khách test', 'address' => 'Địa chỉ test', 'tel' => '0900000000', 'email' => 'ops@example.test'];
    }

    private function order(int $quantity = 2, ?string $key = null): int
    {
        return Orders::create($this->data(), ['OPS-TEST' => $quantity], $key ?? (string) Str::uuid(), 'bac11');
    }

    private function prepaid(): int
    {
        return Orders::create($this->data() + ['payment_method' => 'prepaid'], ['OPS-TEST' => 1], (string) Str::uuid(), 'bac11');
    }

    private function receipt(int $id, int $version, int $amount, array $fields = [])
    {
        return $this->post('/quan-tri/orders/'.$id.'/action', $fields + [
            'action' => 'payment', 'amount' => $amount, 'version' => $version,
            'request_key' => (string) Str::uuid(),
        ]);
    }

    public function test_all_operational_screens_render_without_fake_data(): void
    {
        foreach (OperationsController::SECTIONS as $s) {
            $this->get('/quan-tri/'.$s)->assertOk();
        }
        $id = $this->order();
        $this->get('/quan-tri/orders/'.$id.'/view')->assertOk()->assertSee('Khách test');
        $this->get('/quan-tri/orders/'.$id.'/view?print=kitchen')->assertOk()->assertDontSee('ops@example.test')->assertDontSee('Địa chỉ test');
        $this->get('/quan-tri/orders/new')->assertOk();
        $this->get('/quan-tri/content/preview')->assertOk()->assertSee('Đang xem trước');
    }

    public function test_dashboard_keeps_queue_and_filters_available_without_the_chart_manifest(): void
    {
        app(\Illuminate\Foundation\Vite::class)->useBuildDirectory('build-missing-in-test');
        $this->order();

        $this->get('/quan-tri/dashboard?range=all')
            ->assertOk()
            ->assertSee('Biểu đồ tạm thời không tải được')
            ->assertSee('Xử lý ngay')
            ->assertSee('Áp dụng');
    }

    public function test_duplicate_submission_is_one_order_and_reserves_stock_once(): void
    {
        $key = (string) Str::uuid();
        $id = $this->order(2, $key);
        $this->assertSame($id, $this->order(2, $key));
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 3]);
        $this->assertSame(1, DB::table('order_events')->where('bill_id', $id)->count());
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'transition', 'status' => 'completed', 'version' => 1])->assertSessionHasErrors('order');
        $this->assertDatabaseHas('bill', ['id' => $id, 'status' => 'pending']);
    }

    public function test_cancellation_preserves_snapshots_and_restores_stock_only_once(): void
    {
        $id = $this->order();
        Orders::transition($id, 'cancelled', 1, 'Khách đổi ý');
        Orders::transition($id, 'cancelled', 1, 'Gửi lại');
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 5]);
        $this->assertDatabaseHas('cart', ['idbill' => $id, 'dongia' => 40, 'soluong' => 2]);
        $this->assertDatabaseHas('order_accounts', ['bill_id' => $id]);
        $this->post('/quan-tri/orders/'.$id.'/xoa')->assertSessionHas('error');
        $this->assertDatabaseHas('bill', ['id' => $id, 'status' => 'cancelled']);
    }

    public function test_sold_out_order_rolls_back_and_keeps_cart(): void
    {
        $before = DB::table('bill')->count();
        $this->withSession(['cart' => ['OPS-TEST' => ['id' => 'OPS-TEST', 'name' => 'Món', 'image' => 'a1.jpg', 'price' => 1, 'quantity' => 6]]]);
        $this->post('/dat-hang', ['hoten' => 'Test', 'diachi' => 'Test', 'dienthoai' => '123', 'email' => 'ops@example.test'])->assertSessionHasErrors('order')->assertSessionHas('cart');
        $this->assertSame($before, DB::table('bill')->count());
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 5]);
    }

    public function test_cash_is_independent_from_completion_and_refunds_are_bounded(): void
    {
        $id = $this->order();
        foreach (['confirmed', 'preparing', 'ready', 'delivering', 'completed'] as $i => $s) {
            Orders::transition($id, $s, $i + 1);
        }
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'unpaid']);
        $key = (string) Str::uuid();
        Orders::payment($id, 80000, $key, 'CASH-1', null);
        Orders::payment($id, 80000, $key, 'CASH-1', null);
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'paid']);
        $this->assertSame(1, DB::table('order_payments')->where('bill_id', $id)->count());
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'payment', 'amount' => 1, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('order');
        $this->receipt($id, 7, 80001, ['direction' => 'refund', 'note' => 'Hoàn quá mức'])->assertSessionHasErrors('order');
        $this->receipt($id, 7, -10000, ['direction' => 'refund', 'note' => 'Sai dấu'])->assertSessionHasErrors('amount');
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'details', 'version' => 5] + $this->data())->assertSessionHasErrors('order');
    }

    public function test_prepaid_receipt_requires_verification_and_is_unique_across_orders_per_source(): void
    {
        config(['services.transfer.bank' => 'TEST Bank', 'services.transfer.number' => 'TEST-A']);
        $first = $this->prepaid();
        $second = $this->prepaid();
        $this->receipt($first, 1, 10000, ['verified' => 1])->assertSessionHasErrors('reference');
        $this->receipt($first, 1, 10000, ['verified' => 1, 'reference' => 'BS'.$first])->assertSessionHasErrors('reference');
        $this->receipt($first, 1, 10000, ['reference' => 'TEST-BANK-01'])->assertSessionHasErrors('verified');
        $this->assertDatabaseMissing('order_payments', ['bill_id' => $first]);

        $credit = ['verified' => 1, 'reference' => 'TEST-BANK-01', 'request_key' => (string) Str::uuid()];
        $this->receipt($first, 1, 10000, $credit)->assertSessionHasNoErrors();
        $this->receipt($first, 1, 10000, $credit)->assertSessionHasNoErrors();
        $this->receipt($first, 2, 20000, $credit)->assertSessionHasErrors('order');
        $duplicate = ['verified' => 1, 'reference' => ' test bank-01 '];
        foreach ([$first, $second] as $id) {
            $this->postJson('/quan-tri/orders/'.$id.'/action', $duplicate + [
                'action' => 'payment', 'amount' => 10000, 'request_key' => (string) Str::uuid(), 'version' => 1,
            ])->assertUnprocessable()->assertJsonPath('errors.duplicate_order_id.0', (string) $first);
        }
        $this->assertSame(1, DB::table('order_payments')->where('bill_id', $first)->count());
        $this->assertSame(1, DB::table('order_events')->where(['bill_id' => $first, 'action' => 'payment_recorded'])->count());
        $this->assertDatabaseMissing('order_payments', ['bill_id' => $second]);
        $this->receipt($first, 2, 10000, ['verified' => 1, 'reference' => 'TEST-BANK-02'])->assertSessionHasNoErrors();
        config(['services.transfer.number' => 'TEST-B']);
        $this->receipt($second, 1, 10000, $duplicate)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bill', ['id' => $second, 'payment_status' => 'partial', 'version' => 2]);
    }

    public function test_historical_transfer_keeps_its_original_reference_and_does_not_block_cash(): void
    {
        $id = $this->prepaid();
        DB::table('order_payments')->insert([
            'bill_id' => $id, 'amount' => 10000, 'actor' => 'TEST', 'reference' => 'TEST-OLD-1',
            'request_key' => (string) Str::uuid(), 'created_at' => now(),
        ]);
        $this->receipt($id, 1, 10000, ['verified' => 1, 'reference' => 'test old 1'])->assertSessionHasErrors('order');
        $this->assertDatabaseHas('order_payments', ['bill_id' => $id, 'reference' => 'TEST-OLD-1', 'transfer_key' => null]);
        $this->assertSame(1, DB::table('order_payments')->where('bill_id', $id)->count());

        $cash = $this->order();
        foreach ([1, 2] as $version) {
            $this->receipt($cash, $version, 10000, ['reference' => 'TEST-OLD-1'])->assertSessionHasNoErrors();
        }
        $this->assertSame(20000, (int) DB::table('order_payments')->where('bill_id', $cash)->sum('amount'));
    }

    public function test_prepaid_gate_checks_ledger_after_item_edits_and_refunds_until_delivery(): void
    {
        $id = $this->prepaid();
        $path = '/quan-tri/orders/'.$id.'/action';
        $this->post($path, ['action' => 'transition', 'status' => 'confirmed', 'version' => 1])->assertSessionHasErrors('order');
        Orders::payment($id, 40000, (string) Str::uuid(), 'TEST-INIT', null, true, 1);
        Orders::editItems($id, ['OPS-TEST' => 2], 2);
        $this->post($path, ['action' => 'transition', 'status' => 'confirmed', 'version' => 3])->assertSessionHasErrors('order');
        Orders::payment($id, 40000, (string) Str::uuid(), 'TEST-ADD', null, true, 3);
        Orders::transition($id, 'confirmed', 4);
        $version = 5;
        foreach (['preparing', 'ready', 'delivering', 'completed'] as $status) {
            $this->receipt($id, $version, 10000, ['direction' => 'refund', 'note' => 'TEST điều chỉnh'])->assertSessionHasNoErrors();
            $version++;
            $this->post($path, compact('status', 'version') + ['action' => 'transition'])->assertSessionHasErrors('order');
            $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'partial', 'version' => $version]);
            Orders::payment($id, 10000, (string) Str::uuid(), 'TEST-'.$status, null, true, $version++);
            Orders::transition($id, $status, $version++);
        }
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'paid', 'status' => 'completed']);
    }

    public function test_free_prepaid_order_needs_no_fake_receipt_and_reserves_stock_and_promotion_once(): void
    {
        DB::table('shop_promotions')->insert([
            'code' => 'TESTFREE', 'type' => 'percent', 'value' => 100, 'minimum' => 0,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'usage_limit' => 1,
        ]);
        $key = (string) Str::uuid();
        $data = $this->data() + ['payment_method' => 'prepaid', 'promotion_code' => 'TESTFREE'];
        $id = Orders::create($data, ['OPS-TEST' => 1], $key, 'bac11');
        $this->assertSame($id, Orders::create($data, ['OPS-TEST' => 1], $key, 'bac11'));
        Orders::transition($id, 'confirmed', 1);
        $this->assertDatabaseHas('bill', ['id' => $id, 'total' => 0, 'payment_status' => 'no_charge']);
        $this->assertDatabaseMissing('order_payments', ['bill_id' => $id]);
        $this->assertDatabaseHas('shop_promotions', ['code' => 'TESTFREE', 'used' => 1]);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 4]);
    }

    public function test_refund_requires_positive_input_reason_and_current_version_and_preserves_receipts(): void
    {
        $id = $this->prepaid();
        Orders::payment($id, 40000, (string) Str::uuid(), 'TEST-PAY-1', null, true, 1);
        Orders::transition($id, 'cancelled', 2, 'TEST hủy');
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'refund_due']);
        $this->receipt($id, 3, 10000, ['direction' => 'refund'])->assertSessionHasErrors('note');
        $refund = ['direction' => 'refund', 'note' => 'TEST hoàn'];
        $this->receipt($id, 3, 10000, $refund)->assertSessionHasNoErrors();
        $this->receipt($id, 3, 10000, $refund)->assertSessionHasErrors('order');
        $this->receipt($id, 4, 30001, $refund)->assertSessionHasErrors('order');
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'refund_due', 'version' => 4]);
        $this->receipt($id, 4, 30000, $refund)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'refunded']);
        $this->assertSame([40000, -10000, -30000], DB::table('order_payments')->where('bill_id', $id)->orderBy('id')->pluck('amount')->all());
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 5]);
    }

    public function test_failed_delivery_needs_reason_can_retry_and_does_not_restock_or_auto_refund(): void
    {
        $id = $this->order();
        Orders::payment($id, 80000, (string) Str::uuid(), null, null);
        foreach (['confirmed', 'preparing', 'ready', 'delivering'] as $index => $status) {
            Orders::transition($id, $status, $index + 2);
        }
        $path = '/quan-tri/orders/'.$id.'/action';
        $this->post($path, ['action' => 'transition', 'status' => 'delivery_failed', 'version' => 6])->assertSessionHasErrors('order');
        Orders::transition($id, 'delivery_failed', 6, 'TEST không gặp khách');
        Orders::transition($id, 'delivery_failed', 6, 'Gửi lại');
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'paid', 'version' => 7, 'status' => 'delivery_failed', 'cancel_reason' => 'TEST không gặp khách']);
        $this->assertDatabaseHas('order_events', ['bill_id' => $id, 'detail' => 'Đang giao → Giao thất bại · TEST không gặp khách']);
        $this->post($path, ['action' => 'transition', 'status' => 'completed', 'version' => 7])->assertSessionHasErrors('order');
        Orders::transition($id, 'delivering', 7);
        $this->assertDatabaseHas('bill', ['id' => $id, 'status' => 'delivering', 'cancel_reason' => null]);
        Orders::transition($id, 'delivery_failed', 8, 'TEST giao lại');
        Orders::transition($id, 'cancelled', 9, 'TEST dừng giao');
        $this->assertDatabaseHas('bill', ['id' => $id, 'payment_status' => 'refund_due']);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 3]);
        $this->assertSame(1, DB::table('order_payments')->where('bill_id', $id)->count());
    }

    public function test_customer_cannot_cancel_after_acceptance_and_stale_version_fails(): void
    {
        $id = $this->order();
        Orders::transition($id, 'confirmed', 1);
        $this->post('/don-hang/'.$id.'/huy')->assertSessionHasErrors('order');
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'transition', 'status' => 'preparing', 'version' => 1])->assertSessionHasErrors('order');
        $this->assertDatabaseHas('bill', ['id' => $id, 'status' => 'confirmed']);
    }

    public function test_kitchen_cannot_read_customer_data_money_or_mutate_outside_kitchen(): void
    {
        $id = $this->order();
        Orders::transition($id, 'confirmed', 1);
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['role' => 'customer', 'operational_role' => 'kitchen']);
        $this->get('/quan-tri/kitchen')->assertOk()->assertSee('Món kiểm thử')->assertDontSee('Khách test')->assertDontSee('ops@example.test')->assertDontSee('Địa chỉ test')->assertDontSee('80.000');
        foreach (['/quan-tri/orders', '/quan-tri/orders/'.$id.'/view', '/quan-tri/payments', '/quan-tri/reports/export', '/quan-tri/staff'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/quan-tri/kitchen/'.$id.'/action', ['action' => 'payment', 'amount' => 100, 'request_key' => (string) Str::uuid()])->assertForbidden();
        $this->post('/quan-tri/kitchen/'.$id.'/action', ['action' => 'transition', 'status' => 'preparing', 'version' => 2])->assertSessionHasNoErrors();
        $this->post('/quan-tri/kitchen/'.$id.'/action', ['action' => 'transition', 'status' => 'completed', 'version' => 3])->assertForbidden();
        $this->withHeader('X-KDS-Ajax', '1')->postJson('/quan-tri/kitchen/'.$id.'/action', ['action' => 'transition', 'status' => 'ready', 'version' => 3])->assertOk()->assertJsonPath('status', 'ready');
        $this->post('/quan-tri/kitchen/'.$id.'/action', ['action' => 'transition', 'status' => 'delivering', 'version' => 4])->assertForbidden();
        $this->assertDatabaseHas('bill', ['id' => $id, 'status' => 'ready']);
    }

    public function test_settings_and_promotion_are_enforced_at_checkout(): void
    {
        ShopSettings::put('operations', ['paused' => true]);
        $this->post('/quan-tri/orders/new', $this->data() + ['request_key' => (string) Str::uuid(), 'quantities' => ['OPS-TEST' => 1]])->assertSessionHasErrors('order');
        ShopSettings::put('operations', ['delivery_fee' => 10, 'minimum' => 40]);
        DB::table('shop_promotions')->insert(['code' => 'OPS10', 'type' => 'percent', 'value' => 10, 'minimum' => 40, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'usage_limit' => 1]);
        $id = Orders::create($this->data() + ['promotion_code' => 'OPS10'], ['OPS-TEST' => 2], (string) Str::uuid());
        $this->assertDatabaseHas('bill', ['id' => $id, 'total' => 82, 'discount' => 8, 'delivery_fee' => 10]);
        $this->post('/quan-tri/orders/new', $this->data() + ['request_key' => (string) Str::uuid(), 'quantities' => ['OPS-TEST' => 1], 'promotion_code' => 'OPS10'])->assertSessionHasErrors('order');
    }

    public function test_checkout_requires_review_of_new_price_without_using_promotion_or_stock_early(): void
    {
        ShopSettings::put('operations', ['delivery_fee' => 12]);
        DB::table('shop_promotions')->insert(['code' => 'TEST5', 'type' => 'fixed', 'value' => 5, 'minimum' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'usage_limit' => 1]);
        $this->post('/gio-hang', ['masp' => 'OPS-TEST', 'soluong' => 1]);
        $originalQuote = $this->get('/gio-hang')->viewData('checkoutQuote');
        DB::table('sanpham1')->where('masp', 'OPS-TEST')->update(['dongiamoi' => 49]);
        $before = DB::table('bill')->count();
        $form = ['hoten' => 'TEST', 'diachi' => 'TEST', 'dienthoai' => '0900000000', 'email' => 'test@example.test', 'promotion_code' => 'TEST5'];

        $this->post('/dat-hang', $form + ['checkout_quote' => json_encode($originalQuote)])
            ->assertRedirect(route('cart'))->assertSessionHas('checkout_price_preview');
        $this->assertSame($before, DB::table('bill')->count());
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 5]);
        $this->assertDatabaseHas('shop_promotions', ['code' => 'TEST5', 'used' => 0]);

        $newQuote = $this->get('/gio-hang')->assertSee('56.000đ')->viewData('checkoutQuote');
        $this->post('/dat-hang', $form + ['checkout_quote' => json_encode($newQuote)])
            ->assertRedirect(route('orders'));
        $this->assertSame($before + 1, DB::table('bill')->count());
        $this->assertDatabaseHas('bill', ['total' => 56, 'discount' => 5, 'pttt' => 0]);
        $this->assertDatabaseHas('shop_promotions', ['code' => 'TEST5', 'used' => 1]);
    }

    public function test_checkout_preserves_cod_and_note_when_a_product_stops_selling(): void
    {
        $this->product('OPS-OTHER', 5);
        $this->post('/gio-hang', ['masp' => 'OPS-TEST', 'soluong' => 1]);
        $this->post('/gio-hang', ['masp' => 'OPS-OTHER', 'soluong' => 1]);
        $quote = $this->get('/gio-hang')->viewData('checkoutQuote');
        DB::table('sanpham1')->where('masp', 'OPS-TEST')->update(['enable' => 0]);
        $before = DB::table('bill')->count();
        $form = [
            'hoten' => 'Khách TEST',
            'diachi' => 'Địa chỉ TEST',
            'dienthoai' => '0900000000',
            'email' => 'test@example.test',
            'customer_note' => 'TEST · Để sốt riêng',
            'payment_method' => 'cod',
        ];

        $this->post('/dat-hang', $form + ['checkout_quote' => json_encode($quote)])
            ->assertRedirect(route('cart'))
            ->assertSessionHasInput('customer_note', $form['customer_note'])
            ->assertSessionHasInput('payment_method', 'cod')
            ->assertSessionMissing('_old_input.checkout_quote');
        $this->assertSame($before, DB::table('bill')->count());
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 5]);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-OTHER', 'stock' => 5]);
        $this->get('/gio-hang')
            ->assertSee('Đã ngừng bán. Hãy bấm Bỏ món.')
            ->assertSee($form['customer_note'])
            ->assertSee('value="cod" checked', false);

        $this->post('/gio-hang/OPS-TEST/xoa')->assertRedirect(route('cart'));
        $correctedCart = $this->get('/gio-hang')
            ->assertDontSee('Đã ngừng bán. Hãy bấm Bỏ món.')
            ->assertSee($form['customer_note'])
            ->assertSee('value="cod" checked', false);
        $this->post('/dat-hang', $form + ['checkout_quote' => json_encode($correctedCart->viewData('checkoutQuote'))])
            ->assertRedirect(route('orders'))
            ->assertSessionMissing('checkout_recovery');
        $this->assertSame($before + 1, DB::table('bill')->count());
        $order = DB::table('bill')->orderByDesc('id')->first();
        $this->assertSame(0, (int) $order->pttt);
        $this->assertSame($form['customer_note'], $order->customer_note);
        $this->assertSame(40, $order->total);
    }

    public function test_explicit_cart_clear_discards_checkout_recovery(): void
    {
        $this->withSession(['checkout_recovery' => ['customer_note' => 'Ghi chú đơn cũ', 'payment_method' => 'cod']]);
        $this->post('/gio-hang/xoa-tat-ca')->assertRedirect(route('cart'))->assertSessionMissing('checkout_recovery');
        $this->post('/gio-hang', ['masp' => 'OPS-TEST', 'soluong' => 1]);
        $this->get('/gio-hang')->assertDontSee('Ghi chú đơn cũ')->assertSee('value="prepaid" checked', false);
    }

    public function test_order_search_accepts_its_displayed_code_and_queue_reports_new_orders(): void
    {
        $before = $this->getJson('/quan-tri/orders', ['X-Order-Queue' => '1'])->json();
        $id = $this->order();
        $code = Orders::orderCode(DB::table('bill')->where('id', $id)->first());
        $this->get('/quan-tri/orders?'.http_build_query(['q' => strtolower($code), 'status' => 'pending']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && $rows->first()->id == $id);
        $this->get('/quan-tri/orders?'.http_build_query(['q' => '#'.$id, 'status' => 'completed']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->total() === 0);
        $this->getJson('/quan-tri/orders', ['X-Order-Queue' => '1'])
            ->assertJsonPath('latestId', $id)->assertJsonPath('pending', $before['pending'] + 1);
    }

    public function test_promotion_preview_and_prepaid_checkout_use_the_same_price(): void
    {
        DB::table('shop_promotions')->insert([
            'code'=>'TEST15', 'type'=>'percent', 'value'=>15, 'minimum'=>40,
            'starts_at'=>now()->subDay(), 'ends_at'=>now()->addDay(), 'usage_limit'=>1,
        ]);
        $before = DB::table('bill')->count();
        $this->post('/gio-hang', ['masp'=>'OPS-TEST', 'soluong'=>1]);
        $this->postJson(route('cart.preview'), ['promotion_code'=>'test15'])->assertOk()->assertJsonPath('discount', 6);
        $this->postJson(route('cart.preview'), ['promotion_code'=>'TEST-invalid'])->assertUnprocessable();
        $this->post('/gio-hang/OPS-TEST/so-luong', ['soluong'=>2]);
        $quote = $this->postJson(route('cart.preview'), ['promotion_code'=>'TEST15'])
            ->assertOk()->assertJsonPath('discount', 12)->json();
        $this->assertSame($before, DB::table('bill')->count());
        $this->assertDatabaseHas('shop_promotions', ['code'=>'TEST15', 'used'=>0]);
        $this->assertDatabaseHas('sanpham1', ['masp'=>'OPS-TEST', 'stock'=>5]);
        $response = $this->post(route('checkout'), [
            'hoten'=>'TEST', 'diachi'=>'TEST', 'dienthoai'=>'0900000000', 'email'=>'test@example.test',
            'promotion_code'=>'TEST15', 'checkout_quote'=>json_encode($quote), 'payment_method'=>'prepaid',
        ]);
        $order = DB::table('bill')->where('promotion_code', 'TEST15')->first();
        $response->assertRedirect(route('orders.payment', $order->id));
        $this->assertDatabaseHas('bill', ['id'=>$order->id, 'total'=>68+$quote['fee'], 'payment_status'=>'unpaid','pttt'=>Orders::PREPAY]);
        $this->assertDatabaseHas('shop_promotions', ['code'=>'TEST15', 'used'=>1]);
        config(['services.transfer'=>['bank'=>'TEST Bank','number'=>'000000','holder'=>'TEST SHOP']]);
        $this->get(route('orders.payment', $order->id))->assertSee('TEST Bank')->assertSee('BS'.$order->id);
        Orders::payment($order->id, $order->total*1000, (string) Str::uuid(), 'TEST-PROMO-15', null, true, 1);
        $this->get(route('orders.payment', $order->id))->assertSee('đã ghi nhận đủ tiền')->assertDontSee('TEST Bank');
    }

    public function test_collection_and_refund_queues_do_not_mix_cancelled_bills(): void
    {
        $cancelled = $this->order();
        $refund = $this->order();
        $open = $this->order(1);
        Orders::payment($refund, 10000, (string) Str::uuid(), 'TEST', null);
        Orders::transition($cancelled, 'cancelled', 1, 'TEST');
        Orders::transition($refund, 'cancelled', 2, 'TEST');
        $this->get('/quan-tri/payments')->assertOk()->assertViewHas('rows',
            fn ($rows) => $rows->contains('id', $open) && !$rows->contains('id', $cancelled) && !$rows->contains('id', $refund));
        $this->get('/quan-tri/payments?payment=refund_due')->assertOk()->assertViewHas('rows',
            fn ($rows) => $rows->contains('id', $refund) && !$rows->contains('id', $open));
    }

    public function test_customer_checkout_rejects_unverified_online_methods_and_keeps_the_cart(): void
    {
        $this->post('/gio-hang', ['masp' => 'OPS-TEST', 'soluong' => 1]);
        $quote = $this->get('/gio-hang')->assertDontSee('Thẻ Visa')->viewData('checkoutQuote');
        $before = DB::table('bill')->count();
        foreach (['momo', 'bank', 'card'] as $method) {
            $this->post('/dat-hang', [
                'hoten' => 'TEST', 'diachi' => 'TEST', 'dienthoai' => '0900000000', 'email' => 'test@example.test',
                'payment_method' => $method, 'checkout_quote' => json_encode($quote),
            ])->assertSessionHasErrors('payment_method')->assertSessionHas('cart');
        }
        $this->assertSame($before, DB::table('bill')->count());
    }

    public function test_report_totals_and_csv_match_original_records(): void
    {
        $id = $this->order();
        foreach (['confirmed', 'preparing', 'ready', 'delivering', 'completed'] as $i => $s) {
            Orders::transition($id, $s, $i + 1);
        }
        Orders::payment($id, 30000, (string) Str::uuid(), null, null);
        $this->get('/quan-tri/dashboard?range=today')->assertOk()->assertViewHas('sales', 80000)->assertViewHas('cash', 30000)->assertViewHas('unpaid', fn ($v) => $v >= 50000);
        $response = $this->get('/quan-tri/reports/export?range=today');
        $response->assertOk();
        $this->assertStringContainsString('80000,30000', $response->streamedContent());
        $this->assertStringNotContainsString('ops@example.test', $response->streamedContent());
    }

    public function test_content_draft_is_not_public_until_publish_and_is_escaped(): void
    {
        $this->post('/quan-tri/content/save', ['action' => 'draft', 'hero_title' => 'Tiêu đề nháp kiểm thử'])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Tiêu đề nháp kiểm thử');
        $this->get('/quan-tri/content/preview')->assertSee('Tiêu đề nháp kiểm thử');
        $this->post('/quan-tri/content/save', ['action' => 'publish', 'hero_title' => '<script>bad()</script>'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('&lt;script&gt;bad()&lt;/script&gt;', false)->assertDontSee('<script>bad()</script>', false);
        $this->assertSame(1, DB::table('content_revisions')->count());
    }

    public function test_editing_items_keeps_old_price_and_updates_stock_atomically(): void
    {
        $id = $this->order();
        DB::table('sanpham1')->where('masp', 'OPS-TEST')->update(['dongiamoi' => 90]);
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'items', 'version' => 1, 'quantities' => ['OPS-TEST' => 3]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bill', ['id' => $id, 'total' => 120, 'version' => 2]);
        $this->assertDatabaseHas('cart', ['idbill' => $id, 'dongia' => 40, 'soluong' => 3]);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 2]);
        $this->post('/quan-tri/orders/'.$id.'/action', ['action' => 'items', 'version' => 2, 'quantities' => ['OPS-TEST' => 8]])->assertSessionHasErrors('order');
        $this->assertDatabaseHas('cart', ['idbill' => $id, 'soluong' => 3]);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 2]);
    }

    public function test_prepared_cancellation_does_not_return_cooked_food_to_sellable_stock(): void
    {
        $id = $this->order();
        Orders::transition($id, 'confirmed', 1);
        Orders::transition($id, 'preparing', 2);
        Orders::transition($id, 'cancelled', 3, 'Khách không nhận');
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'stock' => 3]);
        $this->assertDatabaseHas('cart', ['idbill' => $id, 'stock_reserved' => false]);
    }

    public function test_custom_read_only_permissions_block_writes_and_legacy_entry_points(): void
    {
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['role' => 'customer', 'operational_role' => 'content', 'operation_permissions' => json_encode(['products' => ['view'], 'categories' => ['view']])]);
        $this->get('/quan-tri/products')->assertOk();
        $this->post('/quan-tri/products/OPS-TEST/xoa')->assertForbidden();
        $this->post('/formsanpham.php', [])->assertForbidden();
        $this->post('/quan-tri/products/OPS-TEST/action', ['action' => 'duplicate'])->assertForbidden();
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'deleted_at' => null]);
    }

    public function test_scoped_promotion_and_selling_hours_are_enforced_server_side(): void
    {
        DB::table('shop_promotions')->insert(['code' => 'OTHER', 'type' => 'fixed', 'value' => 10, 'minimum' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'usage_limit' => 5, 'product_ids' => json_encode(['different-product'])]);
        $this->post('/quan-tri/orders/new', $this->data() + ['request_key' => (string) Str::uuid(), 'quantities' => ['OPS-TEST' => 1], 'promotion_code' => 'OTHER'])->assertSessionHasErrors('order');
        $this->travelTo(Carbon::parse('2026-12-23 04:00:00', 'Asia/Ho_Chi_Minh'));
        DB::table('sanpham1')->where('masp', 'OPS-TEST')->update(['sell_from' => '07:00', 'sell_until' => '11:00']);
        $this->post('/gio-hang', ['masp' => 'OPS-TEST', 'soluong' => 1])->assertSessionHasErrors('soluong');
        $this->post('/quan-tri/orders/new', $this->data() + ['request_key' => (string) Str::uuid(), 'quantities' => ['OPS-TEST' => 1]])->assertSessionHasErrors('order');
        $this->travelBack();
    }

    public function test_articles_have_drafts_publication_withdrawal_and_history(): void
    {
        $this->post('/quan-tri/content/save', ['action' => 'post_save', 'title' => 'Bài thử', 'body' => 'Nội dung thử', 'status' => 'draft'])->assertSessionHasNoErrors();
        $id = DB::table('shop_posts')->max('id');
        $this->get('/tin-tuc/'.$id)->assertNotFound();
        $this->get('/quan-tri/content/posts/'.$id.'/preview')->assertOk()->assertSee('Nội dung thử');
        $post = DB::table('shop_posts')->where('id', $id)->first();
        $v = hash('sha256', $post->title."\0".$post->body."\0".$post->status);
        $this->post('/quan-tri/content/save', ['action' => 'post_save', 'post_id' => $id, 'post_version' => $v, 'title' => 'Bài thử xuất bản', 'body' => 'Nội dung thử', 'status' => 'published'])->assertSessionHasNoErrors();
        $this->get('/tin-tuc/'.$id)->assertOk();
        $this->get('/tin-tuc')->assertSee('Bài thử xuất bản');
        $post = DB::table('shop_posts')->where('id', $id)->first();
        $v = hash('sha256', $post->title."\0".$post->body."\0".$post->status);
        $this->post('/quan-tri/content/save', ['action' => 'post_save', 'post_id' => $id, 'post_version' => $v, 'title' => 'Bài thử xuất bản', 'body' => 'Nội dung thử', 'status' => 'withdrawn'])->assertSessionHasNoErrors();
        $this->get('/tin-tuc/'.$id)->assertNotFound();
        $this->assertSame(2, DB::table('shop_post_revisions')->where('post_id', $id)->count());
    }

    public function test_all_report_types_export_and_support_can_be_linked_and_restored(): void
    {
        foreach (array_keys(OperationsReport::TYPES) as $type) {
            $this->get('/quan-tri/reports?range=all&type='.$type)->assertOk();
            $this->get('/quan-tri/reports/export?range=all&type='.$type)->assertOk();
        }
        $id = $this->order();
        $contact = DB::table('lienhe')->insertGetId(['hoten' => 'Test', 'sdt' => 900000000, 'email' => 'support@example.test', 'noidung' => 'Giúp tôi']);
        $this->post('/quan-tri/contacts/'.$contact.'/action', ['action' => 'update', 'status' => 'trash', 'bill_id' => $id, 'customer_id' => 'bac11'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lienhe', ['id' => $contact, 'status' => 'trash', 'bill_id' => $id]);
        $this->post('/quan-tri/contacts/'.$contact.'/action', ['action' => 'update', 'status' => 'new'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lienhe', ['id' => $contact, 'status' => 'new']);
    }

    public function test_catalog_bulk_duplicate_trash_restore_and_category_transfer_keep_order_history(): void
    {
        $id = $this->order();
        $this->product('OPS-OTHER', null);
        $this->post('/quan-tri/products/save', ['operation' => 'hide', 'ids' => ['OPS-TEST']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'enable' => 0]);
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-OTHER', 'enable' => 1]);
        $this->post('/quan-tri/products/OPS-TEST/action', ['action' => 'duplicate'])->assertSessionHasNoErrors();
        $copy = DB::table('sanpham1')->where('masp', 'like', 'COPY-%')->first();
        $this->assertNotNull($copy);
        $this->assertSame(0, (int) $copy->enable);
        $this->post('/quan-tri/products/OPS-TEST/xoa')->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('sanpham1')->where('masp', 'OPS-TEST')->value('deleted_at'));
        $this->post('/quan-tri/products/OPS-TEST/xoa', ['restore' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'deleted_at' => null]);
        DB::table('sanpham_nhom')->insert(['id' => 998811, 'tennhom' => 'Nhóm chuyển thử']);
        $this->post('/quan-tri/categories/3242/xoa', ['move_to' => 998811])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-TEST', 'nhom_id' => 998811]);
        $this->assertDatabaseHas('cart', ['idbill' => $id, 'dongia' => 40, 'tensp' => 'Món kiểm thử vận hành']);
    }

    public function test_media_is_optimized_reusable_and_protected_while_in_use(): void
    {
        $filename = null;
        try {
            $image = UploadedFile::fake()->image('photo.png', 300, 200);
            $this->post('/quan-tri/media/save', ['images' => [$image]])->assertSessionHasNoErrors();
            $media = DB::table('shop_media')->orderByDesc('id')->first();
            $filename = $media->filename;
            $this->assertFileExists(public_path('upload/'.$filename));
            $this->assertSame('webp', pathinfo($filename, PATHINFO_EXTENSION));
            $data = ['masp' => 'OPS-LIBRARY', 'nhom_id' => 3242, 'tensp' => 'Ảnh thư viện', 'dongiacu' => 40, 'dongiamoi' => 40, 'enable' => 1, 'library_img1' => $filename];
            $this->post('/quan-tri/products/them', $data)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('sanpham1', ['masp' => 'OPS-LIBRARY', 'img1' => $filename]);
            $this->post('/quan-tri/media/'.$media->id.'/action', ['action' => 'delete'])->assertSessionHasErrors('order');
            $this->assertDatabaseHas('shop_media', ['id' => $media->id]);
            $this->post('/quan-tri/media/save', ['images' => [UploadedFile::fake()->create('bad.html', 1, 'text/html')]])->assertSessionHasErrors('images.0');
        } finally {
            if ($filename) {
                @unlink(public_path('upload/'.$filename));
            }
        }
    }

    public function test_owner_cannot_remove_last_owner_and_staff_permissions_revoke_sessions(): void
    {
        DB::table('taikhoan')->where('tendangnhap', '!=', 'bac11')->update(['role' => 'customer', 'operational_role' => null]);
        $this->post('/quan-tri/staff/bac11/action', ['action' => 'permissions', 'operational_role' => 'kitchen', 'enable' => 1])->assertSessionHasErrors('order');
        $this->assertDatabaseHas('taikhoan',['tendangnhap' => 'bac11', 'role' => 'admin', 'operational_role' => null]);
        $version = Account::find('vuthibac')->session_version;
        $this->post('/quan-tri/staff/vuthibac/action',['action' => 'permissions', 'operational_role' => 'kitchen', 'enable' => 1, 'custom_permissions' => 1, 'permissions' => ['kitchen' => ['view', 'write']]])->assertSessionHasNoErrors();
        $this->assertSame($version + 1,Account::find('vuthibac')->session_version);
        $this->withSession(['user' => 'vuthibac', 'auth_version' => $version])->get('/quan-tri/kitchen')->assertRedirect(route('login'));
    }
}
