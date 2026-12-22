from pathlib import Path
p=Path('tests/Feature/FootFastMigrationTest.php')
s=p.read_text(encoding='utf-8')
s=s.replace('    public function test_import_command', "    private function adminIn(): static\n    {\n        $account = Account::findOrFail('bac11');\n        $account->role = 'admin';\n        $account->save();\n        return $this->signedIn();\n    }\n\n    public function test_import_command",1)
s=s.replace("$this->signedIn()->post('/quan-tri", "$this->adminIn()->post('/quan-tri")
s=s.replace("$this->signedIn()->get('/xoasanpham", "$this->adminIn()->get('/xoasanpham")
s=s.replace("        $this->signedIn();\n        foreach (['products'", "        $this->adminIn();\n        foreach (['products'")
s=s.replace("        $this->signedIn();\n        $id = DB::table('bill')", "        $this->adminIn();\n        $id = DB::table('bill')")
p.write_text(s,encoding='utf-8')
