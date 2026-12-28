<?php

declare(strict_types=1);

/**
 * Todo o conteúdo da linha Sob Medida 3D. Para mudar um texto, um modelo ou uma marca,
 * edite só este arquivo. O número do WhatsApp é o mesmo do site (WHATSAPP_NUMBER no .env).
 */
return [
    /* ---------- telas: endereço, menu e textos do Google ---------- */
    'telas' => [
        [
            'id'     => 'inicio',
            'url'    => '/sob-medida-3d',
            'menu'   => 'Início',
            'title'  => 'Impressão 3D Sob Medida para Empresas',
            'desc'   => 'Brindes, peças e miniaturas em impressão 3D com a marca da sua empresa. Escolha um modelo ou conte a ideia e receba o orçamento pelo WhatsApp.',
        ],
        [
            'id'     => 'servicos',
            'url'    => '/sob-medida-3d/servicos',
            'menu'   => 'Serviços',
            'title'  => 'Gravação a Laser, Acrílico e Peças 3D',
            'desc'   => 'Gravação a laser, corte em acrílico, miniaturas em escala, brindes em 3D e peças com eletrônica. Diga o que precisa e peça o orçamento pelo WhatsApp.',
        ],
        [
            'id'     => 'modelos-3d',
            'url'    => '/sob-medida-3d/modelos-3d',
            'menu'   => 'Modelos 3D',
            'title'  => 'Modelos 3D Prontos para Imprimir',
            'desc'   => 'Porta canetas, chaveiros, vasos, suportes e outros modelos 3D prontos para imprimir na cor da sua marca. Escolha, diga a quantidade e peça o orçamento.',
        ],
    ],

    /* ---------- início ---------- */
    'passos' => [
        ['Escolha ou conte a ideia', 'Um modelo pronto ou uma peça criada do zero.'],
        ['A gente confere', 'Tamanho, material e acabamento são vistos antes do orçamento.'],
        ['Você aprova', 'Material, cor, valor e prazo combinados pelo WhatsApp.'],
        ['A peça sai da máquina', 'Impressa, revisada e enviada para o seu endereço.'],
    ],

    /* Faixa "Quem conta com a Novare": [nome, arquivo do logo, largura, altura].
       Sem logo, o nome sai escrito. Para esconder a faixa, deixe a lista vazia. */
    'marcas' => [
        ['Grupo Elo', null, 0, 0],
        ['Sicredi', 'sicredi.webp', 489, 116],
        ['Smart Fit', 'smart-fit.webp', 500, 183],
        ['Sebrae', 'sebrae.webp', 370, 200],
        ['Ovomaltine', null, 0, 0],
    ],

    /* Avaliações REAIS, com autorização de quem escreveu. A seção só aparece quando houver
       pelo menos uma. Formato:
       ['nome' => 'Maria Souza', 'cargo' => 'RH, Empresa X', 'tempo' => 'há 2 meses', 'texto' => '...'], */
    'avaliacoes' => [],

    'faq' => [
        ['pergunta' => 'Preciso entender de impressão 3D para pedir?', 'resposta' => 'Não. Escolha um modelo pronto ou conte a ideia pelo WhatsApp. A equipe cuida da parte técnica e tira as dúvidas na conversa.'],
        ['pergunta' => 'Dá para criar uma peça que não está no site?', 'resposta' => 'Sim. Descreva a peça, o uso e o tamanho aproximado pelo WhatsApp. O orçamento já vem com a modelagem incluída.'],
        ['pergunta' => 'Qual material eu escolho?', 'resposta' => 'PLA para decoração e brindes. PETG para uso diário e contato com umidade. ABS para calor e esforço. TPU para peças flexíveis. Na dúvida, a equipe indica o melhor para o seu caso.'],
        ['pergunta' => 'Como fico sabendo o valor e o prazo?', 'resposta' => 'Os dois vêm no orçamento, pelo WhatsApp. Dependem do tamanho da peça, do material, da quantidade e da cidade de entrega.'],
        ['pergunta' => 'Vocês entregam fora de São Paulo?', 'resposta' => 'Sim. A Novare envia para todo o Brasil, com o frete informado no orçamento.'],
    ],

    /* ---------- serviços: [arquivo da imagem, nome, texto, para usar em, tenha em mãos] ---------- */
    'servicos' => [
        ['gravacao-a-laser', 'Gravação a laser', 'O nome, a logo ou a numeração marcados no próprio material. Não descola e não desbota com o uso.', 'Placas, identificação de peças e brindes em metal, madeira, couro ou acrílico.', 'A arte em PDF, SVG ou uma imagem nítida'],
        ['brindes-em-3d', 'Brindes em 3D', 'Chaveiros, porta canetas, porta cartões e peças de mesa desenhados com a identidade da sua marca.', 'Eventos, kits de boas vindas e ações de marketing.', 'A logo e a quantidade que você imagina'],
        ['miniaturas-em-escala', 'Miniaturas em escala', 'Seu produto, veículo, máquina ou prédio em tamanho de mesa, com os detalhes que importam.', 'Maquetes de venda, presentes para clientes e estandes de feira.', 'Fotos de vários ângulos e uma medida real'],
        ['corte-em-acrilico', 'Corte em acrílico', 'Letras, placas e displays recortados com borda limpa. Dá para somar luz de LED na base.', 'Recepção, vitrine, balcão e sinalização interna.', 'O tamanho da peça e onde ela vai ficar'],
        ['pecas-com-eletronica', 'Peças com eletrônica', 'Caixas e objetos com tela, botão, sensor ou luz já pensados para caber lá dentro.', 'Protótipos que precisam funcionar na apresentação.', 'A lista dos componentes e o que a peça deve fazer'],
    ],

    /* ---------- modelos prontos ----------
       [slug, nome, categoria, descrição, lugares das fotos]. A ordem aqui é a de "Destaques".
       Fotos em public/assets/sob-medida-3d/img/modelos: {slug}.webp (fundo claro),
       {slug}-capa.webp (lista) e {slug}-{lugar}.webp (janela).
       Para tirar um modelo do site, apague a linha dele. */
    'modelos' => [
        ['porta-canetas-colmeia', 'Porta canetas Colmeia', 'Escritório', 'Sete tubos em alturas diferentes', 'mesa estante recepcao sala reuniao'],
        ['porta-canetas-mochilinha', 'Porta canetas Mochilinha', 'Escritório', 'Uma mochila em miniatura para a mesa', 'sala reuniao mesa estante recepcao'],
        ['suporte-para-celular', 'Suporte para celular', 'Escritório', 'Deixa a tela na altura dos olhos', 'sala reuniao mesa estante recepcao'],
        ['vaso-espiral', 'Vaso Espiral', 'Decoração', 'Nervuras torcidas da base à boca', 'sala reuniao mesa estante recepcao'],
        ['luminaria-gomos', 'Luminária Gomos', 'Decoração', 'Luz quente filtrada pela cúpula canelada', 'estante recepcao sala reuniao mesa'],
        ['calendario-perpetuo', 'Calendário perpétuo', 'Escritório', 'Dois cubos e uma barra: serve para qualquer ano', 'mesa estante recepcao sala reuniao'],
        ['lagarto-articulado', 'Lagarto articulado', 'Diversão', 'Sai da impressora já com o corpo que se move', 'sala reuniao mesa estante recepcao'],
        ['escultura-coruja', 'Escultura Coruja', 'Decoração', 'Penas em relevo, no galho com base', 'recepcao sala reuniao mesa estante'],
        ['chaveiro-plaquinha', 'Chaveiro Plaquinha', 'Dia a dia', 'Espaço para a logo em relevo', 'sala reuniao mesa estante recepcao'],
        ['relogio-de-mesa', 'Relógio de mesa', 'Escritório', 'Aro na cor da marca e mostrador limpo', 'recepcao sala reuniao mesa estante'],
        ['vaso-com-suculenta', 'Vaso para suculenta', 'Decoração', 'Seis lados torcidos, no tamanho da mesa', 'estante recepcao sala reuniao mesa'],
        ['organizador-modular', 'Organizador modular', 'Escritório', 'Canetas, cartões e bilhetes na mesma base', 'recepcao sala reuniao mesa estante'],
        ['porta-cartoes-de-visita', 'Porta cartões de visita', 'Escritório', 'Para recepção e mesa de reunião', 'recepcao sala reuniao mesa estante'],
        ['suporte-para-headset', 'Suporte para headset', 'Escritório', 'Base pesada e apoio curvo', 'reuniao mesa estante recepcao sala'],
        ['anel-giratorio', 'Anel giratório', 'Diversão', 'Quatro aros que giram soltos', 'estante recepcao sala reuniao mesa'],
        ['jogo-da-velha', 'Jogo da velha', 'Diversão', 'Tabuleiro e peças para a mesa do café', 'recepcao sala reuniao mesa estante'],
        ['porta-retrato-moldura', 'Porta retrato Moldura', 'Decoração', 'Friso em relevo no topo', 'sala reuniao mesa estante recepcao'],
        ['cachepo-facetado', 'Cachepô Facetado', 'Decoração', 'Faces de cristal, para planta ou arranjo seco', 'recepcao sala reuniao mesa estante'],
        ['porta-canetas-torcido', 'Porta canetas Torcido', 'Escritório', 'Quadrado na base, girado no topo', 'estante recepcao sala reuniao mesa'],
        ['aparador-de-livros', 'Aparador de livros', 'Organização', 'O par segura a fileira sem ocupar a estante', 'mesa estante recepcao sala reuniao'],
        ['porta-copos-folhas', 'Porta copos Folhas', 'Decoração', 'Quatro discos com desenho em relevo', 'reuniao mesa estante recepcao sala'],
        ['castical-trio', 'Trio de castiçais', 'Decoração', 'Três alturas que funcionam juntas ou separadas', 'reuniao mesa estante recepcao sala'],
        ['bandeja-organizadora', 'Bandeja organizadora', 'Organização', 'Divisões para caneta, clipe e miudeza', 'estante recepcao sala reuniao mesa'],
        ['porta-oculos', 'Porta óculos', 'Dia a dia', 'Um nariz que guarda os óculos em pé', 'mesa estante recepcao sala reuniao'],
        ['porta-guardanapo-onda', 'Porta guardanapo Onda', 'Dia a dia', 'Laterais onduladas com furos', 'reuniao mesa estante recepcao sala'],
        ['organizador-de-cabos', 'Organizador de cabos', 'Organização', 'Cinco vãos para prender na mesa', 'sala reuniao mesa estante recepcao'],
        ['estojo-cartoes-de-memoria', 'Estojo para cartões de memória', 'Organização', 'Seis encaixes e tampa', 'estante recepcao sala reuniao mesa'],
        ['alca-para-sacolas', 'Alça para sacolas', 'Dia a dia', 'Carrega várias sacolas sem marcar a mão', 'mesa estante recepcao sala reuniao'],
        ['piao-de-mesa', 'Pião de mesa', 'Diversão', 'Brinde simples que ninguém larga', 'reuniao mesa estante recepcao sala'],
        ['escultura-no', 'Escultura Nó', 'Decoração', 'Laço contínuo com base', 'reuniao mesa estante recepcao sala'],
        ['helice-de-puxar', 'Hélice de puxar', 'Diversão', 'Puxou a argola, a hélice sobe', 'recepcao sala reuniao mesa estante'],
        ['trio-de-fantasminhas', 'Trio de fantasminhas', 'Diversão', 'Três peças para o Halloween', 'estante recepcao sala reuniao mesa'],
        ['tampas-usb-c', 'Tampas para USB C', 'Dia a dia', 'Protegem a entrada contra poeira', 'mesa estante recepcao sala reuniao'],
        ['espatula-multiuso', 'Espátula multiuso', 'Dia a dia', 'Lâmina fina e furo para pendurar', 'mesa estante recepcao sala reuniao'],
    ],
    'lugares' => ['mesa' => 'na mesa de trabalho', 'estante' => 'na estante', 'recepcao' => 'na recepção', 'sala' => 'na sala', 'reuniao' => 'na sala de reunião'],

    'cores' => [
        'Azul Novare' => '#1d8fd6', 'Azul marinho' => '#0b2f55', 'Preto' => '#1a1d21', 'Branco' => '#f4f6f8',
        'Cinza' => '#7d8892', 'Prata' => '#b9c3cb', 'Dourado' => '#c79a3a', 'Cobre' => '#a8623a',
        'Vermelho' => '#c22a30', 'Laranja' => '#e8751f', 'Amarelo' => '#f0c02c', 'Verde' => '#2b8a57',
    ],

    /* Acervos externos: %s vira o termo buscado pelo cliente. */
    'acervos' => [
        ['MakerWorld', 'https://makerworld.com/pt/search/models?keyword=%s', 'Mantido pela Bambu Lab. Forte em brindes e utilidades recentes.'],
        ['Printables', 'https://www.printables.com/search/models?q=%s', 'Mantido pela Prusa. Mostra material, tempo e licença na ficha.'],
        ['Thingiverse', 'https://www.thingiverse.com/search?q=%s&type=things', 'Um dos primeiros do mundo. Bom para itens simples de casa.'],
        ['Cults3D', 'https://cults3d.com/pt/busca?q=%s', 'Designers independentes, com arquivos gratuitos e à venda.'],
        ['Thangs', 'https://thangs.com/search/%s?scope=all', 'Junta modelos próprios e de outros sites na mesma lista.'],
        ['Yeggi', 'https://www.yeggi.com/q/%s/', 'Só busca: compara resultados de vários acervos.'],
    ],
    /* Esses acervos são em inglês: o termo vai traduzido quando está nesta lista (sem acento). */
    'ingles' => [
        'porta caneta' => 'pen holder', 'porta canetas' => 'pen holder', 'caneta' => 'pen', 'chaveiro' => 'keychain', 'vaso' => 'vase',
        'luminaria' => 'lamp', 'abajur' => 'lamp', 'porta retrato' => 'photo frame', 'relogio' => 'clock', 'caneca' => 'mug',
        'copo' => 'cup', 'porta copo' => 'coaster', 'porta copos' => 'coaster', 'suporte de celular' => 'phone stand', 'suporte para celular' => 'phone stand',
        'celular' => 'phone stand', 'headset' => 'headphone stand', 'fone' => 'headphone stand', 'organizador' => 'organizer', 'mesa' => 'desk',
        'livro' => 'book', 'marcador' => 'bookmark', 'marcador de pagina' => 'bookmark', 'cabo' => 'cable organizer', 'cabos' => 'cable organizer',
        'cartao' => 'card holder', 'cartoes' => 'card holder', 'cachorro' => 'dog', 'gato' => 'cat', 'coruja' => 'owl',
        'leao' => 'lion', 'carro' => 'car', 'caminhao' => 'truck', 'casa' => 'house', 'arvore' => 'tree',
        'natal' => 'christmas', 'pascoa' => 'easter', 'coracao' => 'heart', 'jogo' => 'game', 'xadrez' => 'chess',
        'quebra cabeca' => 'puzzle', 'planta' => 'planter', 'oculos' => 'glasses holder', 'sacola' => 'bag holder', 'caixa' => 'box',
        'gancho' => 'hook', 'placa' => 'sign', 'estatua' => 'statue', 'escultura' => 'sculpture', 'dinossauro' => 'dinosaur',
        'dragao' => 'dragon',
    ],
];
