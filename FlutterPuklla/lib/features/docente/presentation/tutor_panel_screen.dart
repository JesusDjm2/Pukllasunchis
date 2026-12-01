import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/puklla_dashboard_styles.dart';
import '../../../core/widgets/empty_state.dart';
import '../../../core/widgets/error_state.dart';
import '../../../core/widgets/puklla_app_bar_actions.dart';
import '../../../core/widgets/puklla_bottom_nav_bar.dart';
import '../../../core/widgets/puklla_preloader.dart';
import '../../../routing/app_drawer.dart';
import '../application/docente_providers.dart';
import '../data/docente_repository.dart';
import '../data/docente_tutor_dashboard.dart';

/// Panel de tutoría dentro del área docente (espejo de tutor/index en la web): los ciclos que tutorea con su
/// resumen académico y los QR para el aula, y las tutorías y sugerencias de sus alumnos, que puede marcar como
/// atendidas/revisadas (o reabrir) con notas. Desde cada ciclo se ven sus alumnos y se les escribe.
class TutorPanelScreen extends ConsumerWidget {
  const TutorPanelScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(docenteTutorDashboardProvider);

    Future<void> refrescar() async {
      ref.invalidate(docenteTutorDashboardProvider);
      ref.invalidate(docenteResumenProvider);
      await ref.read(docenteTutorDashboardProvider.future);
    }

    return DefaultTabController(
      length: 3,
      child: Scaffold(
        backgroundColor: PukllaDashboardStyles.backgroundColor(context),
        appBar: AppBar(
          title: const Text('Tutoría', style: TextStyle(fontWeight: FontWeight.w800)),
          actions: const [PukllaAppBarActions()],
          bottom: TabBar(
            labelColor: AppColors.goldHover,
            indicatorColor: AppColors.goldHover,
            unselectedLabelColor: PukllaDashboardStyles.textSecondary(context),
            tabs: [
              const Tab(text: 'Mis ciclos'),
              Tab(text: 'Tutorías${_pendientes(async.valueOrNull?.tutorias.where((t) => !t.atendida).length)}'),
              Tab(text: 'Sugerencias${_pendientes(async.valueOrNull?.sugerencias.where((s) => !s.revisada).length)}'),
            ],
          ),
        ),
        endDrawer: const AppDrawer(),
        bottomNavigationBar: const PukllaBottomNavBar(),
        body: async.when(
          loading: () => const PukllaPreloader.inline(mensaje: 'Cargando tu panel de tutoría...'),
          error: (e, _) => ErrorState(
            message: e is ApiException ? e.message : 'No se pudo cargar tu panel de tutoría.',
            onRetry: () => ref.invalidate(docenteTutorDashboardProvider),
          ),
          data: (data) => TabBarView(
            children: [
              _Lista(
                onRefresh: refrescar,
                vacio: 'Todavía no tienes ciclos asignados como tutor(a).',
                hijos: [for (final c in data.ciclosDetalle) _CicloCard(ciclo: c)],
              ),
              _Lista(
                onRefresh: refrescar,
                vacio: 'No hay solicitudes de tutoría.',
                hijos: [for (final t in data.tutorias) _TutoriaCard(tutoria: t)],
              ),
              _Lista(
                onRefresh: refrescar,
                vacio: 'No hay sugerencias en el buzón.',
                hijos: [for (final s in data.sugerencias) _SugerenciaCard(sugerencia: s)],
              ),
            ],
          ),
        ),
      ),
    );
  }

  static String _pendientes(int? n) => (n ?? 0) > 0 ? ' ($n)' : '';
}

class _Lista extends StatelessWidget {
  const _Lista({required this.onRefresh, required this.vacio, required this.hijos});

  final Future<void> Function() onRefresh;
  final String vacio;
  final List<Widget> hijos;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: hijos.isEmpty
          ? ListView(children: [const SizedBox(height: 60), EmptyState(icon: Icons.inbox_outlined, message: vacio)])
          : ListView(padding: const EdgeInsets.fromLTRB(16, 14, 16, 28), children: hijos),
    );
  }
}

class _CicloCard extends StatelessWidget {
  const _CicloCard({required this.ciclo});

  final TutorCiclo ciclo;

  @override
  Widget build(BuildContext context) {
    final secundario = PukllaDashboardStyles.textSecondary(context);
    Widget dato(String valor, String etiqueta, Color color) => Expanded(
          child: Column(
            children: [
              Text(valor, style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color)),
              Text(etiqueta, textAlign: TextAlign.center, style: TextStyle(fontSize: 10.5, color: secundario)),
            ],
          ),
        );

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: PukllaDashboardStyles.cardDecoration(context, radius: 16),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () => context.push('/docente/tutoria/ciclo/${ciclo.id}'),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(ciclo.titulo,
                              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: PukllaDashboardStyles.textPrimary(context))),
                          if (ciclo.programa != null) Text(ciclo.programa!, style: TextStyle(fontSize: 12, color: secundario)),
                        ],
                      ),
                    ),
                    Icon(Icons.chevron_right_rounded, color: secundario),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    dato('${ciclo.alumnos}', 'Alumnos', AppColors.teal),
                    dato('${ciclo.enRiesgo}', 'En riesgo', const Color(0xFFDC2626)),
                    dato('${ciclo.desaprobados}', 'Notas desaprob.', const Color(0xFFD97706)),
                    dato(ciclo.promedio?.toStringAsFixed(1) ?? '—', 'Promedio', AppColors.goldHover),
                  ],
                ),
                if (ciclo.qrTutoria != null || ciclo.qrSugerencia != null) ...[
                  const Divider(height: 22),
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      if (ciclo.qrTutoria != null)
                        _EnlaceAula(texto: 'Enlace de tutoría', url: ciclo.qrTutoria!, icono: Icons.support_agent_outlined),
                      if (ciclo.qrSugerencia != null)
                        _EnlaceAula(texto: 'Buzón de sugerencias', url: ciclo.qrSugerencia!, icono: Icons.mark_email_unread_outlined),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Enlace público que en la web se imprime como QR: aquí se copia o se abre para compartirlo con el aula.
class _EnlaceAula extends StatelessWidget {
  const _EnlaceAula({required this.texto, required this.url, required this.icono});

  final String texto;
  final String url;
  final IconData icono;

  @override
  Widget build(BuildContext context) {
    return ActionChip(
      avatar: Icon(icono, size: 16),
      label: Text(texto, style: const TextStyle(fontSize: 12)),
      onPressed: () => showModalBottomSheet<void>(
        context: context,
        builder: (ctx) => SafeArea(
          child: Wrap(
            children: [
              ListTile(
                title: Text(texto, style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text('Compártelo con tus alumnos para que te escriban.\n$url'),
                isThreeLine: true,
              ),
              ListTile(
                leading: const Icon(Icons.copy_rounded),
                title: const Text('Copiar enlace'),
                onTap: () async {
                  await Clipboard.setData(ClipboardData(text: url));
                  if (ctx.mounted) Navigator.pop(ctx);
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Enlace copiado.')));
                  }
                },
              ),
              ListTile(
                // El póster con el QR se imprime desde la web; aquí se abre el formulario al que lleva.
                leading: const Icon(Icons.open_in_new_rounded),
                title: const Text('Abrir el formulario'),
                onTap: () {
                  Navigator.pop(ctx);
                  launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
                },
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _TutoriaCard extends ConsumerWidget {
  const _TutoriaCard({required this.tutoria});

  final DocenteTutoriaItem tutoria;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return _ItemCard(
      titulo: tutoria.alumnoNombre,
      subtitulo: [tutoria.ciclo != null ? 'Ciclo ${tutoria.ciclo}' : null, tutoria.urgencia, tutoria.fecha].whereType<String>().join(' · '),
      texto: tutoria.motivo,
      notas: tutoria.notasAtencion,
      hecho: tutoria.atendida,
      etiquetaHecho: 'Atendida',
      accion: tutoria.atendida ? 'Reabrir' : 'Marcar atendida',
      onAccion: () => _marcar(context, ref, esTutoria: true, id: tutoria.id, reabrir: tutoria.atendida, notas: tutoria.notasAtencion),
    );
  }
}

class _SugerenciaCard extends ConsumerWidget {
  const _SugerenciaCard({required this.sugerencia});

  final DocenteSugerenciaItem sugerencia;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return _ItemCard(
      titulo: sugerencia.alumnoNombre,
      subtitulo: [sugerencia.ciclo != null ? 'Ciclo ${sugerencia.ciclo}' : null, sugerencia.fecha].whereType<String>().join(' · '),
      texto: sugerencia.mensaje,
      notas: sugerencia.notasAtencion,
      hecho: sugerencia.revisada,
      etiquetaHecho: 'Revisada',
      accion: sugerencia.revisada ? 'Reabrir' : 'Marcar revisada',
      onAccion: () => _marcar(context, ref, esTutoria: false, id: sugerencia.id, reabrir: sugerencia.revisada, notas: sugerencia.notasAtencion),
    );
  }
}

/// Al marcar como atendida/revisada se pueden dejar notas (el alumno recibe un aviso); al reabrir, no.
Future<void> _marcar(BuildContext context, WidgetRef ref,
    {required bool esTutoria, required int id, required bool reabrir, String? notas}) async {
  String? notasNuevas;
  if (!reabrir) {
    final ctrl = TextEditingController(text: notas ?? '');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(esTutoria ? 'Marcar tutoría como atendida' : 'Marcar sugerencia como revisada'),
        content: TextField(
          controller: ctrl,
          maxLines: 4,
          decoration: const InputDecoration(labelText: 'Notas de atención (opcional)', border: OutlineInputBorder()),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancelar')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Guardar')),
        ],
      ),
    );
    notasNuevas = ctrl.text;
    ctrl.dispose();
    if (ok != true) return;
  }

  final repo = ref.read(docenteRepositoryProvider);
  try {
    if (esTutoria) {
      await repo.marcarTutoria(id, notas: notasNuevas);
    } else {
      await repo.marcarSugerencia(id, notas: notasNuevas);
    }
    ref.invalidate(docenteTutorDashboardProvider);
    ref.invalidate(docenteResumenProvider);
  } on ApiException catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message), backgroundColor: AppColors.danger));
    }
  }
}

class _ItemCard extends StatelessWidget {
  const _ItemCard({
    required this.titulo,
    required this.subtitulo,
    required this.texto,
    this.notas,
    required this.hecho,
    required this.etiquetaHecho,
    required this.accion,
    required this.onAccion,
  });

  final String titulo;
  final String subtitulo;
  final String texto;
  final String? notas;
  final bool hecho;
  final String etiquetaHecho;
  final String accion;
  final VoidCallback onAccion;

  @override
  Widget build(BuildContext context) {
    final color = hecho ? const Color(0xFF16A34A) : const Color(0xFFD97706);
    final secundario = PukllaDashboardStyles.textSecondary(context);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: PukllaDashboardStyles.cardDecoration(context, radius: 14, customBorder: color.withValues(alpha: 0.3)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(titulo,
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: PukllaDashboardStyles.textPrimary(context))),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)),
                child: Text(hecho ? etiquetaHecho : 'Pendiente',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
              ),
            ],
          ),
          if (subtitulo.isNotEmpty) Text(subtitulo, style: TextStyle(fontSize: 11.5, color: secundario)),
          const SizedBox(height: 8),
          Text(texto, style: TextStyle(fontSize: 13, height: 1.35, color: PukllaDashboardStyles.textPrimary(context))),
          if (notas != null && notas!.trim().isNotEmpty) ...[
            const SizedBox(height: 6),
            Text('Notas: $notas', style: TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: secundario)),
          ],
          Align(
            alignment: Alignment.centerRight,
            child: TextButton.icon(
              onPressed: onAccion,
              icon: Icon(hecho ? Icons.undo_rounded : Icons.check_rounded, size: 18),
              label: Text(accion),
            ),
          ),
        ],
      ),
    );
  }
}
