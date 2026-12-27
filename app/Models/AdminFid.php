<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminFid extends Model
{
    use HasFactory;
    protected $fillable = [
        'nombre',
        'anio',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'beca_habilitada',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'beca_habilitada' => 'boolean',
    ];

    public function postulantes()
    {
        return $this->hasMany(PostulantesRegular::class, 'admin_fids_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }

    public function scopeAbiertos($query)
    {
        $hoy = Carbon::today()->toDateString();

        return $query->where('estado', true)
            ->where(function ($q) use ($hoy) {
                $q->whereNull('fecha_inicio')->orWhereDate('fecha_inicio', '<=', $hoy);
            })
            ->where(function ($q) use ($hoy) {
                $q->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', $hoy);
            });
    }

    public function estaAbierto(): bool
    {
        if (! $this->estado) {
            return false;
        }
        $hoy = Carbon::today();
        if ($this->fecha_inicio && $hoy->lt(Carbon::parse($this->fecha_inicio)->startOfDay())) {
            return false;
        }
        if ($this->fecha_fin && $hoy->gt(Carbon::parse($this->fecha_fin)->startOfDay())) {
            return false;
        }

        return true;
    }
}
