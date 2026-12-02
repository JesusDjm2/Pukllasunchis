{{-- Barra de herramientas para vistas institucionales compactas (Super Admin e Investigador).
     Permite buscar al instante por grupo, estudiante, curso o programa, filtrar por estado
     y expandir/colapsar todos los grupos de una sola vez. --}}
<div class="tq-barra-compacta" data-tq-barra>
    <div class="tq-barra-buscar">
        <i class="fas fa-search"></i>
        <input type="search" class="tq-barra-input" placeholder="Buscar grupo, estudiante, curso o programa…" data-tq-buscar autocomplete="off">
    </div>
    <div class="tq-barra-filtros" role="group" aria-label="Filtrar por estado">
        <button type="button" class="tq-pill is-activo" data-tq-estado="todos">Todos</button>
        <button type="button" class="tq-pill" data-tq-estado="en_proceso">En proceso</button>
        <button type="button" class="tq-pill" data-tq-estado="finalizado">Finalizados</button>
        <button type="button" class="tq-pill" data-tq-estado="sin_entrega">Sin entrega</button>
        <button type="button" class="tq-pill" data-tq-estado="destacados">4–5 ★</button>
        <button type="button" class="tq-pill" data-tq-estado="baja">1–2 ★</button>
        <button type="button" class="tq-pill" data-tq-estado="sin_valorar">Sin valorar</button>
        <button type="button" class="tq-pill" data-tq-estado="repositorio">Repositorio</button>
    </div>
    <div class="tq-barra-acciones">
        <span class="al-badge is-muted" data-tq-contador>{{ $total }} de {{ $total }}</span>
        <button type="button" class="al-btn al-btn-borde al-btn-sm" data-tq-expandir-todo title="Expandir todos los visibles">
            <i class="fas fa-expand-alt"></i> <span class="d-none d-sm-inline">Expandir</span>
        </button>
        <button type="button" class="al-btn al-btn-borde al-btn-sm" data-tq-colapsar-todo title="Colapsar todos">
            <i class="fas fa-compress-alt"></i> <span class="d-none d-sm-inline">Colapsar</span>
        </button>
    </div>
</div>

@once
    <script src="{{ asset('js/pk-taqe-compacto.js') }}?v={{ filemtime(public_path('js/pk-taqe-compacto.js')) }}" defer></script>
@endonce
