<?php

use App\Models\ConceptoCostoExtra;

test('los conceptos de gastos de destino salen de los costos extra activos de configuracion', function () {
    $gerente = crearEmpleado('Gerente Operativo');
    $embarque = crearEmbarque(['id_cliente' => crearCliente()->id_cliente]);

    ConceptoCostoExtra::create(['nombre' => 'TERMINAL HANDLING DESTINATION', 'activo' => true]);
    ConceptoCostoExtra::create(['nombre' => 'DESCONSOLIDACION', 'activo' => true]);
    ConceptoCostoExtra::create(['nombre' => 'CONCEPTO VIEJO', 'activo' => false]);

    $this->actingAs($gerente->user)
        ->get(route('gerente-operativo.embarques.gastos.index', $embarque->id_embarque))
        ->assertInertia(fn ($pagina) => $pagina
            ->where('conceptosGasto', ['DESCONSOLIDACION', 'TERMINAL HANDLING DESTINATION']));

    // Un nombre de más de 20 caracteres (antes no entraba en la columna).
    $this->post(route('gerente-operativo.embarques.gastos.store', $embarque->id_embarque), [
        'concepto' => 'TERMINAL HANDLING DESTINATION',
        'monto' => 150,
        'moneda' => 'USD',
    ])->assertSessionHasNoErrors();

    expect($embarque->gastosDestino()->first()->concepto)->toBe('TERMINAL HANDLING DESTINATION');
});

test('no se aceptan conceptos inactivos ni fuera de la lista de costos extra', function () {
    $gerente = crearEmpleado('Gerente Operativo');
    $embarque = crearEmbarque(['id_cliente' => crearCliente()->id_cliente]);
    ConceptoCostoExtra::create(['nombre' => 'CONCEPTO VIEJO', 'activo' => false]);

    $this->actingAs($gerente->user);

    foreach (['CONCEPTO VIEJO', 'Arancel', 'Cualquier cosa'] as $concepto) {
        $this->post(route('gerente-operativo.embarques.gastos.store', $embarque->id_embarque), [
            'concepto' => $concepto,
            'monto' => 10,
            'moneda' => 'USD',
        ])->assertSessionHasErrors('concepto');
    }

    expect($embarque->gastosDestino()->count())->toBe(0);
});
