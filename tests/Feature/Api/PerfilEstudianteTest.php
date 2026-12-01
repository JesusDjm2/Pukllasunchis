<?php

namespace Tests\Feature\Api;

use App\Models\Calificacionesppd;
use App\Models\Ciclo;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\ppd;
use App\Models\Programa;
use App\Models\Titulacion\Habilitacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tipo de estudiante con el que la app arma su dashboard (PerfilEstudiante) y los endpoints de alumno para PPD.
 */
class PerfilEstudianteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['alumno', 'alumnoB', 'docente'] as $rol) {
            Role::findOrCreate($rol, 'web');
        }
        Habilitacion::olvidar();
    }

    private function alumnoFid(string $ciclo): User
    {
        $programa = Programa::factory()->create(['nombre' => 'Educación Inicial', 'modalidad' => 'FID']);
        $user = User::factory()->create([
            'condicion' => 'Regular',
            'ciclo_id' => Ciclo::factory()->create(['nombre' => $ciclo, 'programa_id' => $programa->id])->id,
            'programa_id' => $programa->id,
        ]);
        $user->assignRole('alumno');

        return $user;
    }

    private function alumnoPpd(array $extra = []): array
    {
        $ficha = ppd::factory()->create();
        $user = User::factory()->create($extra + [
            'condicion' => 'Regular', 'ciclo_id' => $ficha->ciclo_id, 'programa_id' => $ficha->programa_id,
        ]);
        $user->assignRole('alumnoB');
        $ficha->forceFill(['user_id' => $user->id])->saveQuietly();

        return [$user, $ficha];
    }

    private function tipo(User $user): ?string
    {
        Sanctum::actingAs($user);

        return $this->getJson('/api/v1/me')->assertOk()->json('data.perfil_estudiante.tipo_panel');
    }

    public function test_fid_antes_del_ciclo_ix_no_tiene_titulacion(): void
    {
        $user = $this->alumnoFid('III');
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.perfil_estudiante.tipo_panel', 'fid')
            ->assertJsonPath('data.perfil_estudiante.modalidad', 'FID')
            ->assertJsonPath('data.perfil_estudiante.ciclo.orden', 3)
            ->assertJsonPath('data.perfil_estudiante.titulacion.disponible', false)
            ->assertJsonPath('data.perfil_estudiante.titulacion.aviso', fn ($a) => str_contains($a, 'Ciclo IX'));
    }

    public function test_fid_desde_el_ciclo_ix_ve_titulacion(): void
    {
        $this->assertSame('fid_titulacion', $this->tipo($this->alumnoFid('IX')));
    }

    public function test_fid_habilitado_por_secretaria_ve_titulacion_antes_del_ix(): void
    {
        $user = $this->alumnoFid('VII');
        Habilitacion::create(['user_id' => $user->id, 'motivo' => 'Excepción']);
        Habilitacion::olvidar();

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.perfil_estudiante.tipo_panel', 'fid_titulacion')
            ->assertJsonPath('data.perfil_estudiante.titulacion.habilitado_por_secretaria', true);
    }

    public function test_ppd_puede_titularse_desde_el_ciclo_i(): void
    {
        [$user] = $this->alumnoPpd();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.perfil_estudiante.tipo_panel', 'ppd')
            ->assertJsonPath('data.perfil_estudiante.modalidad', 'PPD')
            ->assertJsonPath('data.perfil_estudiante.titulacion.disponible', true);
    }

    public function test_egresados_se_distinguen_por_programa(): void
    {
        $fid = $this->alumnoFid('X');
        $fid->update(['condicion' => 'Egresado']);
        $this->assertSame('egresado_fid', $this->tipo($fid->fresh()));

        [$ppd] = $this->alumnoPpd(['condicion' => 'Egresado']);
        $this->assertSame('egresado_ppd', $this->tipo($ppd));
    }

    public function test_el_personal_no_tiene_perfil_de_estudiante(): void
    {
        $docente = User::factory()->create();
        $docente->assignRole('docente');
        Sanctum::actingAs($docente);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.perfil_estudiante', null);
    }

    // ── PPD en los endpoints de alumno ──

    public function test_la_ficha_ppd_sale_por_el_perfil_y_no_se_edita(): void
    {
        [$user, $ficha] = $this->alumnoPpd();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/alumno/perfil')->assertOk()
            ->assertJsonPath('data.id', $ficha->id)
            ->assertJsonPath('data.modalidad', 'PPD')
            ->assertJsonPath('data.editable', false);
        $this->putJson('/api/v1/alumno/perfil', [])->assertForbidden()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'web'));
        $this->getJson('/api/v1/alumno/carnet')->assertOk()
            ->assertJsonPath('data.modalidad', 'PPD')
            ->assertJsonPath('data.codigo_qr', fn ($q) => str_starts_with($q, 'PUKLLA-PPD-'));
    }

    public function test_los_cursos_ppd_son_los_de_todo_su_programa(): void
    {
        [$user, $ficha] = $this->alumnoPpd();
        $otroCiclo = Ciclo::factory()->create(['nombre' => 'II', 'programa_id' => $ficha->programa_id]);
        Curso::factory()->create(['nombre' => 'Curso del ciclo I', 'ciclo_id' => $ficha->ciclo_id]);
        Curso::factory()->create(['nombre' => 'Curso del ciclo II', 'ciclo_id' => $otroCiclo->id]);
        Curso::factory()->create(['nombre' => 'Curso de otro programa']);
        Sanctum::actingAs($user);

        $nombres = collect($this->getJson('/api/v1/cursos')->assertOk()->json('data'))->pluck('nombre')->all();
        $this->assertSame(['Curso del ciclo I', 'Curso del ciclo II'], $nombres);
    }

    public function test_calificaciones_ppd_con_nota_por_competencia(): void
    {
        [$user, $ficha] = $this->alumnoPpd();
        $curso = Curso::factory()->create(['nombre' => 'Investigación', 'ciclo_id' => $ficha->ciclo_id]);
        $curso->competencias()->attach(Competencia::create(['nombre' => 'Competencia 1', 'descripcion' => 'x', 'capacidades' => 'x']));
        Calificacionesppd::create([
            'curso_id' => $curso->id, 'ppd_id' => $ficha->id,
            'pp_c1_4' => '10', 'pf_c1_3' => '15', 'calificacion_sistema' => '14', 'nivel_desempeno' => '3',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/ppd/calificaciones')->assertOk()
            ->assertJsonPath('data.resumen.con_nota', 1)
            ->assertJsonPath('data.resumen.aprobados', 1)
            ->assertJsonPath('data.ciclos.0.es_mi_ciclo', true)
            ->assertJsonPath('data.ciclos.0.cursos.0.nota_final', 14)
            // 40 % de 10 + 60 % de 15 = 13.
            ->assertJsonPath('data.ciclos.0.cursos.0.competencias.0.nota', 13);
    }

    public function test_un_alumno_fid_no_tiene_calificaciones_ppd(): void
    {
        Sanctum::actingAs($this->alumnoFid('III'));

        $this->getJson('/api/v1/ppd/calificaciones')->assertNotFound();
    }
}
