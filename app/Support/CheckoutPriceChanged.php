<?php

namespace App\Support;

use RuntimeException;

class CheckoutPriceChanged extends RuntimeException
{
    public function __construct(public readonly array $quote)
    {
        parent::__construct('Kiểm tra và xác nhận lại tổng tiền trước khi đặt hàng.');
    }
}
