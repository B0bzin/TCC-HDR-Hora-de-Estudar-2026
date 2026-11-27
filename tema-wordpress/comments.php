<?php
/**
 * Área de comentários (usada nos vídeos e nos artigos).
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Não mostra nada se a senha do post for exigida
// Se o post estiver protegido por senha e ela ainda nao foi informada, saimos (return)
// sem mostrar os comentarios, para nao vazar conteudo de um post bloqueado.
if ( post_password_required() ) return;
?>

<div class="epa-comentarios">
    <h3 class="mb-4">
        <i class="fa fa-comments me-2" style="color:#1A77D2;"></i>
        <?php
        // Monta o titulo conforme a quantidade de comentarios (0, 1 ou varios),
        // para o texto ficar no plural/singular correto ("1 comentario" x "5 comentarios").
        $total = get_comments_number(); // pega quantos comentarios o post tem
        if ( $total == 0 )      echo 'Comentários';
        elseif ( $total == 1 )  echo '1 comentário';
        else                    echo esc_html( $total ) . ' comentários'; // esc_html escapa o numero por seguranca
        ?>
    </h3>

    <?php if ( have_comments() ) : // So mostra a lista se existir pelo menos um comentario ?>
        <ol class="epa-lista-comentarios">
            <?php
            // wp_list_comments imprime a lista de comentarios ja formatada pelo WP.
            // 'style' => 'ol' usa lista ordenada; 'avatar_size' define o tamanho da foto;
            // 'short_ping' deixa pingbacks/trackbacks mais curtos.
            wp_list_comments( array(
                'style'       => 'ol',
                'avatar_size' => 44,
                'short_ping'  => true,
            ) );
            ?>
        </ol>

        <?php
        // Paginacao dos comentarios (quando sao muitos e o WP divide em paginas)
        the_comments_pagination( array(
            'prev_text' => '‹ Anteriores',
            'next_text' => 'Próximos ›',
        ) ); ?>
    <?php else : ?>
        <!-- Nenhum comentario ainda: convida o usuario a ser o primeiro -->
        <p class="epa-sem-comentarios">Seja o primeiro a comentar sobre este conteúdo!</p>
    <?php endif; ?>

    <?php
    // Se os comentarios estiverem abertos neste post, mostra o formulario; senao, avisa que estao fechados.
    if ( comments_open() ) {
        // comment_form() gera o formulario de comentario do WP ja com os campos padrao
        // e, importante, com o campo de seguranca (nonce) que protege contra envios falsos (CSRF).
        // Os parametros abaixo so personalizam textos, classes e o campo de texto.
        comment_form( array(
            'title_reply'          => 'Deixe seu comentário',
            'title_reply_before'   => '<h4 class="epa-form-titulo">',
            'title_reply_after'    => '</h4>',
            'label_submit'         => 'Publicar comentário',
            'class_submit'         => 'btn btnDefault py-2 px-4',
            'comment_notes_before' => '<p class="epa-nota-coment">Seu e-mail não será publicado.</p>',
            'comment_field'        => '<div class="mb-3"><label for="comment" class="epa-label-coment">Comentário</label>'
                . '<textarea id="comment" name="comment" class="form-control formDefault" rows="4" required placeholder="Escreva o que achou deste conteúdo..."></textarea></div>',
        ) );
    } else {
        // Comentarios desativados para este conteudo
        echo '<p class="epa-sem-comentarios">Os comentários estão fechados.</p>';
    }
    ?>
</div>
