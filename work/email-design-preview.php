<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
if(!in_array('--send',$argv))$app->loadEnvironmentFrom('.env.ui');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$data=['code'=>'123456','demo'=>true];
$reset=in_array('--reset',$argv);
$views=$reset?['html'=>'emails.password-reset','text'=>'emails.password-reset-text']:['html'=>'emails.registration-code','text'=>'emails.registration-code-text'];
if($reset)$data['url']=route('password.reset',['tendangnhap'=>'tai-khoan-minh-hoa','token'=>str_repeat('0',64)]);
if(in_array('--send',$argv)) {
    if(config('mail.default')!=='smtp'||config('mail.mailers.smtp.host')!=='smtp.gmail.com')throw new RuntimeException('Real Gmail SMTP required');
    try {
        Illuminate\Support\Facades\Mail::send($views,$data,fn($mail)=>$mail->to('tniw.dev@gmail.com')->subject($reset?'FoodFast - Mẫu email đặt lại mật khẩu mới':'FoodFast - Mẫu email xác nhận mới'));
        echo "SMTP accepted the styled demo email to tniw.dev@gmail.com. Demo only; no accounts or tokens created.\n";
    } catch(Throwable $e) {echo "SMTP preview send failed; no credential details printed.\n";exit(1);}
} else {
    file_put_contents(dirname(__DIR__).'/docs/'.($reset?'email-reset-preview.html':'email-preview.html'),view($views['html'],$data)->render());
    echo "Static HTML preview generated using an explicitly labeled demonstration code.\n";
}
