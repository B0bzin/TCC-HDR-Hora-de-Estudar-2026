<?php
/**
 * Painel de Gestão de Usuários e Comentários (acesso apenas para administradores).
 * Permite buscar, visualizar, editar e excluir contas de usuários (e os perfis
 * dos filhos), além de moderar (editar/excluir) os comentários dos vídeos.
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Cria a pagina de gestao uma unica vez.
 * Guarda uma "versao" na opcao hde_pagina_gestao_v: se ja for >= 1, a pagina
 * ja foi criada antes e a funcao simplesmente sai (evita recriar a cada carregamento).
 */
function hde_criar_pagina_gestao() {
    if ( (int) get_option( 'hde_pagina_gestao_v' ) >= 1 ) return; // ja criada: nao faz nada
    // So cria se ainda nao existir uma pagina com o slug gestao-usuarios.
    if ( ! get_page_by_path( 'gestao-usuarios' ) ) {
        $id = wp_insert_post( array(
            'post_title'  => 'Gestão de Usuários', 'post_name' => 'gestao-usuarios',
            'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '',
        ) );
        // Liga essa pagina ao arquivo de template template-admin-usuarios.php (o painel visual).
        if ( $id && ! is_wp_error( $id ) ) update_post_meta( $id, '_wp_page_template', 'template-admin-usuarios.php' );
    }
    update_option( 'hde_pagina_gestao_v', 1 ); // marca como criada, para nao repetir
}
// Roda no init com prioridade 31 (depois dos registros basicos do tema).
add_action( 'init', 'hde_criar_pagina_gestao', 31 );

/**
 * Verificacao central de permissao: so quem esta logado E tem a capacidade
 * manage_options (ou seja, administrador) pode usar o painel. Essa mesma funcao
 * e chamada tanto na tela quanto antes de cada acao, para o controle ficar num lugar so.
 */
function hde_admin_pode() {
    return is_user_logged_in() && current_user_can( 'manage_options' );
}

/**
 * Devolve a URL da pagina de gestao. Tenta usar o helper do tema (epa_url_pagina);
 * se nao existir, cai num endereco padrao. Centralizar isso evita link quebrado
 * caso o slug mude depois.
 */
function hde_url_gestao() {
    $u = function_exists( 'epa_url_pagina' ) ? epa_url_pagina( 'gestao-usuarios' ) : '';
    return $u ? $u : home_url( '/gestao-usuarios/' );
}

/* =======================================================================
 * EDITAR USUÁRIO (dados da conta + observações dos filhos)
 * ==================================================================== */
/**
 * Processa o formulario de edicao de usuario (o "U" de update do CRUD).
 * Recebe os dados enviados por POST, valida, limpa e grava no WordPress.
 */
function hde_admin_salvar_usuario() {
    // Porta de entrada da acao: so continua se for admin E o nonce conferir.
    // Sem isso, qualquer pessoa poderia enviar um POST forjado e alterar contas (ataque CSRF).
    if ( ! hde_admin_pode() ||
         ! isset( $_POST['hde_admin_nonce'] ) ||
         ! wp_verify_nonce( $_POST['hde_admin_nonce'], 'hde_admin_user' ) ) {
        wp_safe_redirect( hde_url_gestao() ); exit; // falhou a verificacao: volta sem fazer nada
    }
    $uid  = intval( $_POST['uid'] ?? 0 ); // ID do usuario que veio no campo oculto
    $alvo = $uid ? get_userdata( $uid ) : null;
    // Se o ID nao corresponde a nenhum usuario, volta com mensagem de erro.
    if ( ! $alvo ) { wp_safe_redirect( add_query_arg( 'msg', 'erro', hde_url_gestao() ) ); exit; }

    // Monta o array de dados que sera salvo. Cada campo passa por uma funcao de
    // limpeza (sanitize_*) para remover conteudo perigoso antes de ir ao banco.
    $dados   = array( 'ID' => $uid );
    $nome    = sanitize_text_field( $_POST['nome'] ?? '' );
    $apelido = sanitize_text_field( $_POST['apelido'] ?? '' );
    $email   = sanitize_email( $_POST['email'] ?? '' );
    $bio     = sanitize_textarea_field( $_POST['bio'] ?? '' );

    // So inclui o campo se ele veio preenchido, para nao apagar dados por engano.
    if ( $nome !== '' )    $dados['first_name'] = $nome;
    if ( $apelido !== '' ) { $dados['nickname'] = $apelido; $dados['display_name'] = $apelido; }
    if ( $email !== '' && is_email( $email ) ) $dados['user_email'] = $email; // so aceita e-mail valido
    $dados['description'] = $bio;
    wp_update_user( $dados ); // funcao oficial que grava as alteracoes da conta

    // Observações dos filhos: gravadas numa user meta (lista) separada da conta.
    if ( isset( $_POST['obs'] ) && is_array( $_POST['obs'] ) && function_exists( 'hde_get_filhos' ) ) {
        $filhos = hde_get_filhos( $uid );
        // &$f usa referencia para alterar o proprio item da lista dentro do laco.
        foreach ( $filhos as &$f ) {
            // Casa a observacao recebida (obs[ID]) com o filho certo pelo seu id.
            if ( isset( $f['id'] ) && isset( $_POST['obs'][ $f['id'] ] ) ) {
                $f['obs'] = sanitize_textarea_field( $_POST['obs'][ $f['id'] ] );
            }
        }
        unset( $f ); // boa pratica: quebra a referencia apos o foreach para evitar efeito colateral
        update_user_meta( $uid, 'hde_filhos', $filhos ); // regrava a lista de filhos atualizada
    }
    // Deu tudo certo: volta para a ficha (?ver=ID) com a mensagem de sucesso.
    wp_safe_redirect( add_query_arg( array( 'ver' => $uid, 'msg' => 'salvo' ), hde_url_gestao() ) );
    exit;
}
// Liga esta funcao a acao admin_post_hde_admin_user (o name="action" do formulario).
add_action( 'admin_post_hde_admin_user', 'hde_admin_salvar_usuario' );

/* =======================================================================
 * EXCLUIR USUÁRIO
 * ==================================================================== */
/**
 * Exclui um usuario (o "D" de delete do CRUD). O link de exclusao vem por GET,
 * ja com o nonce (gerado por wp_nonce_url na tela).
 */
function hde_admin_excluir_usuario() {
    // Mesma protecao das outras acoes: precisa ser admin e o nonce precisa conferir.
    if ( ! hde_admin_pode() ||
         ! isset( $_GET['uid'], $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'hde_del_user' ) ) {
        wp_safe_redirect( hde_url_gestao() ); exit;
    }
    $uid = intval( $_GET['uid'] );
    $msg = 'erro'; // assume erro; so vira "excluido" se a exclusao for realmente permitida
    // Regra de seguranca: so exclui se o alvo NAO for eu mesmo E NAO for administrador.
    // Isso evita que um admin apague a propria conta ou derrube outro administrador.
    if ( $uid && $uid !== get_current_user_id() && ! user_can( $uid, 'manage_options' ) ) {
        require_once ABSPATH . 'wp-admin/includes/user.php'; // carrega wp_delete_user, que fica no admin
        wp_delete_user( $uid, get_current_user_id() ); // reatribui o conteúdo ao admin atual
        $msg = 'excluido';
    }
    // Volta para a lista com a mensagem (sucesso ou erro).
    wp_safe_redirect( add_query_arg( 'msg', $msg, hde_url_gestao() ) );
    exit;
}
add_action( 'admin_post_hde_del_user', 'hde_admin_excluir_usuario' );

/* =======================================================================
 * COMENTÁRIOS DOS VÍDEOS (editar / excluir)
 * ==================================================================== */
/**
 * Salva o texto editado de um comentario (moderacao). Recebe os dados por POST.
 */
function hde_admin_salvar_comentario() {
    // Mesma protecao: precisa ser admin e o nonce deste formulario precisa conferir.
    if ( ! hde_admin_pode() ||
         ! isset( $_POST['hde_coment_nonce'] ) ||
         ! wp_verify_nonce( $_POST['hde_coment_nonce'], 'hde_admin_coment' ) ) {
        wp_safe_redirect( hde_url_gestao() ); exit;
    }
    $cid   = intval( $_POST['cid'] ?? 0 );                      // ID do comentario
    $texto = sanitize_textarea_field( $_POST['conteudo'] ?? '' ); // novo texto, ja limpo
    if ( $cid ) {
        wp_update_comment( array( 'comment_ID' => $cid, 'comment_content' => $texto ) ); // grava a alteracao
        // Situacao escolhida no formulario: 'aprovado' publica, 'pendente' esconde do site.
        // So mexe no status se ele for diferente do atual (evita gravacao a toa).
        $situacao = sanitize_key( $_POST['situacao'] ?? '' );
        $atual    = get_comment( $cid );
        if ( $atual && in_array( $situacao, array( 'aprovado', 'pendente' ), true ) ) {
            $quer = ( $situacao === 'aprovado' ) ? '1' : '0';
            if ( (string) $atual->comment_approved !== $quer ) {
                wp_set_comment_status( $cid, $quer === '1' ? 'approve' : 'hold' );
            }
        }
    }
    // Volta para a aba de comentarios; o #comentarios rola a pagina ate aquela secao.
    wp_safe_redirect( add_query_arg( array( 'aba' => 'comentarios', 'msg' => 'coment_salvo' ), hde_url_gestao() ) . '#comentarios' );
    exit;
}
add_action( 'admin_post_hde_admin_coment', 'hde_admin_salvar_comentario' );

/**
 * Exclui um comentario definitivamente (moderacao). O link vem por GET com nonce.
 */
function hde_admin_excluir_comentario() {
    // Protecao padrao: admin + nonce valido.
    if ( ! hde_admin_pode() ||
         ! isset( $_GET['cid'], $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'hde_del_coment' ) ) {
        wp_safe_redirect( hde_url_gestao() ); exit;
    }
    $cid = intval( $_GET['cid'] );
    if ( $cid ) wp_delete_comment( $cid, true ); // o segundo parametro true remove definitivamente (sem ir pra lixeira)
    wp_safe_redirect( add_query_arg( array( 'aba' => 'comentarios', 'msg' => 'coment_excluido' ), hde_url_gestao() ) . '#comentarios' );
    exit;
}
add_action( 'admin_post_hde_del_coment', 'hde_admin_excluir_comentario' );

/**
 * Aprova ou reprova um comentario direto da lista (moderacao). O link vem por GET com nonce:
 *   admin-post.php?action=hde_mod_coment&cid=ID&op=aprovar   -> publica o comentario no site
 *   admin-post.php?action=hde_mod_coment&cid=ID&op=reprovar  -> deixa pendente (some do site, mas nao e apagado)
 * Reprovar e diferente de excluir: o texto continua no painel e pode ser aprovado depois.
 */
function hde_admin_moderar_comentario() {
    // Protecao padrao: admin + nonce valido (o nonce impede que um link forjado aprove comentarios).
    if ( ! hde_admin_pode() ||
         ! isset( $_GET['cid'], $_GET['op'], $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'hde_mod_coment' ) ) {
        wp_safe_redirect( hde_url_gestao() ); exit;
    }
    $cid = intval( $_GET['cid'] );
    $op  = sanitize_key( $_GET['op'] );
    $msg = 'erro';
    if ( $cid && get_comment( $cid ) && in_array( $op, array( 'aprovar', 'reprovar' ), true ) ) {
        // wp_set_comment_status e a funcao oficial do WordPress para mudar o status:
        // 'approve' = aprovado (aparece no site); 'hold' = pendente (so o admin ve).
        $ok  = wp_set_comment_status( $cid, $op === 'aprovar' ? 'approve' : 'hold' );
        $msg = ( $ok === true ) ? ( $op === 'aprovar' ? 'coment_aprovado' : 'coment_reprovado' ) : 'erro';
    }
    wp_safe_redirect( add_query_arg( array( 'aba' => 'comentarios', 'msg' => $msg ), hde_url_gestao() ) . '#comentarios' );
    exit;
}
add_action( 'admin_post_hde_mod_coment', 'hde_admin_moderar_comentario' );
