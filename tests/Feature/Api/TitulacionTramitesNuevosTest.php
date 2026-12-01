<?php

namespace Tests\Feature\Api;

use App\Models\Titulacion\CartaAceptacion;
use App\Models\Titulacion\Pti;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Trámites de titulación que se sumaron en la web y ahora tiene la app: revisión del TI por asesor/a, fecha de
 * exposición, ampliación del PTI y reinicio con un nuevo PTI cuando el anterior venció.
 */
class TitulacionTramitesNuevosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        config(['titulacion.revision_ti_alumnos' => true, 'titulacion.fecha_exposicion_alumnos' => true]);
    }

    private function egresado(): User
    {
        return User::factory()->create(['condicion' => 'Egresado', 'email' => 'egresado'.uniqid().'@pukllavirtual.edu.pe']);
    }

    /** Proceso con el PTI aprobado; `$hace` = antigüedad del PTI (vence a los 2 años, a fin de mes). */
    private function conPti(User $user, string $hace = '2 months'): SeguimientoTitulacion
    {
        $s = SeguimientoTitulacion::create(['user_id' => $user->id, 'estado_titulacion_id' => DB::table('estados_titulacion')->value('id')]);
        Pti::create(['seguimiento_id' => $s->id, 'titulo' => 'Mi investigación formativa', 'fecha_pti' => now()->sub($hace)->toDateString(),
            'rd_pti' => 'RD-010-2026', 'estado' => 'aprobado']);

        return $s;
    }

    /** Carta de aceptación emitida: abre el Trabajo de Investigación. */
    private function conCarta(SeguimientoTitulacion $s, User $user): void
    {
        CartaAceptacion::create([
            'lote' => uniqid(), 'seguimiento_id' => $s->id, 'solicitante_id' => $user->id, 'correo' => $user->email,
            'grupo' => 'Grupo', 'celular' => '987654321', 'programa_estudios' => 'Educación Inicial', 'programa_formacion' => 'FID',
            'institucion' => 'I.E. 123', 'director' => 'Directora', 'titulo' => 'Mi investigación formativa', 'comprobante' => 'x.pdf',
            'estado' => 'emitida', 'atendido_en' => now(),
        ]);
    }

    public function test_con_la_carta_aprobada_aparecen_revision_y_fecha_de_exposicion(): void
    {
        $user = $this->egresado();
        $this->conCarta($this->conPti($user), $user);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/alumno/titulacion')->assertOk()
            ->assertJsonPath('data.tipo_panel', 'egresado_fid')
            ->assertJsonPath('data.revision_ti.formulario_app', 'revision-ti')
            ->assertJsonPath('data.fecha_exposicion.formulario_app', 'fecha-exposicion')
            ->assertJsonPath('data.ampliacion_pti', null);
    }

    public function test_sin_carta_no_se_pide_la_revision_del_ti(): void
    {
        $user = $this->egresado();
        $this->conPti($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/alumno/titulacion')->assertOk()->assertJsonPath('data.revision_ti', null);
        $this->getJson('/api/v1/alumno/titulacion/revision-ti')->assertOk()
            ->assertJsonPath('data.motivo_no_puede', fn ($m) => str_contains($m, 'Carta'));
        $this->post('/api/v1/alumno/titulacion/revision-ti', [], ['Accept' => 'application/json'])->assertStatus(409);
    }

    public function test_enviar_revision_del_ti_con_la_foto_de_cada_integrante(): void
    {
        $user = $this->egresado();
        $this->conCarta($this->conPti($user), $user);
        Sanctum::actingAs($user);

        $datos = [
            'titulo' => 'Mi investigación formativa en el aula', 'celulares' => '987654321', 'domicilio' => 'Av. Cusco 123',
            'revision' => 'primera',
            'documento' => UploadedFile::fake()->create('ti.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            'originalidad' => UploadedFile::fake()->create('turnitin.pdf', 100, 'application/pdf'),
            'comprobantes' => [UploadedFile::fake()->image('boleta.jpg')],
            'declaracion' => '1',
        ];
        // Sin la foto del integrante no se envía.
        $this->post('/api/v1/alumno/titulacion/revision-ti', $datos + ['fotos' => []], ['Accept' => 'application/json'])->assertStatus(422);

        $this->post('/api/v1/alumno/titulacion/revision-ti', $datos + ['fotos' => [$user->id => UploadedFile::fake()->image('yo.jpg')]], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'recibida');
        $this->assertSame(1, Solicitud::where('tipo', Solicitud::REVISION_TI)->count());
        Notification::assertNothingSentTo($user);
        // En revisión no se manda otra.
        $this->getJson('/api/v1/alumno/titulacion/revision-ti')->assertOk()
            ->assertJsonPath('data.motivo_no_puede', fn ($m) => str_contains($m, 'en curso'));
    }

    public function test_la_boleta_de_la_fecha_de_exposicion_es_unica(): void
    {
        $user = $this->egresado();
        $this->conCarta($this->conPti($user), $user);
        Solicitud::create(['tipo' => Solicitud::FECHA_EXPOSICION, 'numero_boleta' => Solicitud::normalizarBoleta('B001-123'), 'estado' => 'atendida']);
        Sanctum::actingAs($user);

        $this->post('/api/v1/alumno/titulacion/fecha-exposicion', [
            'celulares' => '987654321', 'programa_estudios' => Solicitud::PROGRAMAS_ESTUDIOS[0], 'modalidad' => 'FID',
            'titulo' => 'Mi investigación formativa', 'grado' => Solicitud::GRADOS_BACHILLER[0], 'idioma' => array_key_first(Solicitud::IDIOMAS_SUSTENTACION),
            'informe_ti' => UploadedFile::fake()->create('informe.pdf', 100, 'application/pdf'),
            'diapositivas' => UploadedFile::fake()->create('diapos.pdf', 100, 'application/pdf'),
            'link_ti' => 'https://docs.google.com/a', 'link_tesis' => 'https://docs.google.com/b', 'link_anexo5' => 'https://drive.google.com/c',
            'actividad' => 'Dinámica inicial con preguntas al público.', 'numero_boleta' => 'B001-123',
            'comprobantes' => [UploadedFile::fake()->image('boleta.jpg')], 'declaracion' => '1',
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('numero_boleta');
    }

    public function test_pti_por_vencer_ofrece_la_ampliacion_y_se_envia(): void
    {
        $user = $this->egresado();
        $this->conPti($user, '22 months');
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/alumno/titulacion')->assertOk()
            ->assertJsonPath('data.vigencia_pti.urgente', true)
            ->assertJsonPath('data.ampliacion_pti.formulario_app', 'ampliacion-pti');

        $this->getJson('/api/v1/alumno/titulacion/ampliacion-pti')->assertOk()
            ->assertJsonPath('data.motivo_no_puede', null)
            ->assertJsonPath('data.valores.vez', '1');
        $this->post('/api/v1/alumno/titulacion/ampliacion-pti', [
            'vez' => '1', 'ciclo' => 'Egresado', 'domicilio' => 'Av. Cusco 123', 'titulo' => 'Mi investigación formativa',
            'fecha_pti' => now()->subMonths(22)->toDateString(), 'motivo' => 'Necesito más tiempo para la aplicación en la IE.',
            'rd_pti' => UploadedFile::fake()->create('rd.pdf', 100, 'application/pdf'),
            'comprobante' => UploadedFile::fake()->image('pago.jpg'), 'declaracion' => '1',
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame(1, Solicitud::where('tipo', Solicitud::AMPLIACION_PTI)->count());
    }

    public function test_pti_caducado_obliga_a_reiniciar_con_un_nuevo_pti(): void
    {
        $user = $this->egresado();
        $this->conPti($user, '3 years');
        Solicitud::create(['tipo' => Solicitud::PTI, 'solicitante_id' => $user->id, 'estado' => 'atendida',
            'integrantes' => [['nombre' => 'Yo', 'user_id' => $user->id]]]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/alumno/titulacion')->assertOk()
            ->assertJsonPath('data.vigencia_pti.vencido', true)
            ->assertJsonPath('data.vigencia_pti.debe_reiniciar', true)
            ->assertJsonPath('data.tramites', null)
            ->assertJsonPath('data.ampliacion_pti.formulario_app', null)
            ->assertJsonPath('data.solicitud_pti.boton', 'Iniciar nuevamente el proceso');

        // La solicitud atendida era del PTI anterior: se puede enviar una nueva.
        $this->getJson('/api/v1/alumno/titulacion/solicitud-pti')->assertOk()
            ->assertJsonPath('data.motivo_no_puede', null)
            ->assertJsonPath('data.ultima', null);
        $this->post('/api/v1/alumno/titulacion/ampliacion-pti', [], ['Accept' => 'application/json'])->assertStatus(409);
    }
}
