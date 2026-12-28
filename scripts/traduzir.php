<?php

declare(strict_types=1);

/**
 * Traduz de uma vez para o inglês tudo que ainda falta (descrições, painel, blog).
 * Sem isto a SeoRotina faz o mesmo sozinha, um lote a cada 10 minutos.
 *
 * Uso: php scripts/traduzir.php [minutos, padrão 30]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script só pode ser executado via linha de comando.\n");
}

require_once __DIR__ . '/../app/bootstrap.php';

$fim = time() + 60 * max(1, (int) ($argv[1] ?? 30));
do {
    $r = TraducaoAuto::executar(Database::connection(), 55, true);
    echo date('H:i:s') . " traduzidos {$r['traduzidos']}, faltam {$r['faltam']}" . ($r['erro'] !== '' ? ", parou: {$r['erro']}" : '') . "\n";
} while ($r['erro'] === '' && $r['faltam'] > 0 && $r['traduzidos'] > 0 && time() < $fim);
exit($r['erro'] === '' ? 0 : 1);
