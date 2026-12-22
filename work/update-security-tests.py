from pathlib import Path
import re
for name in ['FootFastMigrationTest.php','RoleAccessTest.php']:
 p=Path('tests/Feature')/name;s=p.read_text(encoding='utf-8')
 s=re.sub(r"(\['user'\s*=>\s*'[^']+')",r"\1, 'auth_version'=>1",s)
 s=s.replace("$this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());", "$this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());\n        DB::table('taikhoan')->update(['password_change_required'=>0,'enable'=>1]);")
 s=s.replace("'matkhau' => 'test-password',", "'matkhau' => 'test-password', 'matkhau_confirmation'=>'test-password',")
 s=s.replace("'matkhau'=>'Test-password!',", "'matkhau'=>'Test-password!', 'matkhau_confirmation'=>'Test-password!',")
 s=s.replace("$legacyPassword = $account->matkhau;", "$legacyPassword = 'legacy-short';\n        DB::table('taikhoan')->where('tendangnhap','bac11')->update(['matkhau'=>$legacyPassword]);\n        \\App\\Support\\LegacyPasswords::upgrade();")
 s=s.replace("['tendangnhap' => 'bac11', 'matkhau' => $legacyPassword])->assertRedirect(route('home'))", "['tendangnhap' => 'bac11', 'matkhau' => $legacyPassword])->assertRedirect(route('account.security'))")
 p.write_text(s,encoding='utf-8')
