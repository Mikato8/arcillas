<?php
declare(strict_types=1);

/**
 * Migración incremental · Marketplace de anuncios (2026-11-14).
 *
 * Las tablas nuevas (supplier_accounts, ad_plans, ad_subscriptions,
 * advertisements) ya las crea database/schema.sql con IF NOT EXISTS, así que
 * aquí solo se ajusta la tabla existente `leads` en instalaciones previas:
 *   - columnas advertisement_id y supplier_id
 *   - ENUM tipo con el valor 'anuncio'
 *
 * Idempotente: verifica information_schema antes de cada ALTER. En una base
 * recién creada con el esquema actual no hace nada.
 */
return static function (PDO $pdo): void {
    $base = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    // ── Columnas nuevas en leads ──────────────────────────────────────
    $columnasStmt = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
    );
    $columnasStmt->execute([$base, 'leads']);
    $columnas = $columnasStmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('advertisement_id', $columnas, true)) {
        $pdo->exec('ALTER TABLE leads
            ADD COLUMN advertisement_id INT UNSIGNED NULL AFTER material_texto,
            ADD KEY idx_leads_advertisement (advertisement_id),
            ADD CONSTRAINT fk_leads_advertisement FOREIGN KEY (advertisement_id)
                REFERENCES advertisements (id) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    if (!in_array('supplier_id', $columnas, true)) {
        $pdo->exec('ALTER TABLE leads
            ADD COLUMN supplier_id INT UNSIGNED NULL AFTER advertisement_id,
            ADD KEY idx_leads_supplier (supplier_id),
            ADD CONSTRAINT fk_leads_supplier FOREIGN KEY (supplier_id)
                REFERENCES suppliers (id) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    // ── ENUM tipo con 'anuncio' ──────────────────────────────────────
    $tipoStmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $tipoStmt->execute([$base, 'leads', 'tipo']);
    $tipo = (string) $tipoStmt->fetchColumn();
    if ($tipo !== '' && !str_contains($tipo, "'anuncio'")) {
        $pdo->exec("ALTER TABLE leads MODIFY COLUMN tipo
            ENUM('cotizacion','muestra','contacto','proveedor','calculadora','anuncio')
            NOT NULL DEFAULT 'contacto'");
    }

    // ── Columna material_texto en advertisements (instalaciones previas) ──
    $tablas = $pdo->query('SHOW TABLES LIKE "advertisements"')->fetchAll(PDO::FETCH_COLUMN);
    if ($tablas !== []) {
        $colAdsStmt = $pdo->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
        );
        $colAdsStmt->execute([$base, 'advertisements']);
        $columnasAds = $colAdsStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('material_texto', $columnasAds, true)) {
            $pdo->exec('ALTER TABLE advertisements ADD COLUMN material_texto VARCHAR(120) NULL AFTER material_id');
        }
    }
};
