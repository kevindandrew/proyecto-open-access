<?php

// Caso real del cliente: contenedores FCL con dos precintos en el campo
// sello. Con el límite de 20 caracteres el guardado fallaba sin que se viera
// el error, el contenedor quedaba vacío y el house no traía sus datos.

test('un contenedor con dos precintos se guarda y el house ve sus datos', function () {
    $gerente = crearEmpleado('Gerente Operativo');
    $embarque = crearEmbarque(['id_cliente' => crearCliente()->id_cliente]);
    $contenedor = $embarque->contenedores()->create(['tipo_contenedor' => '40 HC', 'cantidad' => 1]);

    $this->actingAs($gerente->user)
        ->patch(route('gerente-operativo.contenedores.update', $contenedor->id_item), [
            'tipo_contenedor' => '40 HC',
            'numero_contenedor' => 'HLXU8385404',
            'numero_sello' => 'A2149717 / HLK4239134',
            'peso_kg' => '24001.25',
            'descripcion_mercancia' => "BARRA DETERGENTE EL MACHO ALOE 220 G X 50 U\nF001-001-000058234 HS CODE: 340220",
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $contenedor->refresh();

    expect($contenedor->numero_contenedor)->toBe('HLXU8385404')
        ->and($contenedor->numero_sello)->toBe('A2149717 / HLK4239134')
        ->and((float) $contenedor->peso_kg)->toBe(24001.25);

    $house = $embarque->houseBls()->create(['numero_hbl' => 'TEST-HBL-SELLO', 'condicion_pago' => 'Collect']);
    $house->contenedores()->sync([$contenedor->id_item]);

    $datos = \App\Support\HouseBlPdfDatos::para($house->fresh());

    expect($datos['contenedores'][0]['numero_sello'])->toBe('A2149717 / HLK4239134')
        ->and((float) $datos['contenedores'][0]['peso_kg'])->toBe(24001.25);
});

test('un sello demasiado largo devuelve un error visible en espanol', function () {
    $gerente = crearEmpleado('Gerente Operativo');
    $embarque = crearEmbarque(['id_cliente' => crearCliente()->id_cliente]);
    $contenedor = $embarque->contenedores()->create(['tipo_contenedor' => '40 HC', 'cantidad' => 1]);

    $this->actingAs($gerente->user)
        ->patch(route('gerente-operativo.contenedores.update', $contenedor->id_item), [
            'numero_sello' => str_repeat('X', 101),
        ])
        ->assertSessionHasErrors(['numero_sello' => 'El número de sello no puede tener más de 100 caracteres.']);
});
