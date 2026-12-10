<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PeriodoActualPpd extends Model
{
    use HasFactory;

    protected $table = 'periodo_actual_ppds';

    protected $fillable = [
        'nombre',
        'calendario',
        'fecha_inicio',
        'fecha_cierre',
        'actual',
        'formulario_habilitado',
        'semestre_matricula', // 1|2: semestre abierto para matricularse (PPD es anual, se matricula por semestre)
        'publicacion_notas_1', // desde este día el alumno ve sus notas del 1.er semestre (Ciclo I)
        'publicacion_notas_2', // ídem 2.º semestre (Ciclo II)
    ];

    protected $casts = [
        'formulario_habilitado' => 'boolean',
        'semestre_matricula' => 'integer',
        'publicacion_notas_1' => 'date',
        'publicacion_notas_2' => 'date',
    ];

    /** Semestre de un ciclo PPD: Ciclo II → 2; Ciclo I (y cualquier otro) → 1. */
    public static function semestreDeCiclo(?Ciclo $ciclo): int
    {
        return $ciclo?->ordenCiclo() === 2 ? 2 : 1;
    }

    /** Día desde el que el alumno ve las notas de ese semestre (null = aún sin fecha). */
    public function fechaPublicacion(int $semestre): ?\Carbon\Carbon
    {
        return $semestre === 2 ? $this->publicacion_notas_2 : $this->publicacion_notas_1;
    }

    /**
     * ¿El alumno ya ve sus notas de ese semestre? Solo desde la fecha de publicación (inclusive).
     * Sin fecha: no. El docente y el admin califican y editan siempre, publicadas o no.
     */
    public function notasPublicadas(int $semestre): bool
    {
        $fecha = $this->fechaPublicacion($semestre);

        return $fecha !== null && $fecha->lte(today());
    }

    // Añade esta relación
    public function periodosPpd()
    {
        return $this->hasMany(PeriodoPpd::class, 'periodo_actual_ppd_id');
    }

    public function matriculas()
    {
        return $this->hasMany(MatriculaPpd::class);
    }

    /**
     * Obtener el periodo PPD actual con caché
     */
    public static function actual(): ?self
    {
        return cache()->remember('periodo_actual_ppd', 3600, function () {
            return self::where('actual', true)->first();
        });
    }

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($model) {
            cache()->forget('periodo_actual_ppd');
        });
        static::saving(function ($model) {
            if ($model->actual) {
                // Desactivar otros períodos actuales
                static::where('id', '!=', $model->id)
                    ->where('actual', true)
                    ->update(['actual' => false, 'formulario_habilitado' => false]);
            }
        });

        // El período marcado como "actual" sigue en calificación: no debe tener snapshot en periodo_ppds.
        static::updating(function (PeriodoActualPpd $model) {
            if ($model->isDirty('actual') && (int) $model->actual === 1) {
                PeriodoPpd::where('periodo_actual_ppd_id', $model->id)->delete();
            }
        });

        static::created(function (PeriodoActualPpd $model) {
            if ((int) $model->actual === 1) {
                PeriodoPpd::where('periodo_actual_ppd_id', $model->id)->delete();
            }
        });
    }
}
