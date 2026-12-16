{{--
    Guía aérea house (HAWB) sobre el formulario IATA de Air Waybill. Cada dato
    va en su casilla medida en pt desde la esquina superior izquierda de la
    hoja escaneada (ver App\Support\HouseAwbFormatoPreimpreso). Las variantes
    digitales llevan de fondo el formulario escaneado; Copia y Original van
    solo con los datos, para imprimir encima del papel pre-impreso.
--}}
@php
    $v = $awb['variante'];
    $pt = fn (float $valor) => $valor.'pt';
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>HAWB {{ $awb['hawb'] }}</title>
    <style>
        @page { size: {{ $awb['pagina']['ancho'] }}pt {{ $awb['pagina']['alto'] }}pt; margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans Mono', monospace; font-size: 6.8pt; font-weight: bold; color: #111; }
        .pagina { position: relative; width: {{ $awb['pagina']['ancho'] }}pt; height: {{ $awb['pagina']['alto'] }}pt; overflow: hidden; }
        .pagina + .pagina { page-break-before: always; }
        .fondo { position: absolute; top: 0; left: 0; width: {{ $awb['pagina']['ancho'] }}pt; height: {{ $awb['pagina']['alto'] }}pt; }
        .c { position: absolute; line-height: 8pt; white-space: nowrap; overflow: hidden; }
        .bloque { position: absolute; line-height: 8pt; overflow: hidden; }
        .centro { text-align: center; }
        .derecha { text-align: right; }
        .chico { font-size: 6pt; line-height: 7pt; }
        .numero { font-size: 10pt; line-height: 12pt; }
        .marca-dam {
            position: absolute; font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; font-style: italic;
            font-weight: normal; color: #9ca3af; letter-spacing: 1.2pt; white-space: nowrap;
        }
        .tapa { position: absolute; background: #fff; }
        .etiqueta { position: absolute; font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #e8742c; text-align: center; }
    </style>
</head>
<body>
    <div class="pagina">
        @if ($v['fondo'])
            <img class="fondo" src="{{ public_path('images/documentos/awb_preimpreso_anverso.jpg') }}">
        @endif

        {{-- MAWB (arriba a la izquierda) y número de HAWB (arriba a la derecha) --}}
        <div class="c numero" style="left: {{ $pt(80) }}; top: {{ $pt(18) }};">MAWB {{ $awb['mawb'] }}</div>
        <div class="c numero derecha" style="left: {{ $pt(300) }}; width: {{ $pt(217) }}; top: {{ $pt(18) }};">HAWB {{ $awb['hawb'] }}</div>

        {{-- Shipper's Name and Address --}}
        @foreach ($awb['shipper'] as $i => $renglon)
            <div class="c" style="left: {{ $pt(78) }}; width: {{ $pt(209) }}; top: {{ $pt(56 + $i * 8) }};">{{ $renglon }}</div>
        @endforeach

        {{-- Issued by --}}
        @foreach ($awb['emisor'] as $i => $renglon)
            <div class="c {{ $i === 0 ? '' : 'chico' }}" style="left: {{ $pt(320) }}; width: {{ $pt(195) }}; top: {{ $pt($i === 0 ? 61 : 63 + $i * 7) }};">{{ $renglon }}</div>
        @endforeach

        {{-- Consignee's Name and Address --}}
        @foreach ($awb['consignee'] as $i => $renglon)
            <div class="c" style="left: {{ $pt(78) }}; width: {{ $pt(209) }}; top: {{ $pt(134 + $i * 8) }};">{{ $renglon }}</div>
        @endforeach

        {{-- Issuing Carrier's Agent Name and City (agente de origen) --}}
        @foreach ($awb['agente'] as $i => $renglon)
            <div class="c chico" style="left: {{ $pt(78) }}; width: {{ $pt(209) }}; top: {{ $pt(196 + $i * 7) }};">{{ $renglon }}</div>
        @endforeach

        {{-- Accounting Information --}}
        <div class="c" style="left: {{ $pt(294) }}; width: {{ $pt(220) }}; top: {{ $pt(196) }};">{{ $awb['contabilidad'] }}</div>

        {{-- Airport of Departure / Reference Number --}}
        <div class="c" style="left: {{ $pt(80) }}; width: {{ $pt(207) }}; top: {{ $pt(265) }};">{{ $awb['aeropuerto_salida'] }}</div>
        <div class="c centro chico" style="left: {{ $pt(291) }}; width: {{ $pt(68) }}; top: {{ $pt(265) }};">{{ $awb['referencia'] }}</div>

        {{-- To / By First Carrier --}}
        <div class="c centro" style="left: {{ $pt(76) }}; width: {{ $pt(23) }}; top: {{ $pt(292) }};">{{ $awb['destino_codigo'] }}</div>
        <div class="c" style="left: {{ $pt(102) }}; width: {{ $pt(103) }}; top: {{ $pt(292) }};">{{ $awb['primer_transportista'] }}</div>

        {{-- Currency / WT-VAL y Other (PP o CO) / Declared Values --}}
        <div class="c centro" style="left: {{ $pt(290) }}; width: {{ $pt(23) }}; top: {{ $pt(292) }};">{{ $awb['moneda'] }}</div>
        @foreach ([328, 351] as $columna)
            <div class="c centro" style="left: {{ $pt($awb['wt_prepaid'] ? $columna : $columna + 11.5) }}; width: {{ $pt(11.5) }}; top: {{ $pt(292) }};">X</div>
        @endforeach
        <div class="c centro" style="left: {{ $pt(375) }}; width: {{ $pt(74) }}; top: {{ $pt(292) }};">NVD</div>
        <div class="c centro" style="left: {{ $pt(449) }}; width: {{ $pt(70) }}; top: {{ $pt(292) }};">NCV</div>

        {{-- Airport of Destination / Requested Flight-Date / Amount of Insurance --}}
        <div class="c centro" style="left: {{ $pt(76) }}; width: {{ $pt(108) }}; top: {{ $pt(316) }};">{{ $awb['aeropuerto_destino'] }}</div>
        <div class="c centro" style="left: {{ $pt(185) }}; width: {{ $pt(104) }}; top: {{ $pt(316) }};">{{ $awb['vuelo_fecha'] }}</div>
        <div class="c centro" style="left: {{ $pt(290) }}; width: {{ $pt(68) }}; top: {{ $pt(316) }};">NIL</div>

        {{-- Fila de carga --}}
        @php $filaCarga = 404; $filaTotal = 530; @endphp
        <div class="c centro" style="left: {{ $pt(76) }}; width: {{ $pt(24) }}; top: {{ $pt($filaCarga) }};">{{ $awb['piezas'] }}</div>
        <div class="c derecha" style="left: {{ $pt(100) }}; width: {{ $pt(40) }}; top: {{ $pt($filaCarga) }};">{{ $awb['peso_bruto'] }}</div>
        <div class="c centro" style="left: {{ $pt(142.6) }}; width: {{ $pt(6.5) }}; top: {{ $pt($filaCarga) }};">K</div>
        <div class="c derecha" style="left: {{ $pt(209) }}; width: {{ $pt(39) }}; top: {{ $pt($filaCarga) }};">{{ $awb['peso_cobrable'] }}</div>
        <div class="c centro" style="left: {{ $pt(309.6) }}; width: {{ $pt(72) }}; top: {{ $pt($filaCarga) }};">{{ $awb['total_flete'] }}</div>
        <div class="bloque" style="left: {{ $pt(389) }}; width: {{ $pt(129) }}; top: {{ $pt($filaCarga) }}; height: {{ $pt(120) }}; white-space: pre-line;">{{ implode("\n", $awb['naturaleza']) }}</div>

        @if ($v['marca_dam'])
            <div class="marca-dam" style="left: {{ $pt(96) }}; top: {{ $pt(470) }};">DOCUMENTO VALIDO PARA REGISTRO DE DAM</div>
        @endif

        {{-- Totales de la fila de carga --}}
        <div class="c centro" style="left: {{ $pt(76) }}; width: {{ $pt(24) }}; top: {{ $pt($filaTotal) }};">{{ $awb['piezas'] }}</div>
        <div class="c derecha" style="left: {{ $pt(100) }}; width: {{ $pt(40) }}; top: {{ $pt($filaTotal) }};">{{ $awb['peso_bruto'] }}</div>
        <div class="c centro" style="left: {{ $pt(142.6) }}; width: {{ $pt(6.5) }}; top: {{ $pt($filaTotal) }};">K</div>
        <div class="c centro" style="left: {{ $pt(309.6) }}; width: {{ $pt(72) }}; top: {{ $pt($filaTotal) }};">{{ $awb['total_flete'] }}</div>

        {{-- Weight Charge Prepaid / Collect --}}
        <div class="c centro" style="left: {{ $pt(78) }}; width: {{ $pt(82) }}; top: {{ $pt(577) }};">{{ $awb['prepaid'] }}</div>
        <div class="c centro" style="left: {{ $pt(163) }}; width: {{ $pt(82) }}; top: {{ $pt(577) }};">{{ $awb['collect'] }}</div>

        {{-- Total Prepaid / Total Collect --}}
        <div class="c centro" style="left: {{ $pt(78) }}; width: {{ $pt(82) }}; top: {{ $pt(722) }};">{{ $awb['prepaid'] }}</div>
        <div class="c centro" style="left: {{ $pt(163) }}; width: {{ $pt(82) }}; top: {{ $pt(722) }};">{{ $awb['collect'] }}</div>

        {{-- Signature of Shipper or his Agent --}}
        <div class="c centro" style="left: {{ $pt(300) }}; width: {{ $pt(170) }}; top: {{ $pt(684) }};">OPEN ACCESS BOLIVIA SRL</div>

        {{-- Firma del transportista emisor / Executed on (date) at (place) --}}
        <div class="bloque centro" style="left: {{ $pt(252) }}; width: {{ $pt(190) }}; top: {{ $pt(701) }}; height: {{ $pt(26) }};">{{ $awb['firma_transportista'] }}</div>
        <div class="c centro" style="left: {{ $pt(252) }}; width: {{ $pt(82) }}; top: {{ $pt(734) }};">{{ $awb['fecha_emision'] }}</div>
        <div class="c centro" style="left: {{ $pt(334) }}; width: {{ $pt(94) }}; top: {{ $pt(734) }};">{{ $awb['lugar_emision'] }}</div>

        @if ($v['firma'])
            <img src="{{ public_path('images/documentos/sello.png') }}" style="position: absolute; left: {{ $pt(470) }}; top: {{ $pt(704) }}; width: {{ $pt(48) }};">
            <img src="{{ public_path('images/documentos/firma.png') }}" style="position: absolute; left: {{ $pt(436) }}; top: {{ $pt(699) }}; width: {{ $pt(42) }};">
        @endif

        {{-- Leyenda de la hoja: el escaneado trae "Original 2 (for Consignee)" --}}
        @if ($v['fondo'] && $v['etiqueta'])
            <div class="tapa" style="left: {{ $pt(220) }}; top: {{ $pt(790) }}; width: {{ $pt(170) }}; height: {{ $pt(22) }};"></div>
            <div class="etiqueta" style="left: {{ $pt(220) }}; top: {{ $pt(794) }}; width: {{ $pt(170) }};">{{ $v['etiqueta'] }}</div>
        @endif
    </div>

    @if ($v['reverso'])
        <div class="pagina">
            <img class="fondo" src="{{ public_path('images/documentos/awb_preimpreso_reverso.jpg') }}">
        </div>
    @endif
</body>
</html>
