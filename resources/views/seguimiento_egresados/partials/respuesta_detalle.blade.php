{{-- Detalle legible de una respuesta de la encuesta de seguimiento. Espera $d (array con los datos respondidos) y,
     opcional, $preguntas (clave => texto de las preguntas propias del formulario con que se respondió). --}}
@php
    $d = $d ?? [];
    $si = fn ($v) => $v === null || $v === '' ? null : ($v === true || $v === 'si' || $v === 1 || $v === '1' ? 'Sí' : ($v === false || $v === 'no' ? 'No' : $v));
    $etq = [
        'trabaja' => ['si' => 'Sí trabaja', 'no' => 'No trabaja', 'prefiero_no_responder' => 'Prefiere no responder'],
        'busqueda' => ['primer_empleo' => 'Busca su primer trabajo', 'con_experiencia' => 'Busca trabajo (con experiencia)', 'otras_oportunidades' => 'Busca otras oportunidades', 'no_busco' => 'No busca', 'prefiero_no_responder' => 'Prefiere no responder'],
        'apoyo' => ['empleo' => 'Búsqueda de empleo', 'pedagogia' => 'Práctica pedagógica', 'titulacion' => 'Titulación o trámites', 'formacion' => 'Formación continua', 'bienestar' => 'Bienestar personal', 'otro' => 'Otro', 'privado' => 'Prefiere conversarlo en privado'],
    ];
    $lugar = fn ($l) => collect([$l['localidad'] ?? null, $l['distrito'] ?? null, $l['provincia'] ?? null, $l['departamento'] ?? null])->filter()->implode(', ');
    $filas = array_filter([
        'Nombre preferido' => $d['contacto']['nombre_preferido'] ?? null,
        'Programa' => $d['contacto']['programa'] ?? null,
        'Año de egreso' => $d['contacto']['egreso'] ?? null,
        'Correo' => $d['contacto']['correo'] ?? null,
        'Teléfono' => $d['contacto']['telefono'] ?? null,
        'Medio preferido' => $d['contacto']['medio'] ?? null,
        'Residencia' => $lugar($d['residencia'] ?? []) ?: null,
        'Situación laboral' => $etq['trabaja'][$d['trabaja'] ?? ''] ?? null,
        'Búsqueda de empleo' => $etq['busqueda'][$d['busqueda'] ?? ''] ?? null,
        'Otros estudios' => $d['formacion']['estudios'] ?? null,
        'Le gustaría aprender' => $d['formacion']['temas'] ?? null,
        'Tema prioritario' => $d['formacion']['prioridad'] ?? null,
        'Puede compartir' => $d['formacion']['compartir'] ?? null,
        'Solicita apoyo' => ! empty($d['apoyo']['solicitar']) ? ($etq['apoyo'][$d['apoyo']['tema'] ?? ''] ?? 'Sí') . (! empty($d['apoyo']['detalle']) ? ' · ' . $d['apoyo']['detalle'] : '') : null,
        'Reporta discrepancia' => ! empty($d['discrepancia']['reportar']) ? ($d['discrepancia']['detalle'] ?? 'Sí') : null,
        'Lugar para encuentros' => $d['encuentros']['lugar'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');
    // Preguntas propias de la campaña: $preguntas = [clave => texto de la pregunta] del formulario con que se respondió.
    $preguntas = $preguntas ?? [];
    foreach ($d['extra'] ?? [] as $clave => $valor) {
        if ($valor === null || $valor === '') continue;
        $filas[$preguntas[$clave] ?? 'Pregunta de campaña'] = $valor === 'si' ? 'Sí' : ($valor === 'no' ? 'No' : $valor);
    }
@endphp
@if ($filas || ! empty($d['trabajos']))
    <dl class="al-datos mb-2">
        @foreach ($filas as $etiqueta => $valor)
            <div class="al-dato"><dt>{{ $etiqueta }}</dt><dd>{{ $valor }}</dd></div>
        @endforeach
    </dl>
    @foreach ($d['trabajos'] ?? [] as $i => $t)
        @if (! empty($t['institucion']) || ! empty($t['cargo']))
            <div class="job mb-2">
                <strong>Empleo {{ $i + 1 }}:</strong> {{ $t['institucion'] ?? '—' }} · {{ $t['cargo'] ?? '—' }}
                <div class="small text-muted">
                    {{ $t['inicio'] ?? 's/f' }} – {{ $t['fin'] ?? 'actual' }}
                    @if ($lugar($t['lugar'] ?? [])) · {{ $lugar($t['lugar']) }}@endif
                    @if (! empty($t['educativo'])) · Sector educativo @endif
                    @if (! empty($t['docencia'])) · Docencia directa @endif
                    @if (($t['eib'] ?? null) === 'si') · EIB @endif
                </div>
            </div>
        @endif
    @endforeach
@else
    <p class="small text-muted mb-0">Sin respuestas registradas.</p>
@endif
