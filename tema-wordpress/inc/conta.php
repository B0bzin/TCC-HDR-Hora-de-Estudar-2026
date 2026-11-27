<?php
/**
 * Área "Minha Conta": perfil personalizável, calendário pessoal,
 * notificações e integração (link) com o Google Agenda.
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* =======================================================================
 * 1. TIPO DE CONTEÚDO: EVENTO (agenda pessoal do usuário)
 * ==================================================================== */
/**
 * Registra o tipo de conteudo personalizado (CPT) "Evento".
 * Cada evento do calendario do usuario e, por tras, um post deste tipo.
 * 'public' => false esconde o evento do publico (e uma agenda pessoal);
 * 'show_ui' => true ainda deixa gerencia-lo pelo painel do WordPress.
 */
function epa_cpt_evento() {
    register_post_type( 'epa_evento', array(
        'labels' => array(
            'name'          => 'Eventos',
            'singular_name' => 'Evento',
            'menu_name'     => 'Eventos (agenda)',
            'all_items'     => 'Todos os eventos',
        ),
        'public'       => false,
        'show_ui'      => true,
        'menu_icon'    => 'dashicons-calendar-alt',
        'menu_position'=> 8,
        'supports'     => array( 'title', 'editor', 'author' ),
    ) );
}
add_action( 'init', 'epa_cpt_evento' );

/* =======================================================================
 * 2. PÁGINAS DA CONTA (criadas uma vez)
 * ==================================================================== */
/**
 * Cria automaticamente as paginas "Meu Perfil" e "Meu Calendario",
 * cada uma ligada ao seu template do tema. Assim o usuario nao precisa
 * criar essas paginas na mao pelo painel.
 */
function epa_criar_paginas_conta() {
    // Se ja criamos antes (opcao gravada no banco), nao faz de novo.
    if ( get_option( 'epa_paginas_conta' ) ) return;
    // Mapa: slug da pagina => [ titulo, arquivo de template do tema ].
    $paginas = array(
        'meu-perfil'     => array( 'Meu Perfil',     'template-perfil.php' ),
        'meu-calendario' => array( 'Meu Calendário', 'template-calendario.php' ),
    );
    // Para cada pagina do mapa, cria apenas se ela ainda nao existir.
    foreach ( $paginas as $slug => $d ) {
        if ( ! get_page_by_path( $slug ) ) {
            // Cria a pagina publicada e vazia (o conteudo vem do template PHP).
            $id = wp_insert_post( array(
                'post_title'  => $d[0], 'post_name' => $slug,
                'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '',
            ) );
            // Liga a pagina ao arquivo de template correto do tema.
            if ( $id && ! is_wp_error( $id ) ) update_post_meta( $id, '_wp_page_template', $d[1] );
        }
    }
    // Marca que as paginas ja foram criadas, para nao repetir.
    update_option( 'epa_paginas_conta', 1 );
}
add_action( 'init', 'epa_criar_paginas_conta', 30 );

/* =======================================================================
 * 3. AVATAR PERSONALIZADO (foto de perfil enviada pelo usuário)
 * ==================================================================== */
/** Retorna a URL do avatar do usuário (foto enviada ou o padrão do tema). */
function epa_avatar_url( $user_id ) {
    // Busca o ID da imagem (anexo) que o usuario enviou como foto de perfil.
    $att = get_user_meta( $user_id, 'epa_avatar', true );
    if ( $att ) {
        // Se existe foto, pega a URL dela no tamanho "thumbnail".
        $img = wp_get_attachment_image_url( $att, 'thumbnail' );
        if ( $img ) return $img;
    }
    // Sem foto: usa o pinguim padrao do tema.
    return EPA_URI . '/assets/img/penguin.png';
}
/** Substitui o Gravatar pela foto local, quando existir. */
function epa_filtra_avatar( $args, $id_or_email ) {
    // O WordPress chama este filtro passando o usuario de tres formas possiveis
    // (numero do ID, objeto de comentario, ou e-mail). Aqui descobrimos o ID
    // real do usuario em cada um dos casos.
    $user_id = 0;
    if ( is_numeric( $id_or_email ) ) $user_id = (int) $id_or_email;
    elseif ( is_object( $id_or_email ) && ! empty( $id_or_email->user_id ) ) $user_id = (int) $id_or_email->user_id;
    elseif ( is_string( $id_or_email ) && ( $u = get_user_by( 'email', $id_or_email ) ) ) $user_id = $u->ID;
    // Se achou o usuario e ele tem foto enviada, troca a URL do avatar pela foto local.
    if ( $user_id ) {
        $att = get_user_meta( $user_id, 'epa_avatar', true );
        if ( $att ) {
            $img = wp_get_attachment_image_url( $att, 'thumbnail' );
            if ( $img ) $args['url'] = $img;
        }
    }
    return $args;
}
// 'get_avatar_data' e o filtro que o WordPress usa para montar qualquer avatar;
// ao engancharmos nele, nossa foto local aparece em todo lugar (comentarios etc.).
add_filter( 'get_avatar_data', 'epa_filtra_avatar', 10, 2 );

/* =======================================================================
 * 4. SALVAR PERFIL (foto, apelido, nome, bio)
 * ==================================================================== */
/**
 * Processa o envio do formulario "Meu Perfil": salva apelido, nome, bio e foto.
 */
function epa_processar_perfil() {
    // Seguranca: so continua se o usuario esta logado E o nonce confere.
    // O nonce (codigo de uso unico) garante que o envio veio do nosso formulario.
    // Qualquer falha redireciona de volta com ?perfil=erro.
    if ( ! is_user_logged_in() ||
         ! isset( $_POST['epa_perfil_nonce'] ) ||
         ! wp_verify_nonce( $_POST['epa_perfil_nonce'], 'epa_perfil' ) ) {
        wp_safe_redirect( home_url( '/meu-perfil/?perfil=erro' ) );
        exit;
    }
    $user_id = get_current_user_id();
    $destino = epa_url_pagina( 'meu-perfil' );

    // Le e limpa os campos de texto. sanitize_text_field remove tags/HTML perigoso;
    // sanitize_textarea_field faz o mesmo mas preserva quebras de linha (bio).
    // O ?? '' usa string vazia caso o campo nao tenha sido enviado.
    $apelido = sanitize_text_field( $_POST['epa_apelido'] ?? '' );
    $nome    = sanitize_text_field( $_POST['epa_nome'] ?? '' );
    $bio     = sanitize_textarea_field( $_POST['epa_bio'] ?? '' );

    // Monta os dados a atualizar no usuario. So inclui nome/apelido se foram preenchidos.
    $dados = array( 'ID' => $user_id );
    if ( $nome )    $dados['first_name']   = $nome;
    if ( $apelido ) { $dados['nickname'] = $apelido; $dados['display_name'] = $apelido; }
    $dados['description'] = $bio;
    wp_update_user( $dados );

    // Foto de perfil (upload)
    if ( ! empty( $_FILES['epa_foto']['name'] ) ) {
        // Esses arquivos do nucleo do WordPress trazem as funcoes de upload de midia.
        // So os carregamos quando ha mesmo um arquivo a enviar (economia).
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        // Lista de tipos de imagem permitidos (seguranca: so aceita imagens).
        $tipos = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' );
        // Faz o upload e cadastra a imagem na biblioteca de midia, devolvendo o ID dela.
        $att_id = media_handle_upload( 'epa_foto', 0, array(), array( 'test_form' => false, 'mimes' => $tipos ) );
        // Se deu certo, guarda o ID da foto na meta do usuario (usada por epa_avatar_url).
        if ( ! is_wp_error( $att_id ) ) {
            update_user_meta( $user_id, 'epa_avatar', $att_id );
        }
    }
    // Volta para a pagina do perfil com ?perfil=ok (para mostrar mensagem de sucesso).
    wp_safe_redirect( add_query_arg( 'perfil', 'ok', $destino ) );
    exit;
}
// 'admin_post_epa_perfil' e o gancho que recebe formularios enviados para admin-post.php
// com action=epa_perfil. E o caminho padrao do WordPress para processar formularios.
add_action( 'admin_post_epa_perfil', 'epa_processar_perfil' );

/* =======================================================================
 * 5. EVENTOS DO CALENDÁRIO (adicionar / excluir)
 * ==================================================================== */
/**
 * Cria um novo evento na agenda a partir do formulario do calendario.
 * Este e o "C" (Create) do CRUD de eventos.
 */
function epa_processar_evento() {
    // Seguranca: exige usuario logado e nonce valido (igual ao perfil).
    if ( ! is_user_logged_in() ||
         ! isset( $_POST['epa_evento_nonce'] ) ||
         ! wp_verify_nonce( $_POST['epa_evento_nonce'], 'epa_evento' ) ) {
        wp_safe_redirect( home_url( '/meu-calendario/?evento=erro' ) );
        exit;
    }
    $destino = epa_url_pagina( 'meu-calendario' );
    // Le e limpa os campos enviados (titulo, data, hora e descricao).
    $titulo  = sanitize_text_field( $_POST['epa_ev_titulo'] ?? '' );
    $data    = sanitize_text_field( $_POST['epa_ev_data'] ?? '' );
    $hora    = sanitize_text_field( $_POST['epa_ev_hora'] ?? '' );
    $desc    = sanitize_textarea_field( $_POST['epa_ev_desc'] ?? '' );

    // Validacao: precisa ter titulo e a data precisa estar no formato AAAA-MM-DD
    // (a expressao regular /^\d{4}-\d{2}-\d{2}$/ confere 4 digitos-2-2).
    if ( ! $titulo || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) ) {
        wp_safe_redirect( add_query_arg( 'evento', 'erro', $destino ) );
        exit;
    }
    // Cria o evento como um post do tipo epa_evento, de autoria do usuario atual.
    $id = wp_insert_post( array(
        'post_type'   => 'epa_evento',
        'post_status' => 'publish',
        'post_title'  => $titulo,
        'post_content'=> $desc,
        'post_author' => get_current_user_id(),
    ) );
    if ( $id && ! is_wp_error( $id ) ) {
        // Guarda a data (e a hora, se houver) como meta do evento.
        update_post_meta( $id, '_epa_data', $data );
        if ( $hora ) update_post_meta( $id, '_epa_hora', $hora );
        // Filho a que o evento se refere (opcional)
        // So grava o vinculo se o filho informado existir de verdade para este usuario.
        $filho = sanitize_text_field( $_POST['epa_ev_filho'] ?? '' );
        if ( $filho && function_exists( 'hde_get_filho' ) && hde_get_filho( get_current_user_id(), $filho ) ) {
            update_post_meta( $id, '_hde_filho', $filho );
        }
    }
    // volta para o mês do evento
    // substr pega os 7 primeiros caracteres da data (AAAA-MM) para abrir o mes certo.
    $ym = substr( $data, 0, 7 );
    wp_safe_redirect( add_query_arg( array( 'evento' => 'ok', 'mes' => $ym ), $destino ) . '#lista' );
    exit;
}
add_action( 'admin_post_epa_evento', 'epa_processar_evento' );

/**
 * Exclui um evento da agenda. Este e o "D" (Delete) do CRUD de eventos.
 */
function epa_excluir_evento() {
    // Seguranca: usuario logado e nonce valido. Aqui o nonce vem pela URL (_wpnonce),
    // porque a exclusao e um link (GET), nao um formulario.
    if ( ! is_user_logged_in() ||
         ! isset( $_GET['id'], $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'epa_del_evento' ) ) {
        wp_safe_redirect( epa_url_pagina( 'meu-calendario' ) );
        exit;
    }
    $id = intval( $_GET['id'] );
    $ev = get_post( $id );
    // So apaga se o evento existe, e do tipo certo E pertence ao usuario atual
    // (evita que alguem apague evento de outra pessoa trocando o id na URL).
    if ( $ev && $ev->post_type === 'epa_evento' && (int) $ev->post_author === get_current_user_id() ) {
        wp_delete_post( $id, true );
    }
    wp_safe_redirect( add_query_arg( 'evento', 'removido', epa_url_pagina( 'meu-calendario' ) ) . '#lista' );
    exit;
}
add_action( 'admin_post_epa_del_evento', 'epa_excluir_evento' );

/**
 * Busca os eventos do usuário (opcionalmente de um mês YYYY-MM).
 * Este e o "R" (Read) do CRUD: lista os eventos ja gravados.
 */
function epa_eventos_usuario( $user_id, $mes = '' ) {
    // Monta a consulta: so os eventos deste autor, sem limite (-1), ordenados
    // pela data guardada na meta _epa_data (meta_type DATE ordena como data).
    $args = array(
        'post_type'      => 'epa_evento',
        'author'         => $user_id,
        'posts_per_page' => -1,
        'meta_key'       => '_epa_data',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_type'      => 'DATE',
    );
    // Se foi pedido um mes especifico, filtra as datas que comecam com AAAA-MM.
    if ( $mes ) {
        $args['meta_query'] = array( array(
            'key' => '_epa_data', 'value' => $mes, 'compare' => 'LIKE',
        ) );
    }
    return get_posts( $args );
}

/**
 * Gera o link "Adicionar ao Google Agenda" de um evento.
 * Monta uma URL pronta do Google Calendar com titulo, datas e descricao,
 * no formato que o Google espera. Nao usa API: e so um link clicavel.
 */
function epa_link_google_agenda( $titulo, $data, $hora, $desc ) {
    $d = str_replace( '-', '', $data ); // YYYYMMDD
    // Se ha hora valida (HH:MM), monta inicio e fim com horario.
    if ( $hora && preg_match( '/^\d{2}:\d{2}$/', $hora ) ) {
        $ini = $d . 'T' . str_replace( ':', '', $hora ) . '00';
        // +1 hora de duração
        // Soma 1 a hora; o % 24 faz voltar a 00 depois das 23h (vira o dia).
        $h2  = sprintf( '%02d', ( (int) substr( $hora, 0, 2 ) + 1 ) % 24 );
        $fim = $d . 'T' . $h2 . substr( $hora, 3, 2 ) . '00';
        $dates = $ini . '/' . $fim;
    } else {
        // Sem hora: evento de dia inteiro, terminando no dia seguinte.
        $fim = date( 'Ymd', strtotime( $data . ' +1 day' ) );
        $dates = $d . '/' . $fim; // dia inteiro
    }
    // add_query_arg monta a URL final; rawurlencode escapa textos para caber na URL.
    return add_query_arg( array(
        'action' => 'TEMPLATE',
        'text'   => rawurlencode( $titulo ),
        'dates'  => $dates,
        'details'=> rawurlencode( $desc ),
    ), 'https://calendar.google.com/calendar/render' );
}

/* =======================================================================
 * 6. NOTIFICAÇÕES (eventos nos próximos 7 dias)
 * ==================================================================== */
/**
 * Retorna os eventos do usuario que acontecem entre hoje e os proximos 7 dias.
 * Usado para mostrar o aviso no "sininho" de notificacoes.
 */
function epa_notificacoes( $user_id ) {
    // Monta o intervalo: de hoje ate daqui a 7 dias (formato AAAA-MM-DD).
    $hoje  = date( 'Y-m-d' );
    $limite= date( 'Y-m-d', strtotime( '+7 days' ) );
    // Busca os eventos do usuario cuja data esteja ENTRE hoje e o limite.
    $eventos = get_posts( array(
        'post_type'      => 'epa_evento',
        'author'         => $user_id,
        'posts_per_page' => -1,
        'meta_key'       => '_epa_data',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_type'      => 'DATE',
        'meta_query'     => array( array(
            'key' => '_epa_data', 'value' => array( $hoje, $limite ),
            'compare' => 'BETWEEN', 'type' => 'DATE',
        ) ),
    ) );
    return $eventos;
}

/* =======================================================================
 * 7. EXCLUIR A PRÓPRIA CONTA
 * ==================================================================== */
/**
 * Processa o pedido "Excluir minha conta" feito pelo proprio usuario na pagina Meu Perfil.
 * E o "D" (Delete) do CRUD de contas, mas acionado pelo titular dos dados, como prevê a LGPD
 * (direito de eliminacao). Apaga: a conta, os metadados (perfis dos filhos, historico, foto),
 * os eventos do calendario, as fotos enviadas e os comentarios publicados.
 */
function hde_excluir_conta() {
    // Seguranca basica: precisa estar logado e o nonce do formulario precisa conferir (anti-CSRF).
    if ( ! is_user_logged_in() ||
         ! isset( $_POST['hde_excluir_conta_nonce'] ) ||
         ! wp_verify_nonce( $_POST['hde_excluir_conta_nonce'], 'hde_excluir_conta' ) ) {
        wp_safe_redirect( add_query_arg( 'conta', 'erro', epa_url_pagina( 'meu-perfil' ) ) );
        exit;
    }
    $uid     = get_current_user_id();
    $destino = epa_url_pagina( 'meu-perfil' );

    // A caixa "Entendi que a exclusao e definitiva" e conferida tambem no servidor,
    // porque o HTML pode ser alterado no navegador; a regra de verdade fica aqui.
    if ( empty( $_POST['hde_confirmo'] ) ) {
        wp_safe_redirect( add_query_arg( 'conta', 'confirme', $destino ) );
        exit;
    }
    // Administradores nao se excluem por aqui (mesma regra do painel de gestao de usuarios):
    // garante que o site nunca fique sem administrador por um clique.
    if ( user_can( $uid, 'manage_options' ) ) {
        wp_safe_redirect( add_query_arg( 'conta', 'admin', $destino ) );
        exit;
    }

    // 1) Comentarios: wp_delete_user nao apaga comentarios, entao removemos um a um.
    //    O segundo parametro true apaga de vez (sem passar pela lixeira).
    $comentarios = get_comments( array( 'user_id' => $uid, 'status' => 'all', 'number' => 0 ) );
    foreach ( $comentarios as $c ) {
        wp_delete_comment( $c->comment_ID, true );
    }

    // 2) Cookie do perfil ativo (responsavel/filho): expira agora, para nao sobrar no navegador.
    setcookie( 'hde_perfil_ativo', '', time() - HOUR_IN_SECONDS, '/' );

    // 3) Encerra a sessao ANTES de apagar, para o navegador nao ficar com um login de conta inexistente.
    wp_logout();

    // 4) Apaga a conta. wp_delete_user fica em wp-admin/includes/user.php, por isso o require.
    //    Sem o segundo parametro (reatribuir), o WordPress tambem apaga o que o usuario criou:
    //    eventos do calendario (epa_evento) e fotos enviadas (anexos). Os metadados do usuario
    //    (hde_filhos, historico, foto de perfil) saem junto, e o gancho deleted_user (sync-tabelas.php)
    //    remove a linha da tabela hde_contas.
    require_once ABSPATH . 'wp-admin/includes/user.php';
    $ok = wp_delete_user( $uid );

    // 5) Volta para a tela de login com um aviso (ou para o perfil, se algo falhou).
    if ( $ok ) {
        wp_safe_redirect( add_query_arg( 'conta', 'excluida', wp_login_url() ) );
    } else {
        wp_safe_redirect( add_query_arg( 'conta', 'erro', $destino ) );
    }
    exit;
}
// 'admin_post_hde_excluir_conta' recebe o formulario enviado para admin-post.php com action=hde_excluir_conta.
add_action( 'admin_post_hde_excluir_conta', 'hde_excluir_conta' );

/* =======================================================================
 * 8. ASSETS
 * ==================================================================== */
/** Carrega o JavaScript da conta (sininho de notificacoes, botao Google). */
function epa_conta_assets() {
    // O ultimo parametro "true" coloca o script no rodape, para nao atrasar
    // o carregamento visual da pagina.
    wp_enqueue_script( 'epa-conta', EPA_URI . '/assets/js/conta.js', array(), EPA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'epa_conta_assets' );
