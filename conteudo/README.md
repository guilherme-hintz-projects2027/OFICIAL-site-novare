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
  "produtos_skus": "01306,08164",
  "categorias": "bolsas-e-mochilas,kits-e-conjuntos",
  "imagem_alt": "Texto alternativo da capa",
  "publicado_em": "2027-01-09 09:00"
}
```

`publicado_em` é horário de São Paulo. Data futura fica agendada.

A matéria entra como **rascunho**, com o motivo no painel, se tiver menos de 700 palavras, title acima de 60 caracteres ou link para produto fora do ar.

## `produtos/AAAA-MM-DD.json` (lista)

```json
[{ "sku": "01116", "descricao_propria": "60+ palavras com dado real", "seo_title": "", "seo_description": "" }]
```

Texto com menos de 60 palavras ou parecido demais com o do fornecedor é recusado.

## `facetas.json` (lista)

H1, title, description e intro das páginas `/brindes/{categoria}/material/{material}`. Só preenche campo vazio.
