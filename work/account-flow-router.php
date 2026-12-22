<?php
$root=dirname(__DIR__);$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path!=='/' && is_file($root.'/public'.$path))return false;
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->loadEnvironmentFrom('.env.flow');
$app->booted(function()use($root) {
    if(config('database.connections.mysql.database')!=='foodfast_v2_security_flow_test')throw new RuntimeException('Dedicated flow test database required');
    $sessionDir=storage_path('framework/sessions/account-flow');if(!is_dir($sessionDir))mkdir($sessionDir,0700,true);
    config(['session.files'=>$sessionDir,'session.cookie'=>'foodfast_account_flow_session','cache.default'=>'array']);
    $mail=Dotenv\Dotenv::parse(file_get_contents($root.'/.env'));
    config(['mail.default'=>'smtp','mail.mailers.smtp.scheme'=>'smtps','mail.mailers.smtp.url'=>null,'mail.mailers.smtp.host'=>'smtp.gmail.com','mail.mailers.smtp.port'=>465,'mail.mailers.smtp.username'=>$mail['MAIL_USERNAME'],'mail.mailers.smtp.password'=>$mail['MAIL_PASSWORD'],'mail.from.address'=>$mail['MAIL_FROM_ADDRESS'],'mail.from.name'=>'FoodFast']);
    Illuminate\Support\Facades\Event::listen(Illuminate\Mail\Events\MessageSent::class,function($event)use($root){
        if($event->message->getSubject()!=='Mã xác nhận đăng ký FoodFast')return;
        if($event->message->getTo()[0]->getAddress()!=='tniw.dev@gmail.com')throw new RuntimeException('Unexpected recipient');
        preg_match('/\b([0-9]{6})\b/',$event->message->getTextBody(),$match);
        file_put_contents($root.'/work/account-flow-private-mail.json',json_encode(['code'=>$match[1],'smtpAccepted'=>true]));
    });
});
$app->handleRequest(Illuminate\Http\Request::capture());
