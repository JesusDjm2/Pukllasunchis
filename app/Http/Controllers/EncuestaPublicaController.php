<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\InvitacionCampana;
use App\Models\User;
use App\Services\SeguimientoEgresado\PerfilTerritorialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Encuesta de seguimiento SIN iniciar sesión. Es la misma encuesta del perfil del egresado.
 *
 * 1. La persona escribe su DNI. Si no corresponde a un egresado registrado, recibe un mensaje y no continúa.
 * 2. Si es egresado, responde las preguntas. El formulario no muestra datos previos (privacidad: con un DNI ajeno
 *    no se ve nada de nadie).
 * 3. Sus respuestas quedan «por verificar»: pasan a su perfil cuando Coordinación las valida o cuando el propio
 *    egresado las confirma al entrar a su cuenta.
 */
class EncuestaPublicaController extends Controller
{
    private const SESION = 'encuesta_publica';
    private const MINUTOS = 45;

    public function __construct(private PerfilTerritorialService $perfil)
    {
    }

    public function mostrar(Request $request)
    {
        // Con sesión de egresado, la encuesta está en su propio perfil (con sus datos precargados).
        if ($request->user()?->esEgresado()) {
            return redirect()->route('seguimiento.mi-espacio');
        }
        $egresado = $this->egresadoVerificado($request);

        return view('seguimiento_egresados.encuesta_publica', [
            'egresado' => $egresado,
            'nombre' => $egresado ? explode(' ', trim((string) $egresado->name))[0] : null,
        ]);
    }

    public function verificar(Request $request)
    {
        $dni = preg_replace('/\D/', '', (string) $request->input('dni'));
        if (strlen($dni) !== 8) {
            throw ValidationException::withMessages(['dni' => 'Escribe los 8 dígitos de tu DNI.']);
        }
        $egresado = User::query()
            ->where('condicion', 'Egresado')
            ->where(fn ($q) => $q->where('dni', $dni)
                ->orWhereHas('alumno', fn ($a) => $a->where('dni', $dni))
                ->orWhereHas('alumnoB', fn ($a) => $a->where('dni', $dni)))
            ->first(['id', 'name']);

        if (! $egresado) {
            Log::info('Encuesta pública: DNI sin registro de egresado', ['ip' => $request->ip()]);

            return back()->withInput()->withErrors(['dni' => 'El DNI no corresponde a un egresado registrado de la EESP Pukllasunchis. '
                .'Si egresaste y no apareces, comunícate con Coordinación de seguimiento de egresados.']);
        }

        $request->session()->put(self::SESION, ['user_id' => $egresado->id, 'hasta' => now()->addMinutes(self::MINUTOS)->timestamp]);

        return redirect()->route('seguimiento.encuesta');
    }

    public function guardar(Request $request)
    {
        $egresado = $this->egresadoVerificado($request);
        if (! $egresado) {
            return response()->json(['success' => false, 'message' => 'Tu sesión de la encuesta venció. Vuelve a escribir tu DNI.'], 419);
        }
        $this->perfil->guardarRespuestaPublica($egresado->id, $request->except(['campana_id', 'confirmacion_verbal']));
        $request->session()->forget(self::SESION);

        return response()->json([
            'success' => true,
            'message' => '¡Gracias! Recibimos tus respuestas. Coordinación de seguimiento las revisará; también puedes confirmarlas al entrar a tu cuenta de la intranet.',
        ]);
    }

    public function salir(Request $request)
    {
        $request->session()->forget(self::SESION);

        return redirect()->route('seguimiento.encuesta');
    }

    /** Enlace personal de una campaña (WhatsApp): identifica al egresado sin pedir el DNI. */
    public function enlace(Request $request, ?string $token = null)
    {
        $token ??= $request->query('token');
        $invitacion = $token ? InvitacionCampana::validos()->where('token', $token)->first() : null;
        if ($invitacion?->user_id && User::whereKey($invitacion->user_id)->where('condicion', 'Egresado')->exists()) {
            $request->session()->put(self::SESION, ['user_id' => (int) $invitacion->user_id, 'hasta' => now()->addMinutes(self::MINUTOS)->timestamp]);
        }

        return redirect()->route('seguimiento.encuesta');
    }

    /** Catálogos territoriales del formulario (datos públicos, sin información personal). */
    public function divisiones(Request $request)
    {
        return app(PerfilEgresadoController::class)->divisiones($request);
    }

    public function lugares(Request $request)
    {
        return app(PerfilEgresadoController::class)->lugares($request);
    }

    private function egresadoVerificado(Request $request): ?User
    {
        $sesion = $request->session()->get(self::SESION);
        if (! $sesion || ($sesion['hasta'] ?? 0) < now()->timestamp) {
            $request->session()->forget(self::SESION);

            return null;
        }

        return User::whereKey($sesion['user_id'])->where('condicion', 'Egresado')->first();
    }
}
