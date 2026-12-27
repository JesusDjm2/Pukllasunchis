<?php

namespace App\Http\Resources;

use App\Models\Titulacion\Solicitud;
use App\Services\Api\PerfilEstudiante;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fotoNombre = $this->foto ?: $this->alumno?->user?->foto;
        $fotoUrl = null;
        if ($fotoNombre) {
            if (str_starts_with($fotoNombre, 'http://') || str_starts_with($fotoNombre, 'https://')) {
                $fotoUrl = $fotoNombre;
            } elseif ($this->docente && file_exists(public_path('docentes/fotos/' . $fotoNombre))) {
                $fotoUrl = $request->getSchemeAndHttpHost() . '/api/v1/foto/docente/' . ltrim($fotoNombre, '/');
            } else {
                $fotoUrl = $request->getSchemeAndHttpHost() . '/api/v1/foto/estudiante/' . ltrim($fotoNombre, '/');
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'apellidos' => $this->apellidos,
            'email' => $this->email,
            'foto' => $fotoUrl,
            'roles' => $this->getRoleNames(),
            'beca' => (bool) $this->beca,
            'exonerado_pago' => (bool) $this->exonerado_pago,
            'es_exonerado_beca' => Solicitud::esExoneradoBeca($this->resource),
            // Egresado: la web le da su propia intranet (sin matrícula, cursos ni tutoría).
            'condicion' => $this->condicion,
            'es_egresado' => $this->condicion === 'Egresado',
            'alumno_id' => $this->alumno?->id,
            'ppd_id' => $this->alumnoB?->id,
            'docente_id' => $this->docente?->id,
            // Tipo de estudiante (FID, FID con titulación, PPD, egresado FID/PPD) con el que la app
            // arma su dashboard y su menú; null para el personal.
            'perfil_estudiante' => PerfilEstudiante::de($this->resource),
        ];
    }
}
