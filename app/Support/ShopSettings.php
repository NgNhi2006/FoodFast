<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopSettings
{
    public static function time(?string $value, string $format = 'd/m/Y H:i'): string
    {
        return $value ? Carbon::parse($value, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format($format) : 'Chưa có thời gian';
    }

    public static function get(string $key, array $default = []): array
    {
        $value = DB::table('shop_settings')->where('key', $key)->value('value');

        return $value ? json_decode($value, true) : $default;
    }

    public static function put(string $key, array $value): void
    {
        DB::table('shop_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    public static function assertOrdering(int $subtotal): array
    {
        $s = self::get('operations');
        $error = null;
        if ($s['paused'] ?? false) {
            $error = 'Bếp đang tạm dừng nhận đơn. Vui lòng quay lại sau.';
        }
        if (! empty($s['opens']) && ! empty($s['closes'])) {
            $time = now('Asia/Ho_Chi_Minh')->format('H:i');
            $open = $s['opens'] < $s['closes'] ? $time >= $s['opens'] && $time < $s['closes'] : $time >= $s['opens'] || $time < $s['closes'];
            if (! $open) {
                $error = 'Ngoài giờ nhận đơn: '.$s['opens'].'–'.$s['closes'].'.';
            }
        }
        if (in_array(now('Asia/Ho_Chi_Minh')->format('Y-m-d'), preg_split('/[\s,]+/', $s['holidays'] ?? '', -1, PREG_SPLIT_NO_EMPTY))) {
            $error = 'Cửa hàng nghỉ hôm nay.';
        }
        if ($subtotal < ($s['minimum'] ?? 0)) {
            $error = 'Giá trị món tối thiểu là '.number_format($s['minimum'] * 1000, 0, ',', '.').'đ.';
        }
        if ($error) {
            throw ValidationException::withMessages(['order' => $error]);
        }

        return $s;
    }

    public static function productAvailable(object $product): bool
    {
        if (empty($product->sell_from) || empty($product->sell_until)) {
            return true;
        }
        $time = now('Asia/Ho_Chi_Minh')->format('H:i:s');

        return $product->sell_from < $product->sell_until ? $time >= $product->sell_from && $time < $product->sell_until : $time >= $product->sell_from || $time < $product->sell_until;
    }
}
