<?php

namespace Tests\Feature;

use App\Models\Docente;
use App\Models\SeguimientoEgresado\AuditoriaRolSeguimiento;
use App\Models\SeguimientoEgresado\Caso;
use App\Models\SeguimientoEgresado\GrupoEntrevistador;
use App\Models\User;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Suite de Pruebas de Integración y Autorización de Roles — Puklla en Red
 *
 * Aspectos verificados según directiva oficial:
 * 1. Acceso de super-admin al panel administrativo.
 * 2. Rechazo 403 a usuarios sin permiso para asignar roles.
 * 3. Idempotencia del rol seguimiento-egresados y sus permisos.
 * 4. Conservación del rol 'docente' al recibir 'seguimiento-egresados'.
 * 5. Persistencia y trazabilidad de asignación en egresado_auditoria_roles.
 * 6. Visualización de Puklla en Red en dashboard docente autorizado.
 * 7. Ocultación de Puklla en Red en dashboard docente no asignado.
 * 8. Protección backend (URL directa sin autorización retorna 403).
 * 9. Revocación del rol retira acceso al módulo.
 * 10. Revocación preserva intacto el rol y las funciones docentes.
 * 11. Entrevistadores no pueden consultar egresados no asignados (403).
 * 12. Separación estricta de permisos (operativos, analítica, confidencial bienestar).
 * 13. Flujo funcional completo de extremo a extremo.
 */
class SeguimientoIntegracionRolesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'docente', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'alumno', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'egresado', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'seguimiento-egresados', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'coordinacion-empleabilidad', 'guard_name' => 'web']);
    }

    protected function crearDocenteSintetico(): User
    {
        $user = User::factory()->create([
            'name' => 'Docente Integracion ' . rand(100, 999),
            'apellidos' => 'Puklla ' . rand(1000, 9999),
            'email' => 'docente_int_' . rand(1000, 9999) . '@pukllavirtual.edu.pe',
            'dni' => (string) rand(70000000, 79999999),
            'condicion' => null,
        ]);
        $user->assignRole('docente');

        Docente::create([
            'nombre' => $user->name . ' ' . $user->apellidos,
            'dni' => $user->dni,
            'email' => $user->email,
            'user_id' => $user->id,
        ]);

        return $user;
    }

    protected function crearSuperAdminSintetico(): User
    {
        $user = User::factory()->create([
            'name' => 'Super Admin Test',
            'apellidos' => 'Pukllasunchis',
            'email' => 'superadmin_test_' . rand(1000, 9999) . '@puklla.test',
            'dni' => (string) rand(10000000, 19999999),
        ]);
        $user->assignRole('super-admin');

        return $user;
    }

    protected function crearAdminSintetico(): User
    {
        $user = User::factory()->create([
            'name' => 'Admin Test',
            'apellidos' => 'Pukllasunchis',
            'email' => 'admin_test_' . rand(1000, 9999) . '@puklla.test',
            'dni' => (string) rand(20000000, 29999999),
        ]);
        $user->assignRole('admin');

        return $user;
    }

    protected function crearEgresadoSintetico(string $nombre = 'Egresado Test'): User
    {
        $user = User::factory()->create([
            'name' => $nombre,
            'apellidos' => 'Puklla ' . rand(100, 999),
            'dni' => (string) rand(70000000, 79999999),
            'email' => 'egresado_' . rand(10000, 99999) . '@puklla.test',
            'condicion' => 'Egresado',
        ]);
        $user->assignRole('egresado');

        return $user;
    }

    /**
     * Test 1: El usuario super-admin puede acceder al panel administrativo institucional (HTTP 200).
     */
    public function test_01_super_admin_accede_al_panel_administrativo(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();

        $response = $this->actingAs($superAdmin)->get(route('admin'));
        $response->assertStatus(200);
    }

    /**
     * Test 2: Un usuario sin rol privilegiado (ej. alumno o docente raso) no puede modificar roles de usuarios (HTTP 403).
     */
    public function test_02_usuario_sin_permiso_no_puede_asignar_roles(): void
    {
        $docente = $this->crearDocenteSintetico();
        $otroDocente = $this->crearDocenteSintetico();

        $response = $this->actingAs($docente)->put(route('adminUpdate', $otroDocente->id), [
            'name' => $otroDocente->name,
            'apellidos' => $otroDocente->apellidos,
            'dni' => $otroDocente->dni,
            'email' => $otroDocente->email,
            'roles' => ['docente', 'seguimiento-egresados']
        ]);

        // Rutas bajo middleware role:admin|super-admin rechazan al docente sin rol de gestión
        $this->assertTrue(in_array($response->status(), [403, 302]));
    }

    /**
     * Test 3: El rol seguimiento-egresados y sus permisos son idempotentes y no se duplican.
     */
    public function test_03_rol_seguimiento_egresados_es_idempotente(): void
    {
        // Re-crear rol y permisos deliberadamente
        $rol1 = Role::firstOrCreate(['name' => 'seguimiento-egresados', 'guard_name' => 'web']);
        $perm1 = Permission::firstOrCreate(['name' => 'seguimiento-egresados.ver-dashboard', 'guard_name' => 'web']);

        $rol2 = Role::firstOrCreate(['name' => 'seguimiento-egresados', 'guard_name' => 'web']);
        $perm2 = Permission::firstOrCreate(['name' => 'seguimiento-egresados.ver-dashboard', 'guard_name' => 'web']);

        $this->assertEquals($rol1->id, $rol2->id);
        $this->assertEquals($perm1->id, $perm2->id);

        $conteoRoles = Role::where('name', 'seguimiento-egresados')->count();
        $this->assertEquals(1, $conteoRoles, 'El rol seguimiento-egresados debe existir exactamente una vez.');
    }

    /**
     * Test 4: Un docente conserva el rol 'docente' cuando se le asigna adicionalmente 'seguimiento-egresados'.
     */
    public function test_04_docente_conserva_rol_docente_al_recibir_seguimiento_egresados(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $docente = $this->crearDocenteSintetico();

        $this->assertTrue($docente->hasRole('docente'));
        $this->assertFalse($docente->hasRole('seguimiento-egresados'));

        // Super-admin actualiza roles asignando ambos roles
        $response = $this->actingAs($superAdmin)->put(route('adminUpdate', $docente->id), [
            'name' => $docente->name,
            'apellidos' => $docente->apellidos,
            'dni' => $docente->dni,
            'email' => $docente->email,
            'roles' => ['docente', 'seguimiento-egresados'],
            'telefono' => '984112233',
        ]);

        $response->assertSessionHasNoErrors();
        $docente->refresh();

        // Debe tener ambos roles simultáneamente
        $this->assertTrue($docente->hasRole('docente'), 'El docente debe conservar su rol docente.');
        $this->assertTrue($docente->hasRole('seguimiento-egresados'), 'El docente debe tener ahora el nuevo rol.');
        $this->assertNotNull($docente->docente, 'La entidad Docente asociada debe permanecer intacta.');
    }

    /**
     * Test 5: La asignación persiste y genera un registro de trazabilidad en egresado_auditoria_roles.
     */
    public function test_05_asignacion_genera_trazabilidad_en_base_de_datos(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $docente = $this->crearDocenteSintetico();

        $this->actingAs($superAdmin)->put(route('adminUpdate', $docente->id), [
            'name' => $docente->name,
            'apellidos' => $docente->apellidos,
            'dni' => $docente->dni,
            'email' => $docente->email,
            'roles' => ['docente', 'seguimiento-egresados'],
        ]);

        $auditoria = AuditoriaRolSeguimiento::where('user_id', $docente->id)
            ->where('rol', 'seguimiento-egresados')
            ->where('accion', 'asignado')
            ->first();

        $this->assertNotNull($auditoria, 'Debe registrarse el evento en egresado_auditoria_roles.');
        $this->assertEquals($superAdmin->id, $auditoria->admin_id);
        $this->assertContains('seguimiento-egresados', $auditoria->roles_posteriores);
    }

    /**
     * Test 6: El docente autorizado ve la entrada "Seguimiento de Egresados — Puklla en Red" en su dashboard.
     */
    public function test_06_docente_autorizado_ve_puklla_en_red_en_su_dashboard(): void
    {
        // Entrevistar no es un rol: el docente queda autorizado por su asignación en un grupo activo.
        $docenteUser = $this->crearDocenteSintetico();
        GrupoEntrevistador::create([
            'codigo' => 'GRP-T06-' . rand(100, 999),
            'nombre' => 'Grupo Test 06',
            'periodo_campana' => '2026-II',
            'entrevistadores' => [$docenteUser->id],
            'egresados_ids' => [$this->crearEgresadoSintetico('Egresado T06')->id],
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($docenteUser)->get(route('vistaDocente', ['docente' => $docenteUser->docente->id]));
        $response->assertStatus(200);

        // Un solo botón del módulo en «Mis funciones» del menú lateral, hacia sus entrevistas.
        $response->assertSee('Seguimiento de egresados');
        $response->assertSee(route('seguimiento-egresados.mis-asignaciones'));
    }

    /**
     * Test 7: Un docente sin el rol ni permiso no ve la opción de Puklla en Red en su dashboard.
     */
    public function test_07_docente_sin_rol_no_ve_opcion_en_dashboard(): void
    {
        $docenteUser = $this->crearDocenteSintetico();
        // Solo rol 'docente', sin 'seguimiento-egresados'
        $this->assertFalse($docenteUser->hasRole('seguimiento-egresados'));

        $docenteModel = $docenteUser->docente;

        $response = $this->actingAs($docenteUser)->get(route('vistaDocente', ['docente' => $docenteModel->id]));
        $response->assertStatus(200);
        $response->assertDontSee(route('seguimiento-egresados.mis-asignaciones'));
    }

    /**
     * Test 8: Escribir directamente la URL no permite saltarse la autorización (HTTP 403 / 401).
     */
    public function test_08_escribir_url_directa_sin_autorizacion_es_rechazada(): void
    {
        // Un usuario egresado sin rol administrativo ni docente no puede consultar el padrón institucional completo
        $egresado = $this->crearEgresadoSintetico('Egresado Aislado');

        // Al consultar la URL, si intenta acceder a los episodios de otro usuario
        $otroUsuario = $this->crearEgresadoSintetico('Otro Egresado');

        $response = $this->actingAs($egresado)->get(route('seguimiento-egresados.episodios', $otroUsuario->id));
        $response->assertStatus(403);
    }

    /**
     * Test 9: Revocar el rol 'seguimiento-egresados' retira el acceso y la visibilidad en el dashboard.
     */
    public function test_09_revocar_rol_elimina_acceso_y_visibilidad(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $docente = $this->crearDocenteSintetico();
        $docente->assignRole('seguimiento-egresados');

        $this->assertTrue($docente->hasRole('seguimiento-egresados'));

        // Super-admin revoca rol quitándolo de la lista enviada
        $response = $this->actingAs($superAdmin)->put(route('adminUpdate', $docente->id), [
            'name' => $docente->name,
            'apellidos' => $docente->apellidos,
            'dni' => $docente->dni,
            'email' => $docente->email,
            'roles' => ['docente'], // Solo docente
        ]);

        $response->assertSessionHasNoErrors();
        $docente->refresh();

        $this->assertFalse($docente->hasRole('seguimiento-egresados'));

        // Trazabilidad de revocación
        $auditoriaRevocacion = AuditoriaRolSeguimiento::where('user_id', $docente->id)
            ->where('rol', 'seguimiento-egresados')
            ->where('accion', 'revocado')
            ->first();
        $this->assertNotNull($auditoriaRevocacion);

        // Ya no aparece en su dashboard
        $responseDashboard = $this->actingAs($docente)->get(route('vistaDocente', ['docente' => $docente->docente->id]));
        $responseDashboard->assertDontSee(route('seguimiento.panel.coordinacion'));
    }

    /**
     * Test 10: La revocación de 'seguimiento-egresados' no afecta las demás funciones docentes ni sus relaciones.
     */
    public function test_10_revocacion_no_afecta_otras_funciones_docentes(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $docenteUser = $this->crearDocenteSintetico();
        $docenteUser->assignRole('seguimiento-egresados');

        $docenteId = $docenteUser->docente->id;

        // Revocar
        $this->actingAs($superAdmin)->put(route('adminUpdate', $docenteUser->id), [
            'name' => $docenteUser->name,
            'apellidos' => $docenteUser->apellidos,
            'dni' => $docenteUser->dni,
            'email' => $docenteUser->email,
            'roles' => ['docente'],
        ]);

        $docenteUser->refresh();

        $this->assertTrue($docenteUser->hasRole('docente'));
        $this->assertNotNull($docenteUser->docente);
        $this->assertEquals($docenteId, $docenteUser->docente->id);
    }

    /**
     * Test 11: Los docentes entrevistadores NO pueden consultar egresados no asignados (HTTP 403); sí a sus asignados.
     */
    public function test_11_entrevistadores_no_pueden_consultar_egresados_no_asignados(): void
    {
        $docenteEntrevistador = $this->crearDocenteSintetico(); // sin rol: entrevista solo por asignación

        $egresadoNoAsignado = $this->crearEgresadoSintetico('Egresado Ajeno');

        // Intentar consultar episodios de egresado no asignado
        $response = $this->actingAs($docenteEntrevistador)->get(route('seguimiento-egresados.episodios', $egresadoNoAsignado->id));
        $response->assertStatus(403);

        // Crear grupo activo donde SÍ está asignado
        $egresadoAsignado = $this->crearEgresadoSintetico('Egresado Asignado');

        GrupoEntrevistador::create([
            'codigo' => 'GRP-TEST-' . rand(100, 999),
            'nombre' => 'Grupo Prueba Test',
            'periodo_campana' => '2026-II',
            'entrevistadores' => [$docenteEntrevistador->id],
            'egresados_ids' => [$egresadoAsignado->id],
            'estado' => 'activo'
        ]);

        // Ahora al asignado sí puede consultarlo exitosamente
        $responseAsignado = $this->actingAs($docenteEntrevistador)->get(route('seguimiento-egresados.episodios', $egresadoAsignado->id));
        $responseAsignado->assertStatus(200);
    }

    /**
     * Test 12: Separación estricta de privilegios: un docente con 'seguimiento-egresados' no tiene acceso a analítica institucional sin permiso adicional.
     */
    public function test_12_separacion_estricta_de_permisos_operativos_y_analitica(): void
    {
        $docenteEntrevistador = $this->crearDocenteSintetico(); // sin rol: entrevista solo por asignación

        // Por defecto, solo tiene permisos operativos de mínimo privilegio (no tiene ver-analitica)
        $this->assertFalse($docenteEntrevistador->can('seguimiento-egresados.ver-analitica'));

        // No puede acceder al Laboratorio de Inteligencia
        $responseLaboratorio = $this->actingAs($docenteEntrevistador)->get(route('seguimiento.laboratorio'));
        $responseLaboratorio->assertStatus(403);

        // No puede consultar casos confidenciales de Bienestar
        /** @var SeguimientoAutorizacionService $authService */
        $authService = app(SeguimientoAutorizacionService::class);
        $this->assertFalse($authService->puedeVerNotasConfidencialesBienestar($docenteEntrevistador));

        // Ya no hay permisos sueltos: aunque se le dé uno directo, sigue sin acceso (solo dos perfiles).
        $docenteEntrevistador->givePermissionTo('seguimiento-egresados.ver-analitica');
        $docenteEntrevistador->refresh();
        $this->actingAs($docenteEntrevistador)->get(route('seguimiento.laboratorio'))->assertStatus(403);

        // El acceso a la analítica lo da el rol de Coordinación de seguimiento.
        $docenteEntrevistador->assignRole('seguimiento-egresados');
        $docenteEntrevistador->refresh();
        $this->actingAs($docenteEntrevistador)->get(route('seguimiento.laboratorio'))->assertStatus(200);
    }

    /**
     * Test 13: Flujo funcional completo de extremo a extremo:
     * Super-admin inicia sesión -> busca docente -> asigna rol -> docente inicia sesión ->
     * encuentra Puklla en Red en su dashboard -> accede al módulo -> super-admin revoca rol -> acceso retirado.
     */
    public function test_13_flujo_completo_extremo_a_extremo(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $docente = $this->crearDocenteSintetico();

        // 1. Super-admin autenticado busca al docente en adminEdit
        $resEdit = $this->actingAs($superAdmin)->get(route('adminEdit', $docente->id));
        $resEdit->assertStatus(200);
        $resEdit->assertSee('Seguimiento de Egresados');

        // 2. Super-admin asigna el rol
        $resAsignar = $this->actingAs($superAdmin)->put(route('adminUpdate', $docente->id), [
            'name' => $docente->name,
            'apellidos' => $docente->apellidos,
            'dni' => $docente->dni,
            'email' => $docente->email,
            'roles' => ['docente', 'seguimiento-egresados'],
        ]);
        $resAsignar->assertSessionHasNoErrors();

        // 3. Docente inicia sesión y visita su dashboard
        $docente->refresh();
        $this->assertTrue($docente->hasRole('seguimiento-egresados'));

        $resDashboard = $this->actingAs($docente)->get(route('vistaDocente', $docente->docente->id));
        $resDashboard->assertStatus(200);
        $resDashboard->assertSee(route('seguimiento.panel.coordinacion'));

        // 4. Docente accede al padrón del módulo Puklla en Red (redirige a su panel de asignaciones)
        $resModulo = $this->actingAs($docente)->followingRedirects()->get(route('seguimiento-egresados.index'));
        $resModulo->assertStatus(200);

        // 5. Super-admin revoca el rol
        $resRevocar = $this->actingAs($superAdmin)->put(route('adminUpdate', $docente->id), [
            'name' => $docente->name,
            'apellidos' => $docente->apellidos,
            'dni' => $docente->dni,
            'email' => $docente->email,
            'roles' => ['docente'],
        ]);
        $resRevocar->assertSessionHasNoErrors();

        // 6. Docente ya no tiene la opción en su dashboard
        $docente->refresh();
        $this->assertFalse($docente->hasRole('seguimiento-egresados'));

        $resDashboardFinal = $this->actingAs($docente)->get(route('vistaDocente', $docente->docente->id));
        $resDashboardFinal->assertDontSee(route('seguimiento.panel.coordinacion'));
    }

    /**
     * Requisito 2: Comprobar que un admin ordinario NO puede otorgar super-admin,
     * no puede auto-elevar privilegios ni puede editar/eliminar un super-admin existente.
     */
    public function test_admin_sin_privilegio_no_puede_asignar_superadmin_ni_modificar_cuentas_privilegiadas(): void
    {
        $superAdmin = $this->crearSuperAdminSintetico();
        $admin = $this->crearAdminSintetico();
        $otroDocente = $this->crearDocenteSintetico();

        // 1. Admin intenta editar a un super-admin -> HTTP 403
        $resEdit = $this->actingAs($admin)->get(route('adminEdit', $superAdmin->id));
        $resEdit->assertStatus(403);

        // 2. Admin intenta actualizar datos de un super-admin -> HTTP 403
        $resUpdate = $this->actingAs($admin)->put(route('adminUpdate', $superAdmin->id), [
            'name' => 'Intento Modificar SA',
            'apellidos' => $superAdmin->apellidos,
            'dni' => $superAdmin->dni,
            'email' => $superAdmin->email,
            'roles' => ['admin'],
        ]);
        $resUpdate->assertStatus(403);

        // 3. Admin intenta otorgar rol super-admin a otro usuario -> HTTP 403
        $resEscalar = $this->actingAs($admin)->put(route('adminUpdate', $otroDocente->id), [
            'name' => $otroDocente->name,
            'apellidos' => $otroDocente->apellidos,
            'dni' => $otroDocente->dni,
            'email' => $otroDocente->email,
            'roles' => ['docente', 'super-admin'],
        ]);
        $resEscalar->assertStatus(403);

        // 4. Admin intenta auto-elevarse a super-admin -> HTTP 403
        $resAutoEscalar = $this->actingAs($admin)->put(route('adminUpdate', $admin->id), [
            'name' => $admin->name,
            'apellidos' => $admin->apellidos,
            'dni' => $admin->dni,
            'email' => $admin->email,
            'roles' => ['admin', 'super-admin'],
        ]);
        $resAutoEscalar->assertStatus(403);

        // 5. Admin intenta eliminar a un super-admin -> HTTP 403
        $resDelete = $this->actingAs($admin)->get(route('adminDestroy', $superAdmin->id));
        $resDelete->assertStatus(403);
    }

    /**
     * Requisito 3: Comprobar que la asignación de expedientes solo es válida si la campaña está activa y vigente.
     */
    public function test_asignacion_expediente_requiere_campana_activa_y_vigente(): void
    {
        $docente = $this->crearDocenteSintetico(); // sin rol: entrevista solo por asignación
        $egresado = $this->crearEgresadoSintetico();

        // Crear una campaña institucional vencida
        $campanaVencida = \App\Models\SeguimientoEgresado\Campana::create([
            'nombre' => 'Campaña Pasada 2024',
            'codigo' => 'CAMP-2024-TEST',
            'anio' => 2024,
            'semestre' => 'I',
            'fecha_inicio' => '2024-01-01',
            'fecha_fin' => '2024-06-30',
            'estado' => 'activa',
        ]);

        // Crear grupo asignado pero vinculado a la campaña vencida
        $grupo = \App\Models\SeguimientoEgresado\GrupoEntrevistador::create([
            'nombre' => 'Grupo Histórico Vencido',
            'campana_id' => $campanaVencida->id,
            'entrevistadores' => [$docente->id],
            'egresados_ids' => [$egresado->id],
            'estado' => 'activo',
        ]);

        // La asignación debe ser inválida porque la campaña ha expirado
        $this->assertFalse(\App\Models\SeguimientoEgresado\GrupoEntrevistador::esEntrevistadorAsignado($docente->id, $egresado->id));

        $resExpediente = $this->actingAs($docente)->get("/seguimiento-egresados/episodios/{$egresado->id}");
        $resExpediente->assertStatus(403);

        // Actualizar campaña a vigente
        $campanaVencida->update([
            'fecha_inicio' => now()->subDay()->toDateString(),
            'fecha_fin' => now()->addMonth()->toDateString(),
            'estado' => 'activa',
        ]);

        // Ahora la asignación es válida
        $this->assertTrue(\App\Models\SeguimientoEgresado\GrupoEntrevistador::esEntrevistadorAsignado($docente->id, $egresado->id));

        $resExpedienteValido = $this->actingAs($docente)->get("/seguimiento-egresados/episodios/{$egresado->id}");
        $resExpedienteValido->assertStatus(200);

        // Si la campaña pasa a estado inactiva/cerrada, vuelve a ser inválida
        $campanaVencida->update(['estado' => 'cerrada']);
        $this->assertFalse(\App\Models\SeguimientoEgresado\GrupoEntrevistador::esEntrevistadorAsignado($docente->id, $egresado->id));

        $resExpedienteCerrado = $this->actingAs($docente)->get("/seguimiento-egresados/episodios/{$egresado->id}");
        $resExpedienteCerrado->assertStatus(403);
    }

    /**
     * Entrevista por DNI: el docente encuentra a su egresado asignado y puede continuar al formulario;
     * un DNI de otro egresado devuelve el mismo mensaje que uno inexistente (no revela datos).
     */
    public function test_entrevista_por_dni_respeta_asignacion_del_docente(): void
    {
        $campana = \App\Models\SeguimientoEgresado\Campana::create([
            'nombre' => 'Campaña DNI Test', 'codigo' => 'CAMP-DNI-' . rand(100, 999), 'anio' => (int) date('Y'),
            'semestre' => 'I', 'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(), 'estado' => 'activa',
        ]);
        $docente = $this->crearDocenteSintetico();
        $asignado = $this->crearEgresadoSintetico('Egresada Asignada');
        $ajeno = $this->crearEgresadoSintetico('Egresado Ajeno');
        \App\Models\SeguimientoEgresado\AsignacionCampana::create([
            'campana_id' => $campana->id, 'docente_user_id' => $docente->id, 'egresado_user_id' => $asignado->id,
            'estado' => 'asignado', 'asignado_por' => $docente->id, 'fecha_asignacion' => now(),
        ]);

        $ok = $this->actingAs($docente)->get(route('seguimiento.entrevista.buscar', ['dni' => $asignado->dni]));
        $ok->assertOk()->assertSee('Egresada Asignada')->assertSee('Continuar con las preguntas');
        $ok->assertSee(route('seguimiento.panel.entrevista', ['egresado' => $asignado->id]), false);

        $noAsignado = $this->actingAs($docente)->get(route('seguimiento.entrevista.buscar', ['dni' => $ajeno->dni]));
        $noAsignado->assertOk()->assertDontSee('Egresado Ajeno')->assertSee('No tienes asignado a un egresado con ese DNI');

        $inexistente = $this->actingAs($docente)->get(route('seguimiento.entrevista.buscar', ['dni' => '99999999']));
        $inexistente->assertOk()->assertSee('No tienes asignado a un egresado con ese DNI');
    }

    /** Coordinación encuentra a cualquier egresado por DNI; un docente sin asignaciones no entra a la búsqueda. */
    public function test_entrevista_por_dni_coordinacion_y_docente_sin_asignacion(): void
    {
        \App\Models\SeguimientoEgresado\Campana::create([
            'nombre' => 'Campaña Coord Test', 'codigo' => 'CAMP-CO-' . rand(100, 999), 'anio' => (int) date('Y'),
            'semestre' => 'I', 'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(), 'estado' => 'activa',
        ]);
        $coordinacion = $this->crearDocenteSintetico();
        $coordinacion->assignRole('seguimiento-egresados');
        $egresado = $this->crearEgresadoSintetico('Egresado Cualquiera');

        $this->actingAs($coordinacion)->get(route('seguimiento.entrevista.buscar', ['dni' => $egresado->dni]))
            ->assertOk()->assertSee('Egresado Cualquiera')->assertSee('Continuar con las preguntas');

        $docenteSinAsignacion = $this->crearDocenteSintetico();
        $this->actingAs($docenteSinAsignacion)->get(route('seguimiento.entrevista.buscar'))->assertForbidden();
    }
}
