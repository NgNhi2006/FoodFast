<?php
namespace App\Http\Controllers;
use App\Models\Account;
use App\Support\Audit;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function requestForm() { return view('auth.reset',['reset'=>false]); }
    public function resetForm() { return response()->view('auth.reset',['reset'=>true])->header('Referrer-Policy','no-referrer')->header('Cache-Control','no-store'); }

    public function send(Request $request)
    {
        $data=$request->validate(['tendangnhap'=>'required|string|max:50','email'=>'required|email|max:100']);
        $key='reset:'.hash('sha256',mb_strtolower($data['tendangnhap']));
        $message='Nếu thông tin trùng tài khoản đang hoạt động, hướng dẫn đặt lại mật khẩu sẽ được gửi đến email đã lưu.';
        if (RateLimiter::tooManyAttempts($key,3)) return back()->with('success',$message);
        RateLimiter::hit($key,600);
        if (in_array(config('mail.default'),['log','array']) && !app()->environment('testing')) return back()->with('error','Email chưa được cấu hình. Vui lòng liên hệ quản trị viên để được hỗ trợ.');
        $account=Account::find($data['tendangnhap']);
        if ($account && $account->isEnabled() && $account->email && hash_equals(mb_strtolower(trim($account->email)),mb_strtolower(trim($data['email'])))) {
            $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
            DB::table('account_reset_tokens')->updateOrInsert(['username'=>$account->tendangnhap],['token_hash'=>$hash,'created_at'=>now()]);
            $url=route('password.reset',['tendangnhap'=>$account->tendangnhap,'token'=>$token]);
            try {
                Mail::send(['html'=>'emails.password-reset','text'=>'emails.password-reset-text'],['url'=>$url],function($mail)use($account){$mail->to($account->email)->subject('Đặt lại mật khẩu Bếp Sớm');});
            } catch (\Throwable $e) {
                DB::table('account_reset_tokens')->where('username',$account->tendangnhap)->where('token_hash',$hash)->delete();
                // Do not log SMTP credentials, message bodies or reset URLs.
                \Illuminate\Support\Facades\Log::warning('FoodFast password email could not be delivered.');
            }
        }
        return back()->with('success',$message);
    }

    public function reset(Request $request)
    {
        $data=$request->validate(['tendangnhap'=>'required|string|max:50','token'=>'required|string|size:64','matkhau'=>[...PasswordPolicy::rules(),'confirmed']]);
        DB::transaction(function () use ($data) {
            $account=Account::whereKey($data['tendangnhap'])->lockForUpdate()->first();
            $token=DB::table('account_reset_tokens')->where('username',$data['tendangnhap'])->lockForUpdate()->first();
            if (!$account || !$account->isEnabled() || !$token || \Carbon\Carbon::parse($token->created_at)->lt(now()->subMinutes(30)) || !hash_equals($token->token_hash,hash('sha256',$data['token']))) {
                throw ValidationException::withMessages(['token'=>'Liên kết không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.']);
            }
            $account->matkhau=Hash::make($data['matkhau']);$account->session_version++;$account->password_change_required=false;$account->save();
            DB::table('account_reset_tokens')->where('username',$account->tendangnhap)->delete();Audit::record('password_reset','accounts',$account->tendangnhap);
        });
        $request->session()->invalidate();$request->session()->regenerateToken();
        return redirect()->route('login')->with('success','Đã đặt lại mật khẩu và kết thúc các phiên cũ. Hãy đăng nhập lại.');
    }
}
