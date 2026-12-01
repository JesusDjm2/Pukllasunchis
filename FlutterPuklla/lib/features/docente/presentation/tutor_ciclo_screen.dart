import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/puklla_dashboard_styles.dart';
import '../../../core/widgets/empty_state.dart';
import '../../../core/widgets/error_state.dart';
import '../../../core/widgets/puklla_avatar.dart';
import '../../../core/widgets/puklla_preloader.dart';
import '../application/docente_providers.dart';
import '../data/docente_repository.dart';
import '../data/docente_tutor_dashboard.dart';

/// Un ciclo que tutorea (espejo de tutor/ciclo en la web): sus alumnos con contacto y quién está desaprobando,
/// y el correo a uno, varios o todos.
class TutorCicloScreen extends ConsumerStatefulWidget {
  const TutorCicloScreen({super.key, required this.cicloId});

  final int cicloId;

  @override
  ConsumerState<TutorCicloScreen> createState() => _TutorCicloScreenState();
}

class _TutorCicloScreenState extends ConsumerState<TutorCicloScreen> {
  final Set<String> _elegidos = {};
  bool _soloEnRiesgo = false;

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(tutorCicloProvider(widget.cicloId));

    return Scaffold(
      backgroundColor: PukllaDashboardStyles.backgroundColor(context),
      appBar: AppBar(
        title: Text(async.valueOrNull?.titulo ?? 'Ciclo', style: const TextStyle(fontWeight: FontWeight.w800)),
      ),
      floatingActionButton: async.valueOrNull == null
          ? null
          : FloatingActionButton.extended(
              onPressed: () => _escribir(async.valueOrNull!),
              backgroundColor: AppColors.goldHover,
              icon: const Icon(Icons.mail_outline_rounded),
              label: Text(_elegidos.isEmpty ? 'Escribir a todos' : 'Escribir a ${_elegidos.length}'),
            ),
      body: async.when(
        loading: () => const PukllaPreloader.inline(mensaje: 'Cargando a tus alumnos...'),
        error: (e, _) => ErrorState(
          message: e is ApiException ? e.message : 'No se pudo cargar el ciclo.',
          onRetry: () => ref.invalidate(tutorCicloProvider(widget.cicloId)),
        ),
        data: (ciclo) {
          final alumnos = _soloEnRiesgo ? ciclo.alumnos.where((a) => a.enRiesgo).toList() : ciclo.alumnos;
          final enRiesgo = ciclo.alumnos.where((a) => a.enRiesgo).length;
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(tutorCicloProvider(widget.cicloId));
              await ref.read(tutorCicloProvider(widget.cicloId).future);
            },
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 96),
              children: [
                Text(
                  [ciclo.programa, if (ciclo.periodo != null) 'Periodo ${ciclo.periodo}', '${ciclo.alumnos.length} alumnos']
                      .whereType<String>()
                      .join(' · '),
                  style: TextStyle(fontSize: 12.5, color: PukllaDashboardStyles.textSecondary(context)),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  children: [
                    FilterChip(
                      label: Text('En riesgo ($enRiesgo)'),
                      selected: _soloEnRiesgo,
                      onSelected: (v) => setState(() => _soloEnRiesgo = v),
                    ),
                    if (_elegidos.isNotEmpty)
                      ActionChip(label: const Text('Quitar selección'), onPressed: () => setState(_elegidos.clear)),
                  ],
                ),
                const SizedBox(height: 8),
                if (alumnos.isEmpty)
                  const EmptyState(icon: Icons.groups_outlined, message: 'No hay alumnos para mostrar.')
                else
                  for (final a in alumnos)
                    _AlumnoTile(
                      alumno: a,
                      elegido: _elegidos.contains(a.clave),
                      onElegir: (v) => setState(() => v ? _elegidos.add(a.clave) : _elegidos.remove(a.clave)),
                    ),
              ],
            ),
          );
        },
      ),
    );
  }

  Future<void> _escribir(TutorCicloDetalle ciclo) async {
    final destinatarios = _elegidos.isEmpty ? ciclo.alumnos.map((a) => a.clave).toList() : _elegidos.toList();
    final enviado = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => _MensajeSheet(cicloId: ciclo.id, destinatarios: destinatarios),
    );
    if (enviado != null && mounted) {
      setState(_elegidos.clear);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(enviado)));
    }
  }
}

class _AlumnoTile extends StatelessWidget {
  const _AlumnoTile({required this.alumno, required this.elegido, required this.onElegir});

  final TutorAlumno alumno;
  final bool elegido;
  final ValueChanged<bool> onElegir;

  @override
  Widget build(BuildContext context) {
    final secundario = PukllaDashboardStyles.textSecondary(context);
    final iniciales = alumno.nombre.split(' ').where((p) => p.isNotEmpty).take(2).map((p) => p[0].toUpperCase()).join();
    final telefono = alumno.telefono?.replaceAll(RegExp(r'\D'), '');

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: PukllaDashboardStyles.cardDecoration(
        context,
        radius: 14,
        customBorder: alumno.enRiesgo ? const Color(0xFFDC2626).withValues(alpha: 0.35) : null,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Checkbox(value: elegido, onChanged: (v) => onElegir(v ?? false)),
              PukllaAvatar(fotoUrl: alumno.foto, iniciales: iniciales, size: 38, borderWidth: 1),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(alumno.nombre,
                        style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: PukllaDashboardStyles.textPrimary(context))),
                    Text(
                      [
                        if (alumno.promedio != null) 'Promedio ${alumno.promedio!.toStringAsFixed(1)}',
                        if (alumno.pendientes > 0) '${alumno.pendientes} pendiente(s)',
                      ].join(' · '),
                      style: TextStyle(fontSize: 11.5, color: secundario),
                    ),
                  ],
                ),
              ),
              if (telefono != null && telefono.length >= 9)
                IconButton(
                  tooltip: 'WhatsApp',
                  icon: const Icon(Icons.chat_outlined, color: Color(0xFF16A34A)),
                  onPressed: () => launchUrl(Uri.parse('https://wa.me/51${telefono.substring(telefono.length - 9)}'),
                      mode: LaunchMode.externalApplication),
                ),
              if (alumno.correo != null)
                IconButton(
                  tooltip: 'Correo',
                  icon: const Icon(Icons.mail_outline_rounded),
                  onPressed: () => launchUrl(Uri(scheme: 'mailto', path: alumno.correo)),
                ),
            ],
          ),
          if (alumno.enRiesgo)
            Padding(
              padding: const EdgeInsets.only(left: 48, top: 2),
              child: Text('Desaprobando: ${alumno.desaprobados.join(', ')}',
                  style: const TextStyle(fontSize: 11.5, color: Color(0xFFDC2626), height: 1.3)),
            ),
        ],
      ),
    );
  }
}

class _MensajeSheet extends ConsumerStatefulWidget {
  const _MensajeSheet({required this.cicloId, required this.destinatarios});

  final int cicloId;
  final List<String> destinatarios;

  @override
  ConsumerState<_MensajeSheet> createState() => _MensajeSheetState();
}

class _MensajeSheetState extends ConsumerState<_MensajeSheet> {
  final _form = GlobalKey<FormState>();
  final _asunto = TextEditingController();
  final _mensaje = TextEditingController();
  bool _enviando = false;

  @override
  void dispose() {
    _asunto.dispose();
    _mensaje.dispose();
    super.dispose();
  }

  Future<void> _enviar() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _enviando = true);
    try {
      final texto = await ref.read(docenteRepositoryProvider).enviarMensajeCiclo(
            widget.cicloId,
            asunto: _asunto.text.trim(),
            mensaje: _mensaje.text.trim(),
            destinatarios: widget.destinatarios,
          );
      if (mounted) Navigator.pop(context, texto);
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message), backgroundColor: AppColors.danger));
      }
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 16, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: Form(
        key: _form,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Correo a ${widget.destinatarios.length} alumno(s)',
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            const SizedBox(height: 12),
            TextFormField(
              controller: _asunto,
              maxLength: 150,
              decoration: const InputDecoration(labelText: 'Asunto', border: OutlineInputBorder()),
              validator: (v) => (v ?? '').trim().isEmpty ? 'Escribe el asunto del mensaje.' : null,
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _mensaje,
              maxLines: 6,
              maxLength: 5000,
              decoration: const InputDecoration(labelText: 'Mensaje', border: OutlineInputBorder()),
              validator: (v) => (v ?? '').trim().isEmpty ? 'Escribe el mensaje.' : null,
            ),
            const SizedBox(height: 8),
            FilledButton.icon(
              onPressed: _enviando ? null : _enviar,
              icon: _enviando
                  ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.send_rounded, size: 18),
              label: Text(_enviando ? 'Enviando...' : 'Enviar correo'),
              style: FilledButton.styleFrom(backgroundColor: AppColors.goldHover, padding: const EdgeInsets.symmetric(vertical: 14)),
            ),
          ],
        ),
      ),
    );
  }
}
