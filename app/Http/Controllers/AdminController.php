<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index(Request $request, string $section = 'products')
    {
        if (in_array($section,OperationsController::SECTIONS)) return app(OperationsController::class)->index($request,$section);
        $map = ['products' => ['sanpham1', 'Sản phẩm'], 'categories' => ['sanpham_nhom', 'Nhóm sản phẩm'], 'accounts' => ['taikhoan', 'Tài khoản'], 'contacts' => ['lienhe', 'Liên hệ'], 'orders' => ['bill', 'Thông tin đơn hàng'], 'items' => ['cart', 'Món đã đặt'], 'audit'=>['admin_audit_logs','Nhật ký quản trị']];
        abort_unless(isset($map[$section]), 404);
        [$table,$title] = $map[$section];
        $query = DB::table($table);
        if ($section==='products') {
            $request->boolean('trash') ? $query->whereNotNull('deleted_at') : $query->whereNull('deleted_at');
        }
        if ($section === 'items') {
            $query->whereIn('idbill', DB::table('bill')->select('id'));
        }
        $search=$request->validate(['q'=>'nullable|string|max:200'])['q'] ?? '';
        $fields=match($section){'products'=>['masp','tensp'],'categories'=>['id','tennhom','ghichu'],'accounts'=>['tendangnhap','hoten','email'],'contacts'=>['hoten','sdt','email','noidung'],'orders'=>['id','name','address','tel','email'],'items'=>['id','idbill','tensp'],'audit'=>['actor','action','section','record_id']};
        if($search!=='')$query->where(function($q)use($fields,$search){foreach($fields as $field)$q->orWhere($field,'like','%'.$search.'%');});
        $key=match($section){'products'=>'masp','accounts'=>'tendangnhap','contacts'=>'sdt',default=>'id'};
        $rows=$query->orderBy($key,$section==='audit'?'desc':'asc')->paginate(25)->withQueryString();
        $categoryProducts = $section === 'categories'
            ? DB::table('sanpham1')->whereNull('deleted_at')->orderBy('tensp')->get(['masp', 'nhom_id', 'tensp', 'dongiamoi', 'img1', 'enable', 'stock', 'low_stock', 'unit'])->groupBy('nhom_id')
            : collect();

        return view('admin.index', compact('section', 'title', 'rows', 'categoryProducts'));
    }

    public function form(Request $request, string $section, ?string $id = null)
    {
        abort_unless(in_array($section, ['products', 'categories', 'accounts']), 404);
        $model = match ($section) {
            'products' => Product::class,'categories' => Category::class,'accounts' => Account::class
        };
        $record = $id !== null ? $model::findOrFail($id) : new $model;

        return view('admin.form', ['section' => $section, 'record' => $record, 'editing' => $id !== null, 'groups' => Category::all(), 'media'=>DB::table('shop_media')->orderByDesc('id')->get()]);
    }

    public function save(Request $request, string $section, ?string $id = null)
    {
        abort_unless(in_array($section, ['products', 'categories', 'accounts']), 404);
        if ($section === 'products') {
            $rules = ['masp' => 'required|string|max:100'.($id === null ? '|unique:sanpham1,masp' : ''), 'nhom_id' => 'required|integer|exists:sanpham_nhom,id', 'tensp' => 'required|string|max:200', 'dongiacu' => 'required|integer|min:0|max:1000000', 'dongiamoi' => 'required|integer|min:0|max:1000000'];
            foreach (['mota', 'ghichu', 'diemnoibat', 'dieukienchamsoc', 'cachchamsoc'] as $key) {
                $rules[$key] = 'nullable|string';
            }
            foreach (['xuatxu', 'kichthuoc', 'giongloai'] as $key) {
                $rules[$key] = 'nullable|string|max:200';
            }
            foreach (['ngaydang', 'nguoidang'] as $key) {
                $rules[$key] = 'nullable|string|max:50';
            }
            foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
                $rules[$key] = 'nullable|image|mimes:jpg,jpeg,png,webp,avif,gif|max:8192';
            }
            if ($id === null) {
                $rules['img1'] = 'required_without:library_img1|nullable|image|mimes:jpg,jpeg,png,webp,avif,gif|max:8192';
            }
            $data = $request->validate($rules);
            $extra=$request->validate(['unit'=>'nullable|string|max:30','sort_order'=>'nullable|integer|min:0|max:1000000','featured'=>'nullable|boolean']);
            foreach(['img1','img2','img3','img4'] as $image) {
                $chosen=$request->validate(['library_'.$image=>'nullable|string|exists:shop_media,filename']);
                if(!empty($chosen['library_'.$image])) $data[$image]=$chosen['library_'.$image];
            }
            if($request->has('unit')) $data['unit']=$extra['unit']?:'phần';
            if($request->has('sort_order')) $data['sort_order']=$extra['sort_order']??0;
            if($request->has('product_options')) $data['featured']=$request->boolean('featured');
            if($request->has('product_options')) {
                $hours=$request->validate(['sell_from'=>'nullable|date_format:H:i|required_with:sell_until','sell_until'=>'nullable|date_format:H:i|required_with:sell_from|different:sell_from']);
                $data=array_merge($data,$hours);
            }
            $record = $id !== null ? Product::findOrFail($id) : new Product;
            if ($id !== null) {
                $data['masp'] = $id;
            }
            $newFiles = [];
            try {
                foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
                    if(array_key_exists($key,$data) && !is_string($data[$key])) unset($data[$key]);
                    if ($request->hasFile($key)) {
                        $file = $request->file($key);
                        $name = (string) Str::uuid().'.'.$file->extension();
                        $file->move(public_path('upload'), $name);
                        $newFiles[] = $name;
                        $data[$key] = $name;
                    }
                }
                $data['enable'] = $request->boolean('enable') ? 1 : 0;
                $record->fill($data)->save();
            } catch (\Throwable $e) {
                foreach ($newFiles as $name) {
                    @unlink(public_path('upload/'.$name));
                }
                throw $e;
            }
        } elseif ($section === 'categories') {
            $data = $request->validate(['id' => 'required|integer|min:1'.($id === null ? '|unique:sanpham_nhom,id' : ''), 'tennhom' => 'required|string|max:100', 'ghichu' => 'nullable|string|max:200']);
            if ($id !== null) {
                $data['id'] = $id;
            }
            $record = $id !== null ? Category::findOrFail($id) : new Category;
            if($request->has('category_options')) {
                $extra=$request->validate(['sort_order'=>'nullable|integer|min:0|max:1000000']);
                $data['visible']=$request->boolean('visible');$data['sort_order']=$extra['sort_order']??0;
            }
            $record->fill($data)->save();
        } else {
            $data = $request->validate(['tendangnhap' => 'required|string|max:50'.($id === null ? '|unique:taikhoan,tendangnhap' : ''), 'matkhau' => \App\Support\PasswordPolicy::rules($id === null), 'hoten' => 'nullable|string|max:100', 'email' => 'nullable|email|max:100']);
            $record = $id !== null ? Account::findOrFail($id) : new Account;
            if ($id !== null) {
                $data['tendangnhap'] = $id;
            }
            if (! empty($data['matkhau'])) {
                $data['matkhau'] = Hash::make($data['matkhau']);
            } else {
                unset($data['matkhau']);
            }
            $data['enable'] = $request->boolean('enable') ? 1 : 0;
            if ($id !== null) {
                \App\Support\AccountManager::mutate($id,$data);
            } else {
                $record->fill($data)->save();
                \App\Support\Audit::record('created','accounts',$record->tendangnhap,['enabled'=>(bool)$record->enable]);
            }
        }

        if ($section !== 'accounts') \App\Support\Audit::record($id === null ? 'created' : 'updated',$section,(string)$record->getKey(),['fields'=>array_keys($data)]);

        return redirect()->route('admin.index', $section)->with('success', $id === null ? 'Đã thêm thành công.' : 'Đã lưu thay đổi.');
    }

    public function delete(Request $request, string $section, string $id)
    {
        if (in_array($section,['orders','items'])) {
            return back()->with('error','Đơn và món đã đặt được giữ để đối soát. Mở chi tiết đơn và dùng Hủy đơn kèm lý do.');
        }
        if ($section==='contacts') {
            abort_unless(DB::table('lienhe')->where('id',$id)->exists(),404);
            DB::table('lienhe')->where('id',$id)->update(['status'=>'trash']);
            \App\Support\Audit::record('trashed','contacts',$id);
            return back()->with('success','Đã chuyển liên hệ vào thùng rác. Có thể khôi phục trong trang Liên hệ / hỗ trợ.');
        }
        if ($section==='products') {
            DB::transaction(function()use($id){
                abort_unless(DB::table('sanpham1')->where('masp',$id)->exists(),404);
                DB::table('sanpham1')->where('masp',$id)->update(['deleted_at'=>request()->boolean('restore')?null:now()]);
                \App\Support\Audit::record(request()->boolean('restore')?'restored':'trashed','products',$id);
            });
            return back()->with('success',request()->boolean('restore')?'Đã khôi phục món.':'Đã đưa món vào thùng rác. Đơn cũ vẫn được giữ.');
        }
        $map = ['products' => ['sanpham1', 'masp'], 'categories' => ['sanpham_nhom', 'id'], 'accounts' => ['taikhoan', 'tendangnhap'], 'contacts' => ['lienhe', 'sdt'], 'orders' => ['bill', 'id'], 'items' => ['cart', 'id']];
        abort_unless(isset($map[$section]), 404);
        if ($section === 'accounts') {
            \App\Support\AccountManager::mutate($id,[],true);
            return redirect()->route('admin.index',$section)->with('success','Đã xóa tài khoản.');
        }
        [$table,$key] = $map[$section];
        DB::transaction(function () use ($section, $id, $table, $key) {
            if ($section==='categories' && Product::where('nhom_id',$id)->exists()) {
                if(!request()->filled('move_to')) throw \Illuminate\Validation\ValidationException::withMessages(['id'=>'Danh mục đang có món. Chọn danh mục nhận các món trước khi xóa.']);
                $move=request()->validate(['move_to'=>'required|integer|exists:sanpham_nhom,id|different:source_category']);
                if((string)$move['move_to']===(string)$id) throw \Illuminate\Validation\ValidationException::withMessages(['move_to'=>'Chọn danh mục khác để chuyển các món trước khi xóa.']);
                Product::where('nhom_id',$id)->update(['nhom_id'=>$move['move_to']]);
            }
            // Keep the legacy separate deletion actions for bill records and line items.
            if ($section === 'orders') {
                DB::table('order_accounts')->where('bill_id', $id)->delete();
            }
            DB::table($table)->where($key, $id)->delete();
            \App\Support\Audit::record('deleted',$section,$id);
        });

        return redirect()->route('admin.index',$section)->with('success','Đã xóa thành công.');
    }
}
