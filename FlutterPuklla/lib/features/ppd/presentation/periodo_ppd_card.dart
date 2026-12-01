import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/puklla_dashboard_styles.dart';
import '../application/ppd_providers.dart';

/// Periodo PPD vigente y la matrícula del estudiante (anual, por semestre). La matrícula PPD se completa en la
/// web (ficha y voucher): aquí solo se informa su estado, como la cabecera de ppd.index.
class PeriodoPpdCard extends ConsumerWidget {
  const PeriodoPpdCard({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final periodo = ref.watch(periodoPpdProvider).valueOrNull;
    if (periodo == null) return const SizedBox.shrink();

    final m = periodo.matricula;
    final pendiente = m == null && periodo.formularioHabilitado;
    final (Color color, IconData icono, String texto) = m != null
        ? (
            const Color(0xFF16A34A),
            Icons.verified_outlined,
            'Matriculado(a) · ${m.semestre}${m.voucherVerificado ? '' : ' · voucher por verificar'}',
          )
        : pendiente
            ? (
                const Color(0xFFD97706),
                Icons.warning_amber_rounded,
                'La matrícula del ${periodo.semestreMatricula == 2 ? '2.º' : '1.er'} semestre está abierta: complétala en la web institucional.',
              )
            : (const Color(0xFF64748B), Icons.event_note_outlined, 'Sin matrícula registrada en este periodo.');

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: PukllaDashboardStyles.cardDecoration(context, radius: 16, customBorder: color.withValues(alpha: 0.35)),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(12)),
            child: Icon(icono, color: color),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Periodo ${periodo.nombre}',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: PukllaDashboardStyles.textPrimary(context))),
                const SizedBox(height: 2),
                Text(texto, style: TextStyle(fontSize: 12.5, height: 1.3, color: color)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
