<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Encuesta de seguimiento sin iniciar sesión (DNI) y bandeja de respuestas de Coordinación.
 */
class EncuestaPublicaSeguimientoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['super-admin', 'admin', 'docente', 'alumno', 'seguimiento-egresados'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function egresado(string $nombre = 'Rosa'): User
    {
        $u = User::factory()->create([
            'name' => $nombre, 'apellidos' => 'Encuesta ' . rand(100, 999), 'condicion' => 'Egresado',
            'dni' => (string) rand(60000000, 69999999), 'email' => 'egr_enc_' . rand(10000, 99999) . '@ejemplo.test',
        ]);
        $u->assignRole('alumno');

        return $u;
    }

    private function perfilPrevio(User $u): void
    {
        DB::table('egresado_perfil_versiones')->insert([
            'user_id' => $u->id, 'registrado_por' => $u->id,
            'datos' => json_encode(['residencia' => ['departamento' => 'Cusco', 'provincia' => 'Cusco', 'distrito' => 'San Sebastián'], 'trabaja' => 'no']),
            'confirmado_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_pide_dni_y_rechaza_a_quien_no_es_egresado(): void
    {
        $this->get(route('seguimiento.encuesta'))->assertOk()->assertSee('Escribe tu DNI');

        $noEgresado = User::factory()->create(['dni' => '55555555', 'condicion' => null, 'apellidos' => 'No Egresado']);
        $this->from(route('seguimiento.encuesta'))->post(route('seguimiento.encuesta.verificar'), ['dni' => $noEgresado->dni])
            ->assertRedirect(route('seguimiento.encuesta'))
            ->assertSessionHasErrors('dni');
        $this->get(route('seguimiento.encuesta'))->assertSee('no corresponde a un egresado registrado');
    }

    public function test_egresado_sin_sesion_responde_y_queda_por_verificar(): void
    {
        $egr = $this->egresado('Rosa');
        $this->perfilPrevio($egr);
        $versionesAntes = DB::table('egresado_perfil_versiones')->where('user_id', $egr->id)->count();

        $this->post(route('seguimiento.encuesta.verificar'), ['dni' => $egr->dni])->assertRedirect(route('seguimiento.encuesta'));
        $this->get(route('seguimiento.encuesta'))->assertOk()->assertSee('Hola, Rosa')->assertDontSee('San Sebastián');

        $this->postJson(route('seguimiento.encuesta.guardar'), ['trabaja' => 'si', 'busqueda' => null])
            ->assertOk()->assertJson(['success' => true]);

        $r = DB::table('egresado_respuestas_publicas')->where('user_id', $egr->id)->first();
        $this->assertSame('por_verificar', $r->estado);
        $this->assertSame(['trabaja' => 'si'], json_decode($r->datos, true));
        // El perfil oficial no cambia hasta validar.
        $this->assertSame($versionesAntes, DB::table('egresado_perfil_versiones')->where('user_id', $egr->id)->count());
        // La sesión de la encuesta se cierra tras enviar.
        $this->postJson(route('seguimiento.encuesta.guardar'), ['trabaja' => 'no'])->assertStatus(419);
    }

    public function test_coordinacion_valida_y_solo_cambia_lo_respondido(): void
    {
        $egr = $this->egresado();
        $this->perfilPrevio($egr);
        $id = DB::table('egresado_respuestas_publicas')->insertGetId([
            'user_id' => $egr->id, 'datos' => json_encode(['trabaja' => 'si']), 'estado' => 'por_verificar',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $coord = User::factory()->create(['apellidos' => 'Coordinación', 'dni' => (string) rand(30000000, 39999999)]);
        $coord->assignRole('seguimiento-egresados');

        $this->actingAs($coord)->get(route('seguimiento.respuestas'))->assertOk()->assertSee('Por verificar');
        $this->actingAs($coord)->post(route('seguimiento.respuestas.validar', $id))->assertRedirect();

        $this->assertSame('validada', DB::table('egresado_respuestas_publicas')->where('id', $id)->value('estado'));
        $ultima = DB::table('egresado_perfil_versiones')->where('user_id', $egr->id)->latest('id')->first();
        $datos = json_decode($ultima->datos, true);
        $this->assertSame('formulario_publico', $ultima->canal);
        $this->assertSame('si', $datos['trabaja']);
        $this->assertSame('San Sebastián', $datos['residencia']['distrito']); // lo no respondido se conserva
    }

    public function test_egresado_con_sesion_va_a_su_perfil_y_confirma_su_respuesta(): void
    {
        $egr = $this->egresado();
        $this->actingAs($egr)->get(route('seguimiento.encuesta'))->assertRedirect(route('seguimiento.mi-espacio'));

        $id = DB::table('egresado_respuestas_publicas')->insertGetId([
            'user_id' => $egr->id, 'datos' => json_encode(['trabaja' => 'si']), 'estado' => 'por_verificar',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($egr)->postJson(route('seguimiento.mi-espacio.guardar'), [
            'trabaja' => 'si', 'respuesta_publica_id' => $id,
            'contacto' => ['programa' => 'Educación Inicial', 'egreso' => 2024, 'correo' => 'rosa@ejemplo.test'],
        ])->assertOk();
        $this->assertSame('confirmada', DB::table('egresado_respuestas_publicas')->where('id', $id)->value('estado'));
    }

    public function test_solo_coordinacion_ve_la_bandeja(): void
    {
        $docente = User::factory()->create(['apellidos' => 'Docente', 'dni' => (string) rand(40000000, 49999999)]);
        $docente->assignRole('docente');
        $this->actingAs($docente)->get(route('seguimiento.respuestas'))->assertForbidden();
    }
}
