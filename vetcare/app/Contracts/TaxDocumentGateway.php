<?php

namespace App\Contracts;

use App\Models\Invoice;

/**
 * Punto de conexión con la facturación electrónica (por ejemplo, SUNAT a
 * través de un proveedor OSE/PSE). Hoy no se envía nada: ver
 * NullTaxDocumentGateway. Para conectarla, implementa esta interfaz y
 * regístrala en AppServiceProvider.
 */
interface TaxDocumentGateway
{
    /** Se llama después de emitir un comprobante. */
    public function issued(Invoice $invoice): void;

    /** Se llama después de anular un comprobante. */
    public function voided(Invoice $invoice): void;
}
