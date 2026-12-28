<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

/**
 * Imagens enviadas pelo painel (banners e categorias), à prova de deploy.
 *
 * Por quê: o arquivo ficava só em public/assets/uploads. Essa pasta não está no
 * Git e já foi esvaziada por deploy, então a imagem sumia e o painel continuava
 * apontando para ela (aconteceu com o logo e com as fotos de produto).
 *
 * Como funciona agora:
 *   1. o original fica no BANCO, em pedaços, e é relido e comparado (sha256)
 *      antes de o painel dizer que deu certo;
 *   2. o arquivo em DIR_REL é só uma cópia para o servidor entregar rápido;
 *   3. se a cópia sumir ou vier cortada, url() e servir() refazem pelo banco.
 *
 * O nome leva o começo do sha256 e o tamanho em bytes. Assim dá para conferir a
 * cópia sem consultar o banco, e imagem nova nunca pega cache da antiga.
 */
final class Midia
{
    public const DIR_REL = '/assets/uploads/midia';

    /** Pedaço pequeno: passa em qualquer max_allowed_packet. */
    private const PARTE = 393216;

    private const NOME = '#^[a-z]+_[a-f0-9]{16}_(\d+)\.(jpg|png|webp|mp4|webm|ogg)$#';

    private const MIMES = [
        'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg',
    ];

    private static bool $tabelas = false;

    private static function pdo(): PDO
    {
        $pdo = Database::connection();
        if (!self::$tabelas) {
            $pdo->exec('CREATE TABLE IF NOT EXISTS midias (
                nome      VARCHAR(80) NOT NULL PRIMARY KEY,
                tamanho   INT UNSIGNED NOT NULL,
                sha256    CHAR(64) NOT NULL,
                criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=ascii');
            $pdo->exec('CREATE TABLE IF NOT EXISTS midias_partes (
                nome  VARCHAR(80) NOT NULL,
                parte INT UNSIGNED NOT NULL,
                dados MEDIUMTEXT NOT NULL,
                PRIMARY KEY (nome, parte)
            ) ENGINE=InnoDB DEFAULT CHARSET=ascii');
            self::$tabelas = true;
        }
        return $pdo;
    }

    /**
     * Grava e só devolve a URL depois de reler do banco e conferir byte a byte.
     * @throws RuntimeException se o conteúdo gravado não bater com o enviado
     */
    public static function guardar(string $bin, string $ext, string $tipo): string
    {
        if ($bin === '' || !isset(self::MIMES[$ext])) {
            throw new RuntimeException('Arquivo vazio ou de tipo não aceito.');
        }
        $sha  = hash('sha256', $bin);
        $nome = (preg_replace('/[^a-z]/', '', strtolower($tipo)) ?: 'img') . '_' . substr($sha, 0, 16) . '_' . strlen($bin) . '.' . $ext;
        $pdo  = self::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM midias_partes WHERE nome = ?')->execute([$nome]);
            $ins = $pdo->prepare('INSERT INTO midias_partes (nome, parte, dados) VALUES (?, ?, ?)');
            foreach (str_split($bin, self::PARTE) as $i => $p) {
                $ins->execute([$nome, $i, base64_encode($p)]);
            }
            $pdo->prepare('REPLACE INTO midias (nome, tamanho, sha256) VALUES (?, ?, ?)')->execute([$nome, strlen($bin), $sha]);
            if (self::ler($nome) !== $bin) {
                throw new RuntimeException('A imagem gravada não confere com a enviada.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::gravarCopia($nome, $bin); // se o disco falhar, servir() entrega pelo banco
        return self::DIR_REL . '/' . $nome;
    }

    /** Conteúdo original, ou null se não existir ou não conferir com o sha256. */
    public static function ler(string $nome): ?string
    {
        $pdo = self::pdo();
        $st  = $pdo->prepare('SELECT sha256 FROM midias WHERE nome = ?');
        $st->execute([$nome]);
        $sha = $st->fetchColumn();
        if ($sha === false) {
            return null;
        }
        $st = $pdo->prepare('SELECT dados FROM midias_partes WHERE nome = ? ORDER BY parte');
        $st->execute([$nome]);
        $bin = '';
        while (($d = $st->fetchColumn()) !== false) {
            $bin .= (string) base64_decode((string) $d, true);
        }
        if (!hash_equals((string) $sha, hash('sha256', $bin))) {
            error_log("[Midia] {$nome}: conteúdo do banco não confere");
            return null;
        }
        return $bin;
    }

    /**
     * URL pronta para usar na página, ou '' se a imagem não existe mais em lugar
     * nenhum (aí quem chama usa a imagem padrão, nunca uma quebrada).
     */
    public static function url(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '' || !str_starts_with($url, '/')) {
            return $url; // vazio ou de outro domínio
        }
        $caminho = (string) parse_url($url, PHP_URL_PATH);
        $nome    = self::nome($caminho);
        if ($nome === null) {
            // imagem do pacote do site ou envio antigo, que só existe no disco
            $arq = self::publico() . $caminho;
            return is_file($arq) && (int) @filesize($arq) > 0 ? $url : '';
        }
        if (self::copiaInteira($nome)) {
            return $url;
        }
        try {
            $bin = self::ler($nome);
        } catch (Throwable $e) {
            error_log('[Midia] ' . $e->getMessage());
            return '';
        }
        if ($bin === null) {
            return '';
        }
        self::gravarCopia($nome, $bin);
        return $url;
    }

    /** Envio antigo, só no disco: passa para o banco enquanto o arquivo ainda existe. */
    public static function adotar(string $url, string $tipo): string
    {
        $caminho = (string) parse_url($url, PHP_URL_PATH);
        if (!preg_match('#^/assets/uploads/[a-zA-Z0-9_\-]+\.(jpe?g|png|webp|mp4|webm|ogg)$#', $caminho, $m)) {
            return $url;
        }
        $bin = @file_get_contents(self::publico() . $caminho);
        return $bin === false || $bin === '' ? $url : self::guardar($bin, $m[1] === 'jpeg' ? 'jpg' : $m[1], $tipo);
    }

    /** GET /assets/uploads/midia/{nome}: só chega aqui quando a cópia em disco sumiu. */
    public static function servir(string $nome): bool
    {
        $bin = self::nome(self::DIR_REL . '/' . $nome) !== null ? self::ler($nome) : null;
        if ($bin === null) {
            return false;
        }
        self::gravarCopia($nome, $bin);
        header('Content-Type: ' . self::MIMES[pathinfo($nome, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . strlen($bin));
        header('Cache-Control: public, max-age=31536000, immutable');
        echo $bin;
        return true;
    }

    /** Refaz as cópias que sumiram ou foram alteradas. A rotina automática chama. */
    public static function conferir(): int
    {
        $refeitas = 0;
        foreach (self::pdo()->query('SELECT nome, sha256 FROM midias')->fetchAll() as $m) {
            $arq = self::publico() . self::DIR_REL . '/' . $m['nome'];
            if (is_file($arq) && hash_file('sha256', $arq) === $m['sha256']) {
                continue;
            }
            $bin = self::ler((string) $m['nome']);
            if ($bin !== null && self::gravarCopia((string) $m['nome'], $bin)) {
                $refeitas++;
            }
        }
        return $refeitas;
    }

    /**
     * O arquivo chegou inteiro? getimagesize() só lê o começo e aprova imagem
     * cortada no meio do envio, então aqui confere o fim do arquivo e abre tudo.
     */
    public static function imagemInteira(string $bin, string $mime): bool
    {
        $fim = match ($mime) {
            'image/jpeg' => str_contains(substr($bin, -4096), "\xFF\xD9"),
            'image/png'  => str_contains(substr($bin, -4096), 'IEND'),
            'image/webp' => strlen($bin) >= 12 && unpack('V', substr($bin, 4, 4))[1] + 8 <= strlen($bin),
            default      => false,
        };
        if (!$fim || !function_exists('imagecreatefromstring')) {
            return $fim;
        }
        return @imagecreatefromstring($bin) !== false;
    }

    private static function nome(string $caminho): ?string
    {
        if (!str_starts_with($caminho, self::DIR_REL . '/')) {
            return null;
        }
        $n = substr($caminho, strlen(self::DIR_REL) + 1);
        return preg_match(self::NOME, $n) ? $n : null;
    }

    private static function copiaInteira(string $nome): bool
    {
        preg_match(self::NOME, $nome, $m);
        $arq = self::publico() . self::DIR_REL . '/' . $nome;
        return is_file($arq) && (int) @filesize($arq) === (int) ($m[1] ?? -1);
    }

    /** Grava num temporário e troca: ninguém recebe arquivo pela metade. */
    private static function gravarCopia(string $nome, string $bin): bool
    {
        $dir = self::publico() . self::DIR_REL;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        $tmp = $dir . '/.' . bin2hex(random_bytes(6)) . '.tmp';
        $ok  = @file_put_contents($tmp, $bin) === strlen($bin) && @rename($tmp, $dir . '/' . $nome);
        if (!$ok) {
            @unlink($tmp);
        }
        clearstatcache(true, $dir . '/' . $nome);
        return $ok;
    }

    private static function publico(): string
    {
        return dirname(__DIR__, 2) . '/public';
    }
}
