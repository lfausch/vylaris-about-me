<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;

class Manual implements PaymentProvider
{
    public function configured(): bool { return true; }

    public function checkout(Invoice $invoice, string $interval, string $returnUrl): ?string { return null; }

    public function webhook(Request $request): ?array { return null; }

    public function refund(Invoice $invoice): bool { return true; }
}
