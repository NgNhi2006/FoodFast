<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login()
    {
        return response()->view('auth.form', ['register' => false, 'pending'=>null, 'showVerification'=>false])->header('Cache-Control', 'no-store');
    }

    public function register(Request $request)
    {
        $pending=RegistrationVerificationController::pendingState($request);
        $detailErrors=$request->session()->get('errors')?->hasAny(['tendangnhap','matkhau','matkhau_confirmation','hoten','email']);
        return response()->view('auth.form', ['register' => true, 'pending'=>$pending, 'showVerification'=>$pending&&!$request->boolean('edit')&&!$detailErrors])
            ->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['tendangnhap' => 'required|string|max:50', 'matkhau' => 'required|string|max:255']);
        $account = Account::find($data['tendangnhap']);
        $valid = false;
        if ($account && $account->isEnabled()) {
            $stored = (string) $account->matkhau;
            if ((password_get_info($stored)['algoName'] ?? 'unknown') !== 'unknown') {
                $valid = password_verify($data['matkhau'], $stored);
                if (password_get_info($stored)['algoName']==='bcrypt' && strlen($data['matkhau'])>72) $valid=false;
            }
        }
        if (! $valid) {
            return back()->withErrors(['tendangnhap' => 'Tên đăng nhập hoặc mật khẩu không đúng.'])->withInput($request->only('tendangnhap'));
        }
        if (Hash::needsRehash($account->matkhau)) {
            $account->update(['matkhau' => Hash::make($data['matkhau'])]);
        }
        if (mb_strlen($data['matkhau'])<6 || mb_strlen($data['matkhau'])>64 || trim($data['matkhau'])==='') {
            $account->password_change_required=true;$account->save();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($account->two_factor_secret) {
            $request->session()->put('pending_login',['username'=>$account->tendangnhap,'version'=>(int)$account->session_version,'expires'=>time()+300]);
            return redirect()->route('two-factor.challenge');
        }
        $request->session()->put('user', $account->tendangnhap);
        $request->session()->put('auth_version', (int)$account->session_version);
        \App\Support\Audit::record('login','accounts',$account->tendangnhap);

        return redirect()->route($account->password_change_required?'account.security':'home')->with('auth_toast', 'Đăng nhập thành công.');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['tendangnhap' => 'required|string|max:50|unique:taikhoan,tendangnhap', 'matkhau' => [...\App\Support\PasswordPolicy::rules(), 'confirmed'], 'hoten' => 'nullable|string|max:100', 'email' => 'required|email|max:100']);
        $id=bin2hex(random_bytes(32));
        $code=(string)random_int(100000,999999);
        try {
            \Illuminate\Support\Facades\DB::transaction(function() use($data,$id,$code) {
                \Illuminate\Support\Facades\DB::table('registration_verifications')->where('expires_at','<',now()->subDay())->delete();
                \Illuminate\Support\Facades\DB::table('registration_verifications')->insert([
                    'id'=>$id,'username'=>$data['tendangnhap'],'password_hash'=>Hash::make($data['matkhau']),
                    'name'=>$data['hoten']??null,'email'=>trim($data['email']),'code_hash'=>Hash::make($code),
                    'attempts'=>0,'expires_at'=>now()->addMinutes(10),'sent_at'=>now(),
                ]);
                RegistrationVerificationController::sendCode(trim($data['email']),$code);
            });
        } catch (\Throwable $e) {
            if ($request->expectsJson()) return response()->json(['message'=>'Chưa gửi được email xác nhận. Vui lòng kiểm tra địa chỉ và thử lại sau.','errors'=>['email'=>['Chưa gửi được email xác nhận. Vui lòng kiểm tra địa chỉ và thử lại sau.']]],503);
            return back()->withErrors(['email'=>'Chưa gửi được email xác nhận. Vui lòng kiểm tra địa chỉ và thử lại sau.'])->withInput($request->only('tendangnhap','hoten','email'));
        }
        $previous=$request->session()->get('registration_pending');
        if ($previous) \Illuminate\Support\Facades\DB::table('registration_verifications')->where('id',$previous)->delete();
        $request->session()->put('registration_pending',$id);
        if ($request->expectsJson()) {
            $state=RegistrationVerificationController::pendingState($request);
            return response()->json(['sent'=>true,'maskedEmail'=>$state['maskedEmail'],'retryAfter'=>$state['retryAfter']])->header('Cache-Control','no-store');
        }
        return redirect()->route('register')->with('success','Đã gửi mã xác nhận. Kiểm tra hộp thư đến và thư rác.');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('auth_toast', 'Đã đăng xuất.');
    }
}
