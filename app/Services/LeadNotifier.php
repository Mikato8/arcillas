<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * Notificaciones por correo de un lead (interna + acuse al interesado).
 *
 * Se extrajo del controlador de leads para reutilizarla en el registro de
 * proveedores del directorio. Los fallos de correo no bloquean el guardado:
 * Mailer registra en storage/logs/mail.log cuando MAIL_DRIVER=log.
 */
final class LeadNotifier
{
    /** @param array<string,mixed> $datos */
    public static function enviar(array $datos, int $leadId, string $tipo): void
    {
        $filas = [
            'Tipo'             => tipo_lead_label($tipo),
            'Nombre'           => (string) ($datos['nombre'] ?? ''),
            'Empresa'          => (string) ($datos['empresa'] ?? ''),
            'Cargo'            => (string) ($datos['cargo'] ?? ''),
            'Correo'           => (string) ($datos['email'] ?? ''),
            'Teléfono'         => (string) ($datos['telefono'] ?? ''),
            'WhatsApp'         => (string) ($datos['whatsapp'] ?? ''),
            'Material'         => (string) ($datos['material_texto'] ?? ''),
            'Volumen'          => trim((string) ($datos['volumen'] ?? '') . (is_numeric($datos['volumen'] ?? null) ? ' ' . (string) ($datos['unidad'] ?? '') : '')),
            'Destino'          => (string) ($datos['destino'] ?? ''),
            'Frecuencia'       => (string) ($datos['frecuencia'] ?? ''),
            'Especificaciones' => (string) ($datos['especificaciones'] ?? ''),
            'Mensaje'          => (string) ($datos['mensaje'] ?? ''),
            'Fuente'           => (string) ($datos['fuente'] ?? ''),
            'Lead'             => '#' . $leadId,
            'IP'               => (string) ($datos['ip'] ?? ''),
        ];
        $to = (string) Env::get('MAIL_TO', (string) setting('empresa_email', 'contacto@arcillas.mx'));
        $nombre = (string) ($datos['nombre'] ?? '');
        $empresa = (string) ($datos['empresa'] ?? '');

        Mailer::enviar(
            $to,
            'Nuevo lead de ' . mb_strtolower(tipo_lead_label($tipo)) . ' · ' . ($empresa !== '' ? $empresa : $nombre) . ' · Arcillas MX',
            Mailer::plantilla('Nueva solicitud de ' . tipo_lead_label($tipo), 'Se recibió una solicitud desde el sitio web.', $filas, 'Abrir bandeja', url('/admin/leads')),
            (string) ($datos['email'] ?? ''),
            $nombre
        );
        Mailer::enviar(
            (string) ($datos['email'] ?? ''),
            'Recibimos tu solicitud · ' . empresa_corto(),
            Mailer::plantilla(
                'Gracias, ' . $nombre,
                'Recibimos tu solicitud y un especialista te contactará en menos de 24 horas hábiles. Si tu requerimiento es urgente, escríbenos por WhatsApp.',
                ['Material' => (string) ($datos['material_texto'] ?? ''), 'Volumen' => (string) ($datos['volumen'] ?? ''), 'Solicitud' => '#' . $leadId],
                'Escribir por WhatsApp',
                whatsapp_url('Hola, envié la solicitud #' . $leadId . ' desde arcillas.mx')
            )
        );
    }
}
