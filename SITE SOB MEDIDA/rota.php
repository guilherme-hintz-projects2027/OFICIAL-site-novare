<?php

declare(strict_types=1);

/**
 * Entrada da linha Sob Medida 3D. public/index.php chama este arquivo em /sob-medida-3d
 * e nas telas abaixo dele, antes de abrir o banco.
 *
 * Devolve true quando entregou a página e false quando o endereço não existe
 * (aí o site segue para o 404 padrão).
 *
 *   /sob-medida-3d              telas/inicio.php
 *   /sob-medida-3d/servicos     telas/servicos.php
 *   /sob-medida-3d/modelos-3d   telas/modelos-3d.php
 *
 * Textos, modelos, marcas e avaliações: conteudo.php.
 *
 * @var string $path caminho da requisição, sem barra no fim (vem de public/index.php)
 */

require_once __DIR__ . '/funcoes.php';

return (static function (string $path): bool {
    $c    = require __DIR__ . '/conteudo.php';
    $tela = array_search($path, array_column($c['telas'], 'url', 'id'), true);
    if ($tela === false) {
        return false;
    }
    $pagina = array_column($c['telas'], null, 'id')[$tela];

    ob_start();
    require __DIR__ . '/telas/' . $tela . '.php';
    $corpo = (string) ob_get_clean();

    require __DIR__ . '/telas/base.php';
    return true;
})($path);
