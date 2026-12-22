<?php
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;use Illuminate\Support\Facades\Crypt;use Symfony\Component\Process\Process;
if(DB::connection()->getDatabaseName()!=='foodfast_v2')throw new RuntimeException('V2 only');
$dir=storage_path('app/backups');if(!is_dir($dir))mkdir($dir,0700,true);
$process=new Process(['C:/xampp/mysql/bin/mysqldump.exe','--host=127.0.0.1','--port=3307','--user=root','--single-transaction','--skip-add-locks','--skip-comments','foodfast_v2']);$process->mustRun();
file_put_contents($dir.'/before-security-'.date('Ymd-His').'.sql.enc',Crypt::encryptString($process->getOutput()));echo "Encrypted V2 database backup saved.\n";
