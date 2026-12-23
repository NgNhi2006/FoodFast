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

    public function contact()
    {
        return view('store.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate(['hoten' => 'required|string|max:200', 'sdt' => 'required|digits_between:9,10', 'email' => 'required|email|max:100', 'noidung' => 'required|string|max:255']);
        DB::table('lienhe')->insert($data+['created_at'=>now()]);

        return back()->with('success', 'Đã gửi liên hệ thành công.');
    }

    public function news()
    {
        return view('store.news', ['products' => Product::sellable()->get(),'articles'=>DB::table('shop_posts')->where('status','published')->orderByDesc('updated_at')->paginate(12)]);
    }

    public function about()
    {
        return view('store.about');
    }

    public function article(int $id)
    {
        $article=DB::table('shop_posts')->where('id',$id)->where('status','published')->first();abort_unless($article,404);
        return view('store.article',compact('article')+['preview'=>false]);
    }
}
