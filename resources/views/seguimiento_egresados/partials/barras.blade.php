{{-- Barras horizontales de una variable. $titulo, $filas ([etiqueta, cantidad, %]), $nota opcional. --}}
<div class="seg-var">
    <h4>{{ $titulo }}</h4>
    @if (! empty($nota))<p>{{ $nota }}</p>@endif
    @forelse ($filas as [$etq, $n, $pct])
        <div class="seg-bar {{ $etq === 'Sin dato' ? 'is-sin-dato' : '' }}">
            <span>{{ $etq }}</span>
            <span class="seg-bar-valor">{{ $n }} <small>· {{ $pct }} %</small></span>
            <div class="seg-bar-pista" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>
        </div>
    @empty
        <p class="small text-muted mb-0">Sin respuestas todavía.</p>
    @endforelse
</div>
