<?php

namespace App\Support;

/**
 * Peso tasable de una carga aérea (fórmula IATA): por cada bulto se calcula
 * el volumen Largo x Ancho x Alto (cm) x cantidad; el peso volumétrico es el
 * volumen total / 6000 y se cobra el mayor entre ese y el peso real en báscula.
 * Mismo cálculo que calcularPesoTasable() del wizard de cotización.
 */
class CargaAerea
{
    public const DIVISOR_IATA = 6000;

    /**
     * Reglas para validar la carga que manda el wizard. En Aéreo es
     * obligatoria (sin ella Operaciones no puede pedir tarifa), ya sea bulto
     * por bulto o solo con los totales de peso y volumen.
     */
    public static function reglas(bool $obligatorios): array
    {
        return [
            'bultos' => [$obligatorios ? 'required_without:totales' : 'nullable', 'array', $obligatorios ? 'min:1' : 'min:0'],
            ...CargaPorTotales::reglas(),
            'bultos.*.descripcion' => ['nullable', 'string', 'max:100'],
            'bultos.*.cantidad' => ['required', 'integer', 'min:1'],
            'bultos.*.largo' => ['required', 'numeric', 'gt:0'],
            'bultos.*.ancho' => ['required', 'numeric', 'gt:0'],
            'bultos.*.alto' => ['required', 'numeric', 'gt:0'],
            'bultos.*.peso_real_kg' => ['required', 'numeric', 'gt:0'],
            'mercancia_peligrosa' => ['boolean'],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'bultos.required_without' => 'Para Aéreo cargá los bultos (Largo x Ancho x Alto, cantidad y peso en báscula) o el peso y volumen totales — Operaciones los necesita para cotizar.',
            'bultos.min' => 'Para Aéreo cargá al menos un bulto.',
        ];
    }

    /**
     * Detalle listo para guardar/mostrar: cada bulto con su volumen y el
     * resumen de la carga (peso real, volumen, peso volumétrico y tasable).
     */
    public static function calcular(array $bultos): array
    {
        $lineas = [];
        $pesoReal = 0.0;
        $volumenCm3 = 0.0;

        foreach (array_values($bultos) as $indice => $bulto) {
            $cantidad = (int) ($bulto['cantidad'] ?? 1);
            $volumenUnitario = (float) $bulto['largo'] * (float) $bulto['ancho'] * (float) $bulto['alto'];
            $volumenLinea = $volumenUnitario * $cantidad;

            $pesoReal += (float) $bulto['peso_real_kg'];
            $volumenCm3 += $volumenLinea;

            $lineas[] = [
                'descripcion' => filled($bulto['descripcion'] ?? null) ? $bulto['descripcion'] : 'Bulto '.($indice + 1),
                'cantidad' => $cantidad,
                'largo' => (float) $bulto['largo'],
                'ancho' => (float) $bulto['ancho'],
                'alto' => (float) $bulto['alto'],
                'peso_real_kg' => (float) $bulto['peso_real_kg'],
                'volumen_unitario_cm3' => round($volumenUnitario, 2),
                'volumen_total_cm3' => round($volumenLinea, 2),
            ];
        }

        return [
            'tipo' => 'aereo',
            'bultos' => $lineas,
            'resumen' => self::resumen(array_sum(array_column($lineas, 'cantidad')), $pesoReal, $volumenCm3),
        ];
    }

    /**
     * Mismo resumen, pero cuando el Comercial solo tiene el peso real y el
     * volumen totales (sin medidas por bulto): el volumen en m³ se pasa a
     * cm³ y se aplica igual la fórmula IATA.
     */
    public static function calcularDesdeTotales(array $totales): array
    {
        $cantidad = filled($totales['cantidad_bultos'] ?? null) ? (int) $totales['cantidad_bultos'] : null;

        return [
            'tipo' => 'aereo',
            'por_totales' => true,
            'bultos' => [],
            'resumen' => self::resumen($cantidad, (float) $totales['peso_real_kg'], (float) $totales['volumen_m3'] * 1_000_000),
        ];
    }

    private static function resumen(?int $cantidadBultos, float $pesoReal, float $volumenCm3): array
    {
        $pesoVolumetrico = $volumenCm3 / self::DIVISOR_IATA;

        return [
            'cantidad_bultos' => $cantidadBultos,
            'peso_real_kg' => round($pesoReal, 2),
            'volumen_total_cm3' => round($volumenCm3, 2),
            'volumen_total_m3' => round($volumenCm3 / 1_000_000, 3),
            'peso_volumetrico_kg' => round($pesoVolumetrico, 2),
            'peso_tasable_kg' => round(max($pesoReal, $pesoVolumetrico), 2),
        ];
    }
}
