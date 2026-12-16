<?php

use App\Support\SolicitudTarifaRegistrador;
use Illuminate\Support\Facades\Validator;

function validarCarga(string $modo, ?string $servicio, array $carga): \Illuminate\Validation\Validator
{
    [$reglas, $mensajes] = SolicitudTarifaRegistrador::reglasCarga($modo, $servicio);

    return Validator::make($carga, $reglas, $mensajes);
}

test('aereo acepta solo los totales y calcula el peso tasable con IATA / 6000', function () {
    $data = ['modo_transporte' => 'Aereo', 'totales' => ['peso_real_kg' => 315, 'volumen_m3' => 1.56, 'cantidad_bultos' => null]];

    expect(validarCarga('Aereo', null, $data)->passes())->toBeTrue();

    $detalle = SolicitudTarifaRegistrador::detalleCarga($data);

    // 1.56 cbm = 1.560.000 cm³ / 6000 = 260 kg volumétrico < 315 kg reales.
    expect($detalle['tipo'])->toBe('aereo')
        ->and($detalle['por_totales'])->toBeTrue()
        ->and($detalle['bultos'])->toBe([])
        ->and($detalle['resumen']['peso_volumetrico_kg'])->toEqual(260)
        ->and($detalle['resumen']['peso_tasable_kg'])->toEqual(315)
        ->and($detalle['resumen']['cantidad_bultos'])->toBeNull();
});

test('aereo por totales cobra el volumetrico cuando es mayor al peso real', function () {
    $detalle = SolicitudTarifaRegistrador::detalleCarga([
        'modo_transporte' => 'Aereo',
        'totales' => ['peso_real_kg' => 100, 'volumen_m3' => 1.2, 'cantidad_bultos' => 4],
    ]);

    expect($detalle['resumen']['peso_tasable_kg'])->toEqual(200)
        ->and($detalle['resumen']['cantidad_bultos'])->toBe(4);
});

test('lcl acepta solo los totales y aplica la regla Ton/CBM con minimo 1', function () {
    $data = ['modo_transporte' => 'Maritimo', 'tipo_servicio' => 'LCL', 'totales' => ['peso_real_kg' => 2500, 'volumen_m3' => 1.8]];

    expect(validarCarga('Maritimo', 'LCL', $data)->passes())->toBeTrue();

    $resumen = SolicitudTarifaRegistrador::detalleCarga($data)['resumen'];

    expect($resumen['carga_a_cobrar'])->toEqual(2.5)
        ->and($resumen['cobra_por'])->toBe('Ton');

    $chica = SolicitudTarifaRegistrador::detalleCarga([...$data, 'totales' => ['peso_real_kg' => 200, 'volumen_m3' => 0.4]]);
    expect($chica['resumen']['carga_a_cobrar'])->toEqual(1);
});

test('sin bultos ni totales la carga sigue siendo obligatoria en aereo y lcl', function () {
    expect(validarCarga('Aereo', null, [])->fails())->toBeTrue()
        ->and(validarCarga('Maritimo', 'LCL', [])->fails())->toBeTrue();
});

test('los totales necesitan peso y volumen mayores a cero', function () {
    $validador = validarCarga('Aereo', null, ['totales' => ['peso_real_kg' => 0, 'volumen_m3' => null]]);

    expect($validador->fails())->toBeTrue()
        ->and($validador->errors()->keys())->toContain('totales.peso_real_kg', 'totales.volumen_m3');
});

test('la carga por bultos sigue funcionando igual', function () {
    $data = ['modo_transporte' => 'Aereo', 'bultos' => [
        ['cantidad' => 2, 'largo' => 100, 'ancho' => 60, 'alto' => 50, 'peso_real_kg' => 80],
    ]];

    expect(validarCarga('Aereo', null, $data)->passes())->toBeTrue();

    $detalle = SolicitudTarifaRegistrador::detalleCarga($data);

    // 2 x 300.000 cm³ = 600.000 / 6000 = 100 kg volumétrico > 80 kg reales.
    expect($detalle)->not->toHaveKey('por_totales')
        ->and($detalle['resumen']['peso_tasable_kg'])->toEqual(100)
        ->and($detalle['resumen']['cantidad_bultos'])->toBe(2);
});
