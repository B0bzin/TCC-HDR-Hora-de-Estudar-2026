<?php
/**
 * Fase 1 — Perfis de filhos geridos pelo responsável.
 * O pai/responsável cria os perfis dos filhos dentro da própria conta
 * (armazenados em user meta 'hde_filhos'). É a base para o calendário,
 * o histórico e o controle de conteúdo por filho (próximas fases).
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Cria as páginas do módulo de filhos (controlado por versão). */
function hde_criar_paginas_filhos() {
    // POR QUE "por versao": usamos um numero de versao (em vez de so "ja criou?").
    // Se um dia precisarmos criar paginas novas, basta aumentar o numero aqui e no
    // final da funcao; quem tinha a versao antiga recebe as paginas que faltavam.
    if ( (int) get_option( 'hde_paginas_filhos_v' ) >= 2 ) return;
    // Mapa: slug => [ titulo, arquivo de template ].
    $paginas = array(
        'meus-filhos'      => array( 'Meus Filhos',       'template-filhos.php' ),
        'quem-esta-usando' => array( 'Quem está usando?', 'template-quem-usando.php' ),
    );
    // Cria cada pagina apenas se ainda nao existir e liga ao seu template.
    foreach ( $paginas as $slug => $d ) {
        if ( ! get_page_by_path( $slug ) ) {
            $id = wp_insert_post( array(
                'post_title'  => $d[0], 'post_name' => $slug,
                'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '',
            ) );
            if ( $id && ! is_wp_error( $id ) ) update_post_meta( $id, '_wp_page_template', $d[1] );
        }
    }
    // Grava a versao atual (2) para nao recriar na proxima vez.
    update_option( 'hde_paginas_filhos_v', 2 );
}
add_action( 'init', 'hde_criar_paginas_filhos', 30 );

/**
 * Lista os filhos do usuário.
 * Os filhos ficam guardados juntos, em um unico "user meta" (hde_filhos),
 * como um array. Aqui garantimos devolver sempre um array (vazio se nao houver).
 */
function hde_get_filhos( $user_id ) {
    $f = get_user_meta( $user_id, 'hde_filhos', true );
    return is_array( $f ) ? $f : array();
}

/**
 * Retorna um filho específico pelo id (ou null).
 * Percorre a lista de filhos procurando aquele cujo 'id' bate com o pedido.
 */
function hde_get_filho( $user_id, $fid ) {
    // foreach percorre um a um; quando acha o id igual, devolve aquele filho.
    foreach ( hde_get_filhos( $user_id ) as $f ) {
        if ( isset( $f['id'] ) && $f['id'] === $fid ) return $f;
    }
    // Nao encontrou: devolve null.
    return null;
}

/**
 * Adiciona um perfil de filho (o "C"/Create do CRUD de filhos).
 */
function hde_add_filho() {
    // Seguranca: exige login e nonce valido antes de gravar qualquer coisa.
    if ( ! is_user_logged_in() ||
         ! isset( $_POST['hde_filho_nonce'] ) ||
         ! wp_verify_nonce( $_POST['hde_filho_nonce'], 'hde_filho' ) ) {
        wp_safe_redirect( home_url( '/meus-filhos/?filho=erro' ) );
        exit;
    }
    $uid     = get_current_user_id();
    $destino = epa_url_pagina( 'meus-filhos' );
    // Le e limpa cada campo do formulario (sanitize_email valida formato de e-mail).
    $nome    = sanitize_text_field( $_POST['hde_filho_nome'] ?? '' );
    $idade   = intval( $_POST['hde_filho_idade'] ?? 0 );
    $email   = sanitize_email( $_POST['hde_filho_email'] ?? '' );
    $serie   = sanitize_text_field( $_POST['hde_filho_serie'] ?? '' );
    $escola  = sanitize_text_field( $_POST['hde_filho_escola'] ?? '' );
    $obs     = sanitize_textarea_field( $_POST['hde_filho_obs'] ?? '' );

    // O nome e obrigatorio: sem nome, volta com erro.
    if ( ! $nome ) {
        wp_safe_redirect( add_query_arg( 'filho', 'erro', $destino ) . '#lista' );
        exit;
    }
    // Pega a lista atual e acrescenta o novo filho no final ($filhos[] = ...).
    $filhos   = hde_get_filhos( $uid );
    $filhos[] = array(
        // uniqid('f') gera um identificador unico (ex.: f6531...) para este filho,
        // usado depois para editar/remover/selecionar o perfil certo.
        'id'     => uniqid( 'f' ),
        'nome'   => $nome,
        // Aceita a idade so se for um numero coerente (entre 1 e 18); senao fica vazia.
        'idade'  => ( $idade > 0 && $idade < 19 ) ? $idade : '',
        'email'  => $email,
        'serie'  => $serie,
        'escola' => $escola,
        'obs'    => $obs,
    );
    // Grava a lista inteira de volta na meta do usuario.
    update_user_meta( $uid, 'hde_filhos', $filhos );
    wp_safe_redirect( add_query_arg( 'filho', 'ok', $destino ) . '#lista' );
    exit;
}
add_action( 'admin_post_hde_add_filho', 'hde_add_filho' );

/**
 * Remove um perfil de filho (o "D"/Delete do CRUD de filhos).
 */
function hde_del_filho() {
    // Seguranca: login + nonce. Aqui os dados vem pela URL (GET), pois e um link.
    if ( ! is_user_logged_in() ||
         ! isset( $_GET['fid'], $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'hde_del_filho' ) ) {
        wp_safe_redirect( epa_url_pagina( 'meus-filhos' ) );
        exit;
    }
    $uid    = get_current_user_id();
    $fid    = sanitize_text_field( $_GET['fid'] );
    // array_filter mantem so os filhos cujo id e DIFERENTE do que queremos remover;
    // array_values renumera a lista (0,1,2...) depois de tirar um do meio.
    $filhos = array_values( array_filter( hde_get_filhos( $uid ), function ( $f ) use ( $fid ) {
        return ! isset( $f['id'] ) || $f['id'] !== $fid;
    } ) );
    // Salva a lista ja sem o filho removido.
    update_user_meta( $uid, 'hde_filhos', $filhos );
    wp_safe_redirect( add_query_arg( 'filho', 'removido', epa_url_pagina( 'meus-filhos' ) ) . '#lista' );
    exit;
}
add_action( 'admin_post_hde_del_filho', 'hde_del_filho' );

/* =======================================================================
 * PERFIL ATIVO — "Quem está usando?" (os filhos usam o site SEM login;
 * quem loga é o responsável, que depois escolhe qual perfil está em uso).
 * ==================================================================== */

/**
 * Retorna o perfil ativo (responsável ou um filho), lido do cookie.
 *
 * POR QUE cookie: os filhos usam o site SEM fazer login proprio. Quem loga e
 * o responsavel; depois ele escolhe qual perfil (ele mesmo ou um filho) esta
 * em uso. Essa escolha fica guardada em um cookie no navegador.
 */
function hde_perfil_ativo() {
    if ( ! is_user_logged_in() ) return null;
    $uid = get_current_user_id();
    // Le o id do perfil ativo que foi gravado no cookie (vazio se nunca escolheu).
    $fid = isset( $_COOKIE['hde_perfil_ativo'] ) ? sanitize_text_field( $_COOKIE['hde_perfil_ativo'] ) : '';
    // Se o cookie aponta para um filho (e nao o responsavel), confirma que o filho
    // existe e devolve os dados dele como perfil ativo.
    if ( $fid && $fid !== 'responsavel' ) {
        $f = hde_get_filho( $uid, $fid );
        if ( $f ) {
            return array( 'tipo' => 'filho', 'id' => $fid, 'nome' => $f['nome'], 'idade' => $f['idade'] );
        }
    }
    // Caso padrao: o proprio responsavel e o perfil ativo.
    $u = wp_get_current_user();
    return array( 'tipo' => 'responsavel', 'id' => 'responsavel', 'nome' => $u->display_name, 'idade' => '' );
}

/**
 * Define o perfil ativo (grava um cookie) e volta para a home.
 * Chamado quando o responsavel clica em um perfil na tela "Quem esta usando?".
 */
function hde_set_perfil() {
    if ( ! is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
    // Pega o id escolhido; se nada veio, assume o responsavel.
    $fid = isset( $_GET['fid'] ) ? sanitize_text_field( $_GET['fid'] ) : 'responsavel';
    // Seguranca: se o id de filho nao existir para este usuario, cai no responsavel.
    if ( $fid !== 'responsavel' && ! hde_get_filho( get_current_user_id(), $fid ) ) {
        $fid = 'responsavel';
    }
    // Grava o cookie por 30 dias, valido em todo o site ('/').
    setcookie( 'hde_perfil_ativo', $fid, time() + 30 * DAY_IN_SECONDS, '/' );
    $_COOKIE['hde_perfil_ativo'] = $fid; // reflete já nesta requisição
    wp_safe_redirect( home_url( '/' ) );
    exit;
}
add_action( 'admin_post_hde_set_perfil', 'hde_set_perfil' );

/* =======================================================================
 * FOTO DO FILHO + AVATAR DO PERFIL ATIVO + EDIÇÃO PELO PRÓPRIO FILHO
 * ==================================================================== */

/** URL da foto de um filho (anexo enviado) ou o avatar padrão (pinguim). */
function hde_filho_foto_url( $f ) {
    // Se o filho tem foto cadastrada, devolve a URL da miniatura dela.
    if ( is_array( $f ) && ! empty( $f['foto'] ) ) {
        $img = wp_get_attachment_image_url( (int) $f['foto'], 'thumbnail' );
        if ( $img ) return $img;
    }
    // Sem foto: pinguim padrao.
    return EPA_URI . '/assets/img/penguin.png';
}

/** Avatar do perfil ATIVO: foto do filho em uso, ou a do responsável. */
function hde_perfil_avatar_url() {
    if ( ! is_user_logged_in() ) return EPA_URI . '/assets/img/penguin.png';
    // Descobre quem esta usando o site agora.
    $perfil = hde_perfil_ativo();
    // Se for um filho, mostra a foto dele.
    if ( $perfil && $perfil['tipo'] === 'filho' ) {
        $f = hde_get_filho( get_current_user_id(), $perfil['id'] );
        if ( $f ) return hde_filho_foto_url( $f );
    }
    // Senao, usa a foto do responsavel (funcao do arquivo conta.php), com pinguim como reserva.
    return function_exists( 'epa_avatar_url' ) ? epa_avatar_url( get_current_user_id() ) : ( EPA_URI . '/assets/img/penguin.png' );
}

/**
 * O filho (perfil ativo) edita o próprio perfil: nome, idade, série, escola e foto.
 * Este e o "U"/Update do CRUD de filhos.
 */
function hde_editar_filho() {
    // Seguranca: login + nonce.
    if ( ! is_user_logged_in() ||
         ! isset( $_POST['hde_edit_filho_nonce'] ) ||
         ! wp_verify_nonce( $_POST['hde_edit_filho_nonce'], 'hde_edit_filho' ) ) {
        wp_safe_redirect( epa_url_pagina( 'meu-perfil' ) ); exit;
    }
    $uid    = get_current_user_id();
    $fid    = sanitize_text_field( $_POST['fid'] ?? '' );
    $filhos = hde_get_filhos( $uid );
    $achou  = false;
    // Percorre a lista procurando o filho a editar. O & em "&$f" faz $f ser uma
    // REFERENCIA ao item real do array; assim, alterar $f altera a lista de verdade.
    foreach ( $filhos as &$f ) {
        if ( isset( $f['id'] ) && $f['id'] === $fid ) {
            $achou = true;
            // So troca o nome se foi digitado (nao apaga o que ja tinha).
            $nome  = sanitize_text_field( $_POST['nome'] ?? '' );
            if ( $nome ) $f['nome'] = $nome;
            $idade = intval( $_POST['idade'] ?? 0 );
            $f['idade']  = ( $idade > 0 && $idade < 19 ) ? $idade : '';
            $f['serie']  = sanitize_text_field( $_POST['serie'] ?? '' );
            $f['escola'] = sanitize_text_field( $_POST['escola'] ?? '' );
            // Se enviou nova foto, faz o upload e guarda o ID da imagem no filho.
            if ( ! empty( $_FILES['foto']['name'] ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $tipos = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' );
                $att = media_handle_upload( 'foto', 0, array(), array( 'test_form' => false, 'mimes' => $tipos ) );
                if ( ! is_wp_error( $att ) ) $f['foto'] = $att;
            }
            break; // ja achou e editou: pode parar o laco.
        }
    }
    // Encerra a referencia &$f (boa pratica para evitar efeitos colaterais depois do foreach).
    unset( $f );
    // So grava se algum filho foi realmente encontrado e alterado.
    if ( $achou ) update_user_meta( $uid, 'hde_filhos', $filhos );
    wp_safe_redirect( add_query_arg( 'perfil', $achou ? 'ok' : 'erro', epa_url_pagina( 'meu-perfil' ) ) );
    exit;
}
add_action( 'admin_post_hde_editar_filho', 'hde_editar_filho' );

/** Após o login, se o responsável tiver filhos, leva à tela "Quem está usando?". */
function hde_redirect_pos_login( $redirect_to, $requested, $user ) {
    // So mexe no destino para usuarios comuns (nao administradores) que tenham filhos.
    if ( is_a( $user, 'WP_User' ) && ! user_can( $user, 'manage_options' ) ) {
        if ( count( hde_get_filhos( $user->ID ) ) > 0 ) {
            return epa_url_pagina( 'quem-esta-usando' );
        }
    }
    // Caso contrario, mantem o destino padrao do WordPress.
    return $redirect_to;
}
add_filter( 'login_redirect', 'hde_redirect_pos_login', 10, 3 );

/**
 * Força a escolha de perfil após QUALQUER login (inclusive o Google): se o
 * responsável tem filhos e ainda não escolheu um perfil nesta sessão, é
 * levado à tela "Quem está usando?".
 */
function hde_forcar_selecao_perfil() {
    // Uma serie de "portas de saida": se qualquer condicao bater, nao redireciona.
    if ( is_admin() || ! is_user_logged_in() ) return;      // painel ou deslogado: ignora
    $uid = get_current_user_id();
    if ( user_can( $uid, 'manage_options' ) ) return;      // admin navega livre
    if ( count( hde_get_filhos( $uid ) ) === 0 ) return;    // sem filhos, sem seleção
    if ( ! empty( $_COOKIE['hde_perfil_ativo'] ) ) return;  // já escolheu
    if ( is_page( 'quem-esta-usando' ) ) return;            // já está na tela
    // Passou por tudo: obriga a escolher um perfil antes de usar o site.
    wp_safe_redirect( epa_url_pagina( 'quem-esta-usando' ) );
    exit;
}
// 'template_redirect' roda logo antes de montar a pagina no site publico, momento
// certo para desviar o usuario para outra tela se preciso.
add_action( 'template_redirect', 'hde_forcar_selecao_perfil' );

/* =======================================================================
 * HISTÓRICO por filho (o que cada filho visualizou).
 * ==================================================================== */

/**
 * Retorna o histórico de um filho (lista de {post, data}, mais recente primeiro).
 * Todo o historico fica em uma unica meta (hde_historico), organizada por id de filho.
 */
function hde_get_historico( $user_id, $fid ) {
    $h = get_user_meta( $user_id, 'hde_historico', true );
    // Se existe historico guardado para esse filho, devolve; senao, lista vazia.
    return ( is_array( $h ) && isset( $h[ $fid ] ) ) ? $h[ $fid ] : array();
}

/** Registra a visita de um filho a um conteúdo (guarda os últimos 50). */
function hde_add_historico( $user_id, $fid, $post_id ) {
    // Carrega o historico geral; garante que seja array e que exista a "gaveta" do filho.
    $h = get_user_meta( $user_id, 'hde_historico', true );
    if ( ! is_array( $h ) ) $h = array();
    if ( ! isset( $h[ $fid ] ) ) $h[ $fid ] = array();
    // Tira este conteudo da lista se ele ja estava la (para nao duplicar; ele volta
    // ao topo logo abaixo, atualizando a data da ultima visita).
    $h[ $fid ] = array_values( array_filter( $h[ $fid ], function ( $it ) use ( $post_id ) {
        return (int) $it['post'] !== (int) $post_id;
    } ) );
    // array_unshift coloca a visita atual no INICIO (mais recente primeiro).
    array_unshift( $h[ $fid ], array( 'post' => (int) $post_id, 'data' => current_time( 'Y-m-d H:i' ) ) );
    // Mantem apenas os 50 mais recentes, para a meta nao crescer sem limite.
    $h[ $fid ] = array_slice( $h[ $fid ], 0, 50 );
    update_user_meta( $user_id, 'hde_historico', $h );
}

/** Registra automaticamente quando um filho (perfil ativo) abre um vídeo/artigo. */
function hde_registrar_visita() {
    // So registra no site publico e com usuario logado.
    if ( is_admin() || ! is_user_logged_in() ) return;
    // So registra em paginas unicas de video ou artigo (o conteudo que interessa).
    if ( ! is_singular( array( 'epa_video', 'epa_artigo' ) ) ) return;
    // So registra se quem esta usando for um FILHO (o responsavel nao entra no historico).
    $perfil = hde_perfil_ativo();
    if ( ! $perfil || $perfil['tipo'] !== 'filho' ) return;
    // Descobre qual conteudo esta sendo visto e grava no historico do filho.
    $post = get_queried_object();
    if ( $post && isset( $post->ID ) ) {
        hde_add_historico( get_current_user_id(), $perfil['id'], $post->ID );
    }
}
// POR QUE no gancho 'wp': ele dispara em toda carga de pagina ja sabendo qual
// conteudo foi pedido (get_queried_object), mas ainda antes de imprimir o HTML.
// E o momento certo para registrar a visita sem atrapalhar a exibicao.
add_action( 'wp', 'hde_registrar_visita' );
