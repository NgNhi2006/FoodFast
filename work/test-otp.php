<?php
// Only used by the browser test to drive its own temporary two-factor account.
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->loadEnvironmentFrom('.env.ui');$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(Illuminate\Support\Facades\DB::connection()->getDatabaseName()!=='foodfast_v2_test')throw new RuntimeException('Test DB required');
$input=trim(stream_get_contents(STDIN));
$secret=$input!==''?$input:Illuminate\Support\Facades\Crypt::decryptString(App\Models\Account::findOrFail('__ui_customer')->two_factor_secret);
echo OTPHP\TOTP::createFromSecret($secret)->now();
