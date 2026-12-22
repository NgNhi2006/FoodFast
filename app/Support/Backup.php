<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Process\Process;
use ZipArchive;

class Backup
{
    public static function create(): string
    {
        $db=DB::connection()->getDatabaseName();$dir=storage_path('app/backups');if(!is_dir($dir))mkdir($dir,0700,true);
        $config=config('database.connections.mysql');
        $dump=new Process([config('security.mysql_bin').'/mysqldump.exe','--host=127.0.0.1','--port=3307','--user='.$config['username'],'--single-transaction','--skip-add-locks','--skip-comments',$db],base_path(),['MYSQL_PWD'=>$config['password']]);$dump->setTimeout(120);$dump->mustRun();
        $base='foodfast-'.date('Ymd-His').'-'.bin2hex(random_bytes(4));$temp=$dir.'/'.$base.'.zip';$path=$dir.'/'.$base.'.ffbackup';
        try {
            $zip=new ZipArchive();if($zip->open($temp,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new \RuntimeException('Cannot create backup.');
            $zip->addFromString('database.sql',$dump->getOutput());$manifest=['database'=>$db,'created_at'=>now()->toIso8601String(),'uploads'=>[]];
            foreach(glob(public_path('upload/*')) as $file)if(is_file($file)){$zip->addFile($file,'uploads/'.basename($file));$manifest['uploads'][basename($file)]=hash_file('sha256',$file);}
            $zip->addFromString('manifest.json',json_encode($manifest));$zip->close();$zip=null;
            file_put_contents($path,Crypt::encryptString(file_get_contents($temp)),LOCK_EX);return $path;
        } finally {if(isset($zip))$zip->close();if(is_file($temp))unlink($temp);}
    }

    public static function restoreTest(string $filename): array
    {
        if(basename($filename)!==$filename || !str_ends_with($filename,'.ffbackup'))throw new \RuntimeException('Use a backup filename inside storage/app/backups.');
        $payload=Crypt::decryptString(file_get_contents(storage_path('app/backups/'.$filename)));
        $temp=storage_path('app/backups/restore-'.bin2hex(random_bytes(8)).'.zip');
        try {
            file_put_contents($temp,$payload);$zip=new ZipArchive();if($zip->open($temp)!==true)throw new \RuntimeException('Invalid backup.');
            $sql=$zip->getFromName('database.sql');$manifest=json_decode($zip->getFromName('manifest.json'),true);
            if(!$sql || !preg_match('/^foodfast_v2(?:_[a-z0-9_]+)?$/',$manifest['database']??'') || preg_match('/(?:^|;)\s*(USE\s|CREATE\s+DATABASE|DROP\s+DATABASE)/im',$sql))throw new \RuntimeException('Unexpected database in backup.');
            foreach($manifest['uploads'] as $name=>$hash){$bytes=$zip->getFromName('uploads/'.$name);if($bytes===false || !hash_equals($hash,hash('sha256',$bytes)))throw new \RuntimeException('Backup image verification failed.');}
            // This command never restores over live V2 or the old website.
            DB::statement('CREATE DATABASE IF NOT EXISTS foodfast_v2_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            if(DB::select('SHOW TABLES FROM foodfast_v2_restore_test'))throw new \RuntimeException('Restore test database is not empty; no data overwritten.');
            $config=config('database.connections.mysql');$restore=new Process([config('security.mysql_bin').'/mysql.exe','--host=127.0.0.1','--port=3307','--user='.$config['username'],'foodfast_v2_restore_test'],base_path(),['MYSQL_PWD'=>$config['password']]);$restore->setInput($sql);$restore->setTimeout(120);$restore->mustRun();
            return ['database'=>'foodfast_v2_restore_test','tables'=>count(DB::select('SHOW TABLES FROM foodfast_v2_restore_test')),'verified_images'=>count($manifest['uploads'])];
        } finally {if(isset($zip))$zip->close();if(is_file($temp))unlink($temp);}
    }
}
