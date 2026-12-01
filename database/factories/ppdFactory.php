<?php

namespace Database\Factories;

use App\Models\Ciclo;
use App\Models\Programa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Ficha de Profesionalización Docente (tabla `ppds`): la de alumnos más los datos de la carrera de procedencia.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ppd>
 */
class ppdFactory extends Factory
{
    protected $model = \App\Models\ppd::class;

    public function definition(): array
    {
        $programa = Programa::factory()->create(['nombre' => 'PPD '.fake()->unique()->word(), 'modalidad' => 'PPD']);

        return array_merge((new AlumnoFactory)->definition(), [
            'carrera_procedencia' => 'Educación',
            'ano_culminaste' => '2015',
            'institucion_procedencia' => 'Instituto Superior',
            'gestion_institucion' => 'Pública',
            'direccion_institucion' => 'Cusco',
            'dep_dist_prov_institucion' => 'Cusco',
            'programa_id' => $programa->id,
            'ciclo_id' => Ciclo::factory()->create(['nombre' => 'I', 'programa_id' => $programa->id])->id,
        ]);
    }
}
