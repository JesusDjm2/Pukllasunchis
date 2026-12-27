<?php

namespace App\Models\Titulacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Asesor/jurado registrado solo para Titulación (externo o docente sin cuenta
 * en el sistema). No inicia sesión: es un nombre más en los selects, junto a
 * los usuarios con rol docente. En los formularios su valor va como "a{id}"
 * para distinguirlo del id de un docente (ver TieneAsesor).
 */
class Asesor extends Model
{
    protected $table = 'titulacion_asesores';

    protected $fillable = ['nombres', 'apellidos', 'dni', 'orcid', 'email', 'telefono', 'institucion', 'activo', 'created_by', 'updated_by'];

    protected $casts = ['activo' => 'boolean'];

    public function nombreCompleto(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    /** Carpeta (disco local, privado) donde se guardan las firmas. */
    public const CARPETA_FIRMAS = 'titulacion/firmas';

    public function tieneFirma(): bool
    {
        return filled($this->firma) && \Illuminate\Support\Facades\Storage::disk('local')->exists($this->firma);
    }

    /** Firma como data URI, lista para incrustarla en un PDF (dompdf) o en un correo. */
    public function firmaDataUri(): ?string
    {
        if (! $this->tieneFirma()) {
            return null;
        }
        $disco = \Illuminate\Support\Facades\Storage::disk('local');
        $mime = $disco->mimeType($this->firma) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($disco->get($this->firma));
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
