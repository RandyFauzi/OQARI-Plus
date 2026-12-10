<?php

namespace App\Events;

use App\Models\Order;
use App\Models\VoidTransaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderVoided
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public VoidTransaction $voidTransaction,
    ) {}
}
