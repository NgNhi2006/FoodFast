<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function completeRegistration(): void
    {
        $this->assertSame('foodfast_v2_test', \Illuminate\Support\Facades\DB::connection()->getDatabaseName());
        $id=session('registration_pending');
        $this->assertNotEmpty($id);
        \Illuminate\Support\Facades\DB::table('registration_verifications')->where('id',$id)->update(['code_hash'=>\Illuminate\Support\Facades\Hash::make('654321')]);
        $this->post('/dang-ky/xac-nhan-email',['code'=>'654321'])->assertRedirect(route('login'));
    }
}
