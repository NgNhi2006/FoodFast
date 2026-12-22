<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;

class Audit
{
    public static function record(string $action, ?string $section = null, ?string $id = null, array $changes = []): void
    {
        // Never accept passwords, OTP secrets, reset tokens or full requests here.
        $safe = array_intersect_key($changes, array_flip(['fields','enabled','role','password_changed','count']));
        DB::table('admin_audit_logs')->insert(['actor'=>request()->hasSession()?session('user'):null,'action'=>$action,'section'=>$section,'record_id'=>$id,'changes'=>$safe?json_encode($safe):null,'created_at'=>now()]);
    }
}
