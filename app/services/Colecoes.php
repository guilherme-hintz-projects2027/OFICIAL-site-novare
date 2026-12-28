<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/Estoque.php';

/**
 * Coleções numeradas (001, 002...): a seleção de produtos que abre quando o
 * cliente clica num banner. Editadas em /settings-admin/selecoes.
 *
 *   endereço   /colecao/001-agenda-2027 (só o número também abre)
 *   ordem      `ordem` do item; empate = mais popular primeiro, medido por mais
 *              cores disponíveis e depois por mais estoque na XBZ
 *   ocultar    tira do ar sem perder a lista; excluir apaga a lista
 *   banner     some da home sozinho se a coleção dele estiver oculta, excluída
 *              ou sem nenhum produto no ar
 *
 * As 11 primeiras vêm de app/config/colecoes.json, gravadas uma única vez: o
 * que for ocultado ou excluído no painel não volta no próximo deploy.
 */
final class Colecoes
{
    public const VERSAO     = 1;
    public const POR_PAGINA = 40;

    /** Ordem de quem entra pelo painel: junto dos demais, por popularidade. */
    private const ORDEM_COMUM = 1000;

    private const SEMANA = 604800;

    private static ?array $resumo = null;

    // ============================================================
    // LEITURA (site)
    // ============================================================

    public static function pronto(): bool
    {
        return (int) Settings::get('colecoes_schema_versao', 0) >= self::VERSAO;
    }

    public static function numero(int $id): string
    {
        return sprintf('%03d', $id);
    }

    /**
     * Todas as coleções com a quantidade de produtos no ar.
     * @return array<int,array{id:int,nome:string,slug:string,oculta:int,visiveis:int}>|null null = banco não respondeu
     */
    public static function resumo(): ?array
    {
        if (self::$resumo !== null) {
            return self::$resumo;
        }
        if (!self::pronto()) {
            return null;
        }
        try {
            $linhas = Cache::remember('colecoes:resumo', 600, static fn (): array => Database::connection()->query(
                "SELECT c.id, c.nome, c.slug, c.oculta, COUNT(p.id) AS visiveis
                 FROM colecoes c
                 LEFT JOIN colecoes_itens ci ON ci.colecao_id = c.id AND ci.oculto = 0
                 LEFT JOIN produtos p ON p.sku_pai = ci.sku_pai AND p.ativo = 1 AND p.imagem_principal <> ''" . Estoque::sqlProduto('p') . '
                 GROUP BY c.id, c.nome, c.slug, c.oculta ORDER BY c.id'
            )->fetchAll());
        } catch (Throwable $e) {
            error_log('[Colecoes] ' . $e->getMessage());
            return null; // falha não vai para o cache
        }
        self::$resumo = [];
        foreach ($linhas as $l) {
            self::$resumo[(int) $l['id']] = [
                'id' => (int) $l['id'], 'nome' => (string) $l['nome'], 'slug' => (string) $l['slug'],
                'oculta' => (int) $l['oculta'], 'visiveis' => (int) $l['visiveis'],
            ];
        }
        return self::$resumo;
    }

    /** O banner desta coleção pode aparecer? Na dúvida (banco fora), aparece. */
    public static function noAr(int $id): bool
    {
        $r = self::resumo();
        return $r === null || (isset($r[$id]) && !$r[$id]['oculta'] && $r[$id]['visiveis'] > 0);
    }

    public static function url(int $id): string
    {
        $slug = self::resumo()[$id]['slug'] ?? '';
        return '/colecao/' . self::numero($id) . ($slug !== '' ? '-' . $slug : '');
    }

    /** Produtos no ar da coleção, já na ordem da página. */
    public static function produtos(int $id): array
    {
        return Cache::remember('colecoes:produtos:' . $id, 3600, static function () use ($id): array {
            $cores = 'FROM variacoes v WHERE v.produto_id = p.id AND v.ativo = 1' . Estoque::sqlVariacao('v');
            $st = Database::connection()->prepare(
                "SELECT p.id, p.sku_pai, p.slug, p.nome, p.categoria, p.preco_base, p.sustentavel, p.imagem_principal, p.imagem_local,
                        (SELECT COUNT(*) {$cores}) AS cores, (SELECT COALESCE(SUM(v.estoque), 0) {$cores}) AS estoque
                 FROM colecoes_itens ci
                 JOIN produtos p ON p.sku_pai = ci.sku_pai
                 WHERE ci.colecao_id = :c AND ci.oculto = 0 AND p.ativo = 1 AND p.imagem_principal <> ''" . Estoque::sqlProduto('p') . '
                 ORDER BY ci.ordem, cores DESC, estoque DESC, p.id'
            );
            $st->execute([':c' => $id]);
            return $st->fetchAll();
        });
    }

    // ============================================================
    // PAINEL
    // ============================================================

    /** Lista completa para o painel, com a situação de cada SKU. */
    public static function itens(int $id): array
    {
        $st = Database::connection()->prepare(
            'SELECT ci.sku_pai AS sku, ci.oculto, p.id AS produto_id, p.slug, p.nome, p.imagem_principal, p.imagem_local, p.ativo,
                    ' . (Estoque::pronto() ? 'p.esgotado' : '0 AS esgotado') . ',
                    (SELECT COUNT(*) FROM variacoes v WHERE v.produto_id = p.id AND v.ativo = 1' . Estoque::sqlVariacao('v') . ') AS cores,
                    (SELECT COALESCE(SUM(v.estoque), 0) FROM variacoes v WHERE v.produto_id = p.id AND v.ativo = 1' . Estoque::sqlVariacao('v') . ') AS estoque
             FROM colecoes_itens ci
             LEFT JOIN produtos p ON p.sku_pai = ci.sku_pai
             WHERE ci.colecao_id = :c
             ORDER BY ci.ordem, cores DESC, estoque DESC, p.id, ci.sku_pai'
        );
        $st->execute([':c' => $id]);
        $itens = $st->fetchAll();
        foreach ($itens as &$i) {
            $i['situacao'] = match (true) {
                (bool) $i['oculto']                                   => 'oculto',
                $i['produto_id'] === null                             => 'falta',
                !$i['ativo'] || (string) $i['imagem_principal'] === '' => 'inativo',
                (bool) $i['esgotado']                                 => 'esgotado',
                default                                               => 'no_ar',
            };
        }
        return $itens;
    }

    public static function criar(string $nome): int
    {
        $pdo = Database::connection();
        // número de coleção excluída não é reaproveitado: o link antigo abriria outra coisa
        $id = max((int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM colecoes')->fetchColumn(), (int) Settings::get('colecoes_ultimo_numero', 0)) + 1;
        $pdo->prepare('INSERT INTO colecoes (id, nome, slug) VALUES (:i, :n, :s)')
            ->execute([':i' => $id, ':n' => $nome, ':s' => self::slug($nome)]);
        Settings::set('colecoes_ultimo_numero', $id);
        self::limpar();
        return $id;
    }

    public static function renomear(int $id, string $nome): void
    {
        Database::connection()->prepare('UPDATE colecoes SET nome = :n, slug = :s WHERE id = :i')
            ->execute([':n' => $nome, ':s' => self::slug($nome), ':i' => $id]);
        self::limpar();
    }

    public static function ocultar(int $id, bool $oculta): void
    {
        Database::connection()->prepare('UPDATE colecoes SET oculta = :o WHERE id = :i')->execute([':o' => (int) $oculta, ':i' => $id]);
        self::limpar();
    }

    public static function excluir(int $id): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM colecoes_itens WHERE colecao_id = :i')->execute([':i' => $id]);
            $pdo->prepare('DELETE FROM colecoes WHERE id = :i')->execute([':i' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::limpar();
    }

    /** @param string[] $skus @return array{novos:int,repetidos:int,fora:string[]} */
    public static function adicionar(int $id, array $skus): array
    {
        $pdo = Database::connection();
        $acha = $pdo->prepare('SELECT sku_pai, ativo FROM produtos WHERE sku_pai = :s');
        $ins  = $pdo->prepare('INSERT IGNORE INTO colecoes_itens (colecao_id, sku_pai, ordem) VALUES (:c, :s, ' . self::ORDEM_COMUM . ')');
        $r = ['novos' => 0, 'repetidos' => 0, 'fora' => []];
        foreach ($skus as $sku) {
            $acha->execute([':s' => $sku]);
            $p = $acha->fetch();
            $sku = $p ? (string) $p['sku_pai'] : $sku; // grafia do catálogo
            $ins->execute([':c' => $id, ':s' => $sku]);
            $ins->rowCount() ? $r['novos']++ : $r['repetidos']++;
            if (!$p || !$p['ativo']) {
                $r['fora'][] = $sku;
            }
        }
        self::limpar();
        return $r;
    }

    /** @param string[] $skus */
    public static function ocultarItens(int $id, array $skus, bool $oculto): int
    {
        return self::mexerItens('UPDATE colecoes_itens SET oculto = ' . (int) $oculto, $id, $skus);
    }

    /** @param string[] $skus */
    public static function excluirItens(int $id, array $skus): int
    {
        return self::mexerItens('DELETE FROM colecoes_itens', $id, $skus);
    }

    private static function mexerItens(string $comando, int $id, array $skus): int
    {
        if (!$skus) {
            return 0;
        }
        $st = Database::connection()->prepare($comando . ' WHERE colecao_id = ? AND sku_pai IN (' . implode(',', array_fill(0, count($skus), '?')) . ')');
        $st->execute([$id, ...array_values($skus)]);
        self::limpar();
        return $st->rowCount();
    }

    private static function slug(string $nome): string
    {
        return trim(substr(Seo::slugify($nome), 0, 120), '-');
    }

    private static function limpar(): void
    {
        self::$resumo = null;
        Cache::flush();
    }

    // ============================================================
    // PRODUTOS QUE A XBZ TEM E O SITE NÃO
    // ============================================================

    /** SKUs de coleção no ar que não estão no catálogo (ou estão inativos). @return string[] */
    public static function faltantes(): array
    {
        return Database::connection()->query(
            'SELECT DISTINCT ci.sku_pai FROM colecoes_itens ci
             JOIN colecoes c ON c.id = ci.colecao_id AND c.oculta = 0
             LEFT JOIN produtos p ON p.sku_pai = ci.sku_pai
             WHERE ci.oculto = 0 AND (p.id IS NULL OR p.ativo = 0) ORDER BY ci.sku_pai'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Última busca na XBZ. @return array<string,mixed> */
    public static function importacao(): array
    {
        $i = Settings::get('colecoes_importacao', []);
        return is_array($i) ? $i : [];
    }

    /** @param string[] $skus o número muda quando a importação é corrigida, para tentar de novo sem esperar */
    private static function assinatura(array $skus): string
    {
        return md5('3|' . implode('|', $skus));
    }

    /**
     * Busca na API da XBZ só os SKUs das coleções que faltam no site. Não mexe
     * em nenhum outro produto e nunca inativa nada.
     *
     * Repete uma vez por semana, quando a lista de faltantes muda ou, se a
     * última tentativa falhou, depois de 1 hora.
     *
     * @return array<string,mixed>|null null = nada a fazer agora
     */
    public static function importar(bool $forcar = false, ?callable $buscar = null): ?array
    {
        if (!self::pronto()) {
            return null;
        }
        $renomear = array_map('strval', (array) Settings::get('colecoes_atualizar', []));
        $faltam   = self::faltantes();
        $skus     = array_values(array_unique([...$faltam, ...$renomear]));
        if (!$skus) {
            return null;
        }
        $ant = self::importacao();
        $ass = self::assinatura($skus);
        $espera = !empty($ant['ok']) ? self::SEMANA : 3600;
        if (!$forcar && ($ant['assinatura'] ?? '') === $ass && (int) ($ant['quando'] ?? 0) > time() - $espera) {
            return null;
        }
        $r = ['ok' => false, 'assinatura' => $ass, 'quando' => time(), 'em' => date('Y-m-d H:i:s'), 'erro' => 'A busca não terminou.'];
        Settings::set('colecoes_importacao', $r); // grava antes: se o servidor cortar, só tenta de novo em 1 hora

        @set_time_limit(300);
        $lim = (string) ini_get('memory_limit');
        if ($lim !== '-1' && (int) $lim < 512 && !str_ends_with(strtoupper($lim), 'G')) {
            @ini_set('memory_limit', '512M');
        }
        $erro = 'A XBZ não entregou a lista';
        try {
            try {
                $itens = $buscar ? $buscar() : XBZService::fromEnv()->getListaDeProdutos(150);
            } finally {
                // a leitura demora e o MySQL da hospedagem derruba conexão parada ("server has gone away")
                Database::reset();
            }
            $erro = 'A lista da XBZ chegou, mas não foi possível gravar os produtos';
            $res  = CatalogSync::create()->importarSkus($itens, $skus);
            Settings::set('colecoes_atualizar', []);
            self::limpar();
            $r = [
                'ok' => true, 'assinatura' => self::assinatura(self::faltantes()), 'quando' => time(), 'em' => date('Y-m-d H:i:s'),
                'novos' => $res['novos'], 'atualizados' => $res['atualizados'], 'sem_estoque' => $res['sem_estoque'],
                'nao_encontrados' => $res['nao_encontrados'],
            ];
        } catch (Throwable $e) {
            // a mensagem do cURL pode trazer o endereço com a credencial
            $detalhe = (string) preg_replace(['#https?://\S+#i', '/(token|cnpj)=[^&\s]+/i'], ['(endereço)', '$1=***'], $e->getMessage());
            error_log('[Colecoes] importação: ' . $detalhe);
            $r['erro'] = $erro . ' (' . mb_substr($detalhe, 0, 160) . '). Nada foi alterado.';
        }
        Settings::set('colecoes_importacao', $r);
        return $r;
    }

    // ============================================================
    // MIGRAÇÃO (aditiva, roda sozinha no 1º request)
    // ============================================================

    /** @return array{atualizar:string[],colecoes:array<int,array<string,mixed>>} */
    public static function semente(): array
    {
        static $s = null;
        return $s ??= json_decode((string) file_get_contents(dirname(__DIR__) . '/config/colecoes.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function garantir(): void
    {
        try {
            if (self::pronto() || Settings::falhou()) {
                return;
            }
            $fp = @fopen(dirname(__DIR__, 2) . '/storage/cache/.colecoes-migracao.lock', 'c');
            if ($fp === false) {
                return;
            }
            try {
                if (flock($fp, LOCK_EX | LOCK_NB)) {
                    self::migrar();
                    flock($fp, LOCK_UN);
                }
            } finally {
                fclose($fp);
            }
        } catch (Throwable $e) {
            error_log('[Colecoes] migração: ' . $e->getMessage());
        }
    }

    private static function migrar(): void
    {
        $pdo = Database::connection();
        // mesma codificação de produtos.sku_pai: diferente disso, o JOIN falha
        $col = (string) $pdo->query("SELECT COLLATION_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produtos' AND COLUMN_NAME = 'sku_pai'")->fetchColumn();
        $col = preg_match('/^utf8mb4_\w+$/', $col) ? $col : 'utf8mb4_unicode_ci';
        $fim = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE={$col}";
        $pdo->exec("CREATE TABLE IF NOT EXISTS colecoes (
            id         INT UNSIGNED NOT NULL,
            nome       VARCHAR(120) NOT NULL,
            slug       VARCHAR(140) NOT NULL,
            oculta     TINYINT(1) NOT NULL DEFAULT 0,
            criada_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$fim}");
        $pdo->exec("CREATE TABLE IF NOT EXISTS colecoes_itens (
            colecao_id INT UNSIGNED NOT NULL,
            sku_pai    VARCHAR(64) NOT NULL,
            ordem      INT NOT NULL DEFAULT 1000,
            oculto     TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (colecao_id, sku_pai),
            KEY ix_col_itens_sku (sku_pai)
        ) {$fim}");

        $s = self::semente();
        if (!(int) $pdo->query('SELECT COUNT(*) FROM colecoes')->fetchColumn()) {
            $pdo->beginTransaction();
            try {
                $c = $pdo->prepare('INSERT INTO colecoes (id, nome, slug) VALUES (:i, :n, :s)');
                $i = $pdo->prepare('INSERT IGNORE INTO colecoes_itens (colecao_id, sku_pai, ordem) VALUES (:c, :s, :o)');
                foreach ($s['colecoes'] as $x) {
                    $c->execute([':i' => $x['numero'], ':n' => $x['nome'], ':s' => self::slug($x['nome'])]);
                    foreach ($x['itens'] as [$sku, $ordem]) {
                        $i->execute([':c' => $x['numero'], ':s' => (string) $sku, ':o' => $ordem]);
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
        // troca os banners da home, guardando os que estavam no ar
        Settings::set('banners_anteriores', Settings::get('banners', []));
        Settings::set('banners', SiteContent::bannersPadrao());
        Settings::set('colecoes_atualizar', $s['atualizar']);
        Settings::set('colecoes_ultimo_numero', max(array_column($s['colecoes'], 'numero')));
        Settings::set('colecoes_schema_versao', self::VERSAO);
        self::limpar();
        SeoRotina::antecipar(); // a próxima visita já busca na XBZ o que falta
    }
}
