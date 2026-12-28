<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/XBZService.php';
require_once __DIR__ . '/ProductMapper.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/SeoGate.php';
require_once __DIR__ . '/IndexNow.php';
require_once __DIR__ . '/Estoque.php';

/**
 * Núcleo da sincronização do catálogo XBZ -> banco.
 *
 * Extraído de scripts/sync_xbz.php para ser reaproveitado tanto pela CLI
 * (cron semanal) quanto pelo migrador web (public/migrate-web.php), já que o
 * ambiente do usuário não tem PHP de linha de comando.
 *
 * Fluxo seguro (idêntico ao original):
 *  1. Abre um registro em sync_runs (auditoria).
 *  2. Busca a lista da XBZ via $fetcher. Se falhar, marca erro e SAI sem tocar no catálogo.
 *  3. Agrupa por CodigoAmigavel (pai) e faz UPSERT transacional de
 *     produtos + variacoes + imagens.
 *  4. Marca como inativo (nunca apaga) o que não veio nesta sync.
 *  5. Limpa o cache do catálogo.
 *  6. Fecha o registro em sync_runs e devolve o resumo.
 */
final class CatalogSync
{
    /** @var callable(string):void */
    private $log;

    public function __construct(
        private readonly PDO $pdo,
        ?callable $logger = null,
    ) {
        // Logger opcional: CLI imprime + grava arquivo; web pode ignorar.
        $this->log = $logger ?? static function (string $_): void {};
    }

    public static function create(?callable $logger = null): self
    {
        return new self(Database::connection(), $logger);
    }

    /**
     * Executa a sincronização completa.
     *
     * @param callable():array<int,array<string,mixed>> $fetcher  Devolve os itens brutos da XBZ.
     * @return array{
     *     status:string, ok:bool, run_id:int, mensagem:string,
     *     contadores:array<string,int>
     * }
     */
    public function executar(callable $fetcher): array
    {
        $log = $this->log;
        $pdo = $this->pdo;

        // -----------------------------------------------------------
        // 1. Abre o registro de auditoria
        // -----------------------------------------------------------
        $inicio = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO sync_runs (iniciado_em, status) VALUES (:i, :s)')
            ->execute([':i' => $inicio, ':s' => 'em_andamento']);
        $runId = (int) $pdo->lastInsertId();
        $log("== Sync XBZ iniciada (run #{$runId}) ==");

        // -----------------------------------------------------------
        // 2. Busca os dados (falha = não tocar no catálogo)
        // -----------------------------------------------------------
        try {
            $itens = $fetcher();
        } catch (Throwable $e) {
            $log('[ERRO] Falha ao obter dados da XBZ: ' . $e->getMessage());
            $this->fecharRun($runId, 'erro', [], 'Falha ao obter dados: ' . $e->getMessage());
            return $this->resultado($runId, 'erro', 'Falha ao obter dados da XBZ: ' . $e->getMessage(), []);
        }

        $total = count($itens);
        if ($total === 0) {
            $log('[ERRO] Lista vazia — abortando para não inativar o catálogo inteiro.');
            $this->fecharRun($runId, 'erro', [], 'Lista vazia da XBZ.');
            return $this->resultado($runId, 'erro', 'A XBZ retornou uma lista vazia — nada foi alterado.', []);
        }
        $log("Recebidos {$total} itens (variações).");

        // -----------------------------------------------------------
        // 3. Agrupa por pai (CodigoAmigavel)
        // -----------------------------------------------------------
        $grupos = [];
        foreach ($itens as $it) {
            $pai = trim((string) ($it['CodigoAmigavel'] ?? ''));
            if ($pai === '') {
                // sem pai: usa o próprio composto como pai
                $pai = trim((string) ($it['CodigoComposto'] ?? ''));
            }
            if ($pai === '') {
                continue; // item irrecuperável
            }
            $grupos[$pai][] = $it;
        }
        unset($itens);
        $log('Pais distintos: ' . count($grupos));

        $syncStamp = date('Y-m-d H:i:s');
        $c = [];
        try {
            [$c, $sufixosDesconhecidos] = $this->gravarGrupos($grupos, $syncStamp);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $log('[ERRO] Falha durante o upsert (rollback aplicado): ' . $e->getMessage());
            $this->fecharRun($runId, 'erro', $c, 'Falha no upsert: ' . $e->getMessage());
            return $this->resultado($runId, 'erro', 'Falha ao gravar no banco (rollback aplicado): ' . $e->getMessage(), $c);
        }

        // -----------------------------------------------------------
        // 5. Inativa o que não veio nesta sync (nunca apaga)
        // -----------------------------------------------------------
        $stmtInaP = $pdo->prepare('UPDATE produtos SET ativo = 0 WHERE ativo = 1 AND (synced_at IS NULL OR synced_at < :sy)');
        $stmtInaP->execute([':sy' => $syncStamp]);
        $paisInativados = $stmtInaP->rowCount();

        $stmtInaV = $pdo->prepare('UPDATE variacoes SET ativo = 0 WHERE ativo = 1 AND (synced_at IS NULL OR synced_at < :sy)');
        $stmtInaV->execute([':sy' => $syncStamp]);
        $varInativadas = $stmtInaV->rowCount();

        // -----------------------------------------------------------
        // 6. Invalida o cache do catálogo
        // -----------------------------------------------------------
        $removidos = count(glob(APP_ROOT_PATH() . '/storage/cache/*.json') ?: []);
        Cache::flush();
        Seo::limparCacheCategorias();

        // -----------------------------------------------------------
        // 7. SEO: reavalia o portão de qualidade e avisa o IndexNow só do que mudou
        // -----------------------------------------------------------
        try {
            $gate = SeoGate::reavaliarCatalogo($pdo);
            $log(sprintf('Portão de qualidade: %d/%d indexáveis (%s)', $gate['indexaveis'], $gate['avaliados'],
                Seo::portaoAtivo() ? 'ATIVO' : 'só relatório'));
        } catch (Throwable $e) {
            $log('[AVISO] Portão de qualidade não rodou: ' . $e->getMessage());
        }
        try {
            $idx = IndexNow::enviarAlteracoes($pdo, $syncStamp);
            $log('IndexNow: ' . json_encode($idx, JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            $log('[AVISO] IndexNow não enviado: ' . $e->getMessage());
        }
        $c['sufixos_desconhecidos'] = count($sufixosDesconhecidos);
        $resumo = sprintf(
            'Pais: +%d/~%d | Variações: +%d/~%d | Inativados: %d pais, %d var | Cores novas p/ revisão: %d | Cache limpo: %d',
            $c['pais_ins'], $c['pais_upd'], $c['var_ins'], $c['var_upd'],
            $paisInativados, $varInativadas, $c['sufixos_desconhecidos'], $removidos
        );
        $log($resumo);
        $this->fecharRun($runId, 'sucesso', $c, $resumo);
        $log("== Sync XBZ concluída (run #{$runId}) ==");

        $c['pais_inativados'] = $paisInativados;
        $c['var_inativadas']  = $varInativadas;
        return $this->resultado($runId, 'sucesso', $resumo, $c);
    }

    /**
     * Importa SÓ os SKUs pedidos (coleções do painel). Nada além deles muda:
     * não inativa o que ficou de fora e não conta como sincronização completa.
     *
     * @param array<int,array<string,mixed>> $itens lista bruta da XBZ
     * @param string[] $skus
     * @return array{novos:int,atualizados:int,sem_estoque:int,nao_encontrados:string[]}
     */
    public function importarSkus(array $itens, array $skus): array
    {
        if (!$itens) {
            throw new RuntimeException('Lista vazia da XBZ.');
        }
        $alvo = [];
        foreach ($skus as $s) {
            $alvo[mb_strtoupper((string) $s, 'UTF-8')] = (string) $s;
        }
        $grupos = [];
        foreach ($itens as $it) {
            $pai = trim((string) ($it['CodigoAmigavel'] ?? ''));
            if ($pai !== '' && isset($alvo[mb_strtoupper($pai, 'UTF-8')])) {
                $grupos[$pai][] = $it;
            }
        }
        $achados = [];
        foreach ($grupos as $pai => $_) {
            $achados[mb_strtoupper((string) $pai, 'UTF-8')] = true;
        }
        $r = ['novos' => 0, 'atualizados' => 0, 'sem_estoque' => 0, 'nao_encontrados' => array_values(array_map('strval', array_diff_key($alvo, $achados)))];
        if (!$grupos) {
            return $r;
        }

        $stamp = date('Y-m-d H:i:s');
        [$c] = $this->gravarGrupos($grupos, $stamp);
        $r['novos'] = $c['pais_ins'];
        $r['atualizados'] = $c['pais_upd'];

        // nesses produtos (e só neles): cor que a XBZ tirou sai, e vale a mesma regra de esgotado do painel
        $paisSku = array_map('strval', array_keys($grupos));
        $em = ' IN (' . implode(',', array_fill(0, count($paisSku), '?')) . ')';
        $this->pdo->prepare("UPDATE variacoes v JOIN produtos p ON p.id = v.produto_id SET v.ativo = 0
                             WHERE p.sku_pai{$em} AND v.ativo = 1 AND (v.synced_at IS NULL OR v.synced_at < ?)")->execute([...$paisSku, $stamp]);
        if (Estoque::pronto()) {
            $this->pdo->prepare("UPDATE variacoes v JOIN produtos p ON p.id = v.produto_id
                                 SET v.esgotado = (v.estoque < GREATEST(1, COALESCE(p.quantidade_minima, 1))),
                                     v.esgotado_desde = IF(v.estoque < GREATEST(1, COALESCE(p.quantidade_minima, 1)), COALESCE(v.esgotado_desde, ?), NULL)
                                 WHERE p.sku_pai{$em} AND v.ativo = 1")->execute([$stamp, ...$paisSku]);
            $this->pdo->prepare("UPDATE produtos p
                                 LEFT JOIN (SELECT produto_id, SUM(estoque) AS total, SUM(esgotado = 0) AS livres FROM variacoes WHERE ativo = 1 GROUP BY produto_id) v ON v.produto_id = p.id
                                 SET p.esgotado = (COALESCE(v.livres, 0) = 0), p.estoque_total = v.total, p.estoque_conferido_em = ?,
                                     p.esgotado_desde = IF(COALESCE(v.livres, 0) = 0, COALESCE(p.esgotado_desde, ?), NULL)
                                 WHERE p.sku_pai{$em}")->execute([$stamp, $stamp, ...$paisSku]);
            $st = $this->pdo->prepare("SELECT COUNT(*) FROM produtos WHERE esgotado = 1 AND sku_pai{$em}");
            $st->execute($paisSku);
            $r['sem_estoque'] = (int) $st->fetchColumn();
        }
        Cache::flush();
        Seo::limparCacheCategorias();
        return $r;
    }

    /**
     * A tabela de produção é de 01/06/2026, antes de `tags` entrar no schema: sem a
     * coluna, toda gravação falhava com "Unknown column 'tags'". Aditivo, uma vez só,
     * e fora da transação (ALTER TABLE faz commit implícito).
     */
    private function garantirTags(): void
    {
        if (!$this->pdo->query("SHOW COLUMNS FROM produtos LIKE 'tags'")->fetch()) {
            $this->pdo->exec('ALTER TABLE produtos ADD COLUMN tags TEXT NULL');
        }
    }

    /**
     * Upsert transacional de produtos, cores e fotos. Em erro, desfaz tudo e
     * repassa a exceção.
     *
     * @param array<string|int,array<int,array<string,mixed>>> $grupos
     * @return array{0:array<string,int>,1:array<string,bool>} contadores e cores sem hex conhecido
     */
    private function gravarGrupos(array $grupos, string $syncStamp): array
    {
        $pdo = $this->pdo;
        $this->garantirTags();
        // -----------------------------------------------------------
        // Statements reaproveitados
        // -----------------------------------------------------------
        $upProduto = $pdo->prepare(
            'INSERT INTO produtos
                (sku_pai, slug, nome, descricao, categoria, material, preco_base, quantidade_minima, sustentavel,
                 imagem_principal, tags, ativo, synced_at, conteudo_hash, conteudo_alterado_em)
             VALUES (:sku, :slug, :nome, :desc, :cat, :mat, :preco, :qmin, :sus, :img, :tags, 1, :sy, :hash, :sy2)
             ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id),
                slug = COALESCE(slug, VALUES(slug)),
                conteudo_alterado_em = IF(conteudo_hash <=> VALUES(conteudo_hash), conteudo_alterado_em, VALUES(conteudo_alterado_em)),
                conteudo_hash = VALUES(conteudo_hash),
                nome = VALUES(nome), descricao = VALUES(descricao), categoria = VALUES(categoria),
                material = VALUES(material), preco_base = VALUES(preco_base),
                quantidade_minima = VALUES(quantidade_minima), sustentavel = VALUES(sustentavel),
                imagem_principal = VALUES(imagem_principal), tags = VALUES(tags), ativo = 1, synced_at = VALUES(synced_at)'
        );

        $upVariacao = $pdo->prepare(
            'INSERT INTO variacoes
                (produto_id, sku_completo, cor_sufixo, cor, cor_codigo, estoque, ativo, synced_at)
             VALUES (:pid, :sku, :suf, :cor, :hex, :est, 1, :sy)
             ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id),
                produto_id = VALUES(produto_id), cor_sufixo = VALUES(cor_sufixo), cor = VALUES(cor),
                cor_codigo = VALUES(cor_codigo), estoque = VALUES(estoque), ativo = 1, synced_at = VALUES(synced_at)'
        );

        // Registra sufixos novos para revisão (não sobrescreve correções manuais).
        $upCor = $pdo->prepare(
            'INSERT INTO cores (sufixo, nome, hex, revisar) VALUES (:suf, :nome, :hex, :rev)
             ON DUPLICATE KEY UPDATE sufixo = sufixo'
        );

        $delImgs = $pdo->prepare('DELETE FROM imagens WHERE variacao_id = :vid');
        $insImg  = $pdo->prepare('INSERT INTO imagens (variacao_id, url, ordem, principal) VALUES (:vid, :url, 1, 1)');

        // -----------------------------------------------------------
        // 4. Upsert transacional
        // -----------------------------------------------------------
        $c = ['pais_ins' => 0, 'pais_upd' => 0, 'var_ins' => 0, 'var_upd' => 0];
        $sufixosDesconhecidos = [];

        // Slug é CONGELADO: produto existente mantém o seu (nunca regenera na
        // sync — se a XBZ renomear o produto, a URL não pode quebrar). Só
        // produto novo ganha slug, único contra o banco e contra este lote.
        $slugPorSku = [];
        $slugsUsados = [];
        foreach ($pdo->query("SELECT sku_pai, slug FROM produtos WHERE slug IS NOT NULL AND slug <> ''")->fetchAll() as $r) {
            $slugPorSku[(string) $r['sku_pai']] = (string) $r['slug'];
            $slugsUsados[(string) $r['slug']] = true;
        }

        try {
            $pdo->beginTransaction();

            foreach ($grupos as $skuPai => $variacoes) {
                $skuPai    = (string) $skuPai; // chaves numéricas viram int em PHP
                $primeiro  = $variacoes[0];
                $nome      = trim((string) ($primeiro['Nome'] ?? '')) ?: 'Produto ' . $skuPai;
                $descricao = trim((string) ($primeiro['Descricao'] ?? ''));

                // preço-base = menor preço positivo entre as variações
                $precos = [];
                foreach ($variacoes as $v) {
                    $p = (float) ($v['PrecoVenda'] ?? 0);
                    if ($p > 0) {
                        $precos[] = $p;
                    }
                }
                $precoBase = $precos ? min($precos) : null;

                // imagem principal = primeira ImageLink não vazia
                $imgPrincipal = null;
                foreach ($variacoes as $v) {
                    $link = trim((string) ($v['ImageLink'] ?? ''));
                    if ($link !== '') {
                        $imgPrincipal = $link;
                        break;
                    }
                }

                // Se o produto não contiver imagem principal, pulamos completamente o seu cadastro
                if ($imgPrincipal === null || $imgPrincipal === '') {
                    continue;
                }

                $categoria   = ProductMapper::categoria($nome);
                $material    = ProductMapper::material($nome, $descricao);
                $sustentavel = ProductMapper::sustentavel($nome, $descricao) ? 1 : 0;
                $tags        = ProductMapper::gerarTags($categoria, $nome, $descricao);
                $qtdMinima   = ProductMapper::quantidadeMinima($precoBase);

                $slug = $slugPorSku[$skuPai] ?? null;
                if ($slug === null) {
                    $base = Seo::slugProduto($nome, $skuPai);
                    $slug = $base;
                    for ($i = 2; isset($slugsUsados[$slug]); $i++) {
                        $slug = substr($base, 0, 170) . '-' . $i;
                    }
                    $slugsUsados[$slug] = true;
                    $slugPorSku[$skuPai] = $slug;
                }
                // hash do que o usuário vê: muda => lastmod real do sitemap muda
                $hash = md5(implode('|', [$nome, $descricao, $categoria, (string) $material, $imgPrincipal]));

                $upProduto->execute([
                    ':sku' => $skuPai, ':slug' => $slug, ':nome' => $nome, ':desc' => $descricao !== '' ? $descricao : null,
                    ':cat' => $categoria, ':mat' => $material, ':preco' => $precoBase, ':qmin' => $qtdMinima,
                    ':sus' => $sustentavel, ':img' => $imgPrincipal, ':tags' => $tags, ':sy' => $syncStamp,
                    ':hash' => $hash, ':sy2' => $syncStamp,
                ]);
                $produtoId = (int) $pdo->lastInsertId();
                $upProduto->rowCount() === 1 ? $c['pais_ins']++ : $c['pais_upd']++;

                foreach ($variacoes as $v) {
                    $composto = trim((string) ($v['CodigoComposto'] ?? ''));
                    if ($composto === '') {
                        continue;
                    }
                    $sufixo  = ProductMapper::sufixoCor($composto, $skuPai);
                    $corNome = trim((string) ($v['CorWebPrincipal'] ?? '')) ?: 'Padrão';
                    $corInfo = ProductMapper::corHex($corNome);
                    $estoque = (int) ($v['QuantidadeDisponivel'] ?? 0);

                    $upVariacao->execute([
                        ':pid' => $produtoId, ':sku' => $composto, ':suf' => $sufixo,
                        ':cor' => $corNome, ':hex' => $corInfo['hex'], ':est' => $estoque, ':sy' => $syncStamp,
                    ]);
                    $variacaoId = (int) $pdo->lastInsertId();
                    $upVariacao->rowCount() === 1 ? $c['var_ins']++ : $c['var_upd']++;

                    // registra cor para revisão se hex foi genérico
                    if (!$corInfo['conhecida']) {
                        $sufixosDesconhecidos[$sufixo] = true;
                    }
                    $upCor->execute([
                        ':suf' => $sufixo, ':nome' => $corNome, ':hex' => $corInfo['hex'],
                        ':rev' => $corInfo['conhecida'] ? 0 : 1,
                    ]);

                    // imagem (XBZ entrega 1 por variação)
                    $link = trim((string) ($v['ImageLink'] ?? ''));
                    $delImgs->execute([':vid' => $variacaoId]);
                    if ($link !== '') {
                        $insImg->execute([':vid' => $variacaoId, ':url' => $link]);
                    }
                }
            }

            // Produto sem imagem sai do site, mas NUNCA é apagado do banco (inativa)
            $pdo->exec("UPDATE produtos SET ativo = 0 WHERE ativo = 1 AND (imagem_principal IS NULL OR imagem_principal = '')");
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return [$c, $sufixosDesconhecidos];
    }

    /** @param array<string,int> $c */
    private function fecharRun(int $runId, string $status, array $c, string $msg = ''): void
    {
        $this->pdo->prepare(
            'UPDATE sync_runs SET finalizado_em = NOW(), status = :st,
                pais_inseridos = :pi, pais_atualizados = :pa,
                variacoes_inseridas = :vi, variacoes_atualizadas = :va,
                sufixos_desconhecidos = :sd, mensagem = :m
             WHERE id = :id'
        )->execute([
            ':st' => $status,
            ':pi' => $c['pais_ins'] ?? 0, ':pa' => $c['pais_upd'] ?? 0,
            ':vi' => $c['var_ins'] ?? 0, ':va' => $c['var_upd'] ?? 0,
            ':sd' => $c['sufixos_desconhecidos'] ?? 0,
            ':m'  => mb_substr($msg, 0, 1000),
            ':id' => $runId,
        ]);
    }

    /** @param array<string,int> $c */
    private function resultado(int $runId, string $status, string $msg, array $c): array
    {
        return [
            'status'     => $status,
            'ok'         => $status === 'sucesso',
            'run_id'     => $runId,
            'mensagem'   => $msg,
            'contadores' => $c,
        ];
    }
}

/**
 * Raiz do projeto, resolvida de forma compatível com a CLI e com a web.
 * (A constante APP_ROOT só existe no bootstrap web; a CLI não a define.)
 */
if (!function_exists('APP_ROOT_PATH')) {
    function APP_ROOT_PATH(): string
    {
        return defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
    }
}
