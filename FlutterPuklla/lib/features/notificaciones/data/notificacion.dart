/// Espejo de `NotificacionResource` (`GET /api/v1/notificaciones`). `datos`
/// es el payload propio de cada `tipo` (ver `app/Notifications/*.php`) — no
/// se tipa campo por campo aquí, cada pantalla lee solo lo que necesita.
class Notificacion {
  const Notificacion({
    required this.id,
    required this.tipo,
    required this.datos,
    required this.leida,
    required this.createdAt,
    this.rutaApp,
  });

  factory Notificacion.fromJson(Map<String, dynamic> json) {
    return Notificacion(
      id: json['id'] as String,
      tipo: json['tipo'] as String,
      datos: json['datos'] as Map<String, dynamic>,
      leida: json['leida'] as bool,
      createdAt: DateTime.parse(json['created_at'] as String),
      rutaApp: json['ruta_app'] as String?,
    );
  }

  final String id;

  /// `CalificacionRegistrada` | `ComunicadoPublicado` | `MatriculaVoucherVerificado`.
  final String tipo;
  final Map<String, dynamic> datos;
  final bool leida;
  final DateTime createdAt;

  /// Pantalla de la app equivalente a la página web de la notificación (la calcula la API desde `datos.url`):
  /// p. ej. una respuesta de titulación abre su formulario. null = no hay pantalla en la app.
  final String? rutaApp;

  /// Página web de la notificación, para abrirla cuando no hay pantalla en la app.
  String? get urlWeb => datos['url'] as String?;

  String get mensaje => datos['mensaje'] as String? ?? 'Tienes una notificación nueva.';
}
