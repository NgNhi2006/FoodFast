<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('foodfast:backup', function () { $this->info('Encrypted backup: '.\App\Support\Backup::create());return 0; })->purpose('Back up V2 database and original uploads encrypted with APP_KEY');
Artisan::command('foodfast:readiness', function () {
    $issues=[];
    if(config('app.env')!=='production')$issues[]='APP_ENV is not production (expected for local development).';
    if(config('app.debug'))$issues[]='APP_DEBUG must be false.';
    if(!str_starts_with(config('app.url'),'https://'))$issues[]='Public deployment requires HTTPS APP_URL.';
    if(!config('session.secure'))$issues[]='Public deployment requires secure session cookies.';
    if(config('database.connections.mysql.username')==='root')$issues[]='Use a dedicated database account with limited runtime grants.';
    if(config('mail.default')!=='smtp' || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password'))$issues[]='Real SMTP credentials are not configured.';
    if(\App\Models\Account::where('role','admin')->where('enable',1)->whereNull('two_factor_secret')->exists())$issues[]='An active admin has not enrolled in two-factor authentication.';
    if(!glob(storage_path('app/backups/*.ffbackup')))$issues[]='Create an encrypted backup and test recovery.';
    foreach($issues as $issue)$this->warn($issue);
    if(!$issues)$this->info('Configuration checks passed; this is not a full production security audit.');
    return $issues?1:0;
})->purpose('Report local configuration gaps before deployment without changing anything');
Artisan::command('foodfast:restore-test {filename}', function () {try{$result=\App\Support\Backup::restoreTest($this->argument('filename'));$this->info(json_encode($result));return 0;}catch(\Throwable $e){$this->error($e->getMessage());return 1;}})->purpose('Restore only into the empty foodfast_v2_restore_test database');
Artisan::command('foodfast:mail-test {recipient}', function () {
    if(!filter_var($this->argument('recipient'),FILTER_VALIDATE_EMAIL)){$this->error('Invalid recipient.');return 1;}
    if(config('mail.default')!=='smtp'){$this->error('Configure SMTP first; no email sent.');return 1;}
    try{\Illuminate\Support\Facades\Mail::raw('Email kiểm tra cấu hình SMTP của FoodFastV2.',fn($mail)=>$mail->to($this->argument('recipient'))->subject('FoodFastV2 - kiểm tra SMTP'));$this->info('SMTP accepted the test email; check Inbox and Spam.');return 0;}catch(\Throwable $e){$this->error('SMTP failed. Check host, TLS, App Password and network. No credential details printed.');return 1;}
})->purpose('Send a test email to the explicitly provided recipient');

Artisan::command('foodfast:grant-admin {username}', function () {
    $account = \App\Models\Account::find($this->argument('username'));
    if (! $account) { $this->error('Account does not exist; no account created.'); return 1; }
    $account->role = 'admin';
    $account->save();
    $this->info('Admin granted to '.$account->tendangnhap.' in '.DB::connection()->getDatabaseName());
    return 0;
})->purpose('Grant admin to an existing account explicitly confirmed by the project owner');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('foodfast:import {--file= : SQL export to import into an empty V2 database}', function () {
    $database = DB::connection()->getDatabaseName();
    if (! preg_match('/^foodfast_v2(?:_[a-z0-9_]+)?$/', $database)) {
        $this->error('Import is allowed only into a database named foodfast_v2 or foodfast_v2_*.');

        return 1;
    }
    foreach (DB::select('SHOW TABLES') as $table) {
        if (in_array(array_values((array) $table)[0], ['bill', 'cart', 'lienhe', 'login', 'sanpham', 'sanpham1', 'sanpham_nhom', 'taikhoan'])) {
            $this->error('Business tables already exist. Import refused; no data was replaced.');

            return 1;
        }
    }
    $file = $this->option('file') ?: storage_path('app/migration/legacy.sql');
    if (! is_file($file)) {
        $this->error('SQL file not found.');

        return 1;
    }
    $sql = file_get_contents($file);
    if (preg_match('/(?:^|;)\s*(?:USE\s|CREATE\s+DATABASE|DROP\s+DATABASE)/im', $sql)) {
        $this->error('The export must not switch, create or drop databases.');

        return 1;
    }
    DB::unprepared($sql);
    $migrationStatus = $this->call('migrate', ['--force' => true]);
    if ($migrationStatus !== 0) {
        $this->error('SQL imported, but V2 migrations did not complete. Inspect the error before using this database.');

        return $migrationStatus;
    }
    $rows = [];
    foreach (['bill', 'cart', 'lienhe', 'login', 'sanpham', 'sanpham1', 'sanpham_nhom', 'taikhoan'] as $table) {
        $rows[] = [$table, DB::table($table)->count()];
    }
    $this->table(['Table', 'Imported rows'], $rows);
    $this->info('Imported into '.$database.'. The original source was only read.');

    return 0;
})->purpose('Import legacy SQL into a new isolated V2 database without overwriting data');
