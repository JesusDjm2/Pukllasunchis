<?php

namespace App\Http\Controllers\Admision;

use App\Http\Controllers\Controller;
use App\Models\AdminPpd;
use App\Models\PostulantesPpd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminPpdController extends Controller
{
    public function create()
    {
        return view('alumnos.postulantes.admision.ppd.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'anio' => 'required|integer|min:2015|max:2100',
            'fecha_inicio' => 'nullable|date',
            'fecha_cierre' => ['nullable', 'date', Rule::when($request->filled('fecha_inicio'), 'after_or_equal:fecha_inicio')],
            'estado' => 'nullable|boolean',
        ]);

        $data['estado'] = $request->boolean('estado');

        DB::transaction(function () use ($data) {
            if ($data['estado']) {
                AdminPpd::where('estado', true)->update(['estado' => false]);
            }

            AdminPpd::create($data);
        });

        return redirect()
            ->route('admin-fids.index')
            ->with('success', 'Proceso PPD creado correctamente.');
    }

    public function edit(AdminPpd $admin_ppd)
    {
        return view('alumnos.postulantes.admision.ppd.edit', compact('admin_ppd'));
    }

    public function update(Request $request, AdminPpd $admin_ppd)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'anio' => 'required|integer|min:2015|max:2100',
            'fecha_inicio' => 'nullable|date',
            'fecha_cierre' => ['nullable', 'date', Rule::when($request->filled('fecha_inicio'), 'after_or_equal:fecha_inicio')],
            'estado' => 'nullable|boolean',
        ]);

        $data['estado'] = $request->boolean('estado');

        DB::transaction(function () use ($data, $admin_ppd) {
            if ($data['estado']) {
                AdminPpd::where('id', '!=', $admin_ppd->id)
                    ->update(['estado' => false]);
            }

            $admin_ppd->update($data);
        });

        return redirect()
            ->route('admin-fids.index')
            ->with('success', 'Proceso de admisión actualizado correctamente.');
    }

    public function destroy(AdminPpd $admin_ppd)
    {
        $admin_ppd->delete();

        return redirect()
            ->route('admin-fids.index')
            ->with('success', 'Proceso PPD eliminado correctamente.');
    }

    public function asociarSinRelacion(AdminPpd $admin_ppd)
    {
        $sinRelacion = PostulantesPpd::whereNull('admin_ppds_id')->count();
        if ($sinRelacion === 0) {
            return redirect()->route('admin-fids.index')
                ->with('info', 'No hay postulantes PPD sin relación para asociar.');
        }

        PostulantesPpd::whereNull('admin_ppds_id')
            ->update(['admin_ppds_id' => $admin_ppd->id]);

        return redirect()->route('admin-fids.index')
            ->with('success', "Se asociaron {$sinRelacion} postulantes PPD al periodo '{$admin_ppd->nombre}'.");
    }
}
