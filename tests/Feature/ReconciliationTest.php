<?php

namespace Tests\Feature;

use App\Support\OrderOperations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use DatabaseTransactions;

    private const RANGE = 'range=custom&from=2030-06-17&to=2030-06-17';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        DB::table('taikhoan')->insert([
            'tendangnhap' => 'test_reconciliation', 'matkhau' => Hash::make(Str::random(32)),
            'role' => 'customer', 'operational_role' => 'manager', 'enable' => 1, 'session_version' => 1,
        ]);
        $this->withSession(['user' => 'test_reconciliation', 'auth_version' => 1]);
    }

    private function bill(string $status, string $payment, int $method = 0): int
    {
        return DB::table('bill')->insertGetId([
            'name' => 'TEST', 'address' => 'TEST', 'tel' => 'TEST', 'email' => 'finance@example.test',
            'status' => $status, 'payment_status' => $payment, 'total' => 42, 'pttt' => $method,
            'created_at' => '2030-06-16 17:00:00', 'request_key' => (string) Str::uuid(),
        ]);
    }

    private function record(int $id, int $amount, string $reference, string $at): void
    {
        DB::table('order_payments')->insert([
            'bill_id' => $id, 'actor' => 'TEST', 'amount' => $amount, 'reference' => $reference,
            'created_at' => $at, 'request_key' => (string) Str::uuid(),
        ]);
    }

    public function test_shift_review_separates_receipt_day_and_live_order_balances_without_changing_history(): void
    {
        $delivered = $this->bill('completed', 'partial');
        $cancelled = $this->bill('cancelled', 'refund_due', OrderOperations::PREPAY);
        $this->bill('completed', 'unknown');
        $this->record($delivered, 6000, 'TEST-FIN-27', '2030-06-16 17:00:00');
        $this->record($delivered, 3000, 'TEST-FIN-27', '2030-06-17 17:00:00');
        $this->record($cancelled, 10000, 'test fin 27', '2030-06-17 16:59:59');
        $this->record($cancelled, 10000, 'TEST-FIN-27', '2030-06-17 17:01:00');
        $this->record($cancelled, -3000, 'TEST-FIN-27', '2030-06-17 17:02:00');
        $before = DB::table('order_payments')->orderBy('id')->get();

        $response = $this->get('/quan-tri/reports?type=receipts&review=duplicates&'.self::RANGE)
            ->assertOk()->assertSee('Mã nghi trùng')->assertSee('data-export-report="receipts"', false);
        $summary = $response->viewData('reconciliation');
        $this->assertSame(16000, (int) $summary['credits']->sum(3));
        $this->assertCount(0, $summary['refunds']);
        $this->assertSame([33000], $summary['outstanding']->pluck(3)->all());
        $this->assertSame([17000], $summary['to_refund']->pluck(3)->all());
        $this->assertSame(1, $summary['unverified']);
        $this->assertSame(1, $summary['duplicate_count']);
        $this->assertSame([$cancelled, $cancelled], $summary['duplicates']->pluck(1)->all());
        $this->assertEquals($before, DB::table('order_payments')->orderBy('id')->get());
    }

    public function test_read_only_report_does_not_offer_export_or_links_to_orders_without_permission(): void
    {
        DB::table('taikhoan')->where('tendangnhap', 'test_reconciliation')->update([
            'operation_permissions' => json_encode(['reports' => ['view'], 'orders' => []]),
        ]);
        $id = $this->bill('completed', 'unpaid');
        $this->get('/quan-tri/reports?type=receipts&review=outstanding&'.self::RANGE)
            ->assertOk()->assertSee('42.000đ')->assertDontSee('data-export-report', false)
            ->assertDontSee('/quan-tri/orders/'.$id.'/view', false);
        $this->get('/quan-tri/reports/export?type=receipts&'.self::RANGE)->assertForbidden();
    }
}
