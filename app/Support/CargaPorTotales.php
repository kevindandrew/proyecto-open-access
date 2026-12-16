<?php

namespace App\Support;

/**
 * Alternativa a cargar bulto por bulto en Aéreo / LCL: el Comercial informa
 * solo el peso real total (kg), el volumen total (m³) y, si lo sabe, cuántos
 * bultos son. Con eso alcanza para el peso tasable (Aéreo) o la carga a
 * cobrar Ton/CBM (LCL) — ver calcularDesdeTotales() en CargaAerea y
 * CargaMaritimaLcl.
 */
class CargaPorTotales
{
    public static function reglas(): array
    {
        return [
            'totales' => ['nullable', 'array'],
            'totales.peso_real_kg' => ['required_with:totales', 'numeric', 'gt:0'],
            'totales.volumen_m3' => ['required_with:totales', 'numeric', 'gt:0'],
            'totales.cantidad_bultos' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'totales.peso_real_kg.required_with' => 'Ingresá el peso real total (kg).',
            'totales.peso_real_kg.gt' => 'El peso real total tiene que ser mayor a 0.',
            'totales.volumen_m3.required_with' => 'Ingresá el volumen total (cbm).',
            'totales.volumen_m3.gt' => 'El volumen total tiene que ser mayor a 0.',
        ];
    }
}
