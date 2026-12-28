<?php

declare(strict_types=1);

/**
 * /settings-admin/selecoes: coleções numeradas que abrem nos banners.
 *
 * Sem ?n mostra todas; com ?n=1 abre a lista de SKUs daquela coleção.
 * Mesma proteção do resto do painel: exige login e todo POST checa CSRF.
 */
final class AdminColecoesController
{
    /** GET|POST /settings-admin/selecoes */
    public function pagina(): void
    {
        if (!AdminAuth::logado()) {
            $this->redirect('/settings-admin');
        }
        if (Settings::falhou() || Colecoes::resumo() === null) {
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'O banco de dados não respondeu. Nada foi alterado. Atualize a página em instantes.';
            return;
        }
        $n = (int) ($_GET['n'] ?? 0);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!AdminAuth::csrfValido($_POST['csrf'] ?? null)) {
                $this->redirect('/settings-admin/selecoes');
            }
            $this->redirect($this->acao($n));
        }

        $colecoes = Colecoes::resumo();
        if ($n > 0 && !isset($colecoes[$n])) {
            $this->redirect('/settings-admin/selecoes');
        }
        $banners = [];
        foreach (SiteContent::bannersPainel() as $b) {
            if ($b['colecao'] > 0) {
                $banners[$b['colecao']] ??= $b;
            }
        }
        AdminAuth::iniciarSessao();
        $flash = $_SESSION['flash_colecoes'] ?? null;
        unset($_SESSION['flash_colecoes']);
        $csrf = AdminAuth::csrf();
        $atual = $n > 0 ? $colecoes[$n] : null;
        $itens = $atual ? Colecoes::itens($n) : [];
        $importacao = Colecoes::importacao();
        $faltam = count(Colecoes::faltantes());

        ob_start();
        require APP_VIEWS . '/admin/selecoes.php';
        $conteudo = ob_get_clean();
        require APP_VIEWS . '/admin/layout.php';
    }

    /** Executa o clique e devolve para onde voltar. */
    private function acao(int $n): string
    {
        $lista = '/settings-admin/selecoes';
        $daqui = $n > 0 ? $lista . '?n=' . $n : $lista;
        $existe = isset(Colecoes::resumo()[$n]);
        $nome = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['nome'] ?? '')));
        $acao = (string) ($_POST['acao'] ?? '');

        // botão da linha ("ocultar:SKU") tem prioridade sobre as caixas marcadas
        $skus = array_map('strval', (array) ($_POST['skus'] ?? []));
        if (isset($_POST['um']) && preg_match('/^(item_ocultar|item_mostrar|item_excluir):(.+)$/s', (string) $_POST['um'], $m)) {
            [$acao, $skus] = [$m[1], [$m[2]]];
        }

        if ($acao === 'criar') {
            if (Seo::slugify($nome) === '' || mb_strlen($nome) > 120) {
                return $this->aviso('Escreva um nome de até 120 letras para a coleção.', false, $lista);
            }
            $id = Colecoes::criar($nome);
            return $this->aviso('Coleção ' . Colecoes::numero($id) . ' criada. Adicione os SKUs e depois escolha essa coleção em um banner.', true, $lista . '?n=' . $id);
        }
        if ($acao === 'buscar_xbz') {
            $r = Colecoes::importar(true);
            return match (true) {
                $r === null   => $this->aviso('Nenhum produto das coleções está faltando no site.', true, $daqui),
                !$r['ok']     => $this->aviso($r['erro'], false, $daqui),
                default       => $this->aviso("Busca concluída: {$r['novos']} produtos novos no site e {$r['atualizados']} atualizados. "
                                    . count($r['nao_encontrados']) . ' não foram encontrados na XBZ.', true, $daqui),
            };
        }
        if (!$existe) {
            return $this->aviso('Essa coleção não existe mais.', false, $lista);
        }

        switch ($acao) {
            case 'renomear':
                if (Seo::slugify($nome) === '' || mb_strlen($nome) > 120) {
                    return $this->aviso('Escreva um nome de até 120 letras.', false, $daqui);
                }
                Colecoes::renomear($n, $nome);
                return $this->aviso('Nome alterado. O endereço antigo continua funcionando.', true, $daqui);
            case 'ocultar':
                Colecoes::ocultar($n, true);
                return $this->aviso('Coleção ' . Colecoes::numero($n) . ' oculta. O banner dela também saiu da home.', true, $this->volta($daqui, $lista));
            case 'mostrar':
                Colecoes::ocultar($n, false);
                return $this->aviso('Coleção ' . Colecoes::numero($n) . ' visível de novo.', true, $this->volta($daqui, $lista));
            case 'excluir':
                Colecoes::excluir($n);
                return $this->aviso('Coleção ' . Colecoes::numero($n) . ' excluída. O banner dela saiu da home; em Banners você pode apontá-lo para outra coleção.', true, $lista);
            case 'adicionar':
                $novos = array_values(array_unique(preg_split('/[\s,;]+/u', trim((string) ($_POST['novos'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: []));
                $novos = array_filter($novos, static fn ($s) => mb_strlen($s) <= 64);
                if (!$novos || count($novos) > 300) {
                    return $this->aviso('Digite de 1 a 300 SKUs, separados por espaço, vírgula ou linha.', false, $daqui);
                }
                $r = Colecoes::adicionar($n, $novos);
                if ($r['fora']) {
                    SeoRotina::antecipar();
                }
                return $this->aviso("{$r['novos']} SKUs adicionados" . ($r['repetidos'] ? ", {$r['repetidos']} já estavam na lista" : '') . '.'
                    . ($r['fora'] ? ' Ainda não estão no site e serão buscados na XBZ: ' . implode(', ', array_slice($r['fora'], 0, 20)) . '.' : ''), true, $daqui);
            case 'item_ocultar':
            case 'item_mostrar':
            case 'item_excluir':
                if (!$skus) {
                    return $this->aviso('Marque pelo menos um produto.', false, $daqui);
                }
                $q = $acao === 'item_excluir' ? Colecoes::excluirItens($n, $skus) : Colecoes::ocultarItens($n, $skus, $acao === 'item_ocultar');
                $feito = ['item_ocultar' => 'oculto(s)', 'item_mostrar' => 'visível(is)', 'item_excluir' => 'excluído(s) da coleção'][$acao];
                return $this->aviso("{$q} produto(s) {$feito}.", true, $daqui . '#lista');
        }
        return $daqui;
    }

    private function volta(string $daqui, string $lista): string
    {
        return !empty($_POST['na_lista']) ? $lista : $daqui;
    }

    private function aviso(string $msg, bool $ok, string $url): string
    {
        AdminAuth::iniciarSessao();
        $_SESSION['flash_colecoes'] = ['msg' => $msg, 'ok' => $ok];
        return $url;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
