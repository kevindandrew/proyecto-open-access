<?php

namespace App\Support;

use App\Models\SolicitudTarifa;

class SolicitudTarifaRegistrador
{
    /**
     * Reglas y mensajes de la carga según el modo: obligatoria en Aéreo y en
     * Marítimo LCL (bulto por bulto o con los totales de peso y volumen),
     * porque Operaciones la necesita para pedir la tarifa afuera. Para el
     * resto no se pide.
     */
    public static function reglasCarga(?string $modo, ?string $servicio): array
    {
        return match (true) {
            $modo === 'Aereo' => [CargaAerea::reglas(true), [...CargaAerea::mensajes(), ...CargaPorTotales::mensajes()]],
            $modo === 'Maritimo' && $servicio === 'LCL' => [CargaMaritimaLcl::reglas(true), [...CargaMaritimaLcl::mensajes(), ...CargaPorTotales::mensajes()]],
            default => [[], []],
        };
    }

    public static function detalleCarga(array $data): ?array
    {
        $esAereo = $data['modo_transporte'] === 'Aereo';
        $esLcl = $data['modo_transporte'] === 'Maritimo' && ($data['tipo_servicio'] ?? null) === 'LCL';
        $porTotales = empty($data['bultos']) && ! empty($data['totales']);

        $calculado = match (true) {
            $esAereo && $porTotales => CargaAerea::calcularDesdeTotales($data['totales']),
            $esAereo => CargaAerea::calcular($data['bultos']),
            $esLcl && $porTotales => CargaMaritimaLcl::calcularDesdeTotales($data['totales']),
            $esLcl => CargaMaritimaLcl::calcular($data['bultos']),
            default => null,
        };

        return $calculado
            ? [...$calculado, 'mercancia_peligrosa' => (bool) ($data['mercancia_peligrosa'] ?? false)]
            : null;
    }

    public static function registrar(array $filtros, ?int $idCliente, ?int $idComercial, ?array $detalleCarga = null): SolicitudTarifa
    {
        // Con detalle de carga (ej. bultos de un Aéreo) cada pedido es una
        // carga distinta a cotizar afuera, así que siempre se registra aparte;
        // sin detalle, una ruta pendiente no se duplica.
        if ($detalleCarga) {
            return self::crear($filtros, $idCliente, $idComercial, $detalleCarga);
        }

        $existente = SolicitudTarifa::where('estado', 'Pendiente')
            ->where('modo_transporte', $filtros['modo_transporte'])
            ->where('tipo_servicio', $filtros['tipo_servicio'] ?? null)
            ->where('id_pol', $filtros['id_pol'] ?? null)
            ->where('id_pod', $filtros['id_pod'] ?? null)
            ->first();

        if ($existente) {
            return $existente;
        }

        return self::crear($filtros, $idCliente, $idComercial, null);
    }

    private static function crear(array $filtros, ?int $idCliente, ?int $idComercial, ?array $detalleCarga): SolicitudTarifa
    {
        return SolicitudTarifa::create([
            'id_cliente' => $idCliente,
            'id_comercial' => $idComercial,
            'modo_transporte' => $filtros['modo_transporte'],
            'tipo_servicio' => $filtros['tipo_servicio'] ?? null,
            'id_pol' => $filtros['id_pol'] ?? null,
            'id_pod' => $filtros['id_pod'] ?? null,
            'detalle_carga' => $detalleCarga,
            'estado' => 'Pendiente',
        ]);
    }
}
