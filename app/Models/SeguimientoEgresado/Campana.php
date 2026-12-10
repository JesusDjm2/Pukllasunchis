<?php

namespace App\Models\SeguimientoEgresado;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campana extends Model
{
    use HasFactory;

    protected $table = 'egresado_campanas';

    protected $fillable = [
        'nombre',
        'codigo',
        'anio',
        'semestre',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'descripcion',
        'publico',
        'es_ensayo',
    ];

    protected $casts = [
        'es_ensayo' => 'boolean',
        'publico' => 'array',
    ];

    /** Fases de una campaña: [etiqueta, clase de .al-badge]. */
    public const FASES = [
        'programada' => ['Programada', 'is-info'],
        'en_curso' => ['En curso', 'is-ok'],
        'vencida' => ['Plazo vencido', 'is-warn'],
        'cerrada' => ['Cerrada', 'is-muted'],
    ];

    /**
     * Fase según sus fechas: programada (aún no empieza), en curso, plazo vencido (terminó y Coordinación aún no la
     * cierra) o cerrada (con informe guardado). Solo «en curso» recibe respuestas.
     */
    public function fase(): string
    {
        if (! in_array(strtolower((string) $this->estado), ['activo', 'activa'], true)) return 'cerrada';
        $hoy = now()->toDateString();
        if ($this->fecha_inicio && substr((string) $this->fecha_inicio, 0, 10) > $hoy) return 'programada';
        if ($this->fecha_fin && substr((string) $this->fecha_fin, 0, 10) < $hoy) return 'vencida';

        return 'en_curso';
    }

    public function enCurso(): bool
    {
        return $this->fase() === 'en_curso';
    }

    /** ¿Se puede asignar y editar? Mientras no esté cerrada (programada, en curso o con plazo vencido). */
    public function abierta(): bool
    {
        return $this->fase() !== 'cerrada';
    }

    /** Periodo al que pertenece («2026-II»). */
    public function periodo(): string
    {
        $anio = $this->anio ?: substr((string) $this->fecha_inicio, 0, 4);

        return $this->semestre ? "{$anio}-{$this->semestre}" : (string) $anio;
    }

    /** Público normalizado: modalidades (FID/PPD), años de egreso y programas. Lista vacía = sin filtro. */
    public function publicoNormalizado(): array
    {
        $p = (array) ($this->publico ?? []);

        return [
            'modalidades' => array_values(array_intersect((array) ($p['modalidades'] ?? []), ['FID', 'PPD'])),
            'anios' => array_values(array_map('intval', (array) ($p['anios'] ?? []))),
            'programas' => array_values(array_map('intval', (array) ($p['programas'] ?? []))),
        ];
    }

    public function actualizaciones()
    {
        return $this->hasMany(Actualizacion::class, 'campana_id');
    }

    public function asignaciones()
    {
        return $this->hasMany(AsignacionCampana::class, 'campana_id');
    }

    public function llamadas()
    {
        return $this->hasMany(Llamada::class, 'campana_id');
    }

    public function scopeEnsayo($query)
    {
        return $query->where('es_ensayo', true);
    }

    public function scopeReales($query)
    {
        return $query->where('es_ensayo', false);
    }
}
