from pathlib import Path
root=Path(r'D:\Website\FoodFastV2')
def put(path,content):
 p=root/path;p.parent.mkdir(parents=True,exist_ok=True);p.write_text(content.lstrip('\n'),encoding='utf-8')
put('app/Models/Product.php',r'''
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $table = 'sanpham1';
    protected $primaryKey = 'masp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];
    public function category() { return $this->belongsTo(Category::class, 'nhom_id'); }
}
''')
put('app/Models/Category.php',r'''
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {
    protected $table = 'sanpham_nhom';
    public $timestamps = false;
    protected $guarded = [];
}
''')
put('app/Models/Account.php',r'''
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Account extends Model {
    protected $table = 'taikhoan';
    protected $primaryKey = 'tendangnhap';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['matkhau'];
}
''')
put('app/Http/Middleware/RequireAccount.php',r'''
<?php
namespace App\Http\Middleware;
use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
class RequireAccount {
    public function handle(Request $request, Closure $next) {
        if (!$request->session()->has('user') || !Account::find($request->session()->get('user'))) {
            $request->session()->forget('user');
            return redirect()->route('login')->with('error','Vui lòng đăng nhập để tiếp tục.');
        }
        return $next($request);
    }
}
''')
put('app/Providers/AppServiceProvider.php',r'''
<?php
namespace App\Providers;
use App\Models\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void {
        View::composer('layouts.*', function ($view) {
            $view->with('categories', Category::orderBy('id')->get());
        });
    }
}
''')
put('app/Http/Controllers/StoreController.php',r'''
<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class StoreController extends Controller {
    public function home() {
        return view('store.home', ['products'=>Product::inRandomOrder()->limit(8)->get(), 'hot'=>Product::inRandomOrder()->limit(8)->get()]);
    }
    public function catalog(Request $request) {
        $query=Product::query();
        $category=$request->query('nhom_id');
        $search=trim((string)$request->query('timkiem',''));
        if ($category) $query->where('nhom_id',$category);
        if ($search!=='') $query->where('tensp','like','%'.$search.'%');
        return view('store.catalog', ['products'=>$query->get(),'selectedCategory'=>$category,'search'=>$search,'groups'=>Category::all()]);
    }
    public function detail(Request $request, ?string $id=null) {
        $product=Product::findOrFail($id ?? $request->query('masp'));
        return view('store.detail', ['product'=>$product,'related'=>Product::where('nhom_id',$product->nhom_id)->where('masp','!=',$product->masp)->limit(4)->get()]);
    }
    public function contact() { return view('store.contact'); }
    public function sendContact(Request $request) {
        $data=$request->validate(['hoten'=>'required|string|max:200','sdt'=>'required|digits_between:9,10','email'=>'required|email|max:100','noidung'=>'required|string|max:255']);
        DB::table('lienhe')->insert($data);
        return back()->with('success','Đã gửi liên hệ thành công.');
    }
    public function news() { return view('store.news',['products'=>Product::all()]); }
    public function about() { return view('store.about'); }
}
''')
put('app/Http/Controllers/AuthController.php',r'''
<?php
namespace App\Http\Controllers;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller {
    public function login() { return view('auth.form',['register'=>false]); }
    public function register() { return view('auth.form',['register'=>true]); }
    public function authenticate(Request $request) {
        $data=$request->validate(['tendangnhap'=>'required|string|max:50','matkhau'=>'required|string|max:255']);
        $account=Account::find($data['tendangnhap']);
        $valid=false;
        if ($account) {
            $stored=(string)$account->matkhau;
            if (str_starts_with($stored,'$2') || str_starts_with($stored,'$argon')) {
                $valid=password_verify($data['matkhau'],$stored);
            } else {
                // Keep existing accounts usable; upgrade only the V2 copy after successful sign-in.
                $valid=hash_equals($stored,$data['matkhau']);
            }
        }
        if (!$valid) return back()->withErrors(['tendangnhap'=>'Tên đăng nhập hoặc mật khẩu không đúng.'])->withInput($request->only('tendangnhap'));
        if (!str_starts_with((string)$account->matkhau,'$2') && !str_starts_with((string)$account->matkhau,'$argon')) {
            $account->update(['matkhau'=>Hash::make($data['matkhau'])]);
        }
        $request->session()->regenerate();
        $request->session()->put('user',$account->tendangnhap);
        return redirect()->route('home')->with('success','Đăng nhập thành công.');
    }
    public function store(Request $request) {
        $data=$request->validate(['tendangnhap'=>'required|string|max:50|unique:taikhoan,tendangnhap','matkhau'=>'required|string|min:3|max:72','hoten'=>'nullable|string|max:100','email'=>'nullable|email|max:100']);
        $data['matkhau']=Hash::make($data['matkhau']);
        $data['enable']=$request->boolean('enable') ? 1 : 0;
        Account::create($data);
        return redirect()->route('login')->with('success','Đăng ký thành công. Hãy đăng nhập để đặt món.');
    }
    public function logout(Request $request) {
        $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home')->with('success','Đã đăng xuất.');
    }
}
''')
put('app/Http/Controllers/CartController.php',r'''
<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CartController extends Controller {
    private function total(array $cart): int {
        return array_sum(array_map(fn($item)=>(int)$item['price']*(int)$item['quantity'],$cart));
    }
    public function index(Request $request) {
        return view('store.cart',['cart'=>$request->session()->get('cart',[]),'account'=>Account::find($request->session()->get('user'))]);
    }
    public function add(Request $request) {
        $data=$request->validate(['masp'=>'nullable|string|max:100','soluong'=>'required|integer|min:1|max:999','tensp'=>'nullable|string|max:200']);
        $product=isset($data['masp']) ? Product::findOrFail($data['masp']) : Product::where('tensp',$data['tensp']??'')->firstOrFail();
        $cart=$request->session()->get('cart',[]);
        $key=(string)$product->masp;
        $quantity=($cart[$key]['quantity']??0)+(int)$data['soluong'];
        if ($quantity>999) return back()->with('error','Mỗi món tối đa 999 phần trong giỏ hàng.');
        $cart[$key]=['id'=>$key,'name'=>$product->tensp,'image'=>$product->img1,'price'=>(int)$product->dongiamoi,'quantity'=>$quantity];
        $request->session()->put('cart',$cart);
        return redirect()->route('cart')->with('success','Đã thêm món vào giỏ hàng.');
    }
    public function update(Request $request, string $id) {
        $data=$request->validate(['soluong'=>'required|integer|min:1|max:999']);
        $cart=$request->session()->get('cart',[]);
        if (isset($cart[$id])) $cart[$id]['quantity']=(int)$data['soluong'];
        $request->session()->put('cart',$cart); return back()->with('success','Đã cập nhật số lượng.');
    }
    public function remove(Request $request, string $id) {
        $cart=$request->session()->get('cart',[]); unset($cart[$id]);$request->session()->put('cart',$cart);
        return redirect()->route('cart')->with('success','Đã xóa món khỏi giỏ hàng.');
    }
    public function clear(Request $request) {
        $request->session()->forget('cart');return redirect()->route('cart')->with('success','Đã xóa giỏ hàng.');
    }
    public function checkout(Request $request) {
        $data=$request->validate(['hoten'=>'required|string|max:200','diachi'=>'required|string|max:200','dienthoai'=>'required|string|max:50','email'=>'required|email|max:100']);
        $cart=$request->session()->get('cart',[]);
        if (!$cart) return redirect()->route('cart')->with('error','Giỏ hàng đang trống. Hãy chọn món trước khi đặt hàng.');
        $id=DB::transaction(function()use($data,$cart,$request){
            // Legacy bill.total and cart.dongia are thousands of VND; cart.thanhtien is VND.
            $id=DB::table('bill')->insertGetId(['name'=>$data['hoten'],'address'=>$data['diachi'],'tel'=>$data['dienthoai'],'email'=>$data['email'],'total'=>$this->total($cart),'pttt'=>0]);
            foreach($cart as $item) {
                DB::table('cart')->insert(['tensp'=>$item['name'],'img'=>$item['image'],'dongia'=>$item['price'],'soluong'=>$item['quantity'],'thanhtien'=>$item['price']*$item['quantity']*1000,'idbill'=>$id]);
            }
            DB::table('order_accounts')->insert(['bill_id'=>$id,'tendangnhap'=>$request->session()->get('user')]);
            return $id;
        });
        $request->session()->forget('cart');
        return redirect()->route('orders')->with('success','Đặt hàng thành công. Mã đơn hàng #'.$id.'.');
    }
    private function owned(Request $request) {
        $user=$request->session()->get('user');
        return DB::table('bill')->where(function($q)use($user){
            $q->whereIn('id',DB::table('order_accounts')->select('bill_id')->where('tendangnhap',$user))
              ->orWhere(function($q)use($user){$q->where('name',$user)->whereNotIn('id',DB::table('order_accounts')->select('bill_id'));});
        });
    }
    public function orders(Request $request) {
        $orders=$this->owned($request)->orderByDesc('id')->get();
        $items=DB::table('cart')->whereIn('idbill',$orders->pluck('id'))->get()->groupBy('idbill');
        return view('store.orders',compact('orders','items'));
    }
    public function cancel(Request $request, ?string $id=null) {
        $id=$id??$request->input('order_id');
        $order=$this->owned($request)->where('id',$id)->first(); abort_unless($order,404);
        DB::transaction(function()use($id){
            DB::table('cart')->where('idbill',$id)->delete();
            DB::table('order_accounts')->where('bill_id',$id)->delete();
            DB::table('bill')->where('id',$id)->delete();
        });
        return redirect()->route('orders')->with('success','Đã hủy đơn hàng #'.$id.'.');
    }
}
''')
put('app/Http/Controllers/AdminController.php',r'''
<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Category;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class AdminController extends Controller {
    public function index(Request $request, string $section='products') {
        $map=['products'=>['sanpham1','Sản phẩm'],'categories'=>['sanpham_nhom','Nhóm sản phẩm'],'accounts'=>['taikhoan','Tài khoản'],'contacts'=>['lienhe','Liên hệ'],'orders'=>['bill','Thông tin đơn hàng'],'items'=>['cart','Món đã đặt']];
        abort_unless(isset($map[$section]),404);
        [$table,$title]=$map[$section];
        $rows=DB::table($table)->get();
        if ($section==='items') $rows=DB::table('cart')->whereIn('idbill',DB::table('bill')->select('id'))->get();
        return view('admin.index',compact('section','title','rows'));
    }
    public function form(Request $request, string $section, ?string $id=null) {
        abort_unless(in_array($section,['products','categories','accounts']),404);
        $model=match($section){'products'=>Product::class,'categories'=>Category::class,'accounts'=>Account::class};
        $record=$id!==null?$model::findOrFail($id):new $model;
        return view('admin.form', ['section'=>$section,'record'=>$record,'editing'=>$id!==null,'groups'=>Category::all()]);
    }
    public function save(Request $request, string $section, ?string $id=null) {
        abort_unless(in_array($section,['products','categories','accounts']),404);
        if ($section==='products') {
            $rules=['masp'=>'required|string|max:100'.($id===null?'|unique:sanpham1,masp':''),'nhom_id'=>'required|integer|exists:sanpham_nhom,id','tensp'=>'required|string|max:200','dongiacu'=>'required|integer|min:0|max:1000000','dongiamoi'=>'required|integer|min:0|max:1000000'];
            foreach(['mota','ghichu','diemnoibat','dieukienchamsoc','cachchamsoc'] as $key)$rules[$key]='nullable|string';
            foreach(['xuatxu','kichthuoc','giongloai'] as $key)$rules[$key]='nullable|string|max:200';
            foreach(['ngaydang','nguoidang'] as $key)$rules[$key]='nullable|string|max:50';
            foreach(['img1','img2','img3','img4'] as $key)$rules[$key]='nullable|image|mimes:jpg,jpeg,png,webp,avif,gif|max:8192';
            if ($id===null) $rules['img1']='required|image|mimes:jpg,jpeg,png,webp,avif,gif|max:8192';
            $data=$request->validate($rules);$record=$id!==null?Product::findOrFail($id):new Product;
            $newFiles=[];
            try {
                foreach(['img1','img2','img3','img4'] as $key) {
                    unset($data[$key]);
                    if ($request->hasFile($key)) {
                        $file=$request->file($key);$name=(string)Str::uuid().'.'.$file->extension();
                        $file->move(public_path('upload'),$name);$newFiles[]=$name;$data[$key]=$name;
                    }
                }
                $data['enable']=$request->boolean('enable')?1:0;
                $record->fill($data)->save();
            } catch (\Throwable $e) {
                foreach($newFiles as $name) @unlink(public_path('upload/'.$name));
                throw $e;
            }
        } elseif ($section==='categories') {
            $data=$request->validate(['id'=>'required|integer|min:1'.($id===null?'|unique:sanpham_nhom,id':''),'tennhom'=>'required|string|max:200','ghichu'=>'nullable|string']);
            $record=$id!==null?Category::findOrFail($id):new Category;$record->fill($data)->save();
        } else {
            $data=$request->validate(['tendangnhap'=>'required|string|max:50'.($id===null?'|unique:taikhoan,tendangnhap':''),'matkhau'=>($id===null?'required':'nullable').'|string|min:3|max:72','hoten'=>'nullable|string|max:100','email'=>'nullable|email|max:100']);
            $record=$id!==null?Account::findOrFail($id):new Account;
            if (!empty($data['matkhau']))$data['matkhau']=Hash::make($data['matkhau']);else unset($data['matkhau']);
            $data['enable']=$request->boolean('enable')?1:0;$record->fill($data)->save();
        }
        return redirect()->route('admin.index',$section)->with('success',$id===null?'Đã thêm thành công.':'Đã lưu thay đổi.');
    }
    public function delete(Request $request, string $section, string $id) {
        $map=['products'=>['sanpham1','masp'],'categories'=>['sanpham_nhom','id'],'accounts'=>['taikhoan','tendangnhap'],'contacts'=>['lienhe','sdt'],'orders'=>['bill','id'],'items'=>['cart','id']];
        abort_unless(isset($map[$section]),404);
        [$table,$key]=$map[$section];
        DB::transaction(function()use($section,$id,$table,$key){
            // Keep the legacy separate deletion actions for bill records and line items.
            if ($section==='orders') DB::table('order_accounts')->where('bill_id',$id)->delete();
            DB::table($table)->where($key,$id)->delete();
        });
        return redirect()->route('admin.index',$section)->with('success','Đã xóa thành công.');
    }
}
''')
put('routes/web.php',r'''
<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\StoreController as Store;
use App\Http\Controllers\AuthController as Auth;
use App\Http\Controllers\CartController as Cart;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Middleware\RequireAccount;
Route::get('/',[Store::class,'home'])->name('home');
Route::get('/thuc-don',[Store::class,'catalog'])->name('catalog');
Route::get('/mon/{id}',[Store::class,'detail'])->name('product');
Route::get('/lien-he',[Store::class,'contact'])->name('contact');
Route::post('/lien-he',[Store::class,'sendContact'])->middleware('throttle:10,1')->name('contact.send');
Route::get('/tin-tuc',[Store::class,'news'])->name('news');
Route::get('/gioi-thieu',[Store::class,'about'])->name('about');
Route::get('/dang-nhap',[Auth::class,'login'])->name('login');
Route::post('/dang-nhap',[Auth::class,'authenticate'])->middleware('throttle:10,1')->name('login.submit');
Route::get('/dang-ky',[Auth::class,'register'])->name('register');
Route::post('/dang-ky',[Auth::class,'store'])->middleware('throttle:10,1')->name('register.submit');
Route::post('/dang-xuat',[Auth::class,'logout'])->name('logout');
Route::middleware(RequireAccount::class)->group(function(){
    Route::get('/gio-hang',[Cart::class,'index'])->name('cart');
    Route::post('/gio-hang',[Cart::class,'add'])->name('cart.add');
    Route::post('/gio-hang/xoa-tat-ca',[Cart::class,'clear'])->name('cart.clear');
    Route::post('/gio-hang/{id}/so-luong',[Cart::class,'update'])->name('cart.update');
    Route::post('/gio-hang/{id}/xoa',[Cart::class,'remove'])->name('cart.remove');
    Route::post('/dat-hang',[Cart::class,'checkout'])->name('checkout');
    Route::get('/don-hang',[Cart::class,'orders'])->name('orders');
    Route::post('/don-hang/{id}/huy',[Cart::class,'cancel'])->name('orders.cancel');
    Route::get('/quan-tri',fn()=>redirect()->route('admin.index','products'))->name('admin');
    Route::get('/quan-tri/{section}',[Admin::class,'index'])->name('admin.index');
    Route::get('/quan-tri/{section}/them',[Admin::class,'form'])->name('admin.create');
    Route::post('/quan-tri/{section}/them',[Admin::class,'save'])->name('admin.store');
    Route::get('/quan-tri/{section}/{id}/sua',[Admin::class,'form'])->name('admin.edit');
    Route::post('/quan-tri/{section}/{id}/sua',[Admin::class,'save'])->name('admin.update');
    Route::post('/quan-tri/{section}/{id}/xoa',[Admin::class,'delete'])->name('admin.delete');
});
// Retain existing entry URLs as real Laravel routes. No legacy PHP file is executed.
foreach (['index.php','index.html'] as $url) Route::get('/'.$url,[Store::class,'home']);
foreach (['fullsp.php','cat.php','timkiemsp.php','products.html'] as $url) Route::get('/'.$url,[Store::class,'catalog']);
foreach (['chitiet.php','chitiet1.php','chitiettintuc.php'] as $url) Route::get('/'.$url,[Store::class,'detail']);
foreach (['lienhe.php','contact.php','contact.html'] as $url) {
    Route::get('/'.$url,[Store::class,'contact']);
    Route::post('/'.$url,[Store::class,'sendContact'])->middleware('throttle:10,1');
}
Route::get('/about.html',[Store::class,'about']);
foreach (['tintuc.php','tintuc1.php','tintuc2.php','tintuc3.php'] as $url) Route::get('/'.$url,[Store::class,'news']);
Route::get('/login.php',[Auth::class,'login']);
Route::post('/login.php',[Auth::class,'authenticate'])->middleware('throttle:10,1');
Route::get('/dangki.php',[Auth::class,'register']);
Route::post('/dangki.php',[Auth::class,'store'])->middleware('throttle:10,1');
Route::get('/logout.php',fn()=>redirect()->route('home'));
Route::middleware(RequireAccount::class)->group(function(){
    Route::get('/cart.php',[Cart::class,'index']);
    Route::post('/cart.php',[Cart::class,'add']);
    Route::get('/bill.php',fn()=>redirect()->route('cart'));
    Route::post('/bill.php',[Cart::class,'checkout']);
    Route::get('/xemdonhang_dadat.php',[Cart::class,'orders']);
    Route::post('/huy_don_hang.php',[Cart::class,'cancel']);
    $lists=['sanpham.php'=>'products','sanpham_nhom.php'=>'categories','taikhoan.php'=>'accounts','lienhe1.php'=>'contacts','bill_admin.php'=>'orders','cart_admin.php'=>'items'];
    foreach($lists as $url=>$section)Route::get('/'.$url,fn(Request $r)=>(new Admin)->index($r,$section));
    foreach(['formsanpham.php'=>'products','formsanpham_nhom.php'=>'categories','form.php'=>'accounts'] as $url=>$section) {
        Route::get('/'.$url,fn(Request $r)=>(new Admin)->form($r,$section));
        Route::post('/'.$url,fn(Request $r)=>(new Admin)->save($r,$section));
    }
    foreach(['suasanpham.php'=>['products','masp'],'suasanpham_nhom.php'=>['categories','id'],'suataikhoan.php'=>['accounts','tendangnhap']] as $url=>$entry){
        Route::get('/'.$url,fn(Request $r)=>(new Admin)->form($r,$entry[0],$r->query($entry[1],$r->query('id'))));
        Route::post('/'.$url,fn(Request $r)=>(new Admin)->save($r,$entry[0],$r->query($entry[1],$r->query('id'))));
    }
    foreach(['xoasanpham.php'=>'products','xoasanpham_nhom.php'=>'categories','xoabill.php'=>'orders','xoacart.php'=>'items','xoalienhe.php'=>'contacts','xoaform.php'=>'accounts'] as $url=>$section) {
        Route::get('/'.$url,fn()=>redirect()->route('admin.index',$section)->with('error','Hãy dùng nút Xóa và xác nhận trên danh sách.'));
    }
});
''')
# Isolate the runtime configuration.
env=root/'.env'
text=env.read_text(encoding='utf-8')
import re
values={'APP_NAME':'FoodFast','APP_URL':'http://127.0.0.1:8012','APP_LOCALE':'vi','APP_FALLBACK_LOCALE':'en','DB_CONNECTION':'mysql','DB_HOST':'127.0.0.1','DB_PORT':'3307','DB_DATABASE':'foodfast_v2','DB_USERNAME':'root','DB_PASSWORD':'','SESSION_DRIVER':'file','SESSION_COOKIE':'foodfast_v2_session','CACHE_STORE':'file','QUEUE_CONNECTION':'sync','APP_DEBUG':'false'}
for key,value in values.items():
 pattern=rf'^#?\s*{key}=.*$'
 if re.search(pattern,text,re.M):text=re.sub(pattern,f'{key}={value}',text,flags=re.M)
 else:text+=f'\n{key}={value}\n'
env.write_text(text,encoding='utf-8')
put('PRODUCT.md','''# FoodFast V2
<!-- impeccable:product-schema: 1 -->
## Platform
web, Vietnamese, desktop and mobile.
## Product
A fast food shop migrated from D:/Website/FootFast. Customers browse groups, search, inspect products, sign in, add to a cart, order, review and cancel their own orders, and contact the shop.
## Management
Keep all existing product fields and four photos; groups, accounts, contacts, bills, and line items retain their separate management screens and actions.
## Constraints confirmed by the user
New folder D:/Website/FoodFastV2. Never change FootFast or its database. Preserve data, existing photos, functionality and management flows. User delegates new layout, colors and typography for storefront and administration.
## Stack
Laravel 13, PHP 8.5, MariaDB isolated at 127.0.0.1:3307, Blade, local CSS and JavaScript.
## Evidence and limitations
Only the bundled SQL export is available; no running FootFast database was found. Do not claim that the export is the latest production data. Prices use thousands of VND in product and bill records, VND in cart.thanhtien.
''')
print('Backend, routes, models and isolated configuration created.')
