<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Cuentas autoservicio del portal de proveedores.
 */
final class ProveedorCuenta
{
    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        return Database::fetch(
            'SELECT sa.*, s.nombre AS empresa, s.slug AS empresa_slug, s.tipo AS empresa_tipo,
                    s.estado AS empresa_estado, s.ciudad AS empresa_ciudad
             FROM supplier_accounts sa
             INNER JOIN suppliers s ON s.id = sa.supplier_id
             WHERE sa.id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public static function porEmail(string $email): ?array
    {
        return Database::fetch(
            'SELECT * FROM supplier_accounts WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        );
    }

    /**
     * Crea empresa (suppliers) + cuenta en una transacción.
     *
     * @param array<string,mixed> $empresa
     * @param array<string,mixed> $cuenta
     * @return array{cuenta:int, supplier:int}
     */
    public static function registrar(array $empresa, array $cuenta): array
    {
        return Database::transaction(static function () use ($empresa, $cuenta): array {
            $datosEmpresa = [
                'nombre'          => trim((string) $empresa['nombre']),
                'slug'            => self::slugEmpresaUnico((string) $empresa['nombre']),
                'tipo'            => in_array(($empresa['tipo'] ?? ''), ['mina', 'planta', 'distribuidor', 'broker'], true) ? (string) $empresa['tipo'] : 'mina',
                'descripcion'     => trim((string) ($empresa['descripcion'] ?? '')),
                'pais'            => 'México',
                'estado'          => trim((string) ($empresa['estado'] ?? '')),
                'ciudad'          => trim((string) ($empresa['ciudad'] ?? '')),
                'capacidad'       => trim((string) ($empresa['capacidad'] ?? '')),
                'sitio_web'       => trim((string) ($empresa['sitio_web'] ?? '')),
                'telefono_publico' => trim((string) ($empresa['telefono'] ?? '')),
                'email_publico'   => strtolower(trim((string) ($cuenta['email'] ?? ''))),
                'verificado'      => 0,
                'es_demo'         => 0,
                'activo'          => 1,
            ];
            $supplierId = Database::insert('suppliers', $datosEmpresa);
            $cuentaId = Database::insert('supplier_accounts', [
                'supplier_id'   => $supplierId,
                'nombre'        => trim((string) $cuenta['nombre']),
                'email'         => strtolower(trim((string) $cuenta['email'])),
                'password_hash' => (string) $cuenta['password_hash'],
                'cargo'         => trim((string) ($cuenta['cargo'] ?? '')),
                'telefono'      => trim((string) ($cuenta['telefono'] ?? '')),
                'whatsapp'      => trim((string) ($cuenta['whatsapp'] ?? '')),
                'activo'        => 1,
            ]);
            Database::run(
                'INSERT INTO logs (accion, entidad, entidad_id, detalle) VALUES (?, ?, ?, ?)',
                ['proveedor_registrado', 'supplier_accounts', (string) $cuentaId, 'Nueva cuenta de proveedor: ' . $datosEmpresa['email_publico']]
            );
            return ['cuenta' => $cuentaId, 'supplier' => $supplierId];
        });
    }

    private static function slugEmpresaUnico(string $nombre): string
    {
        $base = slugify($nombre);
        if ($base === '') {
            $base = 'mineria';
        }
        $slug = $base;
        for ($i = 2; $i <= 100; $i++) {
            $existe = (int) Database::scalar('SELECT COUNT(*) FROM suppliers WHERE slug = ?', [$slug]);
            if ($existe === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
        return $base . '-' . substr((string) time(), -5);
    }

    /** @param array<string,mixed> $datos */
    public static function actualizar(int $id, array $datos): void
    {
        $permitidos = ['nombre', 'cargo', 'telefono', 'whatsapp', 'password_hash'];
        Database::update('supplier_accounts', array_intersect_key($datos, array_flip($permitidos)), ['id' => $id]);
    }

    /** @param array<string,mixed> $datos */
    public static function actualizarEmpresa(int $supplierId, array $datos): void
    {
        $permitidos = ['nombre', 'tipo', 'descripcion', 'estado', 'ciudad', 'capacidad', 'sitio_web', 'telefono_publico', 'email_publico'];
        $limpio = array_intersect_key($datos, array_flip($permitidos));
        if ($limpio !== []) {
            Database::update('suppliers', $limpio, ['id' => $supplierId]);
        }
    }

    /**
     * Valida el registro de una empresa/cuenta nueva.
     *
     * @param array<string,mixed> $datos
     * @return array<string,string>
     */
    public static function validarRegistro(array $datos): array
    {
        $errores = [];
        $empresa = trim((string) ($datos['empresa'] ?? ''));
        if (mb_strlen($empresa) < 3) {
            $errores['empresa'] = 'Indica el nombre de la mina o empresa (mínimo 3 caracteres).';
        }
        if (trim((string) ($datos['nombre'] ?? '')) === '') {
            $errores['nombre'] = 'Indica el nombre de la persona de contacto.';
        }
        $email = strtolower(trim((string) ($datos['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errores['email'] = 'Escribe un correo electrónico válido.';
        } elseif (self::porEmail($email) !== null) {
            $errores['email'] = 'Ya existe una cuenta con este correo. Inicia sesión o usa otro correo.';
        }
        $password = (string) ($datos['password'] ?? '');
        if (strlen($password) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($password !== (string) ($datos['password_confirmacion'] ?? '')) {
            $errores['password_confirmacion'] = 'Las contraseñas no coinciden.';
        }
        if (empty($datos['consentimiento'])) {
            $errores['consentimiento'] = 'Debes aceptar el aviso de privacidad.';
        }
        return $errores;
    }
}
