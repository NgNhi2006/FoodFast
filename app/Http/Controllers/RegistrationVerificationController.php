<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class RegistrationVerificationController extends Controller
{
    public static function sendCode(string $email, string $code): void
    {
        if (in_array(config('mail.default'), ['log','array']) && !app()->environment('testing')) {
            throw new \RuntimeException('Real mail delivery is required');
        }
        Mail::send(['html'=>'emails.registration-code','text'=>'emails.registration-code-text'], ['code'=>$code], fn($mail) => $mail->to($email)->subject('Mã xác nhận đăng ký Bếp Sớm'));
    }

    public static function pendingState(Request $request): ?array
    {
        $pending=DB::table('registration_verifications')->where('id',(string)$request->session()->get('registration_pending'))->first();
        if (!$pending) return null;
        [$local,$domain]=explode('@',$pending->email,2);
        return ['maskedEmail'=>mb_substr($local,0,2).'***@'.$domain,'username'=>$pending->username,'name'=>$pending->name,'email'=>$pending->email,
            'retryAfter'=>max(0,\Carbon\Carbon::parse($pending->sent_at)->addSeconds(60)->getTimestamp()-now()->getTimestamp())];
    }

    public function show(Request $request)
    {
        return redirect()->route('register');
    }

    public function verify(Request $request)
    {
        $data=$request->validate(['code'=>['required','regex:/^[0-9]{6}$/']]);
        try {
        $error=DB::transaction(function() use($request,$data) {
            $pending=DB::table('registration_verifications')->where('id',(string)$request->session()->get('registration_pending'))->lockForUpdate()->first();
            if (!$pending || now()->gte($pending->expires_at) || $pending->attempts>=5) {
                return 'Mã đã hết hạn hoặc đã nhập sai 5 lần. Hãy gửi lại mã.';
            }
            if (!Hash::check($data['code'],$pending->code_hash)) {
                DB::table('registration_verifications')->where('id',$pending->id)->increment('attempts');
                return 'Mã xác nhận chưa đúng. Bạn còn '.(4-$pending->attempts).' lần thử.';
            }
            if (Account::whereKey($pending->username)->exists()) return 'Tên đăng nhập đã được sử dụng. Vui lòng đăng ký lại với tên khác.';
            $account=new Account(['tendangnhap'=>$pending->username,'matkhau'=>$pending->password_hash,'hoten'=>$pending->name,'email'=>$pending->email,'enable'=>1]);
            $account->role='customer';
            $account->email_verified_at=now();
            $account->save();
            DB::table('registration_verifications')->where('id',$pending->id)->delete();
            return null;
        });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['code'=>'Tên đăng nhập đã được sử dụng. Vui lòng đăng ký lại với tên khác.']);
        }
        if ($error) throw ValidationException::withMessages(['code'=>$error]);
        $request->session()->forget('registration_pending');
        $request->session()->regenerate();
        if ($request->expectsJson()) return response()->json(['verified'=>true,'loginUrl'=>route('login'),'csrfToken'=>csrf_token()])->header('Cache-Control','no-store');
        return redirect()->route('login')->with('success','Đã xác nhận email và tạo tài khoản. Hãy đăng nhập để đặt món.');
    }

    public function resend(Request $request)
    {
        try {
            $error=DB::transaction(function() use($request) {
                $pending=DB::table('registration_verifications')->where('id',(string)$request->session()->get('registration_pending'))->lockForUpdate()->first();
                if (!$pending) return 'Phiên xác nhận đã kết thúc. Vui lòng đăng ký lại.';
                if (now()->lt(\Carbon\Carbon::parse($pending->sent_at)->addSeconds(60))) return 'Vui lòng chờ đủ 60 giây sau lần gửi trước rồi gửi lại mã.';
                do { $code=(string)random_int(100000,999999); } while(Hash::check($code,$pending->code_hash));
                self::sendCode($pending->email,$code);
                DB::table('registration_verifications')->where('id',$pending->id)->update(['code_hash'=>Hash::make($code),'attempts'=>0,'expires_at'=>now()->addMinutes(10),'sent_at'=>now()]);
                return null;
            });
        } catch (\Throwable $e) {
            if ($request->expectsJson()) return response()->json(['message'=>'Chưa gửi được mã. Vui lòng thử lại sau; mã trước vẫn giữ thời hạn cũ.'],503);
            return back()->with('error','Chưa gửi được mã. Vui lòng thử lại sau; mã trước vẫn giữ thời hạn cũ.');
        }
        if ($request->expectsJson()) {
            if ($error) return response()->json(['message'=>$error,'retryAfter'=>self::pendingState($request)['retryAfter']??0],422);
            return response()->json(['sent'=>true,'retryAfter'=>60,'message'=>'Đã gửi mã mới. Hãy dùng mã trong email mới nhất.'])->header('Cache-Control','no-store');
        }
        if ($error) return back()->withErrors(['code'=>$error]);
        return back()->with('success','Đã gửi mã mới. Hãy dùng mã trong email mới nhất.');
    }
}
