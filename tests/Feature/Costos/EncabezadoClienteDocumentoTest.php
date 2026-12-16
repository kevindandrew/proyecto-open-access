<?php

use App\Models\Ciudad;
use App\Models\DocumentoLiquidacion;
use App\Support\DocumentoLiquidacionPdfDatos;

function documentoCobroDePrueba(string $tipo): DocumentoLiquidacion
{
    $ciudad = Ciudad::firstOrCreate(['cod_ciudad' => 'LP'], ['nombre_ciudad' => 'La Paz']);
    $cliente = crearCliente([
        'razon_social' => 'PROMOTORA DE EVENTOS SA PROESA',
        'nit' => '1006843022',
        'direccion' => 'Av. Arce 2631',
        'id_ciudad' => $ciudad->cod_ciudad,
    ]);
    $embarque = crearEmbarque(['id_cliente' => $cliente->id_cliente]);

    return DocumentoLiquidacion::create([
        'id_embarque' => $embarque->id_embarque,
        'tipo' => $tipo,
        'numero' => strtoupper($tipo).'-0001',
        'id_cliente' => $cliente->id_cliente,
        'destinatario_nombre' => $cliente->razon_social,
        'destinatario_nit' => $cliente->nit,
        'destinatario_direccion' => $cliente->direccion,
        'moneda' => 'USD',
        'monto' => 100,
        'fecha' => now(),
    ]);
}

function htmlDocumentoCobro(DocumentoLiquidacion $documento): string
{
    return view('pdf.liquidacion.documento_cobro', [
        ...DocumentoLiquidacionPdfDatos::para($documento),
        'generadoEn' => 'hoy',
    ])->render();
}

test('nota de cobranza y nota de reembolso muestran Cliente / Client con direccion y ciudad, sin NIT', function (string $tipo) {
    $html = htmlDocumentoCobro(documentoCobroDePrueba($tipo));

    expect($html)->toContain('Cliente / Client')
        ->not->toContain('Facturar a / Bill to')
        ->not->toContain('1006843022')
        ->toContain('Av. Arce 2631')
        ->toContain('La Paz');
})->with(['nota_cobranza', 'nota_reembolso']);

test('los demas documentos de cobro siguen con Facturar a / Bill to y NIT', function () {
    $html = htmlDocumentoCobro(documentoCobroDePrueba('invoice'));

    expect($html)->toContain('Facturar a / Bill to')
        ->toContain('1006843022')
        ->not->toContain('Cliente / Client');
});
