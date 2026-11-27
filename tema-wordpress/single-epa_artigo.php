<?php
/**
 * Página individual de um Artigo.
 * @package Hora de Estudar
 */
// Impede acesso direto ao arquivo fora do WordPress.
if ( ! defined( 'ABSPATH' ) ) exit;
// Carrega o cabecalho. Este template mostra UM artigo aberto (regra de nomes: single-{tipo}.php).
get_header();
?>

<!-- Hero do artigo: etiqueta da area + titulo. -->
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9">
            <div class="detail-box">
                <?php
                // Pega as areas (epa_area) do artigo atual. is_wp_error() garante que so seguimos se nao houve erro.
                $cats = get_the_terms( get_the_ID(), 'epa_area' ); if ( $cats && ! is_wp_error( $cats ) ) : ?>
                    <!-- Mostra a primeira area como etiqueta; esc_html por ser texto do banco. -->
                    <span class="article-tag" style="background:#FFF9C4;"><?php echo esc_html( $cats[0]->name ); ?></span>
                <?php endif; ?>
                <h1 class="mt-2"><?php the_title(); ?></h1>
            </div>
        </div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8 mx-auto">
                <?php
                // Loop do WordPress: aqui roda uma vez, para o artigo que foi aberto.
                while ( have_posts() ) : the_post(); ?>
                    <?php if ( has_post_thumbnail() ) : // so exibe se o artigo tiver imagem destacada ?>
                        <!-- the_post_thumbnail() imprime a imagem destacada no tamanho "large". -->
                        <div class="mb-4"><?php the_post_thumbnail( 'large', array( 'class' => 'img-fluid rounded w-100' ) ); ?></div>
                    <?php endif; ?>
                    <div class="article-card epa-conteudo">
                        <!-- the_content() imprime o texto completo do artigo (ja formatado pelo editor). -->
                        <?php the_content(); ?>
                    </div>
                    <p class="mt-3" style="font-size:0.85rem;color:#546E7A;">
                        <!-- Data de publicacao do artigo. -->
                        <i class="fa fa-calendar me-1"></i><?php echo esc_html( get_the_date() ); ?>
                    </p>

                    <?php // Comentários
                    // comments_template() carrega a mesma area de comentarios dos videos (arquivo comments.php),
                    // para os responsaveis trocarem experiencias tambem nos artigos.
                    comments_template(); ?>
                <?php endwhile; ?>

                <!-- Botao para voltar a listagem de artigos (link do arquivo do CPT epa_artigo). -->
                <div class="mt-4">
                    <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( get_post_type_archive_link( 'epa_artigo' ) ); ?>"><i class="fa fa-arrow-left me-2"></i>Voltar aos artigos</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); // carrega o rodape do tema (footer.php) ?>
