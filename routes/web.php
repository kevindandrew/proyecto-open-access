<?php

use App\Http\Controllers\Comercial\ClienteController;
use App\Http\Controllers\Comercial\CotizacionController;
use App\Http\Controllers\Comercial\EmbarqueController as ComercialEmbarqueController;
use App\Http\Controllers\Comercial\HouseBlController as ComercialHouseBlController;
use App\Http\Controllers\ComercialController;
use App\Http\Controllers\GerenteComercial\ClienteController as GerenteComercialClienteController;
use App\Http\Controllers\GerenteComercial\CotizacionController as GerenteComercialCotizacionController;
use App\Http\Controllers\GerenteComercial\DashboardController as GerenteComercialDashboardController;
use App\Http\Controllers\GerenteComercial\PersonalController as GerenteComercialPersonalController;
use App\Http\Controllers\GerenteOperativo\ClienteController as GerenteOperativoClienteController;
use App\Http\Controllers\GerenteOperativo\CategoriaComisionController;
use App\Http\Controllers\GerenteOperativo\ConceptoCostoExtraController;
use App\Http\Controllers\GerenteOperativo\CotizacionController as GerenteOperativoCotizacionController;
use App\Http\Controllers\GerenteOperativo\DocumentoLiquidacionController;
use App\Http\Controllers\GerenteOperativo\EmbarqueContenedorController;
use App\Http\Controllers\GerenteOperativo\EmbarqueController;
use App\Http\Controllers\GerenteOperativo\EmbarqueCostoController;
use App\Http\Controllers\GerenteOperativo\GastoDestinoController;
use App\Http\Controllers\GerenteOperativo\HouseBlController;
use App\Http\Controllers\GerenteOperativo\PersonalController;
use App\Http\Controllers\GerenteOperativo\ProveedorController;
use App\Http\Controllers\GerenteOperativo\PuertoController;
use App\Http\Controllers\GerenteOperativo\ReporteController;
use App\Http\Controllers\GerenteOperativo\RestablecimientoController;
use App\Http\Controllers\GerenteOperativo\SolicitudTarifaController;
use App\Http\Controllers\GerenteOperativo\TarifaAgenteController;
use App\Http\Controllers\GerenteOperativo\TarifaController;
use App\Http\Controllers\GerenteOperativoController;
use App\Http\Controllers\Operativo\EmbarqueContenedorController as OperativoEmbarqueContenedorController;
use App\Http\Controllers\Operativo\EmbarqueController as OperativoEmbarqueController;
use App\Http\Controllers\Operativo\HouseBlController as OperativoHouseBlController;
use App\Http\Controllers\OperativoController;
use App\Http\Controllers\ProfileController;
use App\Support\RoleRedirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(RoleRedirector::routeFor(Auth::user()));
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'role.empleado:Gerente Comercial'])
    ->prefix('gerente-comercial')
    ->name('gerente-comercial.')
    ->group(function () {
        Route::get('/', [GerenteComercialDashboardController::class, 'index'])->name('dashboard');

        Route::get('clientes/buscar', [GerenteComercialClienteController::class, 'buscar'])->name('clientes.buscar');
        Route::patch('clientes/{cliente}/reasignar', [GerenteComercialClienteController::class, 'reasignar'])->name('clientes.reasignar');
        Route::resource('clientes', GerenteComercialClienteController::class)->except(['show']);

        Route::resource('personal', GerenteComercialPersonalController::class)
            ->parameters(['personal' => 'empleado'])
            ->except(['show']);

        Route::get('cotizaciones', [GerenteComercialCotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('cotizaciones/nueva', [GerenteComercialCotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::get('cotizaciones/tarifas-disponibles', [GerenteComercialCotizacionController::class, 'tarifasDisponibles'])->name('cotizaciones.tarifas-disponibles');
        Route::get('cotizaciones/tarifas-agente-disponibles', [GerenteComercialCotizacionController::class, 'tarifasAgenteDisponibles'])->name('cotizaciones.tarifas-agente-disponibles');
        Route::post('cotizaciones/solicitar-tarifa', [GerenteComercialCotizacionController::class, 'solicitarTarifa'])->name('cotizaciones.solicitar-tarifa');
        Route::post('cotizaciones', [GerenteComercialCotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::get('cotizaciones/{cotizacion}', [GerenteComercialCotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::patch('cotizaciones/{cotizacion}/estado', [GerenteComercialCotizacionController::class, 'cambiarEstado'])->name('cotizaciones.cambiar-estado');
        Route::get('cotizaciones/{cotizacion}/pdf', [GerenteComercialCotizacionController::class, 'pdf'])->name('cotizaciones.pdf');
        Route::post('cotizaciones/{cotizacion}/convertir', [GerenteComercialCotizacionController::class, 'convertirEnEmbarque'])->name('cotizaciones.convertir');
    });

Route::middleware(['auth', 'verified', 'role.empleado:Comercial'])
    ->prefix('comercial')
    ->name('comercial.')
    ->group(function () {
        Route::get('/', [ComercialController::class, 'dashboard'])->name('dashboard');

        Route::get('clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::get('clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
        Route::post('clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::put('clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');

        Route::get('cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('cotizaciones/nueva', [CotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::get('cotizaciones/tarifas-disponibles', [CotizacionController::class, 'tarifasDisponibles'])->name('cotizaciones.tarifas-disponibles');
        Route::get('cotizaciones/tarifas-agente-disponibles', [CotizacionController::class, 'tarifasAgenteDisponibles'])->name('cotizaciones.tarifas-agente-disponibles');
        Route::post('cotizaciones/solicitar-tarifa', [CotizacionController::class, 'solicitarTarifa'])->name('cotizaciones.solicitar-tarifa');
        Route::post('cotizaciones', [CotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::get('cotizaciones/{cotizacion}', [CotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::get('cotizaciones/{cotizacion}/editar', [CotizacionController::class, 'edit'])->name('cotizaciones.edit');
        Route::put('cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])->name('cotizaciones.update');
        Route::patch('cotizaciones/{cotizacion}/estado', [CotizacionController::class, 'cambiarEstado'])->name('cotizaciones.cambiar-estado');
        Route::post('cotizaciones/{cotizacion}/convertir', [CotizacionController::class, 'convertirEnEmbarque'])->name('cotizaciones.convertir');
        Route::get('cotizaciones/{cotizacion}/pdf', [CotizacionController::class, 'pdf'])->name('cotizaciones.pdf');

        Route::get('embarques', [ComercialEmbarqueController::class, 'index'])->name('embarques.index');
        Route::get('embarques/{embarque}', [ComercialEmbarqueController::class, 'show'])->name('embarques.show');
        Route::get('houses/{house}/pdf', [ComercialHouseBlController::class, 'pdf'])->name('houses.pdf');
    });

Route::middleware(['auth', 'verified', 'role.empleado:Operativo'])
    ->prefix('operativo')
    ->name('operativo.')
    ->group(function () {
        Route::get('/', [OperativoController::class, 'dashboard'])->name('dashboard');

        Route::get('embarques/{embarque}', [OperativoEmbarqueController::class, 'show'])->name('embarques.show');
        Route::patch('embarques/{embarque}/estado', [OperativoEmbarqueController::class, 'cambiarEstado'])->name('embarques.cambiar-estado');
        Route::patch('embarques/{embarque}/transporte', [OperativoEmbarqueController::class, 'actualizarTransporte'])->name('embarques.actualizar-transporte');
        Route::patch('embarques/{embarque}/instrucciones-terrestre', [OperativoEmbarqueController::class, 'actualizarInstruccionesTerrestre'])->name('embarques.actualizar-instrucciones-terrestre');
        Route::patch('embarques/{embarque}/informacion-carga', [OperativoEmbarqueController::class, 'actualizarInformacionCarga'])->name('embarques.actualizar-informacion-carga');
        Route::patch('embarques/{embarque}/consignatario', [OperativoEmbarqueController::class, 'actualizarConsignatario'])->name('embarques.actualizar-consignatario');

        Route::post('embarques/{embarque}/contenedores', [OperativoEmbarqueContenedorController::class, 'store'])->name('embarques.contenedores.store');
        Route::patch('contenedores/{contenedor}', [OperativoEmbarqueContenedorController::class, 'update'])->name('contenedores.update');
        Route::delete('contenedores/{contenedor}', [OperativoEmbarqueContenedorController::class, 'destroy'])->name('contenedores.destroy');

        Route::get('houses/{house}/pdf', [OperativoHouseBlController::class, 'pdf'])->name('houses.pdf');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'role.empleado:Gerente Operativo'])
    ->prefix('gerente-operativo')
    ->name('gerente-operativo.')
    ->group(function () {
        Route::get('/', [GerenteOperativoController::class, 'dashboard'])->name('dashboard');

        Route::resource('tarifas', TarifaController::class)->except(['show']);
        Route::resource('tarifas-agente', TarifaAgenteController::class)
            ->parameters(['tarifas-agente' => 'tarifaAgente'])
            ->except(['show']);

        Route::resource('personal', PersonalController::class)
            ->parameters(['personal' => 'empleado'])
            ->except(['show']);

        Route::get('clientes/buscar', [GerenteOperativoClienteController::class, 'buscar'])->name('clientes.buscar');
        Route::patch('clientes/{cliente}/reasignar', [GerenteOperativoClienteController::class, 'reasignar'])->name('clientes.reasignar');
        Route::resource('clientes', GerenteOperativoClienteController::class)
            ->except(['show']);

        Route::get('cotizaciones', [GerenteOperativoCotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('cotizaciones/nueva', [GerenteOperativoCotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::get('cotizaciones/tarifas-disponibles', [GerenteOperativoCotizacionController::class, 'tarifasDisponibles'])->name('cotizaciones.tarifas-disponibles');
        Route::get('cotizaciones/tarifas-agente-disponibles', [GerenteOperativoCotizacionController::class, 'tarifasAgenteDisponibles'])->name('cotizaciones.tarifas-agente-disponibles');
        Route::post('cotizaciones/solicitar-tarifa', [GerenteOperativoCotizacionController::class, 'solicitarTarifa'])->name('cotizaciones.solicitar-tarifa');
        Route::post('cotizaciones', [GerenteOperativoCotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::get('cotizaciones/{cotizacion}', [GerenteOperativoCotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::get('cotizaciones/{cotizacion}/editar', [GerenteOperativoCotizacionController::class, 'edit'])->name('cotizaciones.edit');
        Route::put('cotizaciones/{cotizacion}', [GerenteOperativoCotizacionController::class, 'update'])->name('cotizaciones.update');
        Route::patch('cotizaciones/{cotizacion}/estado', [GerenteOperativoCotizacionController::class, 'cambiarEstado'])->name('cotizaciones.cambiar-estado');
        Route::post('cotizaciones/{cotizacion}/convertir', [GerenteOperativoCotizacionController::class, 'convertirEnEmbarque'])->name('cotizaciones.convertir');
        Route::get('cotizaciones/{cotizacion}/pdf', [GerenteOperativoCotizacionController::class, 'pdf'])->name('cotizaciones.pdf');

        Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');

        Route::get('solicitudes-tarifa', [SolicitudTarifaController::class, 'index'])->name('solicitudes-tarifa.index');
        Route::patch('solicitudes-tarifa/{solicitud}/atender', [SolicitudTarifaController::class, 'atender'])->name('solicitudes-tarifa.atender');

        Route::get('restablecer-contrasenas', [RestablecimientoController::class, 'index'])->name('restablecimientos.index');
        Route::post('restablecer-contrasenas/{solicitud}/generar', [RestablecimientoController::class, 'generar'])->name('restablecimientos.generar');
        Route::patch('restablecer-contrasenas/{solicitud}/descartar', [RestablecimientoController::class, 'descartar'])->name('restablecimientos.descartar');

        Route::prefix('configuracion')->name('configuracion.')->group(function () {
            Route::resource('proveedores', ProveedorController::class)
                ->parameters(['proveedores' => 'proveedor'])
                ->except(['show']);
            Route::resource('puertos', PuertoController::class)->except(['show']);
            Route::resource('costos-extra', ConceptoCostoExtraController::class)
                ->parameters(['costos-extra' => 'concepto'])
                ->only(['index', 'store', 'update', 'destroy']);
            Route::resource('comisiones', CategoriaComisionController::class)
                ->parameters(['comisiones' => 'categoria'])
                ->only(['index', 'store', 'update', 'destroy']);
        });

        Route::get('embarques', [EmbarqueController::class, 'index'])->name('embarques.index');
        Route::get('embarques/{embarque}', [EmbarqueController::class, 'show'])->name('embarques.show');
        Route::patch('embarques/{embarque}/estado', [EmbarqueController::class, 'cambiarEstado'])->name('embarques.cambiar-estado');
        Route::patch('embarques/{embarque}/operativo', [EmbarqueController::class, 'asignarOperativo'])->name('embarques.asignar-operativo');
        Route::patch('embarques/{embarque}/numero-file', [EmbarqueController::class, 'asignarNumeroFile'])->name('embarques.asignar-numero-file');
        Route::get('embarques/{embarque}/gastos', [GastoDestinoController::class, 'index'])->name('embarques.gastos.index');
        Route::post('embarques/{embarque}/gastos', [GastoDestinoController::class, 'store'])->name('embarques.gastos.store');
        Route::patch('gastos/{gasto}/pagar', [GastoDestinoController::class, 'marcarPagado'])->name('gastos.pagar');

        Route::post('embarques/{embarque}/liquidacion/documentos', [DocumentoLiquidacionController::class, 'store'])->name('documentos-liquidacion.store');
        Route::get('documentos-liquidacion/{documento}/pdf', [DocumentoLiquidacionController::class, 'pdf'])->name('documentos-liquidacion.pdf');
        Route::patch('documentos-liquidacion/{documento}/anular', [DocumentoLiquidacionController::class, 'anular'])->name('documentos-liquidacion.anular');
        Route::get('embarques/{embarque}/liquidacion/cerrar', [DocumentoLiquidacionController::class, 'cerrarLiquidacion'])->name('embarques.liquidacion.cerrar');
        Route::patch('embarques/{embarque}/liquidacion/comision', [DocumentoLiquidacionController::class, 'actualizarComision'])->name('embarques.liquidacion.comision');

        Route::post('embarques/{embarque}/houses', [HouseBlController::class, 'store'])->name('embarques.houses.store');
        Route::patch('houses/{house}', [HouseBlController::class, 'update'])->name('houses.update');
        Route::delete('houses/{house}', [HouseBlController::class, 'destroy'])->name('houses.destroy');
        Route::get('houses/{house}/pdf', [HouseBlController::class, 'pdf'])->name('houses.pdf');

        Route::post('embarques/{embarque}/costos', [EmbarqueCostoController::class, 'store'])->name('embarques.costos.store');
        Route::patch('costos/{costo}', [EmbarqueCostoController::class, 'update'])->name('costos.update');
        Route::delete('costos/{costo}', [EmbarqueCostoController::class, 'destroy'])->name('costos.destroy');

        Route::patch('embarques/{embarque}/transporte', [EmbarqueController::class, 'actualizarTransporte'])->name('embarques.actualizar-transporte');
        Route::patch('embarques/{embarque}/instrucciones-terrestre', [EmbarqueController::class, 'actualizarInstruccionesTerrestre'])->name('embarques.actualizar-instrucciones-terrestre');
        Route::patch('embarques/{embarque}/informacion-carga', [EmbarqueController::class, 'actualizarInformacionCarga'])->name('embarques.actualizar-informacion-carga');
        Route::patch('embarques/{embarque}/consignatario', [EmbarqueController::class, 'actualizarConsignatario'])->name('embarques.actualizar-consignatario');
        Route::get('embarques/{embarque}/aviso-arribo', [EmbarqueController::class, 'avisoArribo'])->name('embarques.aviso-arribo');
        Route::get('embarques/{embarque}/hoja-principal', [EmbarqueController::class, 'hojaPrincipal'])->name('embarques.hoja-principal');

        Route::post('embarques/{embarque}/contenedores', [EmbarqueContenedorController::class, 'store'])->name('embarques.contenedores.store');
        Route::patch('contenedores/{contenedor}', [EmbarqueContenedorController::class, 'update'])->name('contenedores.update');
        Route::delete('contenedores/{contenedor}', [EmbarqueContenedorController::class, 'destroy'])->name('contenedores.destroy');
    });

require __DIR__.'/auth.php';
