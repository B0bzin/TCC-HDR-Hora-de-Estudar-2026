<?php
/**
 * Formulários funcionais do Hora de Estudar:
 *  - Contato "Fale com a gente"  → salva em Mensagens + tenta enviar e-mail
 *  - Cadastro de usuário          → cria conta no WordPress e faz login
 *
 * Usa admin-post.php (padrão seguro do WordPress, com nonce).
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* =======================================================================
 * FORMULÁRIO DE CONTATO
 * ==================================================================== */
/**
 * Recebe e processa o envio do formulario "Fale com a gente".
 * Passos: valida seguranca -> limpa os dados -> valida o minimo ->
 * salva a mensagem no painel -> tenta avisar o admin por e-mail -> redireciona.
 */
function epa_processar_contato() {
    // Verifica o nonce (proteção CSRF).
    // O nonce garante que o envio veio DO NOSSO formulario e nao de um site externo
    // tentando forjar o POST. Sem ele, o formulario ficaria aberto a ataques.
    if ( ! isset( $_POST['epa_contato_nonce'] ) || ! wp_verify_nonce( $_POST['epa_contato_nonce'], 'epa_contato' ) ) {
        wp_safe_redirect( home_url( '/?contato=erro' ) );
        exit;
    }

    // As funcoes sanitize_* limpam a entrada do usuario (removem HTML/codigo perigoso)
    // antes de usar ou gravar os dados. O "?? ''" evita erro quando o campo nao veio.
    $nome     = sanitize_text_field( $_POST['epa_nome'] ?? '' );
    $email    = sanitize_email( $_POST['epa_email'] ?? '' );      // formata como e-mail
    $crianca  = sanitize_text_field( $_POST['epa_crianca'] ?? '' );
    $idade    = sanitize_text_field( $_POST['epa_idade'] ?? '' );
    $mensagem = sanitize_textarea_field( $_POST['epa_mensagem'] ?? '' ); // versao para textos com varias linhas

    // Pagina para onde voltar depois: a pagina de origem, ou a home se nao houver.
    $retorno = wp_get_referer() ? wp_get_referer() : home_url( '/' );

    // Validação mínima: nome e mensagem preenchidos e e-mail valido.
    if ( empty( $nome ) || ! is_email( $email ) || empty( $mensagem ) ) {
        wp_safe_redirect( add_query_arg( 'contato', 'erro', $retorno ) . '#contato' );
        exit;
    }

    // 1) Salva a mensagem no painel (como um post do tipo epa_mensagem).
    //    wp_insert_post cria o registro no banco e devolve o ID criado.
    $post_id = wp_insert_post( array(
        'post_type'    => 'epa_mensagem',
        'post_status'  => 'publish',
        'post_title'   => sprintf( 'Mensagem de %s', $nome ),
        'post_content' => $mensagem,
    ) );

    // Se criou com sucesso, guarda os dados extras como "post meta" (campos adicionais do post).
    if ( $post_id && ! is_wp_error( $post_id ) ) {
        update_post_meta( $post_id, '_epa_email', $email );
        update_post_meta( $post_id, '_epa_crianca', $crianca );
        update_post_meta( $post_id, '_epa_idade', $idade );
    }

    // 2) Tenta enviar e-mail para o administrador (pode não sair em ambiente local sem SMTP)
    $para    = get_option( 'admin_email' );
    $assunto = 'Hora de Estudar - Nova mensagem de contato de ' . $nome;
    $corpo   = "Nome do responsável: $nome\n";
    $corpo  .= "E-mail: $email\n";
    $corpo  .= "Nome da criança: $crianca\n";
    $corpo  .= "Idade da criança: $idade\n\n";
    $corpo  .= "Mensagem:\n$mensagem\n";
    // Reply-To faz a resposta do admin ir direto para quem enviou a mensagem.
    $headers = array( 'Reply-To: ' . $nome . ' <' . $email . '>' );
    @wp_mail( $para, $assunto, $corpo, $headers ); // @ silencia erro caso o envio falhe no ambiente local

    // Redireciona de volta com ?contato=ok para a pagina mostrar "mensagem enviada".
    wp_safe_redirect( add_query_arg( 'contato', 'ok', $retorno ) . '#contato' );
    exit;
}
// admin-post.php e o ponto de entrada padrao e seguro do WP para processar formularios.
// 'nopriv' atende visitantes deslogados; a outra linha atende usuarios logados.
// Ambas apontam para a mesma funcao, entao o contato funciona para qualquer pessoa.
add_action( 'admin_post_nopriv_epa_contato', 'epa_processar_contato' );
add_action( 'admin_post_epa_contato', 'epa_processar_contato' );

/* =======================================================================
 * FORMULÁRIO DE CADASTRO (Registrar)
 * ==================================================================== */
/**
 * Recebe o formulario de cadastro, cria a conta do responsavel no WordPress
 * e ja faz o login automatico. Passos: seguranca -> limpa dados -> valida ->
 * gera login unico -> cria usuario -> loga -> redireciona.
 */
function epa_processar_cadastro() {
    // Mesma protecao do contato: confere o nonce antes de qualquer coisa.
    if ( ! isset( $_POST['epa_cadastro_nonce'] ) || ! wp_verify_nonce( $_POST['epa_cadastro_nonce'], 'epa_cadastro' ) ) {
        wp_safe_redirect( home_url( '/registrar/?cadastro=erro' ) );
        exit;
    }

    // Descobre o endereco da pagina Registrar (para voltar a ela em caso de erro).
    $pagina  = get_permalink( get_page_by_path( 'registrar' ) );
    if ( ! $pagina ) $pagina = home_url( '/registrar/' );

    // Limpa todos os campos recebidos. As senhas NAO passam por sanitize
    // porque qualquer alteracao mudaria a senha digitada pelo usuario.
    $nome      = sanitize_text_field( $_POST['epa_nome'] ?? '' );
    $sobrenome = sanitize_text_field( $_POST['epa_sobrenome'] ?? '' );
    $telefone  = sanitize_text_field( $_POST['epa_telefone'] ?? '' );
    $email     = sanitize_email( $_POST['epa_email'] ?? '' );
    $email2    = sanitize_email( $_POST['epa_email2'] ?? '' );
    $senha     = $_POST['epa_senha'] ?? '';
    $senha2    = $_POST['epa_senha2'] ?? '';
    $manter    = isset( $_POST['epa_manter'] );
    $aceitou   = isset( $_POST['epa_privacidade'] ); // caixa "Li e concordo com a Politica de Privacidade"

    // Validações: cada regra que falhar adiciona um codigo ao array $erros.
    $erros = array();
    if ( ! $aceitou )                     $erros[] = 'privacidade';        // sem consentimento nao ha cadastro (LGPD, art. 14)
    if ( empty( $nome ) )                 $erros[] = 'nome';
    if ( empty( $sobrenome ) )            $erros[] = 'sobrenome';
    if ( empty( $telefone ) )             $erros[] = 'telefone';
    if ( ! is_email( $email ) )           $erros[] = 'email';
    if ( $email !== $email2 )             $erros[] = 'email_diferente';   // confirmacao de e-mail nao bate
    if ( email_exists( $email ) )         $erros[] = 'email_existe';      // ja existe conta com esse e-mail
    if ( strlen( $senha ) < 8 )           $erros[] = 'senha_curta';
    if ( $senha !== $senha2 )             $erros[] = 'senha_diferente';   // confirmacao de senha nao bate

    // Se houve qualquer erro, volta para a pagina passando a lista de codigos na URL.
    if ( ! empty( $erros ) ) {
        wp_safe_redirect( add_query_arg( 'cadastro', implode( ',', $erros ), $pagina ) );
        exit;
    }

    // Gera um login único a partir do e-mail.
    // Pega a parte antes do "@" e a limpa com sanitize_user.
    $login_base = sanitize_user( current( explode( '@', $email ) ), true );
    if ( empty( $login_base ) ) $login_base = 'usuario';
    $login = $login_base;
    $i = 1;
    // O WordPress exige login unico. Enquanto o login ja existir, acrescenta um numero
    // (joao, joao1, joao2...). Assim garantimos que nunca haja dois usuarios com o mesmo login.
    while ( username_exists( $login ) ) { $login = $login_base . $i; $i++; }

    // Cria o usuario de fato no WordPress. wp_insert_user ja faz o hash da senha
    // (guarda criptografada) e devolve o ID, ou um WP_Error se algo der errado.
    $user_id = wp_insert_user( array(
        'user_login'   => $login,
        'user_email'   => $email,
        'user_pass'    => $senha,
        'display_name' => trim( $nome . ' ' . $sobrenome ),
        'first_name'   => $nome,
        'last_name'    => $sobrenome,
        'role'         => 'subscriber', // papel "assinante": permissao mais basica, so acessa o proprio conteudo
    ) );

    // Se a criacao falhou, volta para a pagina com uma mensagem de erro generica.
    if ( is_wp_error( $user_id ) ) {
        wp_safe_redirect( add_query_arg( 'cadastro', 'erro', $pagina ) );
        exit;
    }

    // Salva o telefone como dado extra do usuario (user meta).
    update_user_meta( $user_id, 'hde_telefone', $telefone );
    // Registra QUANDO o responsavel aceitou a Politica de Privacidade (prova do consentimento, LGPD art. 8º).
    update_user_meta( $user_id, 'hde_consentimento', current_time( 'mysql' ) );

    // Faz login automático para o usuario nao precisar logar logo apos se cadastrar.
    // wp_set_current_user define quem e o usuario atual nesta requisicao;
    // wp_set_auth_cookie grava o cookie de autenticacao (o 2o parametro "Manter login"
    // decide se o cookie dura so a sessao ou por varios dias).
    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id, $manter );

    // Cadastro concluido: manda para a home com ?cadastro=ok.
    wp_safe_redirect( add_query_arg( 'cadastro', 'ok', home_url( '/' ) ) );
    exit;
}
// Mesmo esquema do contato: atende visitante deslogado (nopriv) e usuario logado.
add_action( 'admin_post_nopriv_epa_cadastro', 'epa_processar_cadastro' );
add_action( 'admin_post_epa_cadastro', 'epa_processar_cadastro' );

/**
 * Mensagens de retorno do cadastro (usado no template Registrar).
 * Recebe os codigos de erro que vieram na URL (ex: "email,senha_curta")
 * e os traduz para frases em portugues que o usuario entende.
 */
function epa_mensagem_cadastro( $codigo ) {
    $mapa = array(
        'nome'            => 'Informe o seu nome.',
        'sobrenome'       => 'Informe o seu sobrenome.',
        'telefone'        => 'Informe um número de telefone.',
        'email'           => 'Informe um e-mail válido.',
        'email_diferente' => 'Os e-mails não coincidem.',
        'email_existe'    => 'Este e-mail já está cadastrado. Tente fazer login.',
        'senha_curta'     => 'A senha deve ter pelo menos 8 caracteres.',
        'senha_diferente' => 'As senhas não coincidem.',
        'privacidade'     => 'Para criar a conta, é preciso aceitar a Política de Privacidade.',
        'erro'            => 'Não foi possível concluir o cadastro. Tente novamente.',
    );
    // Percorre cada codigo recebido e junta as frases correspondentes.
    $saida = array();
    foreach ( explode( ',', $codigo ) as $c ) {
        if ( isset( $mapa[ $c ] ) ) $saida[] = $mapa[ $c ];
    }
    return implode( ' ', $saida ); // devolve tudo numa unica string
}
