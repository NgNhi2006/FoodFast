<?php
namespace App\Http\Controllers;
use App\Models\Account;
use App\Support\Audit;
use App\Support\PasswordPolicy;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use OTPHP\TOTP;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $pending=$request->session()->get('two_factor_setup');
        if($pending && $pending['expires']>=time())$pending['secret']=Crypt::decryptString($pending['secret']);
        return response()->view('auth.security',['account'=>Account::findOrFail(session('user')),'pending'=>$pending])->header('Cache-Control','no-store')->header('Referrer-Policy','same-origin');
    }

    private function checkPassword(Account $account,string $password): void
    {
        if (!password_verify($password,$account->matkhau)) throw ValidationException::withMessages(['current_password'=>'Mật khẩu hiện tại không đúng.']);
    }

    public function changePassword(Request $request)
    {
        $data=$request->validate(['current_password'=>'required|string|max:255','matkhau'=>[...PasswordPolicy::rules(),'confirmed']]);
        DB::transaction(function () use ($request,$data) {
            $account=Account::whereKey(session('user'))->lockForUpdate()->firstOrFail();
            $this->checkPassword($account,$data['current_password']);
            if (password_verify($data['matkhau'],$account->matkhau)) throw ValidationException::withMessages(['matkhau'=>'Mật khẩu mới phải khác mật khẩu hiện tại.']);
            $account->matkhau=Hash::make($data['matkhau']);$account->password_change_required=false;$account->session_version++;$account->save();
            DB::table('account_reset_tokens')->where('username',$account->tendangnhap)->delete();
            $request->session()->regenerate();$request->session()->regenerateToken();$request->session()->put('auth_version',(int)$account->session_version);
            Audit::record('password_changed','accounts',$account->tendangnhap);
        });
        return redirect()->route('account.security')->with('success','Đã đổi mật khẩu. Các phiên đăng nhập khác đã hết hiệu lực.');
    }

    public function revokeSessions(Request $request)
    {
        $data=$request->validate(['current_password'=>'required|string|max:255']);
        DB::transaction(function () use ($data,$request) {
            $account=Account::whereKey(session('user'))->lockForUpdate()->firstOrFail();$this->checkPassword($account,$data['current_password']);
            $account->session_version++;$account->save();$request->session()->regenerate();$request->session()->put('auth_version',(int)$account->session_version);
            Audit::record('other_sessions_revoked','accounts',$account->tendangnhap);
        });
        return back()->with('success','Đã đăng xuất các phiên khác. Phiên hiện tại được giữ.');
    }

    public function beginTwoFactor(Request $request)
    {
        $data=$request->validate(['current_password'=>'required|string|max:255']);$account=Account::findOrFail(session('user'));$this->checkPassword($account,$data['current_password']);
        abort_if($account->two_factor_secret,409);
        $otp=TOTP::generate();$request->session()->put('two_factor_setup',['secret'=>Crypt::encryptString($otp->getSecret()),'expires'=>time()+600]);
        return redirect()->route('account.security');
    }

    public function enableTwoFactor(Request $request)
    {
        $data=$request->validate(['code'=>'required|digits:6']);$pending=$request->session()->get('two_factor_setup');
        if (!$pending || $pending['expires']<time() || !TOTP::createFromSecret(Crypt::decryptString($pending['secret']))->verify($data['code'])) throw ValidationException::withMessages(['code'=>'Mã không đúng hoặc phiên thiết lập đã hết hạn.']);
        $codes=array_map(fn()=>bin2hex(random_bytes(10)),range(1,8));
        DB::transaction(function () use ($request,$pending,$codes) {
            $account=Account::whereKey(session('user'))->lockForUpdate()->firstOrFail();abort_if($account->two_factor_secret,409);
            $account->two_factor_secret=$pending['secret'];$account->two_factor_recovery_codes=Crypt::encryptString(json_encode(array_map(fn($code)=>hash('sha256',$code),$codes)));
            $account->two_factor_last_used=intdiv(time(),30);$account->session_version++;$account->save();
            $request->session()->put('auth_version',(int)$account->session_version);$request->session()->regenerate();$request->session()->forget('two_factor_setup');
            Audit::record('two_factor_enabled','accounts',$account->tendangnhap);
        });
        return redirect()->route('account.security')->with('recovery_codes',$codes)->with('success','Đã bật xác thực hai bước. Lưu các mã khôi phục ngay; mỗi mã dùng một lần.');
    }

    public function disableTwoFactor(Request $request)
    {
        $data=$request->validate(['current_password'=>'required|string|max:255','code'=>'required|string|max:30']);
        DB::transaction(function () use ($data,$request) {
            $account=Account::whereKey(session('user'))->lockForUpdate()->firstOrFail();$this->checkPassword($account,$data['current_password']);
            if (!TwoFactor::consume($account,$data['code'])) throw ValidationException::withMessages(['code'=>'Mã xác thực không đúng hoặc đã dùng.']);
            $account->two_factor_secret=null;$account->two_factor_recovery_codes=null;$account->two_factor_last_used=null;$account->session_version++;$account->save();
            $request->session()->put('auth_version',(int)$account->session_version);$request->session()->regenerate();Audit::record('two_factor_disabled','accounts',$account->tendangnhap);
        });
        return redirect()->route('account.security')->with('success','Đã tắt xác thực hai bước và thu hồi các phiên khác.');
    }

    public function challenge()
    {
        if (!session('pending_login')) return redirect()->route('login');
        return view('auth.challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $data=$request->validate(['code'=>'required|string|max:30']);$pending=$request->session()->get('pending_login');
        if (!$pending || $pending['expires']<time()) {$request->session()->forget('pending_login');return redirect()->route('login')->with('error','Phiên xác thực đã hết hạn. Hãy đăng nhập lại.');}
        $account=DB::transaction(function () use ($pending,$data) {
            $account=Account::whereKey($pending['username'])->lockForUpdate()->first();
            if (!$account || !$account->isEnabled() || (int)$account->session_version!==$pending['version'] || !TwoFactor::consume($account,$data['code'])) throw ValidationException::withMessages(['code'=>'Mã xác thực không đúng, đã dùng hoặc phiên không còn hợp lệ.']);
            return $account;
        });
        $request->session()->invalidate();$request->session()->regenerateToken();$request->session()->put(['user'=>$account->tendangnhap,'auth_version'=>(int)$account->session_version]);
        Audit::record('login_two_factor','accounts',$account->tendangnhap);
        return redirect()->route($account->password_change_required?'account.security':'home');
    }
}
