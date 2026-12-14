<?php

namespace App\Models\SeguimientoEgresado;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Compromiso de Servicio al Perú (becas PRONABEC) de un egresado. */
class ServicioPeru extends Model
{
    protected $table = 'egresado_servicio_peru';

    /** Estado del servicio (leyenda del registro de Coordinación): clave => [etiqueta, clase .al-badge]. */
    public const ESTADOS = [
        'logrado' => ['Logrado', 'is-ok'],
        'proceso' => ['En proceso', 'is-info'],
        'constancias' => ['Acumuló constancias, sin trabajo', 'is-warn'],
        'intencion' => ['Intención de hacerlo', 'is-muted'],
        'no' => ['No lo hizo', 'is-mal'],
    ];

    /** Códigos de la leyenda del Excel => estado. */
    public const CODIGOS = ['X' => 'logrado', 'P' => 'proceso', 'AC' => 'constancias', 'I' => 'intencion', 'N' => 'no'];

    protected $fillable = [
        'user_id', 'no_ubicable', 'extension_solicitada', 'extension_aceptada', 'segunda_extension', 'estado_servicio',
        'ayuda_tramite', 'documentos_pronabec', 'tiene_resolucion', 'resolucion', 'trabajo',
        'observaciones_2025', 'observaciones_2026', 'fuente', 'fecha_corte', 'actualizado_por',
    ];

    protected $casts = [
        'no_ubicable' => 'boolean', 'extension_solicitada' => 'boolean', 'extension_aceptada' => 'boolean',
        'tiene_resolucion' => 'boolean', 'fecha_corte' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
