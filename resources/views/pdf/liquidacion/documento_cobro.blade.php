<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $documento['etiqueta'] }} {{ $documento['numero'] }}</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 20px; color: #042753; margin: 0; }
        .encabezado { width: 100%; margin-bottom: 12px; border-bottom: 3px solid #71BFA6; padding-bottom: 10px; }
        .encabezado td { vertical-align: top; }
        .titulo-doc { text-align: right; }
        .titulo-doc h2 { font-size: 18px; color: #042753; margin: 0 0 4px; }
        table.numero { border: 1px solid #d1d5db; border-collapse: collapse; margin-left: auto; }
        table.numero td { padding: 3px 8px; border: 1px solid #d1d5db; }
        table.numero td.etiqueta { color: #6b7280; background-color: #f3f4f6; font-weight: bold; }

        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.datos td { padding: 5px 6px; border: 1px solid #e5e7eb; }
        table.datos td.etiqueta { color: #6b7280; font-size: 9px; text-transform: uppercase; background-color: #f9fafb; width: 16%; }
        table.datos td.valor { color: #042753; font-weight: bold; }

        .bloque-titulo { background-color: #042753; color: #fff; padding: 4px 8px; font-size: 10px; font-weight: bold; text-transform: uppercase; }

        table.lineas { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table.lineas th, table.lineas td { border: 1px solid #d1d5db; padding: 6px 8px; }
        table.lineas th { background-color: #042753; color: #fff; text-align: left; font-size: 10px; text-transform: uppercase; }
        table.lineas td.derecha, table.lineas th.derecha { text-align: right; }
        table.lineas tbody tr:nth-child(even) { background-color: #f9fafb; }

        table.totales { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.totales td { padding: 4px 8px; }
        table.totales td.caja { border: 1px solid #d1d5db; }
        table.totales td.caja-etiqueta { background-color: #71BFA6; color: #042753; font-weight: bold; text-align: center; }
        table.totales td.caja-valor { text-align: right; font-weight: bold; font-size: 13px; color: #042753; }

        .son { margin-top: 8px; font-style: italic; }
        .disclaimer { margin-top: 18px; font-size: 9px; line-height: 1.5; color: #4b5563; }
        .disclaimer p { margin: 0 0 4px; }
        .footer { margin-top: 30px; font-size: 9px; color: #9ca3af; text-align: center; }
        .sello-anulado {
            position: fixed; top: 38%; left: 8%; width: 84%; text-align: center;
            font-size: 90px; font-weight: bold; color: #dc2626; opacity: 0.18;
            transform: rotate(-30deg); letter-spacing: 12px;
        }
        .aviso-anulado {
            margin: 0 0 10px; padding: 6px 8px; border: 1px solid #dc2626; color: #b91c1c;
            font-size: 10px;
        }
    </style>
</head>
<body>
    @if ($documento['anulado'] ?? false)
        <div class="sello-anulado">ANULADO</div>
        <div class="aviso-anulado">
            <strong>DOCUMENTO ANULADO</strong> el {{ $documento['anulado_en'] }}{{ $documento['motivo_anulacion'] ? ' — Motivo: '.$documento['motivo_anulacion'] : '' }}
        </div>
    @endif
    <table class="encabezado">
        <tr>
            <td style="width: 45%;">
                <img src="{{ public_path('images/logoOpenAccess.png') }}" style="height: 45px;">
            </td>
            <td class="titulo-doc">
                <h2>{{ strtoupper($documento['etiqueta']) }}</h2>
                <table class="numero">
                    <tr>
                        <td class="etiqueta">N°</td>
                        <td>{{ $documento['numero'] }}</td>
                    </tr>
                    <tr>
                        <td class="etiqueta">Fecha</td>
                        <td>{{ $documento['fecha'] }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td class="etiqueta">Ref. / File</td>
            <td class="valor">{{ $embarque['numero_file'] }}</td>
            <td class="etiqueta">Shipper</td>
            <td class="valor" colspan="3">{{ $embarque['shipper_nombre'] ?: '—' }}</td>
        </tr>
        <tr>
            <td class="etiqueta">Consignee</td>
            <td class="valor" colspan="5">{{ $embarque['consignatario'] ?? '—' }}</td>
        </tr>
        <tr>
            <td class="etiqueta">HBL - HAWB</td>
            <td class="valor">{{ $embarque['hbl'] ?: '—' }}</td>
            <td class="etiqueta">MBL - MAWB</td>
            <td class="valor" colspan="3">{{ $embarque['mbl'] ?: '—' }}</td>
        </tr>
        <tr>
            <td class="etiqueta">POL</td>
            <td class="valor">{{ $embarque['pol'] ?? '—' }}</td>
            <td class="etiqueta">POD</td>
            <td class="valor" colspan="3">{{ $embarque['pod'] ?? '—' }}</td>
        </tr>
        <tr>
            <td class="etiqueta">Unit</td>
            <td class="valor">{{ $embarque['unidades'] ?? '—' }}</td>
            <td class="etiqueta">ETA</td>
            <td class="valor" colspan="3">{{ $embarque['eta'] ?? '—' }}</td>
        </tr>
    </table>

    @php $encabezadoCliente = $documento['encabezadoCliente'] ?? false; @endphp
    <div class="bloque-titulo">{{ $encabezadoCliente ? 'Cliente / Client' : 'Facturar a / Bill to' }}</div>
    <table class="datos">
        <tr>
            <td class="valor" colspan="2" style="font-size: 13px;">{{ $contraparte['nombre'] ?? '—' }}</td>
        </tr>
        @unless ($encabezadoCliente)
            <tr>
                <td class="etiqueta">NIT</td>
                <td class="valor">{{ $contraparte['nit'] ?: '—' }}</td>
            </tr>
        @endunless
        <tr>
            <td class="etiqueta">Dirección</td>
            <td class="valor">{{ $contraparte['direccion'] ?: '—' }}</td>
        </tr>
        @if ($encabezadoCliente)
            <tr>
                <td class="etiqueta">Ciudad</td>
                <td class="valor">{{ $contraparte['ciudad'] ?: '—' }}</td>
            </tr>
        @endif
    </table>

    <table class="lineas">
        <thead>
            <tr>
                <th style="width: 10%;">Cant / Qty</th>
                <th>Concepto / Description</th>
                <th class="derecha" style="width: 16%;">Unit</th>
                <th class="derecha" style="width: 16%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lineas as $linea)
                <tr>
                    <td>{{ rtrim(rtrim(number_format($linea['cantidad'], 2, '.', ''), '0'), '.') }}</td>
                    <td>{{ $linea['descripcion'] }}</td>
                    <td class="derecha">{{ number_format($linea['precio_unitario'], 2) }}</td>
                    <td class="derecha">{{ number_format($linea['monto'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="datos">
        <tr>
            <td class="etiqueta" style="width: 20%;">Condición de Pago</td>
            <td class="valor">{{ $documento['condicion_pago'] ?? 'Al Contado' }}</td>
            @if ($documento['tipo_cambio'])
                <td class="etiqueta" style="width: 10%;">T/C</td>
                <td class="valor">{{ number_format($documento['tipo_cambio'], 2) }}</td>
            @endif
        </tr>
    </table>

    <table class="totales">
        <tr>
            <td style="width: 70%;"></td>
            <td class="caja caja-etiqueta" style="width: 15%;">Total {{ $documento['moneda'] }}</td>
            <td class="caja caja-valor" style="width: 15%;">{{ number_format($documento['monto'], 2) }}</td>
        </tr>
    </table>

    <p class="son"><strong>SON:</strong> {{ $documento['monto_en_letras'] }}</p>

    @if ($documento['observaciones'])
        <p style="margin-top: 8px;"><strong>Observaciones:</strong> {{ $documento['observaciones'] }}</p>
    @endif

    @if ($documento['llevaDisclaimer'])
        <div class="disclaimer">
            <p>1.- {{ $documento['leyendaMoneda'] }}</p>
            <p>2.- El Cliente declara estar de acuerdo con el monto y las condiciones de pago que se señalan en este documento. En caso de existir una observación con relación al monto, esta deberá ser comunicada en un lapso de cinco días, caso contrario se dará por aceptados.</p>
            <p>3.- En caso de incumplimiento del pago el cliente autoriza a OPEN ACCESS BOLIVIA SRL a disponer de una parte o la totalidad de la mercadería transportada, de modo tal que cubra el monto de este documento y/o cualquier otro costo adicional que nos fuera imputado.</p>
            <p>4.- OPEN ACCESS BOLIVIA SRL actúa únicamente como intermediario en la comercialización del transporte de contenedores, por lo tanto no es responsable por el contenido, medidas, cantidad y condiciones de la mercadería en los mismos. Se recomienda al importador asegurar su carga, caso contrario toda responsabilidad por discrepancia deberán ser atendidas únicamente por la línea dueña de equipos y naves y/o el embarcador (proveedor) en origen.</p>
            <p>5.- La firma o sello de recepción de este documento implica el conocimiento y aceptación de los puntos señalados en el mismo.</p>
        </div>
    @endif

    <div class="footer">
        Documento generado por el sistema de Open Access Bolivia S.R.L. el {{ $generadoEn }}.
    </div>
</body>
</html>
