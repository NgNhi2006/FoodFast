<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DeliveryAddress;
use App\Support\AccountManager;
use App\Support\Audit;
use App\Support\MediaLibrary;
use App\Support\OperationsAccess as Access;
use App\Support\OperationsReport;
use App\Support\OrderOperations as Orders;
use App\Support\ShopSettings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public const SECTIONS = ['dashboard', 'orders', 'kitchen', 'inventory', 'customers', 'payments', 'promotions', 'content', 'media', 'contacts', 'staff', 'reports', 'settings'];

    public function dates(Request $r): array
    {
        $d = $r->validate(['range' => 'nullable|in:today,yesterday,week,month,year,custom,all', 'from' => 'nullable|required_if:range,custom|date_format:Y-m-d', 'to' => 'nullable|required_if:range,custom|date_format:Y-m-d|after_or_equal:from']);
        $today = now('Asia/Ho_Chi_Minh')->startOfDay();
        $range = match ($d['range'] ?? 'today') {
            'all' => [null, null], 'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()->endOfDay()],
            'week' => [$today->copy()->subDays(6), $today->copy()->endOfDay()],
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfDay()],
            'year' => [$today->copy()->startOfYear(), $today->copy()->endOfDay()],
            'custom' => [Carbon::parse($d['from'] ?? $today, 'Asia/Ho_Chi_Minh')->startOfDay(), Carbon::parse($d['to'] ?? $today, 'Asia/Ho_Chi_Minh')->endOfDay()],
            default => [$today, $today->copy()->endOfDay()],
        };

        return array_map(fn ($date) => $date?->setTimezone('UTC'), $range);
    }

    public function orderQuery(Request $r)
    {
        $d = $r->validate(['q' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(array_keys(Orders::STATUSES))],
            'payment' => ['nullable', Rule::in(array_keys(Orders::PAYMENTS))], 'assigned' => 'nullable|string|max:50']);
        $q = DB::table('bill');
        $search = $d['q'] ?? '';
        if (preg_match('/^DH(?:\d{6})?-(\d{1,10})$/iD', $search, $match)) {
            $matchOrder = DB::table('bill')->where('id', $match[1])->first(['id', 'created_at']);
            if ($matchOrder && strcasecmp(Orders::orderCode($matchOrder), $search) === 0) {
                $q->where('id', $matchOrder->id);
            } else {
                $q->whereRaw('1 = 0');
            }
        } elseif (preg_match('/^#(\d{1,10})$/D', $search, $match)) {
            $q->where('id', $match[1]);
        } elseif ($search !== '') {
            $q->where(function ($q) use ($search) {
                foreach (['id', 'name', 'tel', 'email'] as $f) {
                    $q->orWhere($f, 'like', '%'.$search.'%');
                }
            });
        }
        if (! empty($d['status'])) {
            $q->where('status', $d['status']);
        }
        if (! empty($d['payment'])) {
            $q->where('payment_status', $d['payment']);
        }
        if (! empty($d['assigned'])) {
            $q->where('assigned_to', $d['assigned']);
        }
        if ($r->has('range')) {
            [$from,$to] = $this->dates($r);
            if ($from) {
                $q->whereBetween('created_at', [$from, $to]);
            }
        }

        return $q;
    }

    private function orderQueue(): array
    {
        $summary = DB::table('bill')
            ->selectRaw("MAX(id) latest, SUM(status = 'pending') waiting, SUM(version) revision")
            ->first();

        return [
            'latestId' => (int) $summary->latest,
            'pending' => (int) $summary->waiting,
            'revision' => (int) $summary->revision,
        ];
    }

    private function kitchenBoard(): array
    {
        $rows = DB::table('bill')
            ->whereIn('status', ['confirmed', 'preparing', 'ready'])
            ->where(fn ($q) => $q->where('pttt', '<>', Orders::PREPAY)
                ->orWhereRaw('total * 1000 <= COALESCE((SELECT SUM(amount) FROM order_payments WHERE bill_id = bill.id), 0)'))
            ->orderByRaw("FIELD(status,'confirmed','preparing','ready')")
            ->orderBy('created_at')->orderBy('id')
            ->get(['id', 'status', 'created_at', 'updated_at', 'customer_note', 'version']);
        $items = DB::table('cart')->whereIn('idbill', $rows->pluck('id'))
            ->orderBy('id')->get(['id', 'idbill', 'tensp', 'soluong']);
        $kitchenCounts = [
            'all' => $rows->count(),
            'confirmed' => $rows->where('status', 'confirmed')->count(),
            'preparing' => $rows->where('status', 'preparing')->count(),
            'ready' => $rows->where('status', 'ready')->count(),
        ];

        return compact('rows', 'items', 'kitchenCounts');
    }

    private function dashboardQueue(): array
    {
        return DB::transaction(function () {
            $active = DB::table('bill')->whereIn('status', [
                'pending', 'confirmed', 'preparing', 'ready', 'delivering', 'delivery_failed', 'legacy',
            ]);
            $liveCounts = (clone $active)->select('status')->selectRaw('COUNT(*) n')
                ->groupBy('status')->pluck('n', 'status');
            $pendingTotal = (int) ($liveCounts['pending'] ?? 0);
            $attention = $active->select('id', 'status', 'created_at', 'pttt', 'payment_status', 'total', 'customer_note')
                ->selectSub(DB::table('order_payments')->selectRaw('COALESCE(SUM(amount),0)')
                    ->whereColumn('bill_id', 'bill.id'), 'net_paid')
                ->orderByRaw("FIELD(status,'delivery_failed','pending','confirmed','ready','preparing','delivering','legacy')")
                ->orderBy('created_at')->orderBy('id')->limit(8)->get();

            $lines = DB::table('cart')->whereIn('idbill', $attention->pluck('id'))
                ->orderBy('id')->get(['idbill','soluong','tensp'])->groupBy('idbill');
            foreach ($attention as $bill) {
                $bill->lines = $lines->get($bill->id, collect());
            }

            return compact('liveCounts', 'pendingTotal', 'attention');
        });
    }

    public function index(Request $r, string $section)
    {
        abort_unless(in_array($section, self::SECTIONS), 404);
        if ($section === 'orders' && $r->header('X-Order-Queue') === '1') {
            return response()->json($this->orderQueue())->header('Cache-Control', 'no-store');
        }
        if ($section === 'dashboard' && $r->header('X-Dashboard-Queue') === '1') {
            return response()->view('admin.operations.dashboard-queue', $this->dashboardQueue())
                ->header('Cache-Control', 'no-store');
        }
        $title = Access::navigation(Account::find(session('user')))[$section] ?? 'Quản trị';
        $data = compact('section', 'title');
        $search = $r->validate(['q' => 'nullable|string|max:200'])['q'] ?? '';
        if (in_array($section, ['dashboard', 'reports'])) {
            [$from,$to] = $this->dates($r);
            $base = DB::table('bill');
            if ($from) {
                $base->whereBetween('created_at', [$from, $to]);
            }
            $counts = (clone $base)->select('status')->selectRaw('COUNT(*) n')->groupBy('status')->pluck('n', 'status');
            $completed = (clone $base)->where('status', 'completed');
            $sales = (int) (clone $completed)->sum('total') * 1000;
            // Cash is measured by receipt date, independent from order creation date.
            $cashQuery = DB::table('order_payments');
            if ($from) {
                $cashQuery->whereBetween('created_at', [$from, $to]);
            }
            $cash = (int) (clone $cashQuery)->sum('amount');
            $unpaid = (clone $base)->whereNotIn('status', ['cancelled', 'rejected'])->selectRaw('COALESCE(SUM(GREATEST(total*1000 - COALESCE((SELECT SUM(amount) FROM order_payments WHERE bill_id=bill.id),0),0)),0) n')->value('n');
            $average = $completed->count() ? $sales / $completed->count() : 0;
            $daily = (clone $base)->whereNotNull('created_at')->selectRaw('DATE(DATE_ADD(created_at, INTERVAL 7 HOUR)) day, COUNT(*) orders, SUM(CASE WHEN status="completed" THEN total*1000 ELSE 0 END) sales')->groupByRaw('DATE(DATE_ADD(created_at, INTERVAL 7 HOUR))')->orderBy('day')->get();
            $monthly = (clone $base)->whereNotNull('created_at')->selectRaw("DATE_FORMAT(DATE_ADD(created_at, INTERVAL 7 HOUR), '%Y-%m') month, COUNT(*) orders, SUM(CASE WHEN status=\"completed\" THEN total*1000 ELSE 0 END) sales")->groupByRaw("DATE_FORMAT(DATE_ADD(created_at, INTERVAL 7 HOUR), '%Y-%m')")->orderBy('month')->get();
            $categoryBreakdown = DB::table('cart')
                ->joinSub((clone $base)->where('status', 'completed')->select('id'), 'valid_orders', 'cart.idbill', '=', 'valid_orders.id')
                ->leftJoin('sanpham1', 'cart.product_id', '=', 'sanpham1.masp')
                ->leftJoin('sanpham_nhom', 'sanpham1.nhom_id', '=', 'sanpham_nhom.id')
                ->selectRaw("COALESCE(sanpham_nhom.tennhom, 'Khác') label, SUM(cart.thanhtien) sales")
                ->groupBy('sanpham_nhom.id', 'sanpham_nhom.tennhom')
                ->orderByDesc('sales')
                ->get();
            ['liveCounts' => $liveCounts, 'pendingTotal' => $pendingTotal, 'attention' => $attention] = $this->dashboardQueue();
            $adjustments = (clone $completed)->selectRaw('COALESCE(SUM(discount),0)*1000 discount, COALESCE(SUM(delivery_fee),0)*1000 fee')->first();
            $gross = (int) $categoryBreakdown->sum('sales');
            $money = fn ($v) => number_format($v, 0, ',', '.').'đ';
            $basis = $money($gross).' − '.$money($adjustments->discount).' + '.$money($adjustments->fee);
            $basis .= $gross - $adjustments->discount + $adjustments->fee === $sales
                ? ' = '.$money($sales)
                : ' ≠ '.$money($sales).' · Kiểm tra lại dòng món và đơn cũ.';
            $top = DB::table('cart')->joinSub((clone $base)->where('status', 'completed')->select('id'), 'valid_orders', 'cart.idbill', '=', 'valid_orders.id')->select('tensp')->selectRaw('SUM(soluong) quantity, SUM(thanhtien) sales')->groupBy('tensp')->orderByDesc('quantity')->limit(8)->get();
            $low = DB::table('sanpham1')->whereNull('deleted_at')->where('enable', 1)->whereNotNull('stock')->whereColumn('stock', '<=', 'low_stock')->get();
            $legacy = DB::table('bill')->whereNull('created_at')->count();
            $support = DB::table('lienhe')->whereIn('status', ['new', 'working'])->count();
            $customerOrders = (clone $base)->whereNotIn('status', ['cancelled', 'rejected'])->join('order_accounts', 'bill.id', '=', 'order_accounts.bill_id')->select('order_accounts.tendangnhap')->distinct()->pluck('tendangnhap');
            $returning = 0;
            foreach ($customerOrders as $username) {
                $previous = DB::table('order_accounts')->join('bill', 'bill.id', '=', 'order_accounts.bill_id')->where('tendangnhap', $username)->whereNotIn('status', ['cancelled', 'rejected']);
                if ($from) {
                    $previous->where('created_at', '<', $from);
                } else {
                    $previous->groupBy('tendangnhap')->havingRaw('COUNT(*) > 1');
                }
                if ($previous->exists()) {
                    $returning++;
                }
            }
            $newCustomers = $customerOrders->count() - $returning;
            $data += compact('counts', 'sales', 'cash', 'unpaid', 'average', 'daily', 'monthly', 'categoryBreakdown', 'basis', 'liveCounts', 'pendingTotal', 'top', 'attention', 'low', 'legacy', 'support', 'newCustomers', 'returning', 'from', 'to');
            if ($section === 'dashboard' && $r->header('X-Dashboard-Partial') === '1') {
                $activeRange = $r->query('range', 'today');
                $rangeQuery = array_filter(['range' => $activeRange, 'from' => $r->query('from'), 'to' => $r->query('to')]);
                return response()->json([
                    'range' => $activeRange,
                    'sales' => $sales,
                    'basis' => $basis,
                    'cash' => $cash,
                    'unpaid' => (int) $unpaid,
                    'average' => (int) round($average),
                    'newCustomers' => $newCustomers,
                    'returning' => $returning,
                    'pendingTotal' => $pendingTotal,
                    'liveCounts' => [
                        'pending' => (int) ($liveCounts['pending'] ?? 0),
                        'confirmed' => (int) ($liveCounts['confirmed'] ?? 0),
                        'delivery_failed' => (int) ($liveCounts['delivery_failed'] ?? 0),
                        'legacy' => (int) ($liveCounts['legacy'] ?? 0),
                        'preparing' => (int) ($liveCounts['preparing'] ?? 0),
                        'ready' => (int) ($liveCounts['ready'] ?? 0),
                        'delivering' => (int) ($liveCounts['delivering'] ?? 0),
                    ],
                    'links' => [
                        'completed' => route('admin.index', array_merge(['orders', 'status' => 'completed'], $rangeQuery)),
                        'receipts' => route('admin.index', array_merge(['payments'], $rangeQuery)).'#receipts',
                        'payments' => route('admin.index', array_merge(['payments'], $rangeQuery)),
                    ],
                    'daily' => $daily->map(fn ($d) => ['label' => Carbon::parse($d->day)->format('d/m'), 'full' => $d->day, 'orders' => (int) $d->orders, 'sales' => (int) $d->sales])->values(),
                    'monthly' => $monthly->map(fn ($m) => ['label' => Carbon::createFromFormat('Y-m', $m->month)->format('m/Y'), 'full' => $m->month, 'orders' => (int) $m->orders, 'sales' => (int) $m->sales])->values(),
                    'categories' => $categoryBreakdown->map(fn ($c) => ['label' => $c->label, 'sales' => (int) $c->sales])->values(),
                    'top' => $top->take(5)->map(fn ($p) => ['name' => $p->tensp, 'quantity' => (int) $p->quantity, 'sales' => (int) $p->sales])->values(),
                ]);
            }
            if ($section === 'reports') {
                $type = $r->validate(['type' => ['nullable', Rule::in(array_keys(OperationsReport::TYPES))]])['type'] ?? 'orders';
                $data += DB::transaction(function () use ($type, $base, $from, $to) {
                    $asOf = now('Asia/Ho_Chi_Minh');
                    [$columns, $reportRows] = OperationsReport::dataset($type, $base, [$from, $to]);
                    $reconciliation = $type === 'receipts' ? OperationsReport::reconcile($base, $reportRows) : null;

                    return compact('type', 'columns', 'reportRows', 'asOf', 'reconciliation');
                });
            }
        } elseif ($section === 'orders' || $section === 'payments') {
            if ($section === 'orders') {
                $data['orderQueue'] = $this->orderQueue();
            }
            $q = $this->orderQuery($r);
            if ($section === 'payments') {
                if (in_array($r->query('method'), ['cod', 'prepaid'], true)) {
                    $q->where('pttt', $r->query('method') === 'cod' ? 0 : Orders::PREPAY);
                }
                if (!$r->filled('payment')) {
                    $q->whereNotIn('status', ['cancelled', 'rejected'])
                        ->whereIn('payment_status', ['unknown', 'unpaid', 'partial']);
                }
            }
            $q->select('bill.*')->selectSub(
                DB::table('order_payments')->selectRaw('COALESCE(SUM(amount),0)')->whereColumn('bill_id','bill.id'),
                'net_paid'
            );
            if ($section === 'orders' && $r->input('status') === 'pending' && $r->input('sort') !== 'newest') {
                $q->orderByRaw('CASE WHEN pttt = ? AND total * 1000 > net_paid THEN 1 ELSE 0 END', [Orders::PREPAY])
                    ->orderBy('created_at')->orderBy('id');
            } else {
                $q->orderByDesc('id');
            }
            $data['rows'] = $q->paginate(25)->withQueryString();
            if ($section === 'orders') {
                $data['orderLines'] = DB::table('cart')->whereIn('idbill', $data['rows']->pluck('id'))
                    ->orderBy('id')->get(['idbill','tensp','soluong'])->groupBy('idbill');
            }
            if ($section === 'payments') {
                $payments = DB::table('order_payments');
                if ($r->has('range')) {
                    [$a,$b] = $this->dates($r);
                    if ($a) {
                        $payments->whereBetween('created_at', [$a, $b]);
                    }
                }
                $data['receipts'] = $payments->orderByDesc('id')->limit(100)->get();
            }
        } elseif ($section === 'kitchen') {
            $data += DB::transaction(fn () => $this->kitchenBoard());
        } elseif ($section === 'inventory') {
            $data['rows'] = DB::table('sanpham1')->whereNull('deleted_at')->where('tensp', 'like', '%'.$search.'%')->orderBy('tensp')->paginate(25)->withQueryString();
            $data['movements'] = DB::table('stock_movements')->orderByDesc('id')->limit(30)->get();
        } elseif ($section === 'customers' || $section === 'staff') {
            $q = DB::table('taikhoan')->select('tendangnhap', 'hoten', 'email', 'enable', 'role', 'operational_role', 'operation_permissions', 'internal_note', 'session_version');
            $q->where(function ($q) use ($search) {
                foreach (['tendangnhap', 'hoten', 'email'] as $f) {
                    $q->orWhere($f, 'like', '%'.$search.'%');
                }
            });
            if ($section === 'customers') {
                $q->where('role', 'customer')->whereNull('operational_role');
            } else {
                $q->where(fn ($q) => $q->where('role', 'admin')->orWhereNotNull('operational_role'));
            }
            $data['rows'] = $q->orderBy('tendangnhap')->paginate(25)->withQueryString();
            $data['spending'] = DB::table('order_accounts')->join('bill', 'bill.id', '=', 'order_accounts.bill_id')->where('status', 'completed')->select('tendangnhap')->selectRaw('COUNT(*) orders, SUM(total)*1000 total')->groupBy('tendangnhap')->get()->keyBy('tendangnhap');
        } elseif ($section === 'promotions') {
            $data['rows'] = DB::table('shop_promotions')->orderByDesc('starts_at')->get();
            $data['products'] = DB::table('sanpham1')->whereNull('deleted_at')->get(['masp', 'tensp']);
            $data['customers'] = DB::table('taikhoan')->where('role', 'customer')->whereNull('operational_role')->get(['tendangnhap', 'hoten']);
        } elseif ($section === 'settings') {
            $data['settings'] = ShopSettings::get('operations');
        } elseif ($section === 'content') {
            $data['content'] = ShopSettings::get('content_draft', ShopSettings::get('content'));
            $data['revisions'] = DB::table('content_revisions')->orderByDesc('id')->limit(15)->get();
            $data['media'] = DB::table('shop_media')->orderByDesc('id')->get();
            $data['posts'] = DB::table('shop_posts')->orderByDesc('id')->paginate(20)->withQueryString();
            $data['journalProducts'] = DB::table('sanpham1')->whereNull('deleted_at')->orderBy('tensp')->get(['masp', 'tensp', 'img1']);
        } elseif ($section === 'contacts') {
            $d = $r->validate(['status' => 'nullable|in:new,working,resolved,spam,trash', 'topic' => 'nullable|in:'.implode(',', array_keys(\App\Support\CustomerCare::TOPICS))]);
            $q = DB::table('lienhe')->where(function ($q) use ($search) {
                foreach (['hoten', 'sdt', 'email', 'noidung', 'order_reference'] as $f) {
                    $q->orWhere($f, 'like', '%'.$search.'%');
                }
            });
            if (!empty($d['topic'])) $q->where('topic', $d['topic']);
            if (! empty($d['status'])) {
                $q->where('status', $d['status']);
            } else {
                $q->whereNotIn('status', ['spam', 'trash']);
            }
            $data['rows'] = $q->orderByDesc('id')->paginate(25)->withQueryString();
        } elseif ($section === 'media') {
            $data['rows'] = DB::table('shop_media')->where(fn ($q) => $q->where('alt', 'like', '%'.$search.'%')->orWhere('filename', 'like', '%'.$search.'%'))->orderByDesc('id')->paginate(24)->withQueryString();
            $data['usage'] = $this->mediaUsage();
        }
        $data['staff'] = Account::where('enable', 1)->where(fn ($q) => $q->where('role', 'admin')->orWhereNotNull('operational_role'))->get();

        return view('admin.operations.'.$section, $data);
    }

    public function show(Request $r, int $id)
    {
        $order = DB::table('bill')->where('id', $id)->first();
        abort_unless($order, 404);
        $items = DB::table('cart')->where('idbill', $id)->get();
        $events = DB::table('order_events')->where('bill_id', $id)->orderByDesc('id')->get();
        $payments = DB::table('order_payments')->where('bill_id', $id)->orderByDesc('id')->get();
        $staff = Account::where('enable', 1)->where(fn ($q) => $q->where('role', 'admin')->orWhereIn('operational_role', ['manager', 'sales']))->get();
        $products = DB::table('sanpham1')->where(fn ($q) => $q->where(fn ($q) => $q->whereNull('deleted_at')->where('enable', 1))->orWhereIn('masp', $items->pluck('product_id')->filter()))->orderBy('tensp')->get();

        return view('admin.operations.order', compact('order', 'items', 'events', 'payments', 'staff', 'products') + ['section' => 'orders', 'title' => 'Đơn #'.$id, 'print' => $r->query('print')]);
    }

    public function create(Request $r)
    {
        $source = $r->validate(['from' => 'nullable|integer|exists:bill,id', 'customer' => 'nullable|string|exists:taikhoan,tendangnhap']);
        $order = isset($source['from']) ? DB::table('bill')->where('id', $source['from'])->first() : null;
        $selected = $order ? DB::table('cart')->where('idbill', $order->id)->whereNotNull('product_id')->pluck('soluong', 'product_id')->all() : [];
        $customer = isset($source['customer']) ? Account::find($source['customer']) : null;
        $products = DB::table('sanpham1')->whereNull('deleted_at')->where('enable', 1)->orderBy('tensp')->get();

        $actor = Account::find(session('user'));
        $deliveryAddresses = ! $order && $customer && ! $customer->isAdmin()
            && Access::allows($actor, 'customers') && Access::allows($actor, 'orders', 'create')
            ? DeliveryAddress::forAccount($customer->getKey())->get() : null;

        return view('admin.operations.create', compact('order', 'products', 'selected', 'customer', 'deliveryAddresses') + ['section' => 'orders', 'title' => 'Tạo đơn thủ công']);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:200', 'tel' => 'required|string|max:50', 'address' => 'required|string|max:200', 'email' => 'required|email|max:100',
            'customer_note' => 'nullable|string|max:2000', 'customer' => 'nullable|string|exists:taikhoan,tendangnhap', 'quantities' => 'required|array|max:200', 'quantities.*' => 'nullable|integer|min:0|max:999', 'request_key' => 'required|uuid', 'promotion_code' => 'nullable|string|max:50']);
        $id = Orders::create($d, $d['quantities'], $d['request_key'], $d['customer'] ?? null);

        return redirect()->route('ops.order', $id)->with('success', 'Đã tạo đơn #'.$id.'.');
    }

    public function action(Request $r, string $section, string $id)
    {
        $action = $r->validate(['action' => 'required|string|max:30'])['action'];
        if ($section === 'products') {
            abort_unless($action === 'duplicate', 422);
            DB::transaction(function () use ($id) {
                $p = DB::table('sanpham1')->where('masp', $id)->first();
                abort_unless($p, 404);
                $data = (array) $p;
                $newId = 'COPY-'.Str::upper(Str::random(12));
                $data['masp'] = $newId;
                $data['tensp'] = mb_substr($p->tensp.' (bản sao)', 0, 200);
                $data['enable'] = 0;
                $data['deleted_at'] = null;
                $data['stock'] = null;
                $data['featured'] = 0;
                DB::table('sanpham1')->insert($data);
                Audit::record('duplicated', 'products', $newId);
            });
        } elseif ($section === 'orders' || $section === 'kitchen') {
            abort_if($section === 'kitchen' && $action !== 'transition', 403);
            if ($action === 'transition') {
                $d = $r->validate(['status' => ['required', Rule::in(array_keys(Orders::STATUSES))], 'version' => 'required|integer|min:1', 'reason' => 'nullable|string|max:2000']);
                if ($section === 'kitchen') {
                    abort_unless(in_array($d['status'], ['preparing', 'ready'], true), 403);
                }
                Orders::transition((int) $id, $d['status'], (int) $d['version'], $d['reason'] ?? null);
                if ($section === 'kitchen' && $r->header('X-KDS-Ajax') === '1') {
                    ['rows' => $rows, 'items' => $items, 'kitchenCounts' => $counts] = $this->kitchenBoard();
                    $targetBill = DB::table('bill')->where('id', (int) $id)->first(['id', 'created_at', 'version']);
                    $code = $targetBill ? Orders::orderCode($targetBill) : '#'.$id;
                    $message = "Đơn hàng {$code} đã chuyển sang ".Orders::STATUSES[$d['status']];

                    return response()->json([
                        'ok' => true,
                        'id' => (int) $id,
                        'order_code' => $code,
                        'status' => $d['status'],
                        'version' => $targetBill ? (int) $targetBill->version : (int) $d['version'] + 1,
                        'message' => $message,
                        'signature' => hash('sha256', json_encode([$rows, $items])),
                        'counts' => $counts,
                    ]);
                }
            } elseif ($action === 'items' && $section === 'orders') {
                $d = $r->validate(['quantities' => 'required|array|max:200', 'quantities.*' => 'nullable|integer|min:0|max:999', 'version' => 'required|integer|min:1']);
                Orders::editItems((int) $id, $d['quantities'], (int) $d['version']);
            } elseif ($action === 'payment') {
                abort_unless(Access::allows(Account::find(session('user')), 'payments', 'collect'), 403);
                $d = $r->validate([
                    'direction' => 'sometimes|in:collect,refund',
                    'amount' => 'required|integer|min:1|max:2000000000',
                    'version' => 'required_if:direction,refund|integer|min:1',
                    'request_key' => 'required|uuid',
                    'verified' => 'sometimes|boolean',
                    'reference' => 'nullable|string|max:100',
                    'note' => 'nullable|string|max:2000|required_if:direction,refund',
                ]);
                $amount = ($d['direction'] ?? 'collect') === 'refund' ? -(int) $d['amount'] : (int) $d['amount'];
                Orders::payment((int) $id, $amount, $d['request_key'], $d['reference'] ?? null, $d['note'] ?? null,
                    $r->boolean('verified'), isset($d['version']) ? (int) $d['version'] : null);
            } elseif ($action === 'details' && $section === 'orders') {
                $d = $r->validate(['name' => 'required|string|max:200', 'tel' => 'required|string|max:50', 'address' => 'required|string|max:200', 'email' => 'required|email|max:100', 'internal_note' => 'nullable|string|max:5000', 'assigned_to' => 'nullable|string|max:50', 'version' => 'required|integer']);
                if (! empty($d['assigned_to'])) {
                    abort_unless(Account::whereKey($d['assigned_to'])->where('enable', 1)->where(fn ($q) => $q->where('role', 'admin')->orWhereIn('operational_role', ['manager', 'sales']))->exists(), 422);
                }
                DB::transaction(function () use ($d, $id) {
                    $o = DB::table('bill')->where('id', $id)->lockForUpdate()->first();
                    abort_unless($o, 404);
                    if ($o->version != $d['version']) {
                        Orders::fail('Đơn đã thay đổi. Tải lại trước khi lưu.');
                    }
                    if (in_array($o->status, ['completed', 'cancelled', 'rejected'])) {
                        Orders::fail('Đơn đã kết thúc, không thể sửa thông tin.');
                    }
                    if ($o->address !== $d['address']) {
                        $d['delivery_latitude'] = $d['delivery_longitude'] = null;
                    }
                    DB::table('bill')->where('id', $id)->update($d + ['updated_at' => now()]);
                    DB::table('bill')->where('id', $id)->increment('version');
                    Orders::event((int) $id, 'details_updated', 'Cập nhật người nhận, phân công và ghi chú nội bộ');
                });
            } else {
                abort(422);
            }
        } elseif ($section === 'inventory') {
            $d = $r->validate(['delta' => 'nullable|integer|min:-1000000|max:1000000', 'mode' => 'required|in:adjust,unlimited,limited', 'reason' => 'required|string|max:255', 'low_stock' => 'required|integer|min:0|max:1000000', 'version_stock' => 'nullable|integer|min:0']);
            DB::transaction(function () use ($d, $id) {
                $p = DB::table('sanpham1')->where('masp', $id)->lockForUpdate()->first();
                abort_unless($p, 404);
                if (($p->stock === null) !== ($d['version_stock'] === null) || ($p->stock !== null && (int) $p->stock !== (int) $d['version_stock'])) {
                    Orders::fail('Số lượng đã thay đổi. Tải lại trước khi điều chỉnh.');
                }
                if (DB::table('cart')->join('bill', 'bill.id', '=', 'cart.idbill')->where('product_id', $id)->where('stock_reserved', true)->whereNotIn('bill.status', ['completed', 'cancelled', 'rejected'])->exists() && $d['mode'] === 'unlimited') {
                    Orders::fail('Chờ xử lý hết đơn đang giữ số lượng trước khi chuyển không giới hạn.');
                }
                $balance = $d['mode'] === 'unlimited' ? null : ($p->stock ?? 0) + (int) ($d['delta'] ?? 0);
                if ($balance !== null && ($balance < 0 || $balance > 1000000)) {
                    Orders::fail('Số lượng sau điều chỉnh phải từ 0 đến 1.000.000.');
                }
                DB::table('sanpham1')->where('masp', $id)->update(['stock' => $balance, 'low_stock' => $d['low_stock']]);
                Orders::stock($id, (int) ($d['delta'] ?? 0), $balance, $d['reason']);
                Audit::record('stock_adjusted', 'inventory', $id);
            });
        } elseif ($section === 'customers') {
            $d = $r->validate(['hoten' => 'nullable|string|max:100', 'email' => 'nullable|email|max:100', 'internal_note' => 'nullable|string|max:5000', 'enable' => 'required|boolean']);
            abort_unless(Account::whereKey($id)->where('role', 'customer')->whereNull('operational_role')->exists(), 403);
            $note = $d['internal_note'] ?? null;
            unset($d['internal_note']);
            DB::transaction(function () use ($id, $d, $note) {
                AccountManager::mutate($id, $d);
                DB::table('taikhoan')->where('tendangnhap', $id)->update(['internal_note' => $note]);
            });
        } elseif ($section === 'contacts') {
            $d = $r->validate(['status' => 'required|in:new,working,resolved,spam,trash', 'internal_note' => 'nullable|string|max:5000', 'assigned_to' => 'nullable|string|exists:taikhoan,tendangnhap', 'bill_id' => 'nullable|integer|exists:bill,id', 'customer_id' => 'nullable|string|exists:taikhoan,tendangnhap']);
            abort_unless(DB::table('lienhe')->where('id', $id)->exists(), 404);
            DB::table('lienhe')->where('id', $id)->update($d);
            Audit::record('updated', 'contacts', $id);
        } elseif ($section === 'promotions') {
            $d = $r->validate(['active' => 'required|boolean']);
            DB::table('shop_promotions')->where('code', $id)->update($d);
            Audit::record('updated', 'promotions', $id);
        } elseif ($section === 'staff') {
            $d = $r->validate(['operational_role' => 'required|in:owner,manager,sales,kitchen,content', 'enable' => 'required|boolean', 'permissions' => 'nullable|array', 'permissions.*' => 'array', 'permissions.*.*' => 'in:view,create,write,delete,export,collect,configure']);
            $permissions = $r->boolean('custom_permissions') ? ($d['permissions'] ?? []) : null;
            if ($permissions !== null) {
                foreach (['dashboard', 'orders', 'kitchen', 'products', 'categories', 'inventory', 'customers', 'payments', 'promotions', 'content', 'media', 'contacts', 'staff', 'reports', 'settings', 'audit'] as $key) {
                    $permissions[$key] = $permissions[$key] ?? [];
                }
            }
            unset($d['permissions']);
            $d['operation_permissions'] = $permissions !== null ? json_encode($permissions) : null;
            DB::transaction(function () use ($d, $id) {
                $owners = DB::table('taikhoan')->where(fn ($q) => $q->where('role', 'admin')->orWhere('operational_role', 'owner'))->orderBy('tendangnhap')->lockForUpdate()->get();
                $a = Account::whereKey($id)->lockForUpdate()->firstOrFail();
                $activeOwners = $owners->filter(fn ($o) => $o->enable && (($o->operational_role ?: ($o->role === 'admin' ? 'owner' : null)) === 'owner'));
                if (Access::role($a) === 'owner' && $a->enable && (! $d['enable'] || $d['operational_role'] !== 'owner') && $activeOwners->count() <= 1) {
                    Orders::fail('Không thể khóa hoặc hạ quyền chủ quán đang hoạt động cuối cùng.');
                }
                DB::table('taikhoan')->where('tendangnhap', $id)->update($d + ['session_version' => $a->session_version + 1]);
                Audit::record('updated', 'staff', $id, ['role' => $d['operational_role'], 'enabled' => (bool) $d['enable']]);
            });
        } elseif ($section === 'media') {
            $m = DB::table('shop_media')->where('id', $id)->first();
            abort_unless($m, 404);
            if ($action === 'delete') {
                if (isset($this->mediaUsage()[$m->filename])) {
                    Orders::fail('Ảnh đang được sử dụng. Thay ảnh ở nơi sử dụng trước khi xóa.');
                }
                DB::table('shop_media')->where('id', $id)->delete();
                // Keep original files on disk: old order snapshots may reference them.
            } else {
                $d = $r->validate(['alt' => 'nullable|string|max:200']);
                DB::table('shop_media')->where('id', $id)->update($d);
            }
            Audit::record($action, 'media', $id);
        } else {
            abort(404);
        }

        if ($section === 'orders' && $r->header('X-Order-Desk') === '1') {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Đã lưu thay đổi.');
    }

    public function save(Request $r, string $section)
    {
        if ($section === 'products') {
            $d = $r->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|string|distinct|exists:sanpham1,masp', 'operation' => 'required|in:show,hide,trash']);
            DB::transaction(function () use ($d) {
                DB::table('sanpham1')->whereIn('masp', $d['ids'])->update($d['operation'] === 'trash' ? ['deleted_at' => now()] : ['enable' => $d['operation'] === 'show' ? 1 : 0]);
                foreach ($d['ids'] as $id) {
                    Audit::record($d['operation'], 'products', $id);
                }
            });
        } elseif ($section === 'settings') {
            $d = $r->validate(['paused' => 'nullable|boolean', 'opens' => 'nullable|date_format:H:i|required_with:closes', 'closes' => 'nullable|date_format:H:i|required_with:opens|different:opens', 'minimum' => 'required|integer|min:0|max:1000000', 'delivery_fee' => 'required|integer|min:0|max:1000000', 'preparation_minutes' => 'required|integer|min:1|max:240', 'service_area' => 'nullable|string|max:1000', 'holidays' => 'nullable|string|max:1000']);
            foreach (preg_split('/[\s,]+/', $d['holidays'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $date) {
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! strtotime($date)) {
                    Orders::fail('Ngày nghỉ dùng định dạng YYYY-MM-DD, ngăn cách bằng dấu phẩy.');
                }
            }
            $d['paused'] = $r->boolean('paused');
            ShopSettings::put('operations', $d);
        } elseif ($section === 'promotions') {
            $d = $r->validate(['code' => 'required|regex:/^[A-Za-z0-9_-]+$/|max:50', 'type' => 'required|in:percent,fixed', 'value' => 'required|integer|min:1|max:1000000', 'minimum' => 'required|integer|min:0|max:1000000', 'maximum' => 'nullable|integer|min:1|max:1000000', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'usage_limit' => 'required|integer|min:1|max:1000000', 'product_ids' => 'nullable|array', 'product_ids.*' => 'string|exists:sanpham1,masp', 'category_ids' => 'nullable|array', 'category_ids.*' => 'integer|exists:sanpham_nhom,id', 'customer_ids' => 'nullable|array', 'customer_ids.*' => 'string|exists:taikhoan,tendangnhap']);
            $d['code'] = strtoupper($d['code']);
            if ($d['type'] === 'percent' && $d['value'] > 100) {
                Orders::fail('Phần trăm giảm không vượt 100%.');
            }
            foreach (['starts_at', 'ends_at'] as $field) {
                $d[$field] = Carbon::parse($d[$field], 'Asia/Ho_Chi_Minh')->utc();
            }
            foreach (['product_ids', 'category_ids', 'customer_ids'] as $field) {
                $d[$field] = json_encode($field === 'category_ids' ? array_map('intval', $d[$field] ?? []) : ($d[$field] ?? []));
            }
            DB::transaction(function () use ($d, $r) {
                $existing = DB::table('shop_promotions')->where('code', $d['code'])->lockForUpdate()->first();
                if ($r->input('editing') === $d['code'] && $existing) {
                    if ($d['usage_limit'] < $existing->used) {
                        Orders::fail('Giới hạn không thể thấp hơn số lượt đã dùng.');
                    }
                    DB::table('shop_promotions')->where('code', $d['code'])->update($d);
                } else {
                    if ($existing) {
                        Orders::fail('Mã đã tồn tại. Mở Sửa điều kiện để cập nhật.');
                    }
                    DB::table('shop_promotions')->insert($d);
                }
            });
        } elseif ($section === 'content') {
            if (in_array($r->input('action'), ['post_save', 'post_restore'])) {
                if ($r->input('action') === 'post_restore') {
                    $d = $r->validate(['revision' => 'required|integer|exists:shop_post_revisions,id']);
                    $v = DB::table('shop_post_revisions')->where('id', $d['revision'])->first();
                    $metadata = json_decode($v->metadata ?? '{}', true) ?: [];
                    DB::table('shop_posts')->where('id', $v->post_id)->update(array_intersect_key($metadata, array_flip(\App\Support\ShopJournal::METADATA)) + ['title' => $v->title, 'body' => $v->body, 'status' => 'draft', 'updated_at' => now(), 'actor' => session('user')]);
                } else {
                    $d = $r->validate(['post_id' => 'nullable|integer|exists:shop_posts,id', 'title' => 'required|string|max:200', 'body' => 'required|string|max:50000', 'status' => 'required|in:draft,published,withdrawn', 'post_version' => 'nullable|string']);
                    $images = DB::table('sanpham1')->pluck('img1')->merge(DB::table('shop_media')->pluck('filename'))->filter()->unique()->all();
                    $editorial = $r->validate([
                        'category' => 'sometimes|required|in:'.implode(',', array_keys(\App\Support\ShopJournal::CATEGORIES)),
                        'excerpt' => 'nullable|string|max:500',
                        'cover_image' => ['nullable', 'string', 'max:200', \Illuminate\Validation\Rule::in($images)],
                        'related_products' => 'nullable|array|max:12',
                        'related_products.*' => 'string|distinct|exists:sanpham1,masp',
                        'featured' => 'sometimes|boolean',
                    ]);
                    if (array_key_exists('related_products', $editorial)) $editorial['related_products'] = json_encode($editorial['related_products'] ?: []);
                    $d += $editorial;
                    DB::transaction(function () use ($d) {
                        $metadata = array_intersect_key($d, array_flip(\App\Support\ShopJournal::METADATA));
                        $fields = $metadata + ['title' => $d['title'], 'body' => $d['body'], 'status' => $d['status'], 'actor' => session('user'), 'updated_at' => now()];
                        if (! empty($d['post_id'])) {
                            $p = DB::table('shop_posts')->where('id', $d['post_id'])->lockForUpdate()->first();
                            $version = $metadata ? \App\Support\ShopJournal::version($p) : hash('sha256', $p->title."\0".$p->body."\0".$p->status);
                            if ($version !== ($d['post_version'] ?? '')) {
                                Orders::fail('Bài viết đã được cập nhật. Tải lại trước khi lưu.');
                            }
                            DB::table('shop_post_revisions')->insert(['post_id' => $p->id, 'title' => $p->title, 'body' => $p->body, 'status' => $p->status, 'metadata' => json_encode(\App\Support\ShopJournal::metadata($p)), 'actor' => session('user'), 'created_at' => now()]);
                            DB::table('shop_posts')->where('id', $p->id)->update($fields);
                        } else {
                            DB::table('shop_posts')->insert($fields + ['created_at' => now()]);
                        }
                    });
                }
                Audit::record('updated', 'content', isset($d['post_id']) ? (string) $d['post_id'] : null, ['fields' => ['title', 'body', 'status']]);

                return back()->with('success', 'Đã lưu bài viết. Chỉ bài đã xuất bản mới hiển thị công khai.');
            }
            if ($r->input('action') === 'restore') {
                $d = $r->validate(['revision' => 'required|integer|exists:content_revisions,id']);
                $revision = DB::table('content_revisions')->where('id', $d['revision'])->first();
                ShopSettings::put('content_draft', json_decode($revision->value, true));

                return back()->with('success', 'Đã khôi phục vào bản nháp. Xem trước rồi xuất bản khi sẵn sàng.');
            }
            $d = $r->validate(['hero_title' => 'nullable|string|max:200', 'hero_lead' => 'nullable|string|max:500', 'button_text' => 'nullable|string|max:80', 'button_url' => ['nullable', 'string', 'max:200', 'regex:~^/(?!/)[a-zA-Z0-9/\-?#=&%]*$~'], 'hero_image' => 'nullable|string|max:200', 'hero_phone_image' => 'nullable|string|max:200', 'hero_focus' => 'nullable|in:20,50,80', 'about' => 'nullable|string|max:5000', 'faq_question' => 'nullable|string|max:200', 'faq_answer' => 'nullable|string|max:2000', 'contact_text' => 'nullable|string|max:500', 'footer_text' => 'nullable|string|max:300', 'news_title' => 'nullable|string|max:200', 'news_body' => 'nullable|string|max:10000', 'news_published' => 'nullable|boolean']);
            $d = array_merge($d, $r->validate(['ordering_guide' => 'nullable|string|max:2000', 'guide_step_1' => 'nullable|string|max:500', 'guide_step_2' => 'nullable|string|max:500', 'guide_step_3' => 'nullable|string|max:500']));
            $d += $r->validate(['support_zalo' => 'nullable|digits_between:9,15', 'support_email' => 'nullable|email|max:100', 'support_hours' => 'nullable|string|max:200']);
            foreach (['hero_image', 'hero_phone_image'] as $image) {
                if (! empty($d[$image]) && ! DB::table('shop_media')->where('filename', $d[$image])->exists()) {
                    Orders::fail('Chọn ảnh đã tải lên thư viện.');
                }
            }
            $d['news_published'] = $r->boolean('news_published');
            DB::transaction(function () use ($d, $r) {
                ShopSettings::put('content_draft', $d);
                if ($r->input('action') === 'publish') {
                    DB::table('content_revisions')->insert(['key' => 'content', 'value' => json_encode(ShopSettings::get('content'), JSON_UNESCAPED_UNICODE), 'actor' => session('user'), 'created_at' => now()]);
                    ShopSettings::put('content', $d);
                }
            });
        } elseif ($section === 'media') {
            $d = $r->validate(['images' => 'required|array|max:12', 'images.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096']);
            foreach ($r->file('images') as $file) {
                $name = MediaLibrary::upload($file);
                try {
                    DB::table('shop_media')->insert(['filename' => $name, 'actor' => session('user'), 'created_at' => now()]);
                } catch (\Throwable $e) {
                    @unlink(public_path('upload/'.$name));
                    throw $e;
                }
            }
        } elseif ($section === 'staff') {
            $d = $r->validate(['username' => 'required|alpha_dash|max:50|unique:taikhoan,tendangnhap', 'name' => 'required|string|max:100', 'email' => 'nullable|email|max:100', 'password' => ['required', 'string', 'min:6', 'max:64', 'confirmed'], 'operational_role' => 'required|in:manager,sales,kitchen,content']);
            DB::table('taikhoan')->insert(['tendangnhap' => $d['username'], 'hoten' => $d['name'], 'email' => $d['email'], 'matkhau' => Hash::make($d['password']), 'role' => 'customer', 'operational_role' => $d['operational_role'], 'enable' => 1, 'session_version' => 1, 'password_change_required' => 1, 'created_at' => now()]);
        } else {
            abort(404);
        }
        Audit::record('updated', $section, null, ['fields' => array_keys($d)]);

        return back()->with('success', $section === 'content' && $r->input('action') !== 'publish' ? 'Đã lưu bản nháp.' : 'Đã lưu thay đổi.');
    }

    public function mediaUsage(): array
    {
        $usage = [];
        foreach (DB::table('sanpham1')->get(['masp', 'tensp', 'img1', 'img2', 'img3', 'img4']) as $p) {
            foreach (['img1', 'img2', 'img3', 'img4'] as $f) {
                if ($p->$f) {
                    $usage[$p->$f][] = 'Món '.$p->tensp;
                }
            }
        }
        foreach (DB::table('cart')->select('img', 'idbill')->distinct()->get() as $p) {
            $usage[$p->img][] = 'Đơn #'.$p->idbill;
        }
        foreach (['content', 'content_draft'] as $key) {
            $s = ShopSettings::get($key);
            foreach (['hero_image', 'hero_phone_image'] as $field) {
                if (! empty($s[$field])) {
                    $usage[$s[$field]][] = $key === 'content' ? 'Banner đã xuất bản' : 'Banner bản nháp';
                }
            }
        }

        return $usage;
    }

    public function export(Request $r)
    {
        $q = $this->orderQuery($r);
        $type = $r->validate(['type' => ['nullable', Rule::in(array_keys(OperationsReport::TYPES))]])['type'] ?? 'orders';
        [$columns,$rows] = OperationsReport::dataset($type, $q, $r->has('range') ? $this->dates($r) : null);
        Audit::record('exported', 'reports', null, ['count' => $rows->count()]);

        return response()->streamDownload(function () use ($columns, $rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, $columns, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($f, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r\n]/u', $value) ? "'".$value : $value, $row), ',', '"', '');
            }
            fclose($f);
        }, 'bep-som-'.$type.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function customer(Request $r, string $id)
    {
        $customer = Account::whereKey($id)->where('role', 'customer')->whereNull('operational_role')->firstOrFail();
        $rows = DB::table('bill')->select('bill.*')
            ->selectSub(DB::table('order_payments')->selectRaw('COALESCE(SUM(amount),0)')->whereColumn('bill_id','bill.id'), 'net_paid')
            ->whereIn('id', DB::table('order_accounts')->where('tendangnhap', $id)->select('bill_id'))->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.operations.customer', compact('customer', 'rows') + ['section' => 'customers', 'title' => 'Khách hàng · '.$id]);
    }

    public function preview(Request $r)
    {
        $r->attributes->set('content_preview',true);

        return app(StoreController::class)->home();
    }

    public function promotion(Request $r, string $id)
    {
        $promotion = DB::table('shop_promotions')->where('code',$id)->first();
        abort_unless($promotion,404);
        $products = DB::table('sanpham1')->whereNull('deleted_at')->get(['masp', 'tensp']);
        $customers = DB::table('taikhoan')->where('role','customer')->whereNull('operational_role')->get(['tendangnhap', 'hoten']);

        return view('admin.operations.promotion',compact('promotion','products','customers') + ['section' => 'promotions', 'title' => 'Sửa mã '.$id]);
    }

    public function postPreview(Request $r, int $id)
    {
        $article = DB::table('shop_posts')->where('id',$id)->first();
        abort_unless($article,404);

        $ids = json_decode($article->related_products ?? '[]', true) ?: [];
        $relatedProducts = \App\Models\Product::sellable()->whereIn('masp', $ids)->get();
        return view('store.article',compact('article', 'relatedProducts') + ['preview' => true]);
    }
}
