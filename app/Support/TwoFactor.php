<?php
namespace App\Support;
use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use OTPHP\TOTP;

class TwoFactor
{
    public static function consume(Account $account, string $code): bool
    {
        if (!$account->two_factor_secret) return false;
        $otp=TOTP::createFromSecret(Crypt::decryptString($account->two_factor_secret));
        $step=intdiv(time(),30);
        foreach ([$step,$step-1] as $candidate) {
            if ($candidate>(int)$account->two_factor_last_used && preg_match('/^\d{6}$/D',$code) && $otp->verify($code,$candidate*30)) {
                $account->two_factor_last_used=$candidate;$account->save();return true;
            }
        }
        $hashes=json_decode(Crypt::decryptString($account->two_factor_recovery_codes ?? ''),true);
        foreach ($hashes as $index=>$hash) {
            if (hash_equals($hash,hash('sha256',$code))) {
                unset($hashes[$index]);$account->two_factor_recovery_codes=Crypt::encryptString(json_encode(array_values($hashes)));$account->save();return true;
            }
        }
        return false;
    }
}
