<?php
/**
 * Template padrão (fallback) — usado quando não há template mais específico.
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// get_header() inclui o header.php (abertura do HTML + navbar). Todo template de pagina chama isso no inicio.
get_header();
?>
<!-- Faixa de titulo no topo -->
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-8">
            <div class="detail-box">
                <!-- wp_get_document_title() devolve o titulo da pagina atual; esc_html() escapa para exibir com seguranca -->
                <h1><?php echo esc_html( wp_get_document_title() ); ?></h1>
            </div>
        </div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="col-lg-8 mx-auto">
            <?php
            // "The Loop" (o Laco do WordPress): o padrao do WP para listar conteudo.
            // if ( have_posts() ) verifica se a consulta trouxe algum post;
            // o while ( have_posts() ) repete uma vez para CADA post encontrado;
            // the_post() avanca para o proximo e prepara as funcoes the_title(), the_permalink() etc.
            if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
                <div class="article-card">
                    <!-- the_permalink() imprime o link do post; the_title() imprime o titulo -->
                    <h4 style="color:#0D4E93;"><a href="<?php the_permalink(); ?>" style="color:#0D4E93;text-decoration:none;"><?php the_title(); ?></a></h4>
                    <!-- Resumo cortado em 40 palavras. wp_trim_words corta e esc_html escapa o texto para exibir com seguranca. -->
                    <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 40 ) ); ?></p>
                    <a href="<?php the_permalink(); ?>" class="btn btnDefault px-4 py-2">Ler mais <i class="fa fa-arrow-right ms-2"></i></a>
                </div>
            <?php endwhile;
                // Depois de listar todos, mostra a paginacao (links anterior/proximo e numeros das paginas)
                the_posts_pagination( array( 'mid_size' => 2, 'prev_text' => '‹', 'next_text' => '›' ) );
            else : ?>
                <!-- Mensagem exibida quando a consulta nao trouxe nenhum post -->
                <p class="text-center">Nenhum conteúdo encontrado.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
// get_footer() inclui o footer.php (rodape + scripts + fechamento do HTML)
get_footer(); ?>
