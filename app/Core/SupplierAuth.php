<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticación separada para el portal de proveedores.
 *
 * No comparte la sesión del panel administrativo: una cuenta de proveedor
 * vive en `supplier_accounts` y se guarda en la clave `supplier_account_id`.
 * Así un administrador puede iniciar sesión como proveedor en el mismo
 * navegador sin mezclar roles.
 */
final class SupplierAuth
{
    private static ?array $cuenta = null;
    private static bool $resolved = false;

    /** @return array<string,mixed>|null */
    public static function cuenta(): ?array
    {
        if (self::$resolved) {
            return self::$cuenta;
        }
        self::$resolved = true;

        $id = (int) Session::get('supplier_account_id', 0);
        if ($id <= 0) {
            return null;
        }
        try {
            $cuenta = Database::fetch(
                'SELECT sa.*, s.nombre AS empresa, s.slug AS empresa_slug, s.tipo AS empresa_tipo,
                        s.descripcion AS empresa_descripcion, s.estado AS empresa_estado,
                        s.ciudad AS empresa_ciudad, s.sitio_web AS empresa_sitio,
                        s.capacidad AS empresa_capacidad,
                        s.telefono_publico AS empresa_telefono, s.email_publico AS empresa_email,
                        s.verificado AS empresa_verificado
                 FROM supplier_accounts sa
                 INNER JOIN suppliers s ON s.id = sa.supplier_id AND s.activo = 1
                 WHERE sa.id = ? AND sa.activo = 1 LIMIT 1',
                [$id]
            );
            if ($cuenta !== null) {
                self::$cuenta = $cuenta;
            } else {
                Session::forget('supplier_account_id');
            }
        } catch (\Throwable) {
            self::$cuenta = null;
        }
        return self::$cuenta;
    }

    public static function check(): bool
    {
        return self::cuenta() !== null;
    }

    public static function id(): ?int
    {
        $cuenta = self::cuenta();
        return $cuenta !== null ? (int) $cuenta['id'] : null;
    }

    public static function supplierId(): ?int
    {
        $cuenta = self::cuenta();
        return $cuenta !== null ? (int) $cuenta['supplier_id'] : null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $cuenta = Database::fetch(
            'SELECT sa.*, s.activo AS empresa_activa
             FROM supplier_accounts sa
             INNER JOIN suppliers s ON s.id = sa.supplier_id
             WHERE sa.email = ? LIMIT 1',
            [strtolower(trim($email))]
        );
        if ($cuenta === null || (int) $cuenta['activo'] !== 1 || (int) $cuenta['empresa_activa'] !== 1) {
            return false;
        }
        if (!password_verify($password, (string) $cuenta['password_hash'])) {
            return false;
        }
        if (password_needs_rehash((string) $cuenta['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('supplier_accounts', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $cuenta['id']]);
        }
        self::login((int) $cuenta['id']);
        return true;
    }

    public static function login(int $accountId): void
    {
        Session::regenerate();
        Session::set('supplier_account_id', $accountId);
        self::$cuenta = null;
        self::$resolved = false;
        Database::update('supplier_accounts', ['ultimo_acceso' => date('Y-m-d H:i:s')], ['id' => $accountId]);
    }

    public static function logout(): void
    {
        Session::forget('supplier_account_id');
        self::$cuenta = null;
        self::$resolved = false;
    }

    /** @return array<string,mixed> */
    public static function requireCuenta(): array
    {
        $cuenta = self::cuenta();
        if ($cuenta === null) {
            if (Request::wantsJson()) {
                Response::json(['ok' => false, 'error' => 'No autenticado', 'codigo' => 'AUTH'], 401);
            }
            Response::redirect('/proveedor/login?next=' . urlencode(Request::path()));
        }
        return $cuenta;
    }
}
