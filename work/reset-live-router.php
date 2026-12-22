<?php
// Test-only router: loopback server, isolated V2 test database, real Gmail SMTP.
$root=dirname(__DIR__);
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($path!=='/' && is_file($root.'/public'.$path)) return false;
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->loadEnvironmentFrom('.env.ui');
$app->booted(function() use($root) {
    if(config('database.connections.mysql.database')!=='foodfast_v2_test' || (int)config('database.connections.mysql.port')!==3307) throw new RuntimeException('Isolated test database required');
    $sessionDir=storage_path('framework/sessions/reset-email-test');if(!is_dir($sessionDir))mkdir($sessionDir,0700,true);
    config(['session.files'=>$sessionDir,'session.cookie'=>'foodfast_reset_email_test_session']);
    $mail=Dotenv\Dotenv::parse(file_get_contents($root.'/.env'));
    config(['mail.default'=>'smtp','mail.mailers.smtp.scheme'=>'smtps','mail.mailers.smtp.url'=>null,'mail.mailers.smtp.host'=>'smtp.gmail.com','mail.mailers.smtp.port'=>465,'mail.mailers.smtp.username'=>$mail['MAIL_USERNAME'],'mail.mailers.smtp.password'=>$mail['MAIL_PASSWORD'],'mail.from.address'=>$mail['MAIL_FROM_ADDRESS'],'mail.from.name'=>'FoodFast']);
    Illuminate\Support\Facades\Event::listen(Illuminate\Mail\Events\MessageSent::class,function($event) use($root) {
        if($event->message->getSubject()!=='Đặt lại mật khẩu FoodFast')return;
        $to=array_map(fn($address)=>$address->getAddress(),$event->message->getTo());
        if($to!==['tniw.dev@gmail.com'])throw new RuntimeException('Unexpected test recipient');
        if(preg_match('~http://127\.0\.0\.1:8013/dat-lai-mat-khau\?[^\s]+~u',$event->message->getTextBody(),$match)) {
            file_put_contents($root.'/work/reset-live-private-link.json',json_encode(['url'=>$match[0],'html'=>$event->message->getHtmlBody(),'smtpAccepted'=>true]));
        }
    });
});
$app->handleRequest(Illuminate\Http\Request::capture());
