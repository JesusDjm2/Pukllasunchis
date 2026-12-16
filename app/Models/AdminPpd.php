<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminPpd extends Model
{
    use HasFactory;
    protected $table = 'admin_ppds';
    protected $fillable = [
        'nombre',
        'anio',
        'fecha_inicio',
        'fecha_cierre',
        'estado',
    ];
    public function postulantes()
    {
        return $this->hasMany(PostulantesPpd::class, 'admin_ppds_id');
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
                $q->whereNull('fecha_cierre')->orWhereDate('fecha_cierre', '>=', $hoy);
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
        if ($this->fecha_cierre && $hoy->gt(Carbon::parse($this->fecha_cierre)->startOfDay())) {
            return false;
        }

        return true;
    }
}
