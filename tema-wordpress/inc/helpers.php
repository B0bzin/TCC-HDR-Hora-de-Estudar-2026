<?php
/**
 * Funções auxiliares do tema Hora de Estudar.
 * Geram a navegação mantendo exatamente a aparência do site HTML original.
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Retorna os itens de navegação do site (rótulo => URL).
 * Fica tudo num unico lugar para o menu do topo e os links do rodape
 * usarem a MESMA lista, evitando repetir enderecos pelo codigo.
 */
function epa_itens_navegacao() {
    return array(
        'inicio'    => array( 'label' => 'Início',    'url' => home_url( '/' ) ),
        'sobre'     => array( 'label' => 'Sobre',     'url' => epa_url_pagina( 'sobre' ) ),
        'videos'    => array( 'label' => 'Vídeos',    'url' => get_post_type_archive_link( 'epa_video' ) ),
        'artigos'   => array( 'label' => 'Artigos',   'url' => get_post_type_archive_link( 'epa_artigo' ) ),
        'registrar' => array( 'label' => 'Registrar', 'url' => epa_url_pagina( 'registrar' ) ),
    );
}

/**
 * URL da página de uma Área (taxonomia epa_area) pelo slug, com fallback.
 * "Fallback" = se nao encontrar a area de verdade, monta a URL na mao
 * para o link nunca ficar quebrado.
 */
function epa_area_url( $slug ) {
    $termo = get_term_by( 'slug', $slug, 'epa_area' ); // busca a area pelo slug
    if ( $termo && ! is_wp_error( $termo ) ) {
        $link = get_term_link( $termo );               // URL oficial gerada pelo WP
        if ( ! is_wp_error( $link ) ) return $link;
    }
    return home_url( "/area/$slug/" );                 // fallback: endereco padrao
}

/**
 * URL de uma página pelo slug, com fallback.
 * Se a pagina existir, usa o link real dela; senao, monta /slug/ na mao.
 */
function epa_url_pagina( $slug ) {
    $pagina = get_page_by_path( $slug );
    return $pagina ? get_permalink( $pagina ) : home_url( "/$slug/" );
}

/**
 * Descobre qual item de navegação está ativo na tela atual.
 * Usa as funcoes condicionais do WP (is_front_page, is_singular, etc.) para
 * saber que tipo de pagina esta aberta e, assim, destacar o link certo no menu.
 */
function epa_item_ativo() {
    if ( is_front_page() ) return 'inicio';
    if ( is_post_type_archive( 'epa_video' ) || is_singular( 'epa_video' ) || is_tax( 'epa_area' ) ) return 'videos';
    if ( is_post_type_archive( 'epa_artigo' ) || is_singular( 'epa_artigo' ) || is_tax( 'epa_area' ) ) return 'artigos';
    if ( is_page( 'sobre' ) )     return 'sobre';
    if ( is_page( 'registrar' ) ) return 'registrar';
    return '';
}

/**
 * Imprime os links do menu principal (dentro da navbar).
 */
function epa_menu_principal() {
    $itens = epa_itens_navegacao(); // lista dos links
    $ativo = epa_item_ativo();      // qual deles e a pagina atual
    foreach ( $itens as $chave => $item ) {
        // Acrescenta a classe 'active' so no link da pagina em que estamos (destaque visual).
        $classe = 'nav-item nav-link' . ( $chave === $ativo ? ' active' : '' );
        // printf com esc_url/esc_attr/esc_html: escapa os valores antes de imprimir no HTML (seguranca).
        printf(
            '<a href="%s" class="%s">%s</a>',
            esc_url( $item['url'] ),
            esc_attr( $classe ),
            esc_html( $item['label'] )
        );
    }
}

/**
 * Imprime os links rápidos do rodapé.
 */
function epa_links_rodape() {
    foreach ( epa_itens_navegacao() as $item ) {
        printf(
            '<a class="btn btnLink" href="%s">%s</a>',
            esc_url( $item['url'] ),
            esc_html( $item['label'] )
        );
    }
}

/**
 * Imprime o link de conta na navbar:
 *  - Visitante  → botão "Entrar"
 *  - Logado     → "Olá, Nome" + "Sair"
 * is_user_logged_in() decide qual dos dois caminhos mostrar.
 */
function epa_link_conta() {
    // Caminho 1: usuario NAO logado -> mostra so o botao "Entrar" e encerra a funcao.
    if ( ! is_user_logged_in() ) {
        printf(
            '<a class="btn btn-outline-secondary epa-btn-conta" href="%s"><i class="fa fa-sign-in-alt me-1"></i>Entrar</a>',
            esc_url( wp_login_url( home_url( '/' ) ) ) // leva ao login e volta para a home depois
        );
        return;
    }

    // Caminho 2: usuario logado -> monta o bloco da conta (notificacoes, perfil, sair).
    $usuario  = wp_get_current_user(); // dados do usuario atual
    $nome     = $usuario->display_name ? $usuario->display_name : $usuario->user_login; // usa o nome de exibicao; se vazio, o login
    $primeiro = explode( ' ', trim( $nome ) )[0]; // so o primeiro nome (ex: "Maria Silva" -> "Maria")
    // function_exists evita erro caso essas funcoes extras do tema nao existam:
    // se existirem, usa o avatar e as notificacoes; senao, cai em valores vazios.
    $avatar   = function_exists( 'hde_perfil_avatar_url' ) ? hde_perfil_avatar_url() : ( function_exists( 'epa_avatar_url' ) ? epa_avatar_url( $usuario->ID ) : '' );
    $notifs   = function_exists( 'epa_notificacoes' ) ? epa_notificacoes( $usuario->ID ) : array();
    $n        = count( $notifs ); // quantas notificacoes ha (para o numero no sininho)

    echo '<div class="epa-conta d-flex align-items-center">';

    // Sininho de notificações
    echo '<div class="epa-notif">';
    echo '<button type="button" class="epa-notif-btn" aria-label="Notificações" aria-expanded="false">';
    echo '<i class="fa fa-bell" aria-hidden="true"></i>';
    if ( $n > 0 ) echo '<span class="epa-notif-badge">' . esc_html( $n ) . '</span>';
    echo '</button>';
    echo '<div class="epa-notif-painel" hidden>';
    echo '<span class="epa-notif-titulo">Notificações</span>';
    // Se ha notificacoes, lista cada uma; senao, mostra a mensagem de "sem novidades".
    if ( $n > 0 ) {
        foreach ( $notifs as $ev ) {
            $d = get_post_meta( $ev->ID, '_epa_data', true );
            printf(
                '<a class="epa-notif-item" href="%s"><i class="fa fa-calendar-day me-2"></i><span><strong>%s</strong><small>%s</small></span></a>',
                esc_url( epa_url_pagina( 'meu-calendario' ) ),
                esc_html( $ev->post_title ),
                esc_html( date_i18n( 'd/m', strtotime( $d ) ) )
            );
        }
    } else {
        echo '<span class="epa-notif-vazio">Sem novidades por enquanto.</span>';
    }
    echo '</div></div>';

    // Perfil ativo (responsável ou filho) — crianças usam sem login.
    // No app, o responsavel loga e pode alternar entre perfis dos filhos (como em servicos de streaming).
    $tem_filhos = function_exists( 'hde_get_filhos' ) ? ( count( hde_get_filhos( $usuario->ID ) ) > 0 ) : false;
    $perfil     = function_exists( 'hde_perfil_ativo' ) ? hde_perfil_ativo() : null;
    // Mostra o nome do filho se um perfil de filho estiver ativo; caso contrario, o primeiro nome do responsavel.
    $nome_ativo = ( $perfil && $perfil['tipo'] === 'filho' ) ? $perfil['nome'] : $primeiro;

    // Avatar + nome (link para o perfil)
    printf(
        '<a class="epa-ola" href="%s"><img class="epa-nav-avatar" src="%s" alt="">Olá, %s</a>',
        esc_url( epa_url_pagina( 'meu-perfil' ) ),
        esc_url( $avatar ),
        esc_html( $nome_ativo )
    );

    // Trocar de perfil (só mostra o botao se houver filhos cadastrados)
    if ( $tem_filhos ) {
        printf(
            '<a class="btn btn-outline-secondary epa-btn-conta" href="%s" title="Trocar perfil"><i class="fa fa-users me-1"></i>Trocar</a>',
            esc_url( epa_url_pagina( 'quem-esta-usando' ) )
        );
    }

    // Botao "Sair": wp_logout_url gera o link de logout (com nonce) e volta para a home.
    printf(
        '<a class="btn btn-outline-secondary epa-btn-conta" href="%s"><i class="fa fa-sign-out-alt me-2"></i>&nbsp;Sair</a>',
        esc_url( wp_logout_url( home_url( '/' ) ) )
    );
    echo '</div>';
}

/**
 * URL do logo do tema (usa logo do WP se definido, senão a imagem padrão).
 */
function epa_logo_url() {
    // Se o admin definiu um logo pelo Personalizar do WP, usa ele.
    if ( has_custom_logo() ) {
        $id  = get_theme_mod( 'custom_logo' );          // ID da imagem do logo
        $img = wp_get_attachment_image_src( $id, 'full' ); // dados da imagem
        if ( $img ) return $img[0];                     // $img[0] = a URL
    }
    // Senao, cai no logo padrao que vem junto com o tema (EPA_URI aponta para a pasta do tema).
    return EPA_URI . '/assets/img/hde-logo.png';
}
