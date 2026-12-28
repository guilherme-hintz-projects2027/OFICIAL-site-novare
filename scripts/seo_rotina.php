<?php

declare(strict_types=1);

/**
 * Rotina de SEO pela linha de comando (opcional: o site já roda sozinho).
 *
 *   php scripts/seo_rotina.php              execução normal, com lote maior de fotos
 *   php scripts/seo_rotina.php --semanal    força a parte semanal
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script só pode ser executado via linha de comando.\n");
}

require_once __DIR__ . '/../app/bootstrap.php';

SeoMigration::garantir();
Estoque::garantir();
$r = SeoRotina::executar(in_array('--semanal', $argv, true), 40);
echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
