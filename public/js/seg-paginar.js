/**
 * Paginación en el navegador para las listas del módulo de seguimiento (la lista completa ya está en la página:
 * los filtros y el «marcar todos» siguen trabajando sobre TODA la lista; la página solo decide qué se ve).
 *
 *   const pag = SegPaginar(items, { clave: 'asignar' });   // opcional: tamanos, inicio, despuesDe
 *   item.dataset.coincide = '0' | '1'   // lo pone el filtro de cada vista
 *   pag.refrescar()                      // tras filtrar (vuelve a la página 1)
 *
 * El tamaño elegido (25/50/100/Todos) se recuerda por lista en localStorage.
 */
(function () {

    window.SegPaginar = function (items, opciones) {
        opciones = opciones || {};
        items = Array.from(items);
        if (!items.length) return { refrescar() {}, coinciden: () => [] };

        // Tamaños de página (0 = todos); las tarjetas grandes usan tamaños menores, p. ej. [10, 25, 50, 0].
        const TAMANOS = opciones.tamanos || [25, 50, 100, 0];
        const clave = 'seg-pag-' + (opciones.clave || 'lista');
        let tam = parseInt(localStorage.getItem(clave), 10);
        if (!TAMANOS.includes(tam)) tam = TAMANOS[0];
        let pagina = 1;

        const nav = document.createElement('nav');
        nav.className = 'seg-pag';
        nav.setAttribute('aria-label', 'Páginas de la lista');
        (opciones.despuesDe || items[items.length - 1]).after(nav);
        const inicio = opciones.inicio || items[0].parentElement;

        const coinciden = () => items.filter(el => el.dataset.coincide !== '0');

        const boton = (texto, p, extra) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'seg-pag-btn' + (extra || '');
            b.innerHTML = texto;
            if (p === null) b.disabled = true; else b.dataset.pagina = p;
            return b;
        };

        const pintar = () => {
            const lista = coinciden();
            const total = lista.length;
            const paginas = tam ? Math.max(1, Math.ceil(total / tam)) : 1;
            pagina = Math.min(Math.max(1, pagina), paginas);
            const desde = tam ? (pagina - 1) * tam : 0;
            const hasta = tam ? desde + tam : total;

            items.forEach(el => { el.hidden = true; });
            lista.slice(desde, hasta).forEach(el => { el.hidden = false; });

            nav.innerHTML = '';
            // Listas cortas (una sola página): sin barra de páginas.
            nav.hidden = total <= TAMANOS[0];
            if (nav.hidden) return;

            const info = document.createElement('span');
            info.className = 'seg-pag-info';
            info.textContent = `${desde + 1}–${Math.min(hasta, total)} de ${total}`;
            nav.appendChild(info);

            if (paginas > 1) {
                const grupo = document.createElement('div');
                grupo.className = 'seg-pag-botones';
                grupo.appendChild(boton('<i class="fas fa-chevron-left" aria-hidden="true"></i><span class="sr-only">Anterior</span>', pagina > 1 ? pagina - 1 : null));
                // Números: primera, última y dos vecinas de la actual; «…» para los saltos.
                const nums = [...new Set([1, pagina - 1, pagina, pagina + 1, paginas])].filter(n => n >= 1 && n <= paginas).sort((a, b) => a - b);
                nums.forEach((n, i) => {
                    if (i && n - nums[i - 1] > 1) {
                        const s = document.createElement('span');
                        s.className = 'seg-pag-salto';
                        s.textContent = '…';
                        grupo.appendChild(s);
                    }
                    const b = boton(String(n), n, n === pagina ? ' is-activa' : '');
                    if (n === pagina) b.setAttribute('aria-current', 'page');
                    grupo.appendChild(b);
                });
                grupo.appendChild(boton('<i class="fas fa-chevron-right" aria-hidden="true"></i><span class="sr-only">Siguiente</span>', pagina < paginas ? pagina + 1 : null));
                nav.appendChild(grupo);
            }

            if (total > TAMANOS[0]) {
                const sel = document.createElement('label');
                sel.className = 'seg-pag-tam';
                sel.innerHTML = '<span>Ver</span><select class="form-control form-control-sm">'
                    + TAMANOS.map(t => `<option value="${t}" ${t === tam ? 'selected' : ''}>${t || 'Todos'}</option>`).join('')
                    + '</select>';
                nav.appendChild(sel);
            }
        };

        nav.addEventListener('click', e => {
            const b = e.target.closest('[data-pagina]');
            if (!b) return;
            pagina = parseInt(b.dataset.pagina, 10);
            pintar();
            const arriba = inicio.getBoundingClientRect().top;
            if (arriba < 0) window.scrollBy({ top: arriba - 80, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        });
        nav.addEventListener('change', e => {
            if (!e.target.matches('select')) return;
            tam = parseInt(e.target.value, 10);
            localStorage.setItem(clave, String(tam));
            pagina = 1;
            pintar();
        });

        pintar();

        return {
            /** Tras filtrar: vuelve a la página 1 (o se queda en la actual con { mantener: true }). */
            refrescar(o) { if (!(o && o.mantener)) pagina = 1; pintar(); },
            coinciden,
        };
    };
})();
