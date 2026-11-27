<?php

namespace App\Services\Billing;

use App\Contracts\TaxDocumentGateway;
use App\Models\Invoice;

/**
 * Implementación vacía: los comprobantes son solo internos.
 */
class NullTaxDocumentGateway implements TaxDocumentGateway
{
    public function issued(Invoice $invoice): void {}

    public function voided(Invoice $invoice): void {}
}
