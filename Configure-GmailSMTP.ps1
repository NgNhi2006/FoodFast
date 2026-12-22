$ErrorActionPreference='Stop'
Set-Location -LiteralPath $PSScriptRoot
$envPath=Join-Path $PSScriptRoot '.env'
Write-Host 'FoodFastV2 - cau hinh Gmail SMTP. Khong nhap mat khau Gmail thong thuong.'
Write-Host 'Bat Xac minh 2 buoc va tao App Password cho FoodFastV2 truoc khi tiep tuc.'
Write-Host 'Huong dan: docs\GMAIL-SMTP.md'
$sender=Read-Host 'Dia chi Gmail gui thu'
$sender=$sender.Trim()
if($sender -match '[\r\n]' -or $sender -notmatch '^[a-zA-Z0-9._%+\-]+@(gmail\.com|googlemail\.com)$'){throw 'Nhap dia chi Gmail hop le.'}
$secureSecret=Read-Host 'App Password 16 ky tu (noi dung duoc an)' -AsSecureString
$plainSecret=[Net.NetworkCredential]::new('', $secureSecret).Password -replace '\s',''
if($plainSecret -notmatch '^[A-Za-z0-9]{16}$'){throw 'App Password phai co 16 ky tu sau khi bo khoang trang.'}
$envText=[IO.File]::ReadAllText($envPath)
$settings=[ordered]@{MAIL_MAILER='smtp';MAIL_SCHEME='smtps';MAIL_HOST='smtp.gmail.com';MAIL_PORT='465';MAIL_USERNAME=$sender;MAIL_PASSWORD=$plainSecret;MAIL_FROM_ADDRESS=$sender;MAIL_FROM_NAME='FoodFast';MAIL_URL='null'}
foreach($setting in $settings.GetEnumerator()){
 $envPattern='(?m)^'+[regex]::Escape($setting.Key)+'=.*$'
 $envLine=$setting.Key+'='+$setting.Value
 if([regex]::IsMatch($envText,$envPattern)){$envText=[regex]::Replace($envText,$envPattern,[System.Text.RegularExpressions.MatchEvaluator]{param($m)$envLine})}else{$envText+=[Environment]::NewLine+$envLine}
}
[IO.File]::WriteAllText($envPath,$envText)
$plainSecret=$null;$settings=$null;$envText=$null
& php artisan config:clear
if($LASTEXITCODE -ne 0){throw 'Khong xoa duoc cache cau hinh.'}
Write-Host 'Da luu SMTP vao .env cua V2. Khong in hoac ghi App Password vao log.'
& (Join-Path $PSScriptRoot 'Restart-FoodFastV2.ps1')
Write-Host 'Da khoi dong lai server local V2 voi cau hinh moi. Xem docs\GMAIL-SMTP.md.'
Write-Host 'Kiem tra gui thu: php artisan foodfast:mail-test dia-chi-nhan@example.com'
