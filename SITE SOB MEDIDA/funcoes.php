<?php

declare(strict_types=1);

/** Funções de apoio das telas da linha Sob Medida 3D. */

const SOB3D_PASTA = 'sob-medida-3d/';

/** CSS e JS: a versão vem do conteúdo, porque o servidor guarda esses arquivos por 1 ano. */
function sob3d_arquivo(string $caminho): string
{
    $f = APP_ROOT . '/public/assets/' . SOB3D_PASTA . $caminho;
    return asset(SOB3D_PASTA . $caminho) . '?v=' . (is_file($f) ? substr((string) md5_file($f), 0, 8) : '1');
}

/** Imagem ou vídeo. Trocou um arquivo e manteve o nome? Aumente este número. */
function sob3d_img(string $caminho): string
{
    return asset(SOB3D_PASTA . $caminho) . '?v=1';
}

/** Começo de toda mensagem que sai desta linha: mostra ao time de onde veio o contato. */
function sob3d_saudacao(): string
{
    return 'Olá, tudo bem? Vim pela página Sob Medida 3D do site';
}

function sob3d_icone(string $nome): string
{
    $traco = [
        'seta'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'volta'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'fechar' => '<path d="M5 5l14 14M19 5 5 19"/>',
        'busca'  => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
    ];
    if (isset($traco[$nome])) {
        return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $traco[$nome] . '</svg>';
    }
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413"/></svg>';
}

/** Botão que abre o WhatsApp. $id aparece no evento whatsapp_click (GTM e GA4). */
function sob3d_zap(string $rotulo, string $mensagem, string $id, string $classe = 'bt bt-cheio'): string
{
    return '<a class="' . $classe . '" id="whats-3d-' . $id . '" href="' . e(whatsappLink(sob3d_saudacao() . ' ' . $mensagem)) . '" target="_blank" rel="noopener">'
        . sob3d_icone('whatsapp') . '<span>' . e($rotulo) . '</span></a>';
}

function sob3d_logo(): string
{
    return '<img src="' . sob3d_img('img/logo-novare-brindes.png') . '" alt="Novare Brindes" width="900" height="123">';
}
