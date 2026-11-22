<?php

namespace App\Http\Controllers;

use App\Models\Order;

class ReceiptController extends Controller
{
    public function show(string $token)
    {
        $order = Order::with(['items.menu', 'payment'])
            ->where('token_struk', $token)
            ->where('status', 'selesai')
            ->firstOrFail();

        return view('receipt.show', ['order' => $order]);
    }
}
