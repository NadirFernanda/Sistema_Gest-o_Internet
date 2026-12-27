<?php

namespace App\Support;

use App\Models\AutovendaOrder;
use Illuminate\Http\Request;

class AutovendaOrderAccess
{
    public function allows(Request $request, AutovendaOrder $order): bool
    {
        $sessionOrders = array_map('intval', $request->session()->get('checkout_owned_order_ids', []));
        if (in_array($order->id, $sessionOrders, true)) {
            return true;
        }

        if ($request->session()->get('customer_email_verified') !== true) {
            return false;
        }

        $verifiedEmail = $request->session()->get('customer_email');

        return is_string($verifiedEmail) && $verifiedEmail !== ''
            && is_string($order->customer_email) && $order->customer_email !== ''
            && strcasecmp($verifiedEmail, $order->customer_email) === 0;
    }
}
