<?php

namespace App\Models\Titulacion;

use App\Models\Titulacion\Concerns\Auditable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publicacion extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $table = 'titulacion_publicaciones';

    protected $fillable = [
        'seguimiento_id',
        'user_id',
        'anio_egreso',
        'anio_diploma',
        'titulo',
        'tipo_publicacion',
        'numero_autores',
        'nombre_revista',
        'issn_isbn',
        'fecha_publicacion',
        'doi_url',
        'created_by',
    ];

    public const TIPOS_PUBLICACION = [
        'ARTÍCULO DE CONFERENCIA O ACTA',
        'CAPÍTULO',
        'LIBRO',
        'PONENCIA O COMUNICACIÓN',
        'REVISTA INDEXADA',
        'REVISTA NACIONAL NO INDEXADA',
        'REVISTA REGIONAL O LOCAL NO INDEXADA',
        'REVISTA DE LA INSTITUCIÓN NO INDEXADA',
    ];

    public const NUMEROS_AUTORES = [
        'UN SOLO AUTOR',
        'DOS AUTORES',
        'TRES O MÁS AUTORES',
    ];

    public function seguimiento()
    {
        return $this->belongsTo(SeguimientoTitulacion::class, 'seguimiento_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
