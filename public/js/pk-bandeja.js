/*
 * Bandejas de solicitudes de Titulación (tablas .ca-tabla): un clic en cualquier parte de la fila abre o
 * cierra su detalle, como si se pulsara su botón «Ver / Revisar / Atender» (.js-ca-revisar). Los enlaces,
 * botones, campos y texto seleccionado siguen funcionando igual. El despliegue en sí lo hace el script de
 * cada vista (escucha el clic en .js-ca-revisar); este archivo solo lo dispara.
 */
(function () {
    if (window.__pkBandeja) return;
    window.__pkBandeja = true;
    document.addEventListener('click', function (e) {
        var fila = e.target.closest('.ca-tabla tr.ca-fila');
        if (!fila || e.target.closest('a, button, input, select, textarea, label, summary, details, form')) return;
        if (window.getSelection && String(window.getSelection()).length) return; // estaba copiando texto
        var boton = fila.querySelector('.js-ca-revisar');
        if (boton) boton.click();
    });
})();
