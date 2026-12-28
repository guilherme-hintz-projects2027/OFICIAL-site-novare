<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Estoque.php';

/**
 * Baixa a imagem principal do produto (hospedada no domínio da XBZ), converte
 * para WebP e serve do nosso domínio.
 *
 * Por quê: imagem puxada direto do fornecedor adiciona DNS, TLS e dependência
 * de terceiro no caminho crítico (LCP) e impede indexação no Google Imagens,
 * que em brindes gera volume real.
 *
 * Roda em lotes (botão no painel / migrate-web), porque são ~3.500 downloads
 * em hospedagem compartilhada. Os arquivos vão para public/assets/uploads/
 * produtos/. O deploy PODE esvaziar essa pasta (28/12/2026: 241 fotos em 404),
 * por isso as páginas usam url(), que volta para a foto da XBZ quando o arquivo
 * não existe. Nunca imprima imagem_local direto. Se a XBZ trocar a imagem
 * (imagem_local_origem <> imagem_principal), o produto entra na fila de novo.
 */
final class ImagemLocal
{
    public const DIR_REL = '/assets/uploads/produtos';
    public const LARGURA = 800;

    /** A foto convertida, só se o arquivo existir mesmo no servidor; senão ''. */
    public static function existente(?string $local): string
    {
        $local = trim((string) $local);
        if ($local === '') {
            return '';
        }
        $arq = APP_ROOT_PATH() . '/public' . (string) parse_url($local, PHP_URL_PATH);
        return is_file($arq) && (int) @filesize($arq) > 0 ? $local : '';
    }

    /** Foto do produto para exibir: a nossa se existir, senão a original da XBZ. */
    public static function url(array $p): string
    {
        return self::existente($p['imagem_local'] ?? null) ?: trim((string) ($p['imagem_principal'] ?? ''));
    }

    /** Atributo onerror: se a foto falhar no navegador, troca pela da XBZ (uma vez só). */
    public static function reserva(array $p, string $usada): string
    {
        $xbz = trim((string) ($p['imagem_principal'] ?? ''));
        if ($xbz === '' || $xbz === $usada) {
            return '';
        }
        return ' data-reserva="' . e($xbz) . '" onerror="this.onerror=null;this.src=this.dataset.reserva"';
    }

    public static function disponivel(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }

    /** Só o que está no ar: não vale baixar foto de produto esgotado ou inativo. */
    private static function base(): string
    {
        return "FROM produtos WHERE ativo = 1 AND imagem_principal IS NOT NULL AND imagem_principal <> '' AND slug IS NOT NULL" . Estoque::sqlProduto();
    }

    /**
     * Fila = nunca tentado ou a XBZ trocou a foto. Item que deu erro fica com a
     * origem gravada e imagem_local NULL: sai da fila até tentarErrosDeNovo().
     * (Antes ele continuava na fila; com 40 fotos quebradas no começo, travava tudo.)
     */
    private const SQL_FILA = ' AND (imagem_local_origem IS NULL OR imagem_local_origem <> imagem_principal)';
    private const SQL_ERRO = ' AND imagem_local IS NULL AND imagem_local_origem = imagem_principal';

    /** @return array{pendentes:int,feitas:int,erros:int} */
    public static function status(PDO $pdo): array
    {
        $base = 'SELECT COUNT(*) ' . self::base();
        return [
            'pendentes' => (int) $pdo->query($base . self::SQL_FILA)->fetchColumn(),
            'feitas'    => (int) $pdo->query($base . ' AND imagem_local IS NOT NULL AND imagem_local_origem = imagem_principal')->fetchColumn(),
            'erros'     => (int) $pdo->query($base . self::SQL_ERRO)->fetchColumn(),
        ];
    }

    /** Devolve à fila as fotos que falharam (a rotina semanal chama). */
    public static function tentarErrosDeNovo(PDO $pdo): int
    {
        return (int) $pdo->exec('UPDATE produtos SET imagem_local_origem = NULL WHERE ativo = 1' . self::SQL_ERRO);
    }

    /**
     * Processa até $lote produtos da fila, por id.
     * $limparCache = false na rotina automática: ela roda a cada 10 minutos e
     * esvaziar o cache do site nesse ritmo pesaria na hospedagem.
     * @return array{processadas:int,erros:int,restantes:int,mensagens:string[]}
     */
    public static function processar(PDO $pdo, int $lote = 40, int $tempoMaxSeg = 50, bool $limparCache = true): array
    {
        $r = ['processadas' => 0, 'erros' => 0, 'restantes' => 0, 'mensagens' => []];
        if (!self::disponivel()) {
            $r['mensagens'][] = 'Extensão GD com WebP indisponível neste PHP.';
            return $r;
        }
        $dirAbs = APP_ROOT_PATH() . '/public' . self::DIR_REL;
        if (!is_dir($dirAbs) && !@mkdir($dirAbs, 0775, true)) {
            $r['mensagens'][] = 'Não foi possível criar ' . self::DIR_REL;
            return $r;
        }

        $st = $pdo->prepare(
            'SELECT id, slug, sku_pai, imagem_principal ' . self::base() . self::SQL_FILA . ' ORDER BY id LIMIT :l'
        );
        $st->bindValue(':l', max(1, $lote), PDO::PARAM_INT);
        $st->execute();
        $upd = $pdo->prepare('UPDATE produtos SET imagem_local = :l, imagem_local_origem = :o WHERE id = :id');
        $inicio = time();

        foreach ($st->fetchAll() as $p) {
            if (time() - $inicio > $tempoMaxSeg) {
                $r['mensagens'][] = 'Tempo do lote esgotado; continue clicando para processar o restante.';
                break;
            }
            $destino = $dirAbs . '/' . $p['slug'] . '.webp';
            if (self::baixarEConverter((string) $p['imagem_principal'], $destino)) {
                $upd->execute([':l' => self::DIR_REL . '/' . $p['slug'] . '.webp', ':o' => $p['imagem_principal'], ':id' => $p['id']]);
                $r['processadas']++;
            } else {
                // marca a origem para não travar a fila num item quebrado; imagem_local fica NULL (usa a da XBZ)
                $upd->execute([':l' => null, ':o' => $p['imagem_principal'], ':id' => $p['id']]);
                $r['erros']++;
            }
        }
        $r['restantes'] = self::status($pdo)['pendentes'];
        if ($limparCache && $r['processadas'] > 0) {
            Cache::flush();
        }
        return $r;
    }

    /** Abre uma imagem do fornecedor (URL) ou do próprio site (/assets/...). null se não der. */
    public static function abrir(string $origem): ?GdImage
    {
        if (str_starts_with($origem, '/')) {
            $origem = APP_ROOT_PATH() . '/public' . (string) parse_url($origem, PHP_URL_PATH);
        }
        $ctx = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'NovareBrindes/1.0'], 'ssl' => ['verify_peer' => true]]);
        $bin = @file_get_contents($origem, false, $ctx);
        if ($bin === false || strlen($bin) < 100) {
            return null;
        }
        return @imagecreatefromstring($bin) ?: null;
    }

    private static function baixarEConverter(string $url, string $destino): bool
    {
        $src = self::abrir($url);
        if (!$src) {
            return false;
        }
        $ow = imagesx($src);
        $oh = imagesy($src);
        $w  = min(self::LARGURA, $ow);
        $h  = (int) round($oh * ($w / max(1, $ow)));
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transp = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefill($dst, 0, 0, $transp);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $ow, $oh);
        $ok = imagewebp($dst, $destino, 82);
        imagedestroy($dst);
        imagedestroy($src);
        return $ok && is_file($destino) && filesize($destino) > 0;
    }
}

if (!function_exists('APP_ROOT_PATH')) {
    function APP_ROOT_PATH(): string
    {
        return defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
    }
}
