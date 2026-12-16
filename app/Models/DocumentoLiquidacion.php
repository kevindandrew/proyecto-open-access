<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentoLiquidacion extends Model
{
    use HasFactory;

    protected $table = 'documentos_liquidacion';
    protected $primaryKey = 'id_documento';

    protected $fillable = [
        'id_embarque',
        'id_hbl',
        'tipo',
        'numero',
        'numero_factura',
        'id_cliente',
        'id_proveedor',
        'destinatario_nombre',
        'destinatario_nit',
        'destinatario_direccion',
        'moneda',
        'monto',
        'moneda_origen',
        'monto_origen',
        'condicion_pago',
        'tipo_cambio',
        'fecha',
        'observaciones',
        'id_empleado_generador',
        'anulado_en',
        'motivo_anulacion',
        'id_empleado_anulador',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'monto_origen' => 'decimal:2',
            'tipo_cambio' => 'decimal:4',
            'anulado_en' => 'datetime',
        ];
    }

    public function embarque(): BelongsTo
    {
        return $this->belongsTo(Embarque::class, 'id_embarque', 'id_embarque');
    }

    public function houseBl(): BelongsTo
    {
        return $this->belongsTo(HouseBl::class, 'id_hbl', 'id_hbl');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function empleadoGenerador(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'id_empleado_generador', 'id_empleado');
    }

    public function empleadoAnulador(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'id_empleado_anulador', 'id_empleado');
    }

    public function estaAnulado(): bool
    {
        return $this->anulado_en !== null;
    }

    /** Documentos que cuentan: los que no fueron anulados. */
    public function scopeVigentes($query)
    {
        return $query->whereNull('anulado_en');
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(DocumentoLiquidacionLinea::class, 'id_documento', 'id_documento');
    }
}
