<?php
/**
 * Resultados de busca — pesquisa em Vídeos, Artigos e Páginas.
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
// $wp_query e a consulta principal do WP (a busca atual). O "global" da acesso a ela aqui.
// found_posts guarda quantos resultados a busca encontrou no total.
global $wp_query;
$total = $wp_query->found_posts;
?>
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9">
            <div class="detail-box">
                <h1>Resultados da busca</h1>
                <!-- Mostra quantos resultados e o termo buscado. esc_html() escapa tanto o numero quanto o texto digitado pelo usuario, impedindo que alguem injete HTML/JS pela caixa de busca (XSS). -->
                <p><?php echo esc_html( $total ); ?> resultado(s) para <strong>&ldquo;<?php echo esc_html( get_search_query() ); ?>&rdquo;</strong></p>
            </div>
        </div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="col-lg-8 mx-auto">
            <?php
            // The Loop: percorre cada resultado da busca (ver explicacao do laco no index.php).
            if ( have_posts() ) : while ( have_posts() ) : the_post();
                $tipo = get_post_type(); // descobre o tipo do item atual (video, artigo, pagina...)
                // Define um rotulo amigavel conforme o tipo. O "? :" e um if curto (operador ternario):
                // se for epa_video mostra "Video"; senao, se for epa_artigo mostra "Artigo"; senao "Pagina".
                $rotulo = $tipo === 'epa_video' ? 'Vídeo' : ( $tipo === 'epa_artigo' ? 'Artigo' : 'Página' );
            ?>
                <?php
                // Se o item for um video E a funcao de thumb existir, pega a URL da capa; senao, deixa vazio.
                // function_exists() evita erro caso o modulo que cria essa funcao nao esteja carregado.
                $cover = ( $tipo === 'epa_video' && function_exists( 'epa_video_thumb_url' ) ) ? epa_video_thumb_url( get_the_ID() ) : ''; ?>
                <!-- Card do resultado. Se houver capa, acrescenta a classe "com-capa" (if curto no meio do HTML). -->
                <div class="article-card epa-busca-item<?php echo $cover ? ' com-capa' : ''; ?>">
                    <?php if ( $cover ) : // So monta a area de capa quando existe imagem ?>
                        <a href="<?php the_permalink(); ?>" class="epa-busca-capa">
                            <!-- esc_url() valida a URL da imagem; loading="lazy" adia o carregamento ate a imagem chegar perto da tela -->
                            <img src="<?php echo esc_url( $cover ); ?>" alt="Capa do vídeo" loading="lazy">
                            <span class="epa-play-overlay"><i class="fa fa-play" aria-hidden="true"></i></span>
                        </a>
                    <?php endif; ?>
                    <div class="epa-busca-corpo">
                        <!-- Etiqueta com o tipo do conteudo (Video/Artigo/Pagina) -->
                        <span class="article-tag"><?php echo esc_html( $rotulo ); ?></span>
                        <h4 style="color:#0D4E93;margin-top:8px;"><a href="<?php the_permalink(); ?>" style="color:#0D4E93;text-decoration:none;"><?php the_title(); ?></a></h4>
                        <!-- Resumo em ate 35 palavras: usa o resumo se existir; se nao, usa o conteudo sem tags HTML (wp_strip_all_tags). esc_html escapa o resultado por seguranca. -->
                        <p><?php echo esc_html( wp_trim_words( get_the_excerpt() ? get_the_excerpt() : wp_strip_all_tags( get_the_content() ), 35 ) ); ?></p>
                        <a href="<?php the_permalink(); ?>" class="btn btnDefault px-4 py-2">Abrir <i class="fa fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            <?php endwhile;
                // Paginacao dos resultados quando a busca retorna muitos itens
                the_posts_pagination( array( 'mid_size' => 2, 'prev_text' => '‹', 'next_text' => '›' ) );
            else : ?>
                <!-- Estado vazio: nenhuma correspondencia encontrada para o termo buscado -->
                <div class="text-center">
                    <i class="fa fa-search fa-3x mb-3" style="color:#B3C9E8;"></i>
                    <p>Nenhum conteúdo encontrado para essa busca. Tente outras palavras.</p>
                    <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( home_url( '/' ) ); ?>">Voltar ao início</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php get_footer(); ?>
