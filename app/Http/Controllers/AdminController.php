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
        $map = ['products' => ['sanpham1', 'Sản phẩm'], 'categories' => ['sanpham_nhom', 'Nhóm sản phẩm'], 'accounts' => ['taikhoan', 'Tài khoản'], 'contacts' => ['lienhe', 'Liên hệ'], 'orders' => ['bill', 'Thông tin đơn hàng'], 'items' => ['cart', 'Món đã đặt'], 'audit'=>['admin_audit_logs','Nhật ký quản trị']];
        abort_unless(isset($map[$section]), 404);
        [$table,$title] = $map[$section];
        $query = DB::table($table);
        if ($section === 'items') {
            $query->whereIn('idbill', DB::table('bill')->select('id'));
        }
        $search=$request->validate(['q'=>'nullable|string|max:200'])['q'] ?? '';
        $fields=match($section){'products'=>['masp','tensp'],'categories'=>['id','tennhom','ghichu'],'accounts'=>['tendangnhap','hoten','email'],'contacts'=>['hoten','sdt','email','noidung'],'orders'=>['id','name','address','tel','email'],'items'=>['id','idbill','tensp'],'audit'=>['actor','action','section','record_id']};
        if($search!=='')$query->where(function($q)use($fields,$search){foreach($fields as $field)$q->orWhere($field,'like','%'.$search.'%');});
        $key=match($section){'products'=>'masp','accounts'=>'tendangnhap','contacts'=>'sdt',default=>'id'};
        $rows=$query->orderBy($key,$section==='audit'?'desc':'asc')->paginate(25)->withQueryString();

        return view('admin.index', compact('section', 'title', 'rows'));
    }

    public function form(Request $request, string $section, ?string $id = null)
    {
        abort_unless(in_array($section, ['products', 'categories', 'accounts']), 404);
        $model = match ($section) {
            'products' => Product::class,'categories' => Category::class,'accounts' => Account::class
        };
        $record = $id !== null ? $model::findOrFail($id) : new $model;

        return view('admin.form', ['section' => $section, 'record' => $record, 'editing' => $id !== null, 'groups' => Category::all()]);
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
                $rules['img1'] = 'required|image|mimes:jpg,jpeg,png,webp,avif,gif|max:8192';
            }
            $data = $request->validate($rules);
            $record = $id !== null ? Product::findOrFail($id) : new Product;
            if ($id !== null) {
                $data['masp'] = $id;
            }
            $newFiles = [];
            try {
                foreach (['img1', 'img2', 'img3', 'img4'] as $key) {
                    unset($data[$key]);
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
        $map = ['products' => ['sanpham1', 'masp'], 'categories' => ['sanpham_nhom', 'id'], 'accounts' => ['taikhoan', 'tendangnhap'], 'contacts' => ['lienhe', 'sdt'], 'orders' => ['bill', 'id'], 'items' => ['cart', 'id']];
        abort_unless(isset($map[$section]), 404);
        if ($section === 'accounts') {
            \App\Support\AccountManager::mutate($id,[],true);
            return redirect()->route('admin.index',$section)->with('success','Đã xóa tài khoản.');
        }
        [$table,$key] = $map[$section];
        DB::transaction(function () use ($section, $id, $table, $key) {
            if ($section==='categories' && Product::where('nhom_id',$id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['id'=>'Nhóm đang có sản phẩm. Hãy chuyển sản phẩm sang nhóm khác trước khi xóa.']);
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
