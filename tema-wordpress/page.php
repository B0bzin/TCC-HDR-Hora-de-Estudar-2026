<?php
/**
 * Template padrão de páginas.
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// Este template e usado pelo WP automaticamente para exibir PAGINAS (Paginas do painel), por isso o nome page.php.
get_header();
?>
<!-- Faixa de titulo com o nome da pagina -->
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9">
            <div class="detail-box">
                <!-- the_title() imprime o titulo da pagina atual -->
                <h1><?php the_title(); ?></h1>
            </div>
        </div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="col-lg-8 mx-auto epa-conteudo">
            <?php
            // The Loop: numa Pagina normalmente ha so um item, mas mantemos o laco por padrao do WP.
            // the_content() imprime o conteudo editado no painel (ja com o HTML tratado pelo WP).
            while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
        </div>
    </div>
</div>
<?php
// Inclui o rodape e fecha o HTML
get_footer(); ?>
