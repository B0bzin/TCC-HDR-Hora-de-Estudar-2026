<?php
/**
 * Página de uma Área (taxonomia epa_area) — mostra os Vídeos e os Artigos
 * daquela área juntos, em seções separadas.
 * @package Hora de Estudar
 */
// Impede acesso direto ao arquivo fora do WordPress.
if ( ! defined( 'ABSPATH' ) ) exit;
// Carrega o cabecalho. Este template e usado nas paginas de cada area (taxonomia epa_area).
get_header();

// get_queried_object() devolve o termo (a area) que o visitante abriu; usamos term_id e name dele mais abaixo.
$termo = get_queried_object();

// Vídeos da área
// Duas consultas WP_Query separadas porque queremos listar videos E artigos daquela area em secoes diferentes.
// tax_query filtra os posts pela taxonomia epa_area, pegando so os que pertencem a esta area (term_id do $termo).
$videos = new WP_Query( array(
    'post_type'      => 'epa_video',
    'posts_per_page' => -1, // traz todos os videos da area
    'tax_query'      => array( array( 'taxonomy' => 'epa_area', 'field' => 'term_id', 'terms' => $termo->term_id ) ),
) );
// Artigos da área
$artigos = new WP_Query( array(
    'post_type'      => 'epa_artigo',
    'posts_per_page' => -1, // traz todos os artigos da area
    'tax_query'      => array( array( 'taxonomy' => 'epa_area', 'field' => 'term_id', 'terms' => $termo->term_id ) ),
) );

// Pares de cores de fundo para os placeholders de video sem capa (revezados com indice % 3).
$fundos = array(
    array( 'bg' => '#E3F2FD', 'cor' => '#1A77D2' ),
    array( 'bg' => '#E8F5E9', 'cor' => '#2E7D32' ),
    array( 'bg' => '#FFF3D6', 'cor' => '#F5A623' ),
);
?>

<!-- Hero da área -->
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9">
            <div class="detail-box">
                <!-- Nome da area, escapado com esc_html por vir do banco de dados. -->
                <h1><?php echo esc_html( $termo->name ); ?></h1>
                <?php if ( $termo->description ) : // se a area tem descricao cadastrada, mostra ela ?>
                    <p><?php echo esc_html( $termo->description ); ?></p>
                <?php else : // senao, mostra um texto padrao com o nome da area ?>
                    <p>Vídeos e artigos selecionados sobre <?php echo esc_html( $termo->name ); ?>.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- VÍDEOS da área -->
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:700px;">
            <h2 class="mb-3 h1"><i class="fa fa-play-circle me-2" style="color:#F5A623;"></i>Vídeos</h2>
            <p>Conteúdos em vídeo sobre <?php echo esc_html( $termo->name ); ?>.</p>
        </div>

        <?php
        // Usa $videos->have_posts() porque estamos na consulta propria dos videos (nao na principal).
        if ( $videos->have_posts() ) : ?>
            <div class="row g-4">
                <?php $i = 0; while ( $videos->have_posts() ) : $videos->the_post();
                    $f = $fundos[ $i % 3 ]; // revezamento de cores do placeholder ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="video-card h-100">
                            <?php // epa_video_thumb_url(): URL da capa do video, ou vazio se nao tiver.
                            $cover = epa_video_thumb_url( get_the_ID() ); ?>
                            <a href="<?php the_permalink(); ?>" class="d-block epa-video-thumb<?php echo $cover ? ' tem-capa' : ''; ?>"<?php echo $cover ? '' : ' style="background:' . esc_attr( $f['bg'] ) . ';"'; ?>>
                                <?php if ( $cover ) : ?>
                                    <img src="<?php echo esc_url( $cover ); ?>" alt="Capa do vídeo <?php the_title_attribute(); ?>" loading="lazy">
                                    <span class="epa-play-overlay"><i class="fa fa-play" aria-hidden="true"></i></span>
                                <?php else : ?><i class="fa fa-play-circle fa-4x" style="color:<?php echo esc_attr( $f['cor'] ); ?>;opacity:0.6;"></i><?php endif; ?>
                            </a>
                            <div class="p-4">
                                <h5 class="mt-2 mb-2" style="color:#0D4E93;"><?php the_title(); ?></h5>
                                <p style="font-size:0.9rem;"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
                                <a href="<?php the_permalink(); ?>" class="btn btnDefault px-3 py-2 mt-2"><i class="fa fa-play me-2"></i>Assistir</a>
                            </div>
                        </div>
                    </div>
                <?php
                $i++; endwhile;
                // wp_reset_postdata() e obrigatorio apos um WP_Query proprio, para nao atrapalhar a consulta dos artigos abaixo.
                wp_reset_postdata(); ?>
            </div>
        <?php else : // area sem videos ?>
            <p class="text-center">Ainda não há vídeos nesta área.</p>
        <?php endif; ?>
    </div>
</div>

<!-- ARTIGOS da área -->
<div class="container-xxl py-5 background_secondary">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:700px;">
            <h2 class="mb-3 h1"><i class="fa fa-book-open me-2" style="color:#2E7D32;"></i>Artigos</h2>
            <p>Leituras sobre <?php echo esc_html( $termo->name ); ?>.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-8 mx-auto">
                <?php
                // Segunda consulta propria: os artigos desta area.
                if ( $artigos->have_posts() ) : ?>
                    <?php while ( $artigos->have_posts() ) : $artigos->the_post(); ?>
                        <div class="article-card">
                            <h4 style="color:#0D4E93;margin-top:8px;"><a href="<?php the_permalink(); ?>" style="color:#0D4E93;text-decoration:none;"><?php the_title(); ?></a></h4>
                            <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 38 ) ); ?></p>
                            <a href="<?php the_permalink(); ?>" class="btn btnDefault px-4 py-2">Ler artigo <i class="fa fa-arrow-right ms-2"></i></a>
                        </div>
                    <?php endwhile; wp_reset_postdata(); // restaura a consulta principal depois de listar os artigos ?>
                <?php else : // area sem artigos ?>
                    <p class="text-center">Ainda não há artigos nesta área.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Atalhos para ver a listagem completa de videos e de artigos (fora do filtro de area). -->
<div class="container pb-5 text-center">
    <a class="btn btnDefault py-2 px-4 me-2" href="<?php echo esc_url( get_post_type_archive_link( 'epa_video' ) ); ?>">Todos os vídeos</a>
    <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( get_post_type_archive_link( 'epa_artigo' ) ); ?>">Todos os artigos</a>
</div>

<?php get_footer(); // carrega o rodape do tema (footer.php) ?>
