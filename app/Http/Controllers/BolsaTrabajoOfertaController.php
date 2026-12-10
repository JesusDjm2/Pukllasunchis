<?php

namespace App\Http\Controllers;

use App\Models\BolsaTrabajoOferta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class BolsaTrabajoOfertaController extends Controller
{
    private const ALLOWED_HTML_TAGS = '<p><br><br/><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><blockquote>';

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'detalles' => 'required|string|max:50000',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'nombre_publicador' => 'required|string|max:255',
            'telefono_publicador' => 'nullable|string|max:50',
            'relacion_publicador' => 'nullable|string|max:255',
            'numero_correo' => 'nullable|string|max:50',
        ]);

        $ruta = null;
        if ($request->hasFile('imagen')) {
            $dir = public_path('img/bolsa-trabajo-ofertas');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $archivo = $request->file('imagen');
            $nombre = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $archivo->getClientOriginalName());
            $archivo->move($dir, $nombre);
            $ruta = 'img/bolsa-trabajo-ofertas/'.$nombre;
        }

        BolsaTrabajoOferta::create([
            'nombre' => $validated['nombre'],
            'detalles' => $this->sanitizeDetalles($validated['detalles']),
            'imagen' => $ruta,
            'nombre_publicador' => $validated['nombre_publicador'],
            'telefono_publicador' => $validated['telefono_publicador'] ?? null,
            'relacion_publicador' => $validated['relacion_publicador'] ?? null,
            'numero_correo' => $validated['numero_correo'] ?? null,
        ]);

        $bolsaQuery = array_filter([
            'anio' => $request->input('bolsa_listado_anio'),
            'mes' => $request->input('bolsa_listado_mes'),
        ], fn ($v) => $v !== null && $v !== '');

        $redirect = $request->input('redirect_to') === 'bolsa'
            ? redirect()->route('bolsa', $bolsaQuery)->with('success', 'Tu registro fue enviado correctamente.')
            : redirect()->route('index')->with('success', 'Tu registro fue enviado correctamente. Puedes verlo en Bolsa de trabajo.');

        return $redirect;
    }

    public function index(Request $request)
    {
        $this->ensureAdminBolsa();
        $f = $request->validate([
            'buscar' => 'nullable|string|max:100',
            'estado' => 'nullable|in:vigente,por_vencer,vencida,programada',
            'anio' => 'nullable|integer|min:2000|max:2100',
            'mes' => 'nullable|integer|between:1,12',
        ]);

        // Vigencia = publicación + DIAS_VIGENCIA (calculada, igual que BolsaTrabajoOferta::vigente).
        $hoy = now()->startOfDay();
        $inicioVigencia = $hoy->copy()->subDays(BolsaTrabajoOferta::DIAS_VIGENCIA)->toDateString();
        $porVencerDesde = $hoy->copy()->subDays(BolsaTrabajoOferta::DIAS_VIGENCIA - 5)->toDateString();
        $estados = [
            'vigente' => fn ($q) => $q->whereBetween('fecha_publicacion', [$inicioVigencia, $hoy->toDateString()]),
            'por_vencer' => fn ($q) => $q->whereBetween('fecha_publicacion', [$inicioVigencia, $porVencerDesde]),
            'vencida' => fn ($q) => $q->where('fecha_publicacion', '<', $inicioVigencia),
            'programada' => fn ($q) => $q->where('fecha_publicacion', '>', $hoy->toDateString()),
        ];

        $base = BolsaTrabajoOferta::query()
            ->when($f['anio'] ?? null, fn ($q, $v) => $q->where('anio', (int) $v))
            ->when($f['mes'] ?? null, fn ($q, $v) => $q->where('mes', (int) $v))
            ->when(trim($f['buscar'] ?? ''), fn ($q, $b) => $q->where(fn ($w) => $w->where('nombre', 'like', "%$b%")
                ->orWhere('nombre_publicador', 'like', "%$b%")->orWhere('detalles', 'like', "%$b%")));

        $resumen = ['total' => (clone $base)->count()];
        foreach ($estados as $clave => $filtro) {
            $resumen[$clave] = $filtro(clone $base)->count();
        }

        $ofertas = (clone $base)
            ->when($f['estado'] ?? null, fn ($q, $e) => $estados[$e]($q))
            ->orderByDesc('fecha_publicacion')->orderByDesc('id')
            ->paginate(12)->withQueryString();
        $anios = BolsaTrabajoOferta::query()->select('anio')->distinct()->orderByDesc('anio')->pluck('anio');
        $mesesNombres = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        $docente = auth()->user()?->docente;

        return view('bolsa.ofertas.index', compact('ofertas', 'anios', 'mesesNombres', 'docente', 'resumen', 'f'));
    }

    public function edit(BolsaTrabajoOferta $oferta)
    {
        $this->ensureAdminBolsa();

        $docente = auth()->user()?->docente;

        return view('bolsa.ofertas.edit', compact('oferta', 'docente'));
    }

    public function update(Request $request, BolsaTrabajoOferta $oferta)
    {
        $this->ensureAdminBolsa();

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'detalles' => 'required|string|max:50000',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'fecha_publicacion' => 'required|date',
            'nombre_publicador' => 'required|string|max:255',
            'telefono_publicador' => 'nullable|string|max:50',
            'relacion_publicador' => 'nullable|string|max:255',
            'numero_correo' => 'nullable|string|max:50',
        ]);

        $data = [
            'nombre' => $validated['nombre'],
            'detalles' => $this->sanitizeDetalles($validated['detalles']),
            'fecha_publicacion' => $validated['fecha_publicacion'],
            'nombre_publicador' => $validated['nombre_publicador'],
            'telefono_publicador' => $validated['telefono_publicador'] ?? null,
            'relacion_publicador' => $validated['relacion_publicador'] ?? null,
            'numero_correo' => $validated['numero_correo'] ?? null,
        ];

        if ($request->hasFile('imagen')) {
            if ($oferta->imagen && File::exists(public_path($oferta->imagen))) {
                File::delete(public_path($oferta->imagen));
            }
            $dir = public_path('img/bolsa-trabajo-ofertas');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $archivo = $request->file('imagen');
            $nombre = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $archivo->getClientOriginalName());
            $archivo->move($dir, $nombre);
            $data['imagen'] = 'img/bolsa-trabajo-ofertas/'.$nombre;
        }

        $oferta->update($data);

        return redirect()->route('bolsa-trabajo.ofertas.index', array_filter($request->only(['anio', 'mes', 'estado', 'buscar'])))
            ->with('success', 'Oferta actualizada correctamente.');
    }

    public function destroy(Request $request, BolsaTrabajoOferta $oferta)
    {
        $this->ensureAdminBolsa();

        if ($oferta->imagen && File::exists(public_path($oferta->imagen))) {
            File::delete(public_path($oferta->imagen));
        }
        $oferta->delete();

        return redirect()->route('bolsa-trabajo.ofertas.index', array_filter($request->only(['anio', 'mes', 'estado', 'buscar'])))
            ->with('success', 'Oferta eliminada.');
    }

    private function ensureAdminBolsa(): void
    {
        $user = auth()->user();
        // Coordinación de seguimiento gestiona la bolsa junto con el módulo de egresados; super-admin, por su rol de sistema.
        if (! $user || (! $user->hasAnyRole(['admin', 'adminB', 'docente', 'super-admin', 'seguimiento-egresados']))) {
            abort(403);
        }
    }

    private function sanitizeDetalles(string $html): string
    {
        return strip_tags($html, self::ALLOWED_HTML_TAGS);
    }
}
