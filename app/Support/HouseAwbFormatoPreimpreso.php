<?php

namespace App\Support;

use App\Models\HouseBl;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

/**
 * Arma los textos de la guía aérea house (HAWB) sobre el formulario IATA de
 * Air Waybill (public/images/documentos/awb_preimpreso_*.jpg, escaneado del
 * pre-impreso en blanco). Es el equivalente aéreo de HouseBlFormatoPreimpreso
 * y tiene las mismas variantes:
 *
 *  - dam:              digital, sobre el formulario escaneado, con la marca
 *                      "DOCUMENTO VALIDO PARA REGISTRO DE DAM" y fletes AS AGREED.
 *  - copia / original: solo los datos, para imprimir encima del papel
 *                      pre-impreso (cada hoja del juego ya trae su leyenda).
 *  - original_digital: digital, sobre el formulario escaneado (anverso y
 *                      reverso), con firma y sello.
 *  - consulta:         copia digital de solo lectura (Comercial / Operativo).
 */
class HouseAwbFormatoPreimpreso
{
    // Tamaño de la hoja escaneada del formulario (pt). Todas las posiciones
    // de la vista se miden desde su esquina superior izquierda, y Copia /
    // Original usan el mismo tamaño para caer sobre el papel pre-impreso.
    public const PAGINA = [588.96, 835.92];

    private const VARIANTES = [
        'dam' => ['fondo' => true, 'reverso' => false, 'firma' => false, 'marca_dam' => true, 'etiqueta' => null, 'fletes_as_agreed' => true],
        'copia' => ['fondo' => false, 'reverso' => false, 'firma' => false, 'marca_dam' => false, 'etiqueta' => null, 'fletes_as_agreed' => false],
        'original' => ['fondo' => false, 'reverso' => false, 'firma' => false, 'marca_dam' => false, 'etiqueta' => null, 'fletes_as_agreed' => false],
        'original_digital' => ['fondo' => true, 'reverso' => true, 'firma' => true, 'marca_dam' => false, 'etiqueta' => null, 'fletes_as_agreed' => false],
        // El escaneado dice "Original 2 (for Consignee)": la consulta lo tapa.
        'consulta' => ['fondo' => true, 'reverso' => false, 'firma' => false, 'marca_dam' => false, 'etiqueta' => 'Copy (Non Negotiable)', 'fletes_as_agreed' => false],
    ];

    public const EMISOR = [
        'OPEN ACCESS BOLIVIA SRL',
        'AV ARCE No 2631 EDIF MULTICINE PISO 8 OF 802',
        'TELEFONO 591 22912411',
        'LA PAZ BOLIVIA',
    ];

    public static function pdf(HouseBl $house, string $tipo): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('pdf.house_awb_preimpreso', [
            'awb' => self::para($house, HouseBlPdfDatos::para($house), $tipo),
        ])->setOption('isFontSubsettingEnabled', true);
    }

    public static function para(HouseBl $house, array $datos, string $tipo): array
    {
        $variante = self::VARIANTES[$tipo] ?? self::VARIANTES['dam'];
        $embarque = $datos['embarque'];
        $modelo = $house->embarque;
        $modelo->loadMissing(['pol', 'pod', 'agenteOrigen']);

        $agente = $modelo->agenteOrigen;
        $aerolinea = self::mayus($embarque['naviera_aerolinea']);

        // Carga: si el house tiene líneas asignadas con su porción de peso /
        // descripción se usan esas; si no, los datos de carga del embarque
        // (Información de Carga: piezas, peso bruto, peso cobrable).
        $pesoLineas = array_sum(array_map(fn ($c) => (float) ($c['peso_kg'] ?? 0), $datos['contenedores']));
        $volumenLineas = array_sum(array_map(fn ($c) => (float) ($c['volumen_cbm'] ?? 0), $datos['contenedores']));
        $pesoBruto = $pesoLineas > 0 ? $pesoLineas : (float) ($modelo->peso_bruto ?? $modelo->peso_kg ?? 0);
        $pesoCobrable = (float) ($modelo->peso_cobrable ?? 0) ?: $pesoBruto;
        $volumen = $volumenLineas > 0 ? $volumenLineas : (float) ($modelo->volumen_cbm ?? 0);

        $descripciones = array_values(array_filter(array_map(
            fn ($c) => self::mayus($c['descripcion_mercancia'] ?? null),
            $datos['contenedores'],
        )));
        $naturaleza = $descripciones ?: array_filter([self::mayus($modelo->naturaleza_mercancia)]);

        [$prepaid, $collect] = self::fletes($datos, $variante['fletes_as_agreed']);
        $condicion = $datos['house']['condicion_pago'] ?? 'Collect';

        return [
            'variante' => $variante,
            'pagina' => ['ancho' => self::PAGINA[0], 'alto' => self::PAGINA[1]],
            'mawb' => $embarque['mbl'] ?: '—',
            'hawb' => $datos['house']['numero_hbl'],
            'shipper' => self::renglones([self::mayus($embarque['shipper_nombre']), self::mayus($embarque['shipper_direccion'])], 5),
            'consignee' => self::renglones([
                self::mayus($embarque['consignatario_nombre']),
                $embarque['consignatario_nit'] ? 'NIT '.$embarque['consignatario_nit'] : null,
                self::mayus($embarque['consignatario_direccion']),
                $embarque['consignatario_celular'] ? 'TEL '.$embarque['consignatario_celular'] : null,
            ], 6),
            'emisor' => self::EMISOR,
            'agente' => self::renglones([
                self::mayus($agente?->nombre),
                self::mayus($agente?->direccion1),
                self::mayus(implode(', ', array_filter([$agente?->ciudad, $agente?->pais]))),
                $agente?->telefono ? 'PHONE '.$agente->telefono : null,
            ], 4),
            'contabilidad' => 'FREIGHT '.$datos['house']['condicion_pago_resumen'],
            'referencia' => $embarque['numero_file'],
            'aeropuerto_salida' => self::aeropuerto($modelo->pol),
            'aeropuerto_destino' => self::aeropuerto($modelo->pod),
            'destino_codigo' => $modelo->pod?->codigo,
            'primer_transportista' => $aerolinea,
            'vuelo_fecha' => trim(implode(' ', array_filter([
                self::mayus($modelo->viaje),
                $modelo->etd ? mb_strtoupper($modelo->etd->locale('en')->format('d/M')) : null,
            ]))),
            'moneda' => 'USD',
            'wt_prepaid' => $condicion === 'Prepaid',
            'piezas' => $modelo->nro_piezas ?: '',
            'peso_bruto' => $pesoBruto > 0 ? self::numero($pesoBruto) : '',
            'peso_cobrable' => $pesoCobrable > 0 ? self::numero($pesoCobrable) : '',
            'total_flete' => $prepaid ?: $collect,
            'naturaleza' => array_values([
                ...$naturaleza,
                ...($volumen > 0 ? ['VOL: '.self::numero($volumen).' CBM'] : []),
            ]),
            'prepaid' => $prepaid,
            'collect' => $collect,
            'firma_transportista' => 'OPEN ACCESS BOLIVIA SRL'.($aerolinea ? " AS AGENT OF THE CARRIER {$aerolinea}" : ''),
            'fecha_emision' => $datos['house']['fecha_emision']
                ? mb_strtoupper(Carbon::parse($datos['house']['fecha_emision'])->locale('en')->format('d-M-Y'))
                : '',
            'lugar_emision' => self::mayus($embarque['pol']) ?: '',
        ];
    }

    /**
     * Monto del flete en la columna Prepaid o Collect según la condición de
     * pago (mismo criterio que el HBL: total numérico si se puede sumar, si
     * no "AS AGREED").
     */
    private static function fletes(array $datos, bool $asAgreed): array
    {
        // Un house aéreo puede no tener líneas asignadas: entonces manda la
        // condición y el valor de flete del propio house.
        $sinLineas = $datos['contenedores'] === [];
        $condiciones = $sinLineas
            ? collect([$datos['house']['condicion_pago'] ?? 'Collect'])
            : collect($datos['contenedores'])->pluck('condicion_pago');

        $monto = function (string $condicion, ?string $total) use ($asAgreed, $condiciones, $sinLineas, $datos) {
            if (! $condiciones->contains($condicion)) {
                return '';
            }

            // monto(null) ya devuelve "AS AGREED".
            return $asAgreed
                ? 'AS AGREED'
                : self::monto($sinLineas ? $datos['house']['flete_valor_texto'] : $total);
        };

        return [
            $monto('Prepaid', $datos['totalFletePrepaid'] ?? null),
            $monto('Collect', $datos['totalFleteCollect'] ?? null),
        ];
    }

    /** "ESTADOS UNIDOS - MIA", como en la guía. */
    private static function aeropuerto($puerto): string
    {
        if (! $puerto) {
            return '';
        }

        return mb_strtoupper(implode(' - ', array_filter([$puerto->pais, $puerto->codigo])));
    }

    // Caracteres por renglón que entran en los recuadros de Shipper /
    // Consignee / Agente (más angostos que en el HBL).
    private const CARACTERES_POR_RENGLON = 52;

    private static function renglones(array $textos, int $maximo): array
    {
        $renglones = [];

        foreach (array_filter($textos) as $texto) {
            foreach (explode("\n", wordwrap($texto, self::CARACTERES_POR_RENGLON, "\n", true)) as $renglon) {
                $renglones[] = trim($renglon);
            }
        }

        return array_slice($renglones, 0, $maximo);
    }

    private static function mayus(?string $texto): ?string
    {
        return HouseBlFormatoPreimpreso::mayus($texto);
    }

    private static function numero(mixed $valor): string
    {
        return HouseBlFormatoPreimpreso::numero($valor);
    }

    private static function monto(?string $valor): string
    {
        return HouseBlFormatoPreimpreso::monto($valor);
    }
}
