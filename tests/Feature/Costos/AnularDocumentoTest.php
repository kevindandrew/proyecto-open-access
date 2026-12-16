<?php

use App\Models\DocumentoLiquidacion;
use App\Support\ResultadoOperacionPdfDatos;

function embarqueParaAnular(): array
{
    $gerente = crearEmpleado('Gerente Operativo');
    $cliente = crearCliente();
    $embarque = crearEmbarque(['id_cliente' => $cliente->id_cliente]);

    $costo = $embarque->costos()->create([
        'concepto' => 'Ocean Freight',
        'costo_compra' => 800,
        'costo_venta' => 1000,
        'moneda' => 'USD',
    ]);

    return compact('gerente', 'cliente', 'embarque', 'costo');
}

function emitirNotaCobranza($test, array $ctx)
{
    return $test->actingAs($ctx['gerente']->user)->post(
        route('gerente-operativo.documentos-liquidacion.store', $ctx['embarque']->id_embarque),
        [
            'tipo' => 'nota_cobranza',
            'destinatario' => 'cliente',
            'lineas' => [['tipo_origen' => 'costo', 'id_origen' => $ctx['costo']->id_costo]],
        ],
    );
}

test('anular una nota de cobranza la marca como anulada y libera sus lineas para volver a cobrarlas', function () {
    $ctx = embarqueParaAnular();

    emitirNotaCobranza($this, $ctx)->assertSessionHasNoErrors();
    $nota = DocumentoLiquidacion::where('id_embarque', $ctx['embarque']->id_embarque)->firstOrFail();

    // Mientras está vigente, la misma línea no se puede cobrar dos veces.
    emitirNotaCobranza($this, $ctx)->assertSessionHasErrors('lineas');

    $this->patch(route('gerente-operativo.documentos-liquidacion.anular', $nota->id_documento), [
        'motivo_anulacion' => 'Monto equivocado',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $nota->refresh();
    expect($nota->estaAnulado())->toBeTrue()
        ->and($nota->motivo_anulacion)->toBe('Monto equivocado')
        ->and($nota->id_empleado_anulador)->toBe($ctx['gerente']->id_empleado);

    // Anulada, la línea queda libre y la nueva nota lleva el número siguiente.
    emitirNotaCobranza($this, $ctx)->assertSessionHasNoErrors();
    $nueva = DocumentoLiquidacion::where('id_embarque', $ctx['embarque']->id_embarque)
        ->where('id_documento', '!=', $nota->id_documento)->firstOrFail();
    expect($nueva->numero)->not->toBe($nota->numero);

    // En el Resultado de Operación solo cuenta la vigente.
    $resultado = ResultadoOperacionPdfDatos::para($ctx['embarque']->fresh());
    expect(collect($resultado['ingresos'])->pluck('numero')->all())->toBe([$nueva->numero]);
});

test('anular pide motivo y no se puede anular dos veces', function () {
    $ctx = embarqueParaAnular();
    emitirNotaCobranza($this, $ctx);
    $nota = DocumentoLiquidacion::where('id_embarque', $ctx['embarque']->id_embarque)->firstOrFail();
    $ruta = route('gerente-operativo.documentos-liquidacion.anular', $nota->id_documento);

    $this->patch($ruta, ['motivo_anulacion' => ''])->assertSessionHasErrors('motivo_anulacion');

    $this->patch($ruta, ['motivo_anulacion' => 'Duplicada'])->assertSessionHasNoErrors();
    $this->patch($ruta, ['motivo_anulacion' => 'Otra vez'])->assertSessionHasErrors('motivo_anulacion');

    expect($nota->fresh()->motivo_anulacion)->toBe('Duplicada');
});

test('no se puede anular con la liquidacion cerrada ni anular documentos de pago', function () {
    $ctx = embarqueParaAnular();
    emitirNotaCobranza($this, $ctx);
    $nota = DocumentoLiquidacion::where('id_embarque', $ctx['embarque']->id_embarque)->firstOrFail();

    $pago = DocumentoLiquidacion::create([
        'id_embarque' => $ctx['embarque']->id_embarque,
        'tipo' => 'orden_pago',
        'numero' => 'OP-999999',
        'moneda' => 'USD',
        'monto' => 800,
        'fecha' => now(),
    ]);
    $this->patch(route('gerente-operativo.documentos-liquidacion.anular', $pago->id_documento), ['motivo_anulacion' => 'x'])
        ->assertForbidden();

    $ctx['embarque']->update(['liquidacion_cerrada_en' => now()]);
    $this->patch(route('gerente-operativo.documentos-liquidacion.anular', $nota->id_documento), ['motivo_anulacion' => 'x'])
        ->assertForbidden();

    expect($nota->fresh()->estaAnulado())->toBeFalse();
});

test('el PDF de un documento anulado lleva la marca ANULADO y el motivo', function () {
    $ctx = embarqueParaAnular();
    emitirNotaCobranza($this, $ctx);
    $nota = DocumentoLiquidacion::where('id_embarque', $ctx['embarque']->id_embarque)->firstOrFail();
    $nota->update(['anulado_en' => now(), 'motivo_anulacion' => 'Cliente equivocado']);

    $html = view('pdf.liquidacion.documento_cobro', [
        ...\App\Support\DocumentoLiquidacionPdfDatos::para($nota->fresh()),
        'generadoEn' => 'hoy',
    ])->render();

    expect($html)->toContain('DOCUMENTO ANULADO')->toContain('Cliente equivocado');

    $this->get(route('gerente-operativo.documentos-liquidacion.pdf', $nota->id_documento))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
