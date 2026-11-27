<?php
/**
 * Interações dos vídeos: Curtir / Não curtir (AJAX) + suporte a comentários.
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* =======================================================================
 * CURTIR / NÃO CURTIR
 * ==================================================================== */

/**
 * Recebe o voto via AJAX e atualiza os contadores (meta do post).
 *
 * Esta funcao e o "lado servidor" do curtir/nao curtir. O JavaScript
 * (interacoes.js) envia o voto por fetch sem recarregar a pagina, e aqui
 * o PHP soma +1 no contador e devolve os numeros atualizados em JSON.
 */
function epa_vote_handler() {
    // POR QUE o nonce: e um codigo de seguranca de uso unico gerado pelo WordPress.
    // check_ajax_referer confere se o pedido veio mesmo do nosso formulario/pagina,
    // e nao de um site externo tentando fraudar votos (protecao contra CSRF).
    // Se o nonce for invalido, o WordPress interrompe a execucao aqui.
    check_ajax_referer( 'epa_vote', 'nonce' );

    // Le e "limpa" os dados enviados: intval garante um numero inteiro no post_id;
    // o voto so pode ser 'dislike' ou 'like' (qualquer outra coisa vira 'like').
    $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
    $vote    = ( isset( $_POST['vote'] ) && $_POST['vote'] === 'dislike' ) ? 'dislike' : 'like';

    // Validacao: so aceita voto se o post existe e e mesmo um video do tema.
    if ( ! $post_id || get_post_type( $post_id ) !== 'epa_video' ) {
        wp_send_json_error( 'post inválido' );
    }

    // Escolhe em qual contador somar (likes ou dislikes), le o valor atual
    // guardado na meta do post e grava o valor + 1.
    $chave = ( $vote === 'like' ) ? '_epa_likes' : '_epa_dislikes';
    $atual = (int) get_post_meta( $post_id, $chave, true );
    update_post_meta( $post_id, $chave, $atual + 1 );

    // Devolve os dois contadores em JSON para o JavaScript atualizar a tela.
    wp_send_json_success( array(
        'likes'    => (int) get_post_meta( $post_id, '_epa_likes', true ),
        'dislikes' => (int) get_post_meta( $post_id, '_epa_dislikes', true ),
    ) );
}
// Registra a funcao como endpoint AJAX. Sao dois ganchos porque o WordPress
// separa usuarios logados (wp_ajax_) de visitantes nao logados (wp_ajax_nopriv_);
// como qualquer visitante pode votar, precisamos dos dois.
add_action( 'wp_ajax_epa_vote', 'epa_vote_handler' );
add_action( 'wp_ajax_nopriv_epa_vote', 'epa_vote_handler' );

/**
 * Enfileira o JS das interações (só na página de um vídeo).
 */
function epa_interacoes_assets() {
    // Carrega o script apenas na pagina de um unico video; nas outras paginas
    // ele seria inutil, entao evitamos baixar JS a toa.
    if ( ! is_singular( 'epa_video' ) ) return;
    // Enfileira o arquivo interacoes.js (forma correta de incluir scripts no WordPress).
    wp_enqueue_script( 'epa-interacoes', EPA_URI . '/assets/js/interacoes.js', array(), EPA_VERSION, true );
    // wp_localize_script cria, no navegador, um objeto JS chamado "epaVote" com:
    // - url: o endereco do admin-ajax.php (para onde o fetch envia o voto);
    // - nonce: o codigo de seguranca que o handler acima vai conferir.
    // E assim que passamos dados do PHP para o JavaScript com seguranca.
    wp_localize_script( 'epa-interacoes', 'epaVote', array(
        'url'   => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'epa_vote' ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'epa_interacoes_assets' );

/**
 * Imprime a barra de Curtir / Não curtir de um vídeo.
 *
 * Monta o HTML dos botoes com os numeros ja gravados. O atributo
 * data-post-id guarda o ID do video para o JavaScript saber em qual
 * video o voto deve ser contado.
 */
function epa_render_votos( $post_id ) {
    // Le os contadores atuais da meta do post para mostrar os numeros iniciais.
    $likes    = (int) get_post_meta( $post_id, '_epa_likes', true );
    $dislikes = (int) get_post_meta( $post_id, '_epa_dislikes', true );
    // A partir daqui saimos do PHP e escrevemos HTML direto (a tag de fechamento do PHP abre o modo HTML).
    ?>
    <div class="epa-votos" data-post-id="<?php echo esc_attr( $post_id ); ?>">
        <span class="epa-votos-label">Este vídeo foi útil para você?</span>
        <div class="epa-votos-botoes">
            <button type="button" class="epa-voto epa-voto-like" data-vote="like" aria-label="Curtir este vídeo">
                <i class="fa fa-thumbs-up" aria-hidden="true"></i>
                <span class="epa-voto-num epa-like-num"><?php echo esc_html( $likes ); ?></span>
            </button>
            <button type="button" class="epa-voto epa-voto-dislike" data-vote="dislike" aria-label="Não curtir este vídeo">
                <i class="fa fa-thumbs-down" aria-hidden="true"></i>
                <span class="epa-voto-num epa-dislike-num"><?php echo esc_html( $dislikes ); ?></span>
            </button>
        </div>
        <span class="epa-votos-obrigado" hidden>Obrigado pelo seu voto!</span>
    </div>
    <?php
}

/* =======================================================================
 * COMENTÁRIOS
 * ==================================================================== */

/**
 * Garante que os comentários fiquem abertos nos vídeos já cadastrados
 * (roda uma única vez).
 */
function epa_abrir_comentarios_videos() {
    // POR QUE roda so uma vez: gravamos uma "opcao" (epa_coment_videos) no banco.
    // Se ela ja existe, significa que o ajuste ja foi feito antes e saimos sem repetir.
    if ( get_option( 'epa_coment_videos' ) ) return;
    // Busca TODOS os videos cadastrados (numberposts => -1 significa "sem limite").
    $videos = get_posts( array( 'post_type' => 'epa_video', 'numberposts' => -1, 'post_status' => 'any' ) );
    // Percorre cada video e, se os comentarios estiverem fechados, abre.
    foreach ( $videos as $v ) {
        if ( $v->comment_status !== 'open' ) {
            wp_update_post( array( 'ID' => $v->ID, 'comment_status' => 'open' ) );
        }
    }
    // Marca no banco que o ajuste ja foi feito, para nao rodar de novo.
    update_option( 'epa_coment_videos', 1 );
}
// Roda no gancho 'init' (quando o WordPress termina de carregar). A prioridade 20
// faz esta funcao rodar um pouco depois do padrao (10), garantindo que o tipo
// de conteudo 'epa_video' ja esteja registrado.
add_action( 'init', 'epa_abrir_comentarios_videos', 20 );

/**
 * Faz o mesmo para os artigos: abre os comentarios de todos os artigos ja cadastrados.
 * Tambem roda uma unica vez (opcao epa_coment_artigos). Artigos criados depois ja
 * nascem com comentarios abertos, porque o tipo epa_artigo passou a suportar 'comments'.
 */
function epa_abrir_comentarios_artigos() {
    if ( get_option( 'epa_coment_artigos' ) ) return;
    $artigos = get_posts( array( 'post_type' => 'epa_artigo', 'numberposts' => -1, 'post_status' => 'any' ) );
    foreach ( $artigos as $a ) {
        if ( $a->comment_status !== 'open' ) {
            wp_update_post( array( 'ID' => $a->ID, 'comment_status' => 'open' ) );
        }
    }
    update_option( 'epa_coment_artigos', 1 );
}
add_action( 'init', 'epa_abrir_comentarios_artigos', 20 );
