<script>
    (function () {
        document.addEventListener('click', function (e) {
            var b = e.target.closest('.js-ca-revisar');
            if (!b) return;
            var det = document.getElementById(b.getAttribute('aria-controls'));
            if (!det) return;
            det.hidden = !det.hidden;
            b.setAttribute('aria-expanded', det.hidden ? 'false' : 'true');
        });

        var params = new URLSearchParams(location.search);
        var resaltar = params.get('resaltar');
        if (resaltar) {
            var fila = document.getElementById('rdti-' + resaltar);
            if (fila) fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        var abierta = document.querySelector('.ca-detalle:not([hidden])');
        if (abierta && abierta.previousElementSibling) {
            setTimeout(function () { abierta.previousElementSibling.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 200);
        }

        document.querySelectorAll('.js-rdti-toggle').forEach(function (chk) {
            var form = chk.closest('form');
            var fieldset = form && form.querySelector('.js-rdti-fieldset');
            var submit = form && form.querySelector('.js-rdti-submit');
            if (!fieldset) return;
            chk.addEventListener('change', function () {
                fieldset.hidden = !chk.checked;
                fieldset.disabled = !chk.checked;
                if (submit) {
                    submit.innerHTML = chk.checked
                        ? '<i class="fas fa-gavel mr-1"></i>Atender y enviar correo con RD'
                        : '<i class="fas fa-gavel mr-1"></i>Marcar como atendida';
                }
            });
        });

        function generarMensaje(box, forzar) {
            var sel = box.querySelector('.js-rdti-select');
            var inpNum = box.closest('form')?.querySelector('input[name="numero_rd"]');
            var num = (sel && sel.selectedOptions[0]?.dataset.numero) || (inpNum ? inpNum.value.trim() : '');
            num = num.replace(/^R\.?\s?D\.?\s*(N°|N\.°|No\.?)?\s*/i, '').trim();
            var titulo = box.dataset.titulo || 'su Trabajo de Investigación';
            var asunto = box.querySelector('.js-rdti-asunto');
            var mensaje = box.querySelector('.js-rdti-mensaje');
            if (asunto && (forzar || !asunto.dataset.editado)) {
                asunto.value = 'Aprobación de Trabajo de Investigación' + (num ? ' — RD N° ' + num : '');
            }
            if (mensaje && (forzar || !mensaje.dataset.editado)) {
                var conNum = num ? ' N.° ' + num : '';
                mensaje.value = 'Por medio del presente, le comunicamos formalmente que se ha aprobado su Trabajo de Investigación titulado «' + titulo + '».\n\n'
                    + 'Adjuntamos a este correo la Resolución Directoral' + conNum + ' que formaliza dicha aprobación, para su conocimiento y fines correspondientes.';
            }
        }

        document.querySelectorAll('.rt-correo-box').forEach(function (box) {
            var asunto = box.querySelector('.js-rdti-asunto');
            var mensaje = box.querySelector('.js-rdti-mensaje');
            var sel = box.querySelector('.js-rdti-select');
            var btn = box.querySelector('.js-rdti-regenerar');

            if (asunto) asunto.addEventListener('input', function () { asunto.dataset.editado = '1'; });
            if (mensaje) mensaje.addEventListener('input', function () { mensaje.dataset.editado = '1'; });
            if (sel) sel.addEventListener('change', function () { generarMensaje(box, false); });
            if (btn) btn.addEventListener('click', function () {
                if (asunto) delete asunto.dataset.editado;
                if (mensaje) delete mensaje.dataset.editado;
                generarMensaje(box, true);
            });
        });
    })();
</script>
