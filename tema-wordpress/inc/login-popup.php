<?php
/**
 * Pop-up de convite ao login ("Entre para aproveitar tudo").
 *
 * Aparece SO para quem NAO esta logado, em dois momentos:
 *   1) ao clicar em um video ou em um artigo (cartao das listas, busca, pagina inicial);
 *   2) ao chegar direto na pagina de um video ou artigo (link compartilhado, busca do Google).
 *
 * Dois modos, escolhidos pela constante EPA_LOGIN_POPUP_MODO:
 *   'suave'       (padrao) a pessoa pode "Continuar sem entrar". O convite aparece sempre que um
 *                 visitante vai ver um conteudo; so nao repete na pagina que abre logo apos o "Continuar".
 *   'obrigatorio' video e artigo so abrem depois do login: o servidor redireciona para a tela
 *                 de login (o JavaScript sozinho nao protegeria, porque pode ser desligado).
 *
 * Quem esta logado (responsavel ou um filho usando a conta do responsavel) nunca ve o pop-up.
 *
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'EPA_LOGIN_POPUP_MODO' ) ) {
    define( 'EPA_LOGIN_POPUP_MODO', 'suave' ); // troque para 'obrigatorio' para exigir login
}

/**
 * O pop-up so faz sentido no site publico e para visitantes sem login.
 */
function epa_login_popup_ativo() {
    return ! is_user_logged_in() && ! is_admin();
}

/**
 * Modo obrigatorio: bloqueia a pagina do video/artigo ainda no servidor.
 * template_redirect roda antes de qualquer HTML ser enviado, por isso da para redirecionar.
 */
function epa_login_popup_bloquear() {
    if ( EPA_LOGIN_POPUP_MODO !== 'obrigatorio' || is_user_logged_in() ) return;
    if ( is_singular( array( 'epa_video', 'epa_artigo' ) ) ) {
        // wp_login_url( $destino ) monta o link de login que volta para a pagina pedida depois de entrar.
        wp_safe_redirect( wp_login_url( get_permalink() ) );
        exit;
    }
}
add_action( 'template_redirect', 'epa_login_popup_bloquear' );

/**
 * CSS e JS do pop-up, mais os dados que o JavaScript precisa (URLs e modo).
 * Prioridade 20 para rodar depois de epa_assets(), que registra o Bootstrap.
 */
function epa_login_popup_assets() {
    if ( ! epa_login_popup_ativo() ) return;
    wp_enqueue_style( 'epa-login-popup', EPA_URI . '/assets/css/login-popup.css', array( 'epa-cores' ), EPA_VERSION );
    wp_enqueue_script( 'epa-login-popup', EPA_URI . '/assets/js/login-popup.js', array( 'epa-bootstrap-bundle' ), EPA_VERSION, true );
    // wp_localize_script imprime um objeto JS (epaLoginPopup) com estes valores antes do script.
    wp_localize_script( 'epa-login-popup', 'epaLoginPopup', array(
        'modo'        => EPA_LOGIN_POPUP_MODO,
        'abrirAgora'  => is_singular( array( 'epa_video', 'epa_artigo' ) ) ? 1 : 0, // chegou direto num conteudo
        'baseVideos'  => trailingslashit( get_post_type_archive_link( 'epa_video' ) ),  // ex.: http://site/videos/
        'baseArtigos' => trailingslashit( get_post_type_archive_link( 'epa_artigo' ) ), // ex.: http://site/artigos/
        'login'       => wp_login_url(),
    ) );
}
add_action( 'wp_enqueue_scripts', 'epa_login_popup_assets', 20 );

/**
 * HTML do pop-up, impresso no rodape de todas as paginas (fica escondido ate o JS abrir).
 * Usa o componente "modal" do Bootstrap 5, que ja cuida do foco, do Esc e do fundo escurecido.
 */
function epa_login_popup_html() {
    if ( ! epa_login_popup_ativo() ) return;
    $obrigatorio = ( EPA_LOGIN_POPUP_MODO === 'obrigatorio' );
    $registrar   = epa_url_pagina( 'registrar' );
    $logo        = EPA_URI . '/assets/img/hde-penguin.png';
    ?>
    <div class="modal fade epa-login-popup" id="epaLoginPopup" tabindex="-1" aria-labelledby="epaLoginPopupTitulo" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <?php if ( ! $obrigatorio ) : ?>
          <button type="button" class="epa-login-popup-fechar" data-bs-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
          <?php endif; ?>
          <div class="modal-body text-center">
            <img src="<?php echo esc_url( $logo ); ?>" alt="" width="96" height="96" class="epa-login-popup-logo">
            <h2 class="h4 epa-login-popup-titulo" id="epaLoginPopupTitulo">
                <?php echo $obrigatorio ? 'Entre para continuar' : 'Entre para aproveitar tudo'; ?>
            </h2>
            <p class="epa-login-popup-texto">
                <?php if ( $obrigatorio ) : ?>
                    Para assistir aos vídeos e ler os artigos, entre com a sua conta ou crie uma. É gratuito e leva um minuto.
                <?php else : ?>
                    Os vídeos e os artigos são abertos a todos. Com uma conta gratuita, você também guarda o histórico do que seus filhos assistiram, cria o perfil de cada um, comenta os conteúdos e organiza a rotina de estudos no calendário.
                <?php endif; ?>
            </p>
            <div class="d-grid gap-2 epa-login-popup-botoes">
                <a class="btn btnDefault py-2 epa-login-popup-entrar" href="<?php echo esc_url( wp_login_url() ); ?>"><i class="fa fa-sign-in-alt me-2" aria-hidden="true"></i>Entrar</a>
                <a class="btn epa-login-popup-criar py-2" href="<?php echo esc_url( $registrar ); ?>"><i class="fa fa-user-plus me-2" aria-hidden="true"></i>Criar conta gratuita</a>
                <?php if ( ! $obrigatorio ) : ?>
                <button type="button" class="btn btn-link epa-login-popup-continuar">Continuar sem entrar</button>
                <?php endif; ?>
            </div>
            <p class="epa-login-popup-nota"><i class="fa fa-lock me-1" aria-hidden="true"></i>Seus dados ficam protegidos. Veja a <a href="<?php echo esc_url( epa_url_pagina( 'politica-de-privacidade' ) ); ?>">Política de Privacidade</a>.</p>
          </div>
        </div>
      </div>
    </div>
    <?php
}
add_action( 'wp_footer', 'epa_login_popup_html' );
