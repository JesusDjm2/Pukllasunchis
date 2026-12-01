<?php

namespace Tests\Feature\Api;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use App\Notifications\SugerenciaRevisada;
use App\Notifications\TutoriaAtendida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Panel conjunto Docente/Tutor de la app: resumen para quien es solo tutor, sus ciclos y las acciones sobre
 * tutorías y sugerencias (solo de sus ciclos), y el destino en la app de las notificaciones.
 */
class TutorApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['docente', 'tutor', 'alumno'] as $rol) {
            Role::findOrCreate($rol, 'web');
        }
        Notification::fake();
    }

    /** @return array{0: User, 1: Ciclo} tutor (sin perfil docente) de un ciclo */
    private function tutor(): array
    {
        $user = User::factory()->create();
        $user->assignRole('tutor');
        $ciclo = Ciclo::factory()->create(['nombre' => 'III']);
        $user->tutorCiclos()->attach($ciclo->id);

        return [$user, $ciclo];
    }

    private function alumnoDe(Ciclo $ciclo): Alumno
    {
        $user = User::factory()->create(['ciclo_id' => $ciclo->id]);
        $user->assignRole('alumno');

        return Alumno::factory()->create(['user_id' => $user->id, 'ciclo_id' => $ciclo->id, 'programa_id' => $ciclo->programa_id]);
    }

    private function tutoria(Ciclo $ciclo, ?Alumno $alumno = null): Tutoria
    {
        return Tutoria::create(['programa_id' => $ciclo->programa_id, 'ciclo_id' => $ciclo->id, 'alumno_id' => $alumno?->id,
            'urgencia' => 'normal', 'motivo' => 'Quiero conversar', 'estado' => 'pendiente']);
    }

    public function test_quien_es_solo_tutor_tiene_resumen_y_panel(): void
    {
        [$user, $ciclo] = $this->tutor();
        $this->tutoria($ciclo);

        $this->actingAs($user)->getJson('/api/v1/docente/resumen')->assertOk()
            ->assertJsonPath('data.tiene_perfil_docente', false)
            ->assertJsonPath('data.cursos', 0)
            ->assertJsonPath('data.es_tutor', true)
            ->assertJsonPath('data.tutor_data.tutorias_pendientes', 1);

        $this->actingAs($user)->getJson('/api/v1/docente/tutor')->assertOk()
            ->assertJsonPath('data.ciclos.0.id', $ciclo->id)
            ->assertJsonPath('data.ciclos.0.qr_tutoria', fn ($u) => str_contains($u, 'ciclo='.$ciclo->id))
            ->assertJsonCount(1, 'data.tutorias');
    }

    public function test_marcar_una_tutoria_de_su_ciclo_avisa_al_alumno_y_se_puede_reabrir(): void
    {
        [$user, $ciclo] = $this->tutor();
        $alumno = $this->alumnoDe($ciclo);
        $tutoria = $this->tutoria($ciclo, $alumno);

        $this->actingAs($user)->postJson("/api/v1/docente/tutor/tutorias/{$tutoria->id}/estado", ['notas_atencion' => 'Conversamos el lunes.'])
            ->assertOk()->assertJsonPath('data.estado', 'atendida')->assertJsonPath('data.notas_atencion', 'Conversamos el lunes.');
        Notification::assertSentTo($alumno->user, TutoriaAtendida::class);

        $this->actingAs($user)->postJson("/api/v1/docente/tutor/tutorias/{$tutoria->id}/estado")
            ->assertOk()->assertJsonPath('data.estado', 'pendiente');
    }

    public function test_no_marca_tutorias_ni_ve_ciclos_ajenos(): void
    {
        [$user] = $this->tutor();
        $otroCiclo = Ciclo::factory()->create();
        $ajena = $this->tutoria($otroCiclo);

        $this->actingAs($user)->postJson("/api/v1/docente/tutor/tutorias/{$ajena->id}/estado")->assertForbidden();
        $this->actingAs($user)->getJson("/api/v1/docente/tutor/ciclos/{$otroCiclo->id}")->assertForbidden();
        $this->assertSame('pendiente', $ajena->fresh()->estado);
    }

    public function test_una_sugerencia_anonima_revisada_no_avisa_a_nadie(): void
    {
        [$user, $ciclo] = $this->tutor();
        $alumno = $this->alumnoDe($ciclo);
        $sugerencia = Sugerencia::create(['programa_id' => $ciclo->programa_id, 'ciclo_id' => $ciclo->id, 'alumno_id' => $alumno->id,
            'es_anonima' => true, 'mensaje' => 'Más tutorías grupales', 'estado' => 'pendiente']);

        $this->actingAs($user)->postJson("/api/v1/docente/tutor/sugerencias/{$sugerencia->id}/estado")
            ->assertOk()->assertJsonPath('data.estado', 'revisada')->assertJsonPath('data.alumno_nombre', 'Anónima');
        Notification::assertNotSentTo($alumno->user, SugerenciaRevisada::class);
    }

    public function test_detalle_del_ciclo_con_sus_alumnos(): void
    {
        [$user, $ciclo] = $this->tutor();
        $alumno = $this->alumnoDe($ciclo);

        $this->actingAs($user)->getJson("/api/v1/docente/tutor/ciclos/{$ciclo->id}")->assertOk()
            ->assertJsonPath('data.alumnos.0.id', $alumno->id)
            ->assertJsonPath('data.alumnos.0.clave', 'fid-'.$alumno->id);
    }

    public function test_las_notificaciones_traen_su_pantalla_en_la_app(): void
    {
        $user = User::factory()->create();
        foreach ([route('mi-titulacion.revision-ti'), route('taqe.index'), route('titulacion.index'), url('/inexistente')] as $url) {
            $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => TutoriaAtendida::class, 'data' => ['url' => $url]]);
        }

        $rutas = collect($this->actingAs($user)->getJson('/api/v1/notificaciones')->assertOk()->json('data'))->pluck('ruta_app')->sort()->values()->all();
        // titulacion.index es la bandeja del personal y la URL inexistente no tiene pantalla: abren la web.
        $this->assertEqualsCanonicalizing([null, null, '/taqe', '/titulacion/solicitud/revision-ti'], $rutas);
    }
}
