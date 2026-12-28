# Linha Sob Medida 3D

Telas de `/sob-medida-3d`, separadas do catálogo. Nada daqui muda o resto do site.

| Endereço | Arquivo |
|---|---|
| `/sob-medida-3d` | `telas/inicio.php` |
| `/sob-medida-3d/servicos` | `telas/servicos.php` |
| `/sob-medida-3d/modelos-3d` | `telas/modelos-3d.php` |

## Onde mexer

| Quero mudar | Onde |
|---|---|
| Texto, serviço, pergunta, marca, avaliação, cor, modelo, título do Google | `conteudo.php` |
| Topo, rodapé, pop up de saída | `telas/base.php` |
| Aparência | `public/assets/sob-medida-3d/css/sob-medida.css` |
| Imagem ou vídeo | `public/assets/sob-medida-3d/img` e `video` |
| Número do WhatsApp | `WHATSAPP_NUMBER` no `.env`, o mesmo do site |

Imagens, CSS e JS ficam em `public/` porque o servidor só entrega arquivos dessa pasta.

Trocou uma imagem e manteve o nome? Aumente o número em `sob3d_img()`, no `funcoes.php`. O navegador guarda imagem por 1 ano. CSS e JS mudam de versão sozinhos.

## Tarefas comuns

**Tirar um modelo:** apague a linha dele em `modelos`, no `conteudo.php`.

**Incluir um modelo com fotos de verdade:** crie a linha em `modelos` e coloque em `img/modelos` os arquivos `slug.webp`, `slug-capa.webp` e um `slug-lugar.webp` para cada lugar listado. Sem desenho em `js/pecas.js`, a janela mostra só as fotos, sem o botão 3D.

**Publicar avaliações:** preencha `avaliacoes` no `conteudo.php`, só com texto real e autorizado. A seção aparece sozinha.

**Esconder a faixa de clientes:** deixe `marcas` vazia.

## Medição (GTM e GA4)

| Evento | Quando |
|---|---|
| `whatsapp_click` | Qualquer botão de WhatsApp. `button_id` começa com `whats-3d-` |
| `orcamento_whatsapp` | Envio do pedido de um modelo ou de um link externo |
| `popup_saida` | Pop up de saída abriu |
| `modelo_3d` | Abriu a janela de um modelo |
| `busca_modelo_3d` | Buscou um modelo |
| `acervo_externo_3d` | Foi para MakerWorld, Printables e os outros |
