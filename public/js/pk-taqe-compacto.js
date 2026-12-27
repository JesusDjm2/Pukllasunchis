/**
 * Barra compacta para vistas institucionales de Investigaciones (Super Admin e Investigador):
 * búsqueda instantánea por grupo/estudiante/curso/programa, filtro por estado y expandir/colapsar todo.
 */
document.addEventListener('DOMContentLoaded', function () {
    var barra = document.querySelector('[data-tq-barra]');
    if (!barra) return;

    var inputBuscar = barra.querySelector('[data-tq-buscar]');
    var botonesEstado = barra.querySelectorAll('[data-tq-estado]');
    var contador = barra.querySelector('[data-tq-contador]');
    var btnExpandir = barra.querySelector('[data-tq-expandir-todo]');
    var btnColapsar = barra.querySelector('[data-tq-colapsar-todo]');
    var grupos = Array.prototype.slice.call(document.querySelectorAll('[data-tq-grupo]'));
    var sinResultados = document.querySelector('[data-tq-sin-resultados]');

    var estadoActual = 'todos';
    var total = grupos.length;

    function normalizar(texto) {
        return (texto || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function coincideEstado(el, estado) {
        if (estado === 'todos') return true;
        if (estado === 'en_proceso') return el.dataset.estado !== 'finalizado';
        if (estado === 'finalizado') return el.dataset.estado === 'finalizado';
        if (estado === 'sin_entrega') return el.dataset.entregado !== '1';
        var prom = el.dataset.promedio !== '' ? parseFloat(el.dataset.promedio) : null;
        if (estado === 'destacados') return prom !== null && prom >= 4;
        if (estado === 'baja') return prom !== null && prom <= 2.5;
        if (estado === 'sin_valorar') return prom === null;
        if (estado === 'repositorio') return el.dataset.repositorio === '1';
        return true;
    }

    function aplicarFiltros() {
        var termino = normalizar(inputBuscar ? inputBuscar.value.trim() : '');
        var visibles = 0;

        grupos.forEach(function (el) {
            var texto = normalizar(el.dataset.buscar);
            var ok = coincideEstado(el, estadoActual) && (!termino || texto.indexOf(termino) !== -1);
            el.hidden = !ok;
            if (ok) visibles++;
        });

        if (contador) contador.textContent = visibles + ' de ' + total;
        if (sinResultados) sinResultados.classList.toggle('d-none', visibles > 0);
    }

    if (inputBuscar) {
        inputBuscar.addEventListener('input', aplicarFiltros);
    }

    botonesEstado.forEach(function (btn) {
        btn.addEventListener('click', function () {
            estadoActual = btn.dataset.tqEstado || 'todos';
            botonesEstado.forEach(function (b) { b.classList.toggle('is-activo', b === btn); });
            aplicarFiltros();
        });
    });

    if (btnExpandir) {
        btnExpandir.addEventListener('click', function () {
            grupos.forEach(function (el) { if (!el.hidden) el.open = true; });
        });
    }

    if (btnColapsar) {
        btnColapsar.addEventListener('click', function () {
            grupos.forEach(function (el) { el.open = false; });
        });
    }
});
