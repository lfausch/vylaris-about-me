<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;

interface PaymentProvider
{
    public function configured(): bool;

    /** Returns the URL to send the buyer to, or null if nothing to redirect. */
    public function checkout(Invoice $invoice, string $interval, string $returnUrl): ?string;

    /**
     * Verifies a webhook and translates it.
     *
     * @return array{id:string, ref:string, status:string, invoice:?int}|null
     */
    public function webhook(Request $request): ?array;

    public function refund(Invoice $invoice): bool;
}
