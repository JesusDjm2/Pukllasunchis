import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/puklla_dashboard_styles.dart';
import '../../../core/widgets/empty_state.dart';
import '../../../core/widgets/error_state.dart';
import '../../../core/widgets/puklla_app_bar_actions.dart';
import '../../../core/widgets/puklla_bottom_nav_bar.dart';
import '../../../core/widgets/puklla_preloader.dart';
import '../../../routing/app_drawer.dart';
import '../application/ppd_providers.dart';
import '../data/ppd_data.dart';

/// Calificaciones de Profesionalización Docente: un ciclo por pestaña (abre en el del estudiante), con la nota
/// por competencia (40 % proceso + 60 % final), la valoración, el nivel de desempeño y la final del sistema.
/// Mismo contenido que alumnos/ppd/calificaciones en la web.
class CalificacionesPpdScreen extends ConsumerWidget {
  const CalificacionesPpdScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(calificacionesPpdProvider);

    return Scaffold(
      backgroundColor: PukllaDashboardStyles.backgroundColor(context),
      appBar: AppBar(
        title: const Text('Mis calificaciones', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 19)),
        actions: const [PukllaAppBarActions()],
        elevation: 0,
      ),
      endDrawer: const AppDrawer(),
      bottomNavigationBar: const PukllaBottomNavBar(),
      body: async.when(
        loading: () => const PukllaPreloader.inline(mensaje: 'Cargando tus calificaciones...'),
        error: (e, _) => ErrorState(
          message: e is ApiException ? e.message : 'No se pudieron cargar tus calificaciones.',
          onRetry: () => ref.invalidate(calificacionesPpdProvider),
        ),
        data: (data) => data.ciclos.isEmpty
            ? const EmptyState(icon: Icons.grade_outlined, message: 'Todavía no hay cursos con calificaciones en tu programa.')
            : _Contenido(data: data, onRefresh: () async {
                ref.invalidate(calificacionesPpdProvider);
                await ref.read(calificacionesPpdProvider.future);
              }),
      ),
    );
  }
}

class _Contenido extends StatelessWidget {
  const _Contenido({required this.data, required this.onRefresh});

  final CalificacionesPpd data;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final inicial = data.ciclos.indexWhere((c) => c.esMiCiclo);

    return DefaultTabController(
      length: data.ciclos.length,
      initialIndex: inicial < 0 ? 0 : inicial,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: _Resumen(data: data),
          ),
          TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            labelColor: AppColors.goldHover,
            indicatorColor: AppColors.goldHover,
            unselectedLabelColor: PukllaDashboardStyles.textSecondary(context),
            tabs: [for (final c in data.ciclos) Tab(text: '${c.nombre}${c.esMiCiclo ? ' · tu ciclo' : ''}')],
          ),
          Expanded(
            child: TabBarView(
              children: [
                for (final c in data.ciclos)
                  RefreshIndicator(
                    onRefresh: onRefresh,
                    child: ListView(
                      padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                      children: [for (final curso in c.cursos) _CursoCard(curso: curso, notaMinima: data.notaMinima)],
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Resumen extends StatelessWidget {
  const _Resumen({required this.data});

  final CalificacionesPpd data;

  @override
  Widget build(BuildContext context) {
    final r = data.resumen;
    Widget dato(String valor, String etiqueta, Color color) => Expanded(
          child: Column(
            children: [
              Text(valor, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: color)),
              const SizedBox(height: 2),
              Text(etiqueta,
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 10.5, color: PukllaDashboardStyles.textSecondary(context))),
            ],
          ),
        );

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: PukllaDashboardStyles.cardDecoration(context, radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(data.programa,
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: PukllaDashboardStyles.textPrimary(context))),
          Text('Aprobatoria: ${data.notaMinima}',
              style: TextStyle(fontSize: 11.5, color: PukllaDashboardStyles.textSecondary(context))),
          const SizedBox(height: 12),
          Row(
            children: [
              dato('${r.conNota}/${r.cursos}', 'Cursos con nota', AppColors.teal),
              dato(r.promedio != null ? r.promedio!.toStringAsFixed(1) : '—', 'Promedio', AppColors.goldHover),
              dato('${r.aprobados}', 'Aprobados', const Color(0xFF16A34A)),
              dato('${r.desaprobados}', 'Desaprobados', const Color(0xFFDC2626)),
            ],
          ),
        ],
      ),
    );
  }
}

class _CursoCard extends StatelessWidget {
  const _CursoCard({required this.curso, required this.notaMinima});

  final CursoPpdNota curso;
  final int notaMinima;

  Color _tono(double? n) => n == null
      ? const Color(0xFF94A3B8)
      : (n >= notaMinima ? const Color(0xFF16A34A) : const Color(0xFFDC2626));

  @override
  Widget build(BuildContext context) {
    final secundario = PukllaDashboardStyles.textSecondary(context);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: PukllaDashboardStyles.cardDecoration(context, radius: 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(curso.nombre,
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: PukllaDashboardStyles.textPrimary(context))),
                    const SizedBox(height: 2),
                    Text(curso.docentes.isNotEmpty ? curso.docentes : 'Docente por asignar',
                        style: TextStyle(fontSize: 11.5, color: secundario)),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: _tono(curso.notaFinal).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Column(
                  children: [
                    Text(formatoNota(curso.notaFinal),
                        style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: _tono(curso.notaFinal))),
                    Text('Final', style: TextStyle(fontSize: 10, color: _tono(curso.notaFinal))),
                  ],
                ),
              ),
            ],
          ),
          if (curso.competencias.isNotEmpty) ...[
            const SizedBox(height: 10),
            for (final c in curso.competencias)
              Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Row(
                  children: [
                    Expanded(child: Text('Competencia ${c.numero}', style: TextStyle(fontSize: 12.5, color: secundario))),
                    Text('${formatoNota(c.proceso)} · ${formatoNota(c.finalNota)}',
                        style: TextStyle(fontSize: 12, color: secundario)),
                    const SizedBox(width: 12),
                    SizedBox(
                      width: 32,
                      child: Text(formatoNota(c.nota),
                          textAlign: TextAlign.right,
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _tono(c.nota))),
                    ),
                  ],
                ),
              ),
          ],
          if (curso.valoracion != null || curso.nivelDesempeno != null) ...[
            const Divider(height: 18),
            Text(
              'Valoración ${formatoNota(curso.valoracion)}'
              '${curso.nivelDesempeno != null ? ' · nivel ${formatoNota(curso.nivelDesempeno)} de 4' : ''}',
              style: TextStyle(fontSize: 12, color: secundario),
            ),
          ],
          if (curso.observaciones != null && curso.observaciones!.trim().isNotEmpty) ...[
            const SizedBox(height: 6),
            Text('Observaciones: ${curso.observaciones}',
                style: TextStyle(fontSize: 12, height: 1.35, color: PukllaDashboardStyles.textPrimary(context))),
          ],
        ],
      ),
    );
  }
}
