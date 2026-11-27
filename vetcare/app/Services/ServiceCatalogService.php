<?php

namespace App\Services;

use App\Models\Service;

/**
 * Reglas del catálogo de servicios que ofrece la clínica.
 */
class ServiceCatalogService
{
    /**
     * Elimina el servicio. Si ya tiene citas, se desactiva en lugar de
     * borrarse para no romper el historial.
     *
     * @return bool true si se eliminó; false si solo se desactivó
     */
    public function remove(Service $service): bool
    {
        if ($service->appointments()->exists()) {
            $service->update(['active' => false]);

            return false;
        }

        $service->delete();

        return true;
    }
}
