<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Valoración interna (1 a 5) de un grupo de Investigaciones por parte de los
 * docentes Encargados/Organizadores del Proyecto Integrador o Super Admin.
 * No es una nota académica del curso; sirve para curaduría y depuración futura.
 */
class TaqeValoracion extends Model
{
    use HasFactory;

    protected $table = 'taqe_valoraciones';

    public const CRITERIOS = [
        5 => ['titulo' => 'Referente institucional', 'detalle' => 'Útil para futuras investigaciones, tesis o publicaciones.'],
        4 => ['titulo' => 'Muy bueno', 'detalle' => 'Buen sustento teórico y evidencias sólidas (conservar).'],
        3 => ['titulo' => 'Cumple / Estándar', 'detalle' => 'Válido para el curso, sin valor de archivo a largo plazo.'],
        2 => ['titulo' => 'Básico / Incompleto', 'detalle' => 'Candidato a depuración futura tras el cierre.'],
        1 => ['titulo' => 'Descartable / Deficiente', 'detalle' => 'Prioridad para limpieza de almacenamiento.'],
    ];

    protected $fillable = [
        'taqe_grupo_id',
        'user_id',
        'rol_evaluador',
        'puntaje',
        'comentario',
    ];

    protected $casts = [
        'puntaje' => 'integer',
    ];

    public function grupo()
    {
        return $this->belongsTo(TaqeGrupo::class, 'taqe_grupo_id');
    }

    public function evaluador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function etiquetaCriterio(): string
    {
        return self::CRITERIOS[$this->puntaje]['titulo'] ?? '';
    }
}
