<?php

namespace Tests\Feature;

use App\Http\Middleware\ProtectAdminPaths;
use App\Models\Account;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
        DB::table('taikhoan')->update(['password_change_required'=>0,'enable'=>1]);
        Account::where('tendangnhap', 'bac11')->update(['role'=>'customer']);
    }

    private function paths(): array
    {
        $paths = ['/quan-tri'];
        foreach (['products'=>'245','categories'=>'3242','accounts'=>'bac11','contacts'=>'123','orders'=>'1','items'=>'1'] as $section=>$id) {
            $paths[] = '/quan-tri/'.$section;
            $paths[] = '/quan-tri/'.$section.'/them';
            $paths[] = '/quan-tri/'.$section.'/'.$id.'/sua';
            $paths[] = '/quan-tri/'.$section.'/'.$id.'/xoa';
        }
        return array_merge($paths, array_map(fn($path)=>'/'.$path, ProtectAdminPaths::LEGACY));
    }

    public function test_guest_and_customer_are_blocked_on_every_admin_path_and_method(): void
    {
        $before = DB::table('sanpham1')->count();
        foreach (['GET','POST','PUT','PATCH','DELETE','OPTIONS','HEAD'] as $method) {
            foreach ($this->paths() as $path) {
                $this->withSession(['user'=>null])->call($method, $path, ['role'=>'admin','masp'=>'245'])->assertRedirect(route('login'));
                $this->withSession(['user'=>'bac11', 'auth_version'=>1,'role'=>'admin'])->call($method, $path, ['role'=>'admin','masp'=>'245'])->assertForbidden();
            }
        }
        $this->assertSame($before, DB::table('sanpham1')->count());
        $this->assertSame('customer', Account::find('bac11')->role);
    }

    public function test_registration_never_accepts_admin_fields(): void
    {
        foreach (['/dang-ky','/dangki.php'] as $index=>$url) {
            $name = '__role_test_'.$index;
            $this->post($url, ['tendangnhap'=>$name,'email'=>$name.'@example.test','matkhau'=>'Test-password!', 'matkhau_confirmation'=>'Test-password!','role'=>'admin','is_admin'=>1,'enable'=>1])->assertRedirect(route('register.verify'));
            $this->completeRegistration();
            $this->assertSame('customer', Account::findOrFail($name)->role);
            $this->withSession(['user'=>$name,'auth_version'=>1])->post('/quan-tri/accounts/'.$name.'/sua', ['role'=>'admin'])->assertForbidden();
            $this->assertSame('customer', Account::find($name)->fresh()->role);
        }
    }

    public function test_admin_menu_and_live_role_revocation(): void
    {
        $this->withSession(['user'=>'bac11', 'auth_version'=>1])->get('/')->assertDontSee('>Quản trị</a>', false);
        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['role'=>'admin']);
        $this->get('/')->assertSee('>Quản trị</a>', false);
        $this->get('/quan-tri/products')->assertOk();
        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['role'=>'customer']);
        $this->get('/quan-tri/products')->assertForbidden()->assertSee('Bạn không có quyền truy cập.');
    }

    public function test_role_is_not_mass_assignable_even_by_account_edit(): void
    {
        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['role'=>'admin']);
        $this->withSession(['user'=>'bac11', 'auth_version'=>1])->post('/quan-tri/accounts/vuthibac/sua', ['tendangnhap'=>'vuthibac','hoten'=>'Test','role'=>'admin'])->assertRedirect();
        $this->assertSame('customer', Account::find('vuthibac')->role);
        $account = new Account(['tendangnhap'=>'ignored','role'=>'admin']);
        $this->assertNull($account->role);
    }

    public function test_search_and_category_combine_and_survive_links(): void
    {
        $this->get('/thuc-don?nhom_id=3242&timkiem=ph%C3%B4')
            ->assertOk()->assertViewHas('products', fn($products)=>$products->count()===1 && $products->first()->masp==='245')
            ->assertSee('name="nhom_id" value="3242"', false);
    }

    public function test_receiver_name_does_not_grant_ownership_of_imported_orders(): void
    {
        $id=DB::table('bill')->insertGetId(['name'=>'bac11','address'=>'Private imported address','tel'=>'1','email'=>'private@example.test','total'=>41,'pttt'=>0]);
        $this->withSession(['user'=>'bac11', 'auth_version'=>1])->get('/don-hang')->assertDontSee('Private imported address');
        $this->post('/don-hang/'.$id.'/huy')->assertNotFound();
        $this->assertDatabaseHas('bill',['id'=>$id]);
    }

    public function test_real_csrf_stays_required_for_admin_mutations(): void
    {
        $this->app['env']='local';
        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['role'=>'admin']);
        $this->withSession(['user'=>'bac11', 'auth_version'=>1])->post('/quan-tri/categories/3242/xoa')->assertStatus(419);
        $this->assertDatabaseHas('sanpham_nhom',['id'=>3242]);
        $this->withSession(['user'=>'vuthibac', 'auth_version'=>1])->post('/quan-tri/categories/3242/xoa')->assertForbidden();
        $this->withSession(['user'=>null])->post('/quan-tri/categories/3242/xoa')->assertRedirect(route('login'));
    }
}
