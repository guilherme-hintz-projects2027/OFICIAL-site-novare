# Conteúdo publicado pelo repositório

O que entra aqui vai para o site sozinho: push na `main`, o deploy envia o arquivo e a rotina automática (`SeoRotina`) importa em até 10 minutos. O resultado aparece em `/settings-admin/seo` > Rotina.

**O painel manda.** Matéria com slug já cadastrado e produto que já tem descrição própria não são sobrescritos, a não ser que o JSON traga `"atualizar": true`.

## `blog/AAAA-MM-DD-slug.json` (uma matéria por arquivo)

```json
{
  "slug": "como-escolher-mochila-personalizada",
  "titulo": "H1 da matéria",
  "seo_title": "até 60 caracteres",
  "palavra_chave": "como escolher mochila personalizada",
  "seo_description": "até 155 caracteres",
  "resumo": "Lead em texto puro.",
  "corpo": "<h2>...</h2><p>...</p>",
  "faq": "Pergunta 1?\nResposta 1.\n\nPergunta 2?\nResposta 2.",
  "produtos_skus": "01326,14528,01306,08164",
  "categorias": "bolsas-e-mochilas,kits-e-conjuntos",
  "publicado_em": "2027-01-09 09:00"
}
```

`publicado_em` é horário de São Paulo. Data futura fica agendada.

**Imagens.** Não envie arquivo: a rotina busca as fotos no catálogo, converte para WebP e grava em `/assets/uploads/blog/` com nome descritivo (`garrafa-termica-inox-500ml-com-capa-personalizada-01116.webp`).

1. Todo produto linkado no `corpo` aparece com foto na lateral, na altura do título em que foi citado.
2. Os 4 primeiros `produtos_skus` formam a capa (`{slug}.webp`).
3. SKU que está em `produtos_skus` e não está linkado no `corpo` preenche a lateral das partes sem produto (introdução, critério, tabela), só no computador.
4. Para usar uma capa pronta, mande `imagem_capa` (URL) e `imagem_alt`.

A matéria entra como **rascunho**, com o motivo no painel, se tiver menos de 700 palavras, title acima de 60 caracteres ou link para produto fora do ar.

## `produtos/AAAA-MM-DD.json` (lista)

```json
[{ "sku": "01116", "descricao_propria": "60+ palavras com dado real", "seo_title": "", "seo_description": "" }]
```

Texto com menos de 60 palavras ou parecido demais com o do fornecedor é recusado.

## `facetas.json` (lista)

H1, title, description e intro das páginas `/brindes/{categoria}/material/{material}`. Só preenche campo vazio.

## `ingles/` (site em inglês, botão da bandeira)

Lido direto do arquivo a cada página, sem importar para o banco. Não muda nada em português.

1. `ingles/textos.json`: `{ "texto exato em português": "texto em inglês" }`. Categorias, perguntas, coleções. Se o português mudar no painel, atualize a chave aqui.
2. `ingles/blog/{slug}.json`: a matéria inteira, com `titulo`, `resumo`, `corpo`, `faq`, `seo_title`, `seo_description` e `imagem_alt`. Use o mesmo slug da matéria em português.

O que não tiver arquivo é traduzido pelo Gemini (`TraducaoAuto`), se a chave do `.env` estiver válida.
