<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\Campana;
use App\Models\SeguimientoEgresado\ServicioPeru;
use App\Services\SeguimientoEgresado\CampanaFlujoService;
use App\Services\SeguimientoEgresado\ImportacionHistoricaService;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Datos de egresados reunidos fuera del sistema (Excel de Coordinación):
 * · Importar: subir el Excel → vista previa (con quién coincide cada fila y qué queda por revisar) → aplicar.
 *   El archivo subido se guarda solo hasta aplicar o cancelar (storage/app/private, fuera de Git y de public).
 * · Servicio al Perú: estado del compromiso de cada egresado, con filtros y edición.
 * Solo personal de gestión (Coordinación y administración).
 */
class SeguimientoHistoricosController extends Controller
{
    private const SESION = 'seg_importacion';
    private const CARPETA = 'private/seguimiento-importaciones';

    public function __construct(private SeguimientoAutorizacionService $acceso, private ImportacionHistoricaService $importacion)
    {
        $this->middleware('auth');
    }

    private function soloGestion(): void
    {
        abort_unless($this->acceso->esPersonalGestion(), 403, 'Solo Coordinación de seguimiento y administración.');
    }

    // ── Importar ───────────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->soloGestion();

        return view('seguimiento_egresados.historicos', ['previa' => null] + $this->estadoImportaciones());
    }

    public function previsualizar(Request $request)
    {
        $this->soloGestion();
        $v = $request->validate([
            'tipo' => ['required', Rule::in(['formulario', 'servicio'])],
            'archivo' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], ['archivo.mimes' => 'Sube el archivo de Excel (.xlsx).', 'archivo.required' => 'Elige el archivo de Excel.']);

        $this->descartarArchivo($request);
        $this->limpiarAbandonados();
        $nombre = Str::limit($request->file('archivo')->getClientOriginalName(), 150, '');
        $ruta = $request->file('archivo')->storeAs(self::CARPETA, Str::uuid() . '.' . $request->file('archivo')->getClientOriginalExtension(), 'local');
        $request->session()->put(self::SESION, ['tipo' => $v['tipo'], 'ruta' => $ruta, 'nombre' => $nombre]);

        $abs = storage_path('app/' . $ruta);
        try {
            $previa = $v['tipo'] === 'formulario' ? $this->importacion->previaFormulario($abs) : $this->importacion->previaServicio($abs, $nombre);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->descartarArchivo($request);
            throw $e;
        } catch (\Throwable $e) {
            $this->descartarArchivo($request);
            report($e);

            return back()->withErrors(['archivo' => 'No se pudo leer el archivo: revisa que sea el Excel original.']);
        }

        return view('seguimiento_egresados.historicos', ['previa' => $previa + ['archivo' => $nombre]] + $this->estadoImportaciones());
    }

    public function aplicar(Request $request)
    {
        $this->soloGestion();
        $s = $request->session()->get(self::SESION);
        $tipo = $request->validate(['tipo' => ['required', Rule::in(['formulario', 'servicio'])]])['tipo'];
        if (! $s || $s['tipo'] !== $tipo || ! is_file(storage_path('app/' . $s['ruta']))) {
            return redirect()->route('seguimiento.historicos')->withErrors(['archivo' => 'La vista previa venció: vuelve a subir el archivo.']);
        }
        $abs = storage_path('app/' . $s['ruta']);
        @set_time_limit(180);
        $r = $tipo === 'formulario'
            ? $this->importacion->aplicarFormulario($abs, (int) auth()->id())
            : $this->importacion->aplicarServicio($abs, (int) auth()->id(), $s['nombre']);
        $this->descartarArchivo($request);

        if ($tipo === 'formulario') {
            return redirect()->route('seguimiento.campanas.resultados', $r['campana_id'])->with('success',
                "Importadas {$r['creadas']} respuestas en «{$r['campana']}»" . ($r['reemplazadas'] ? " (reemplazan a las {$r['reemplazadas']} de la importación anterior)" : '') . '.'
                . ($r['para_revisar'] ? " {$r['para_revisar']} filas quedaron sin importar por no coincidir con un egresado." : ''));
        }

        return redirect()->route('seguimiento.servicio-peru')->with('success',
            "Servicio al Perú: {$r['nuevos']} registros nuevos y {$r['actualizados']} actualizados." . ($r['para_revisar'] ? " {$r['para_revisar']} filas sin coincidencia." : ''));
    }

    public function cancelar(Request $request)
    {
        $this->soloGestion();
        $this->descartarArchivo($request);

        return redirect()->route('seguimiento.historicos');
    }

    private function descartarArchivo(Request $request): void
    {
        $s = $request->session()->pull(self::SESION);
        if ($s && str_starts_with($s['ruta'], self::CARPETA . '/')) @unlink(storage_path('app/' . $s['ruta']));
    }

    /** Vistas previas abandonadas (sin importar ni cancelar): sus archivos se borran al día siguiente. */
    private function limpiarAbandonados(): void
    {
        foreach (glob(storage_path('app/' . self::CARPETA . '/*')) ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - 86400) @unlink($f);
        }
    }

    private function estadoImportaciones(): array
    {
        $historicas = Campana::where('codigo', 'like', 'HIST-GF-%')->orderByDesc('anio')->get()->map(fn ($c) => [
            'campana' => $c, 'respuestas' => DB::table('egresado_perfil_versiones')->where('campana_id', $c->id)->where('canal', 'historico')->count(),
        ]);

        return ['historicas' => $historicas, 'servicio' => [
            'registros' => ServicioPeru::count(), 'corte' => ServicioPeru::max('fecha_corte'), 'fuente' => ServicioPeru::latest('updated_at')->value('fuente'),
        ]];
    }

    // ── Servicio al Perú ───────────────────────────────────────────────────────────────

    public function servicioPeru()
    {
        $this->soloGestion();
        $pob = app(CampanaFlujoService::class)->poblacion();
        $filas = ServicioPeru::with('user:id,name,apellidos,dni')->get()->map(fn (ServicioPeru $s) => [
            'r' => $s,
            'nombre' => trim(($s->user?->apellidos ?? '') . ', ' . ($s->user?->name ?? ''), ', '),
            'dni' => $s->user?->dni,
            'padron' => $pob->get($s->user_id),
        ])->sortBy('nombre')->values();

        return view('seguimiento_egresados.servicio_peru', ['filas' => $filas, 'estados' => ServicioPeru::ESTADOS]);
    }

    public function servicioPeruGuardar(Request $request, ServicioPeru $registro)
    {
        $this->soloGestion();
        $v = $request->validate([
            'estado_servicio' => ['nullable', Rule::in(array_keys(ServicioPeru::ESTADOS))],
            'no_ubicable' => 'nullable|boolean', 'extension_solicitada' => 'nullable|boolean', 'extension_aceptada' => 'nullable|boolean',
            'tiene_resolucion' => 'nullable|boolean',
            'resolucion' => 'nullable|string|max:200', 'documentos_pronabec' => 'nullable|string|max:80', 'ayuda_tramite' => 'nullable|string|max:80',
            'trabajo' => 'nullable|string|max:2000', 'observaciones_2025' => 'nullable|string|max:2000', 'observaciones_2026' => 'nullable|string|max:2000',
        ]);
        foreach (['no_ubicable', 'extension_solicitada', 'extension_aceptada', 'tiene_resolucion'] as $b) $v[$b] = $request->boolean($b);
        $registro->fill($v + ['actualizado_por' => auth()->id()])->save();

        return redirect()->to(route('seguimiento.servicio-peru') . '#s' . $registro->id)->with('success', 'Se guardaron los cambios de ' . trim($registro->user?->name . ' ' . $registro->user?->apellidos) . '.');
    }
}
