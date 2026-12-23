<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreController extends Controller
{
    public function home()
    {
        return view('store.home', ['products' => Product::sellable()->orderBy('sort_order')->orderBy('masp')->get()]);
    }

    public function catalog(Request $request)
    {
        $query = Product::sellable();
        $category = $request->query('nhom_id');
        $search = trim((string) $request->query('timkiem', ''));
        if ($category) {
            $query->where('nhom_id', $category);
        }
        if ($search !== '') {
            $query->where('tensp', 'like', '%'.$search.'%');
        }

        $counts=Product::sellable();
        if($search!=='')$counts->where('tensp','like','%'.$search.'%');
        $categoryCounts=$counts->select('nhom_id')->selectRaw('COUNT(*) AS total')->groupBy('nhom_id')->pluck('total','nhom_id');
        return view('store.catalog', ['products' => $query->orderBy('nhom_id')->orderBy('sort_order')->orderBy('masp')->get(), 'selectedCategory' => $category, 'search' => $search, 'groups' => Category::where('visible',true)->orderBy('sort_order')->orderBy('id')->get(),'categoryCounts'=>$categoryCounts]);
    }

    public function detail(Request $request, ?string $id = null)
    {
        $product = Product::sellable()->findOrFail($id ?? $request->query('masp'));

        return view('store.detail', ['product' => $product, 'related' => Product::where('nhom_id', $product->nhom_id)->where('masp', '!=', $product->masp)->limit(4)->get()]);
    }

    public function contact(Request $request)
    {
        $data = $request->validate(['topic' => 'nullable|in:'.implode(',', array_keys(\App\Support\CustomerCare::TOPICS)), 'order_reference' => 'nullable|string|max:50']);
        return view('store.contact', ['contactTopic' => $data['topic'] ?? 'tu-van-mon', 'orderReference' => $data['order_reference'] ?? '']);
    }

    public function sendContact(Request $request)
    {
        $hasCombined = $request->has('contact_info');
        $rules = [
            'hoten' => 'required|string|max:200',
            'topic' => 'nullable|in:'.implode(',', array_keys(\App\Support\CustomerCare::TOPICS)),
            'order_reference' => 'nullable|string|max:50',
            'noidung' => 'required|string|max:2000',
        ];
        if ($hasCombined) {
            $rules['contact_info'] = ['required', 'string', 'max:100', function ($attr, $value, $fail) {
                $trimmed = trim((string) $value);
                $digits = preg_replace('/[\s.\-]/', '', $trimmed);
                if (! filter_var($trimmed, FILTER_VALIDATE_EMAIL) && ! preg_match('/^[0-9]{9,10}$/', $digits)) {
                    $fail('Nhập số điện thoại (9–10 chữ số) hoặc email hợp lệ.');
                }
            }];
        } else {
            $rules['sdt'] = 'required|digits_between:9,10';
            $rules['email'] = 'required|email|max:100';
        }
        $data = $request->validate($rules, [
            'hoten.required' => 'Bạn nhập họ và tên để tiệm tiện liên hệ nhé.',
            'contact_info.required' => 'Bạn nhập số điện thoại hoặc email liên hệ.',
            'sdt.required' => 'Bạn cần nhập số điện thoại liên hệ.',
            'sdt.digits_between' => 'Số điện thoại cần có 9–10 chữ số.',
            'email.required' => 'Bạn cần nhập email liên hệ.',
            'email.email' => 'Địa chỉ email chưa đúng định dạng.',
            'noidung.required' => 'Bạn mô tả điều cần Bếp Sớm hỗ trợ nhé.',
            'noidung.max' => 'Lời nhắn tối đa 2.000 ký tự.',
        ]);

        if ($hasCombined) {
            $raw = trim((string) $data['contact_info']);
            $isEmail = (bool) filter_var($raw, FILTER_VALIDATE_EMAIL);
            $sdt = $isEmail ? 0 : (int) preg_replace('/\D/', '', $raw);
            $email = $isEmail ? $raw : '';
        } else {
            $sdt = (int) $data['sdt'];
            $email = $data['email'];
        }

        $topicLabel = \App\Support\CustomerCare::TOPICS[$data['topic'] ?? 'khac'] ?? 'Khác';
        $prefix = '['.$topicLabel.(! empty($data['order_reference']) ? ' · Đơn '.$data['order_reference'] : '').'] ';
        $message = mb_substr($prefix.trim($data['noidung']), 0, 255);
        $billId = ! empty($data['order_reference']) && preg_match('/(\d+)\s*$/', trim($data['order_reference']), $m) ? (int) $m[1] : null;
        if ($billId && ! DB::table('bill')->where('id', $billId)->exists()) {
            $billId = null;
        }

        DB::table('lienhe')->insert([
            'hoten' => $data['hoten'],
            'sdt' => $sdt,
            'email' => $email,
            'noidung' => $message,
            'bill_id' => $billId,
            'customer_id' => $request->session()->get('user'),
            'status' => 'new',
            'created_at' => now(),
        ]);

        return redirect()->route('contact')->with('success', 'Bếp Sớm đã nhận được lời nhắn. Bộ phận chăm sóc khách hàng sẽ liên hệ theo thông tin bạn cung cấp.');
    }

    public function news(Request $request)
    {
        $data = $request->validate(['chu-de' => 'nullable|in:'.implode(',', array_keys(\App\Support\ShopJournal::CATEGORIES))]);
        $selectedTopic = $data['chu-de'] ?? '';
        $query = DB::table('shop_posts')->where('status', 'published');
        if ($selectedTopic) $query->where('category', $selectedTopic);
        $articles = $query->orderByDesc('featured')->orderByDesc('updated_at')->orderByDesc('id')->paginate(9)->withQueryString();
        $articles->getCollection()->transform(fn ($article) => \App\Support\ShopJournal::decorate($article));
        $featuredArticle = !$selectedTopic && $articles->currentPage() === 1 ? $articles->first() : null;
        return view('store.news', compact('articles', 'selectedTopic', 'featuredArticle'));
    }

    public function about()
    {
        return view('store.about', ['menuProducts' => Product::sellable()->orderBy('sort_order')->orderBy('masp')->get(['masp', 'nhom_id', 'tensp', 'img1'])]);
    }

    public function article(int $id)
    {
        $article=DB::table('shop_posts')->where('id',$id)->where('status','published')->first();abort_unless($article,404);
        $ids = json_decode($article->related_products ?? '[]', true) ?: [];
        $relatedProducts = Product::sellable()->whereIn('masp', $ids)->get();
        $moreArticles = DB::table('shop_posts')->where('status', 'published')->where('id', '!=', $id)->orderByDesc('updated_at')->orderByDesc('id')->limit(2)->get()->map(fn ($post) => \App\Support\ShopJournal::decorate($post));
        return view('store.article',compact('article', 'relatedProducts', 'moreArticles')+['preview'=>false]);
    }
}
