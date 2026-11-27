<?php
/**
 * Tipos de conteúdo personalizados (Custom Post Types) do Hora de Estudar:
 *  - Vídeos  (epa_video)   com taxonomia "Categoria de vídeo"
 *  - Artigos (epa_artigo)  com taxonomia "Assunto"
 *  - Mensagens de contato (epa_mensagem) — recebe o formulário "Fale com a gente"
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ============================ VÍDEOS ============================ */
/**
 * Registra o tipo de conteúdo personalizado "Vídeo" (epa_video).
 *
 * Usamos register_post_type em vez do tipo "Post" padrão do WordPress para
 * ter uma area propria no painel so para videos, com rotulos, URL (/videos/)
 * e campos adequados ao projeto, sem misturar com os posts comuns do blog.
 */
function epa_cpt_videos() {
    // $labels sao os textos que aparecem no painel (menus, botoes, titulos).
    $labels = array(
        'name'               => 'Vídeos',
        'singular_name'      => 'Vídeo',
        'menu_name'          => 'Vídeos',
        'add_new'            => 'Adicionar novo',
        'add_new_item'       => 'Adicionar novo vídeo',
        'edit_item'          => 'Editar vídeo',
        'new_item'           => 'Novo vídeo',
        'view_item'          => 'Ver vídeo',
        'search_items'       => 'Buscar vídeos',
        'not_found'          => 'Nenhum vídeo encontrado',
        'all_items'          => 'Todos os vídeos',
    );
    register_post_type( 'epa_video', array(
        'labels'       => $labels,
        'public'       => true,                           // visivel no site e no admin
        'has_archive'  => true,                           // cria a pagina de listagem /videos/
        'menu_icon'    => 'dashicons-video-alt3',          // icone do menu no painel
        'menu_position'=> 5,                              // ordem do item no menu lateral
        'rewrite'      => array( 'slug' => 'videos' ),     // URLs ficam /videos/nome-do-video/
        'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'comments' ), // campos disponiveis ao editar
        'show_in_rest' => true,                           // habilita o editor de blocos (Gutenberg) e a API REST
    ) );
}
// O gancho 'init' garante que o tipo seja registrado em toda carga do WordPress;
// e o momento recomendado para registrar CPTs (o WP ja esta pronto, mas ainda nao montou a pagina).
add_action( 'init', 'epa_cpt_videos' );

/* ============================ ARTIGOS ============================ */
/**
 * Registra o tipo de conteudo personalizado "Artigo" (epa_artigo).
 * Mesma ideia dos videos: uma secao separada, agora para textos/posts educativos.
 */
function epa_cpt_artigos() {
    $labels = array(
        'name'               => 'Artigos',
        'singular_name'      => 'Artigo',
        'menu_name'          => 'Artigos',
        'add_new'            => 'Adicionar novo',
        'add_new_item'       => 'Adicionar novo artigo',
        'edit_item'          => 'Editar artigo',
        'new_item'           => 'Novo artigo',
        'view_item'          => 'Ver artigo',
        'search_items'       => 'Buscar artigos',
        'not_found'          => 'Nenhum artigo encontrado',
        'all_items'          => 'Todos os artigos',
    );
    register_post_type( 'epa_artigo', array(
        'labels'       => $labels,
        'public'       => true,
        'has_archive'  => true,                           // cria a pagina de listagem /artigos/
        'menu_icon'    => 'dashicons-book-alt',
        'menu_position'=> 6,
        'rewrite'      => array( 'slug' => 'artigos' ),    // URLs ficam /artigos/nome-do-artigo/
        'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'comments' ), // 'author' = mostra quem escreveu; 'comments' = permite comentar os artigos (como nos videos)
        'show_in_rest' => true,
    ) );
}
add_action( 'init', 'epa_cpt_artigos' );

/* ============ TAXONOMIA COMPARTILHADA: Área ============ */
/* Uma única taxonomia aplicada a Vídeos E Artigos. A página de cada área
   (ex: /area/educacao-formal/) mostra os vídeos e os artigos daquela área. */
/**
 * Registra a taxonomia "Area" (epa_area) e a associa aos dois CPTs.
 *
 * Usamos register_taxonomy (e nao campos soltos) porque taxonomia e a forma
 * do WordPress de classificar/agrupar conteudo: ele cria automaticamente as
 * paginas de listagem por termo (/area/alfabetizacao/) e a navegacao por categoria.
 * Como passamos os dois tipos no segundo parametro, a MESMA area serve para
 * videos e artigos ao mesmo tempo.
 */
function epa_taxonomia_area() {
    register_taxonomy( 'epa_area', array( 'epa_video', 'epa_artigo' ), array(
        'labels' => array(
            'name'          => 'Áreas',
            'singular_name' => 'Área',
            'add_new_item'  => 'Adicionar área',
            'edit_item'     => 'Editar área',
            'menu_name'     => 'Áreas',
            'all_items'     => 'Todas as áreas',
        ),
        'hierarchical' => true,            // permite subcategorias (como as categorias de post)
        'public'       => true,
        'show_admin_column' => true,       // mostra a coluna "Areas" na lista de videos/artigos
        'rewrite'      => array( 'slug' => 'area' ), // URLs ficam /area/nome-da-area/
        'show_in_rest' => true,
    ) );
}
add_action( 'init', 'epa_taxonomia_area' );

/* ==================== MENSAGENS DE CONTATO ==================== */
/**
 * Registra o tipo "Mensagem" (epa_mensagem), onde ficam guardadas as
 * mensagens enviadas pelo formulario "Fale com a gente".
 *
 * Diferente dos outros, este tipo NAO e publico (nao aparece no site): ele
 * serve so para o administrador ler os contatos dentro do painel.
 */
function epa_cpt_mensagens() {
    register_post_type( 'epa_mensagem', array(
        'labels' => array(
            'name'          => 'Mensagens',
            'singular_name' => 'Mensagem',
            'menu_name'     => 'Mensagens de contato',
            'all_items'     => 'Todas as mensagens',
        ),
        'public'       => false,          // nao tem pagina publica no site
        'show_ui'      => true,           // mas aparece no painel para o admin ler
        'menu_icon'    => 'dashicons-email',
        'menu_position'=> 7,
        'capability_type' => 'post',
        'capabilities' => array( 'create_posts' => 'do_not_allow' ), // só o site cria (ninguem cria manual no painel)
        'map_meta_cap' => true,           // necessario para a regra 'create_posts' acima funcionar
        'supports'     => array( 'title', 'editor' ),
    ) );
}
add_action( 'init', 'epa_cpt_mensagens' );

/* ============ META BOX: URL do vídeo (YouTube) ============ */
/**
 * Cria uma "meta box": uma caixinha extra na tela de edicao do video,
 * onde o administrador cola o link do YouTube. O gancho 'add_meta_boxes'
 * e o momento certo para o WordPress montar essas caixas.
 */
function epa_video_metabox() {
    // Parametros: id, titulo, funcao que desenha o HTML, tipo de tela, posicao, prioridade.
    add_meta_box( 'epa_video_url', 'Link do vídeo (YouTube)', 'epa_video_metabox_html', 'epa_video', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'epa_video_metabox' );

/**
 * Desenha o conteudo (HTML) da meta box: um campo de texto com a URL atual.
 */
function epa_video_metabox_html( $post ) {
    $url = get_post_meta( $post->ID, '_epa_video_url', true ); // le o valor ja salvo (se houver)
    // Campo escondido de seguranca (nonce): comprova depois que o envio veio desta tela, e nao de um site externo.
    wp_nonce_field( 'epa_video_url_save', 'epa_video_url_nonce' );
    echo '<p><label for="epa_video_url_field">Cole o link do YouTube:</label></p>';
    echo '<input type="url" id="epa_video_url_field" name="epa_video_url_field" value="' . esc_attr( $url ) . '" placeholder="https://www.youtube.com/watch?v=..." style="width:100%;" />';
    echo '<p class="description">Opcional. Se preenchido, o vídeo será exibido incorporado na página.</p>';
}

/**
 * Salva o link do YouTube quando o video e gravado.
 * Antes de salvar, faz tres verificacoes de seguranca.
 */
function epa_video_metabox_save( $post_id ) {
    // 1) Confere o nonce: so prossegue se o envio realmente veio do nosso formulario (protege contra CSRF).
    if ( ! isset( $_POST['epa_video_url_nonce'] ) || ! wp_verify_nonce( $_POST['epa_video_url_nonce'], 'epa_video_url_save' ) ) return;
    // 2) Ignora o salvamento automatico do WordPress (autosave), que nao traz o nosso campo.
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    // 3) Confere se o usuario atual tem permissao para editar este post.
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( isset( $_POST['epa_video_url_field'] ) ) {
        // esc_url_raw limpa/valida a URL antes de gravar no banco.
        update_post_meta( $post_id, '_epa_video_url', esc_url_raw( $_POST['epa_video_url_field'] ) );
    }
}
// O gancho 'save_post_epa_video' dispara so quando um video (epa_video) e salvo.
add_action( 'save_post_epa_video', 'epa_video_metabox_save' );

/* ============ MATÉRIAS DE EDUCAÇÃO FORMAL (lista única) ============ */
/**
 * Lista oficial das materias do Ensino Fundamental usadas no site.
 * Chave = valor gravado no campo _epa_materia do video; valor = [nome exibido, cor do botao de filtro].
 *
 * Fica numa funcao (e nao copiada em cada arquivo) para que a pagina de videos
 * (filtro), a caixa de edicao do video e qualquer outro lugar usem SEMPRE a mesma
 * lista: se uma materia mudar aqui, muda no site inteiro.
 * As materias seguem os componentes curriculares da BNCC para o Ensino Fundamental.
 */
function epa_materias() {
    return array(
        'lingua-portuguesa' => array( 'Língua Portuguesa', '#C62828' ),
        'lingua-inglesa'    => array( 'Língua Inglesa',    '#AD1457' ),
        'matematica'        => array( 'Matemática',        '#3949AB' ),
        'ciencias'          => array( 'Ciências',          '#43A047' ),
        'historia'          => array( 'História',          '#8D6E63' ),
        'geografia'         => array( 'Geografia',         '#00897B' ),
        'arte'              => array( 'Arte',              '#8E24AA' ),
        'educacao-fisica'   => array( 'Educação Física',   '#EF6C00' ),
    );
}

/**
 * Segunda meta box do video: a materia (so faz sentido para a area Educacao Formal).
 * O administrador escolhe num menu (select) montado a partir de epa_materias().
 */
function epa_video_metabox_materia() {
    add_meta_box( 'epa_video_materia', 'Matéria (Educação Formal)', 'epa_video_metabox_materia_html', 'epa_video', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'epa_video_metabox_materia' );

/**
 * Desenha o menu de materias. A opcao vazia significa "sem materia" (videos das outras areas).
 */
function epa_video_metabox_materia_html( $post ) {
    $atual = get_post_meta( $post->ID, '_epa_materia', true ); // materia ja gravada (se houver)
    wp_nonce_field( 'epa_video_materia_save', 'epa_video_materia_nonce' ); // nonce proprio desta caixa
    echo '<p><label for="epa_video_materia_field">Escolha a matéria do vídeo:</label></p>';
    echo '<select id="epa_video_materia_field" name="epa_video_materia_field" style="width:100%;">';
    echo '<option value="">Sem matéria (vídeo de outra área)</option>';
    // selected() imprime selected="selected" quando o valor atual e igual ao da opcao.
    foreach ( epa_materias() as $chave => $m ) {
        echo '<option value="' . esc_attr( $chave ) . '" ' . selected( $atual, $chave, false ) . '>' . esc_html( $m[0] ) . '</option>';
    }
    echo '</select>';
    echo '<p class="description">Aparece como botão de filtro na página de vídeos.</p>';
}

/**
 * Grava a materia escolhida. Mesmas tres verificacoes de seguranca da caixa do link.
 */
function epa_video_metabox_materia_save( $post_id ) {
    if ( ! isset( $_POST['epa_video_materia_nonce'] ) || ! wp_verify_nonce( $_POST['epa_video_materia_nonce'], 'epa_video_materia_save' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    $materia = sanitize_key( $_POST['epa_video_materia_field'] ?? '' ); // sanitize_key deixa so letras, numeros, - e _
    // So aceita chaves que existem na lista oficial; qualquer outra coisa apaga o campo.
    if ( $materia && isset( epa_materias()[ $materia ] ) ) {
        update_post_meta( $post_id, '_epa_materia', $materia );
    } else {
        delete_post_meta( $post_id, '_epa_materia' );
    }
}
add_action( 'save_post_epa_video', 'epa_video_metabox_materia_save' );

/* ====== Coluna "Categoria" na lista de mensagens do admin ====== */
/**
 * Acrescenta as colunas "E-mail" e "Recebida em" na lista de mensagens do painel.
 * Usa add_filter porque estamos MODIFICANDO (filtrando) a lista de colunas que o WP ja monta.
 */
function epa_mensagem_columns( $cols ) {
    $cols['epa_email'] = 'E-mail';
    $cols['epa_data']  = 'Recebida em';
    return $cols; // precisa devolver o array, senao o WP perde as colunas
}
add_filter( 'manage_epa_mensagem_posts_columns', 'epa_mensagem_columns' );

/**
 * Preenche o conteudo de cada celula das colunas criadas acima, linha a linha.
 * esc_html protege contra HTML malicioso ao exibir dados vindos do usuario.
 */
function epa_mensagem_column_content( $col, $post_id ) {
    if ( 'epa_email' === $col ) echo esc_html( get_post_meta( $post_id, '_epa_email', true ) );
    if ( 'epa_data' === $col )  echo esc_html( get_the_date( 'd/m/Y H:i', $post_id ) );
}
// O 10 e a prioridade; o 2 indica que a funcao recebe 2 argumentos ($col e $post_id).
add_action( 'manage_epa_mensagem_posts_custom_column', 'epa_mensagem_column_content', 10, 2 );

/**
 * Extrai o ID do vídeo a partir de uma URL do YouTube.
 * Como existem varios formatos de link, testamos tres padroes diferentes
 * com expressoes regulares (preg_match) e devolvemos o primeiro que casar.
 */
function epa_youtube_id( $url ) {
    if ( empty( $url ) ) return '';
    if ( preg_match( '/[?&]v=([^&]+)/', $url, $m ) )        return $m[1]; // formato youtube.com/watch?v=ID
    if ( preg_match( '#youtu\.be/([^?&/]+)#', $url, $m ) )   return $m[1]; // formato curto youtu.be/ID
    if ( preg_match( '#embed/([^?&/]+)#', $url, $m ) )       return $m[1]; // formato de incorporacao embed/ID
    return ''; // nenhum padrao reconhecido
}

/**
 * Converte uma URL do YouTube em URL de incorporação (embed).
 */
function epa_youtube_embed_url( $url ) {
    $id = epa_youtube_id( $url );
    return $id ? 'https://www.youtube.com/embed/' . $id : '';
}

/**
 * URL da capa (thumbnail) de um vídeo:
 *  - imagem destacada do post, se houver;
 *  - senão, a capa oficial do YouTube (a partir do link do vídeo).
 */
function epa_video_thumb_url( $post_id ) {
    // 1a opcao: se o post tem imagem destacada, usa ela.
    if ( has_post_thumbnail( $post_id ) ) {
        $img = get_the_post_thumbnail_url( $post_id, 'epa-card' );
        if ( $img ) return $img;
    }
    // 2a opcao (fallback): monta a capa oficial do YouTube a partir do ID do video.
    $id = epa_youtube_id( get_post_meta( $post_id, '_epa_video_url', true ) );
    return $id ? 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg' : '';
}
