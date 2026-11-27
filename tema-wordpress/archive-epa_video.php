<?php
/**
 * Listagem de Vídeos (arquivo do CPT epa_video).
 * Com barra de pesquisa + filtro por área (multisseleção) no topo.
 * @package Hora de Estudar
 */
// Impede acesso direto ao arquivo fora do WordPress.
if ( ! defined( 'ABSPATH' ) ) exit;
// Carrega o cabecalho do tema. Este e o template de listagem (archive) do CPT epa_video.
get_header();

// Cores de fundo alternadas para os placeholders (vídeos sem capa)
// Lista de pares cor de fundo/cor do icone; o loop usa o indice % 3 para revezar as 3 opcoes.
$fundos = array(
    array( 'bg' => '#E3F2FD', 'cor' => '#1A77D2' ),
    array( 'bg' => '#E8F5E9', 'cor' => '#2E7D32' ),
    array( 'bg' => '#FFF9C4', 'cor' => '#F5A623' ),
);

// Cor de cada área (categoria). A ordem define a ordem dos botões.
// Chave = slug da area (epa_area); valor = cor do botao de filtro. A ordem aqui vira a ordem dos botoes na tela.
$areas_cores = array(
    'educacao-formal'            => '#1565C0',
    'educacao-social'            => '#2E7D32',
    'educacao-digital'           => '#E65100',
    'praticas-de-estudo'         => '#6A1B9A',
    'atividades-complementares'  => '#AD1457',
    'autocontrole-e-resiliencia' => '#00695C',
);

// Matérias de Educação Formal (filtro por assunto). Cada item: [rótulo, cor].
// A lista vem de epa_materias() (inc/tipos-conteudo.php), a mesma usada na caixa de edicao do video:
// assim o filtro e o painel nunca ficam com listas diferentes.
$materias_cores = epa_materias();
?>

<style>
/* Estilos so desta pagina: aparencia da barra de busca e dos botoes de filtro de video. */
.epa-filtro-barra { max-width: 1000px; margin: 0 auto 2.5rem; }
.epa-busca-wrap { position: relative; margin-bottom: 1.1rem; }
.epa-busca-wrap .epa-busca-icone { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #1A77D2; }
#epa-busca-videos { width: 100%; padding: 14px 18px 14px 46px; border: 2px solid #CFE0F5; border-radius: 30px; font-size: 1rem; font-family: inherit; outline: none; transition: border-color .2s, box-shadow .2s; }
#epa-busca-videos:focus { border-color: #1A77D2; box-shadow: 0 0 0 3px rgba(26,119,210,.15); }
.epa-filtro-botoes { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
.epa-filtro-btn, .epa-filtro-todas { --c: #546E7A; cursor: pointer; border: 2px solid var(--c); color: var(--c); background: #fff; border-radius: 30px; padding: 8px 18px; font-size: .92rem; font-weight: 700; font-family: inherit; line-height: 1.2; transition: background .15s, color .15s, box-shadow .15s; }
.epa-filtro-btn:hover, .epa-filtro-todas:hover { background: var(--c); color: #fff; }
.epa-filtro-btn.ativo, .epa-filtro-todas.ativo { background: var(--c); color: #fff; box-shadow: 0 3px 8px rgba(0,0,0,.18); }
.epa-filtro-btn .epa-check { display: none; margin-right: 6px; }
.epa-filtro-btn.ativo .epa-check { display: inline; }
.epa-filtro-sub { text-align: center; margin: 1.3rem 0 .6rem; font-size: .8rem; font-weight: 700; color: #546E7A; text-transform: uppercase; letter-spacing: .5px; }
#epa-sem-resultado { display: none; }
.epa-video-item .article-tag { display: inline-block; border-radius: 20px; padding: 3px 12px; font-size: .78rem; font-weight: 700; }
</style>

<!-- Hero -->
<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-8">
            <div class="detail-box">
                <h1>Biblioteca de Vídeos</h1>
                <p>Conteúdos educativos selecionados para pais e responsáveis: rápidos, práticos e baseados em pedagogia moderna.</p>
            </div>
        </div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center mx-auto mb-4" style="max-width:800px;">
            <h2 class="mb-3 h1">Aprenda com especialistas em educação</h2>
            <p>Nossa biblioteca reúne vídeos sobre alfabetização, matemática, desenvolvimento emocional, rotinas de estudo e muito mais. Todo o conteúdo é gratuito e pensado para ser assistido em família.</p>
        </div>

        <!-- Barra de pesquisa + filtros por área -->
        <div class="epa-filtro-barra">
            <div class="epa-busca-wrap">
                <i class="fa fa-search epa-busca-icone" aria-hidden="true"></i>
                <label for="epa-busca-videos" class="visually-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);">Buscar vídeos</label>
                <input type="text" id="epa-busca-videos" placeholder="Buscar um vídeo pelo nome ou assunto..." autocomplete="off">
            </div>
            <div class="epa-filtro-botoes" role="group" aria-label="Filtrar vídeos por área">
                <button type="button" id="epa-filtro-todas" class="epa-filtro-todas ativo">Todas as áreas</button>
                <?php
                // foreach cria um botao de filtro para cada area da lista $areas_cores.
                foreach ( $areas_cores as $slug => $cor ) :
                    // Busca o termo real da taxonomia pelo slug (para pegar o nome certo cadastrado no painel).
                    $termo = get_term_by( 'slug', $slug, 'epa_area' );
                    // Se a area nao existir no banco, "continue" pula para a proxima e nao cria botao quebrado.
                    if ( ! $termo || is_wp_error( $termo ) ) continue; ?>
                    <!-- data-area guarda o slug: e lido pelo JavaScript la embaixo para saber quais videos mostrar. -->
                    <button type="button" class="epa-filtro-btn" data-area="<?php echo esc_attr( $slug ); ?>" style="--c:<?php echo esc_attr( $cor ); ?>;" aria-pressed="false">
                        <i class="fa fa-check epa-check" aria-hidden="true"></i><?php echo esc_html( $termo->name ); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="epa-filtro-sub">Filtrar por matéria (Educação Formal)</div>
            <div class="epa-filtro-botoes" role="group" aria-label="Filtrar vídeos por matéria">
                <?php
                // Um botao para cada materia. O prefixo "mat-" no data-area separa materia de area no filtro JS.
                foreach ( $materias_cores as $chave => $mc ) : ?>
                    <button type="button" class="epa-filtro-btn" data-area="mat-<?php echo esc_attr( $chave ); ?>" style="--c:<?php echo esc_attr( $mc[1] ); ?>;" aria-pressed="false">
                        <i class="fa fa-check epa-check" aria-hidden="true"></i><?php echo esc_html( $mc[0] ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        // WP_Query faz uma consulta personalizada ao banco. Usamos aqui (em vez do loop padrao) porque
        // queremos TODOS os videos de uma vez (posts_per_page = -1) para o filtro funcionar no navegador,
        // ordenados pela data (orderby) do mais novo para o mais antigo (order DESC).
        $q = new WP_Query( array(
            'post_type'      => 'epa_video',   // so videos (CPT epa_video)
            'posts_per_page' => -1,            // -1 = sem limite, traz todos
            'orderby'        => 'date',        // ordena pela data de publicacao
            'order'          => 'DESC',        // DESC = decrescente (mais recentes primeiro)
        ) );
        ?>

        <div class="row g-4" id="epa-lista-videos">
            <?php
            // Como e uma consulta propria ($q), usamos $q->have_posts() e $q->the_post() (e nao as funcoes sem $q).
            if ( $q->have_posts() ) : $i = 0; ?>
                <?php while ( $q->have_posts() ) : $q->the_post();
                    // Escolhe o par de cores do placeholder revezando entre as 3 opcoes ($i % 3 da 0, 1, 2, 0, 1, 2...).
                    $f = $fundos[ $i % 3 ];
                    // Areas (epa_area) deste video. $slugs vai juntar os apelidos para o filtro do navegador.
                    $termos = get_the_terms( get_the_ID(), 'epa_area' );
                    $slugs  = array();
                    $tag    = 'Vídeo';      // etiqueta padrao se o video nao tiver area
                    $cor_tag = '#546E7A';   // cor padrao da etiqueta
                    if ( $termos && ! is_wp_error( $termos ) ) {
                        // Guarda o slug de cada area para o atributo data-areas.
                        foreach ( $termos as $t ) { $slugs[] = $t->slug; }
                        $tag     = $termos[0]->name; // usa a primeira area como etiqueta visivel
                        // Pega a cor da area; isset() evita erro caso aquela area nao esteja na lista de cores.
                        $cor_tag = isset( $areas_cores[ $termos[0]->slug ] ) ? $areas_cores[ $termos[0]->slug ] : '#546E7A';
                    }
                    // get_post_meta() le o campo personalizado _epa_materia (a materia escolhida para o video).
                    $materia = get_post_meta( get_the_ID(), '_epa_materia', true );
                    if ( $materia && isset( $materias_cores[ $materia ] ) ) {
                        // Se tem materia, acrescenta "mat-<materia>" aos filtros e troca a etiqueta/cor pela da materia.
                        $slugs[] = 'mat-' . $materia;
                        $tag     = $materias_cores[ $materia ][0];
                        $cor_tag = $materias_cores[ $materia ][1];
                    }
                    // implode() junta os slugs num unico texto separado por espaco; esc_attr() prepara para ir no atributo HTML.
                    $data_areas = esc_attr( implode( ' ', $slugs ) );
                    // Texto de busca (titulo + resumo) sem tags HTML, guardado em data-nome para o filtro JS pesquisar.
                    $data_nome  = esc_attr( wp_strip_all_tags( get_the_title() . ' ' . get_the_excerpt() ) );
                ?>
                <!-- data-areas e data-nome ja foram escapados acima com esc_attr; o JS usa esses atributos para filtrar. -->
                <div class="col-lg-4 col-md-6 epa-video-item" data-areas="<?php echo $data_areas; ?>" data-nome="<?php echo $data_nome; ?>">
                    <div class="video-card h-100">
                        <?php // epa_video_thumb_url() (funcao do tema) devolve a URL da capa do video, ou vazio se nao houver.
                        $cover = epa_video_thumb_url( get_the_ID() ); ?>
                        <!-- Se tem capa, adiciona a classe "tem-capa"; se nao, aplica a cor de fundo do placeholder. -->
                        <a href="<?php the_permalink(); ?>" class="d-block epa-video-thumb<?php echo $cover ? ' tem-capa' : ''; ?>"<?php echo $cover ? '' : ' style="background:' . esc_attr( $f['bg'] ) . ';"'; ?>>
                            <?php if ( $cover ) : // tem capa: mostra a imagem com o botao de play por cima ?>
                                <!-- loading="lazy" so carrega a imagem quando ela chega perto da tela (pagina mais leve). -->
                                <img src="<?php echo esc_url( $cover ); ?>" alt="Capa do vídeo <?php the_title_attribute(); ?>" loading="lazy">
                                <span class="epa-play-overlay"><i class="fa fa-play" aria-hidden="true"></i></span>
                            <?php else : // sem capa: mostra so um icone de play colorido ?>
                                <i class="fa fa-play-circle fa-4x" style="color:<?php echo esc_attr( $f['cor'] ); ?>;opacity:0.6;"></i>
                            <?php endif; ?>
                        </a>
                        <div class="p-4">
                            <span class="article-tag" style="background:<?php echo esc_attr( $cor_tag ); ?>;color:#fff;"><?php echo esc_html( $tag ); ?></span>
                            <h5 class="mt-2 mb-2" style="color:#0D4E93;"><?php the_title(); ?></h5>
                            <p style="font-size:0.9rem;"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
                            <a href="<?php the_permalink(); ?>" class="btn btnDefault px-3 py-2 mt-2"><i class="fa fa-play me-2"></i>Assistir</a>
                        </div>
                    </div>
                </div>
                <?php
                $i++;              // avanca o contador de cores
                endwhile;
                // wp_reset_postdata() devolve o controle para a consulta principal do WordPress.
                // E obrigatorio depois de um WP_Query proprio, senao funcoes como the_title() param de funcionar no resto da pagina.
                wp_reset_postdata(); ?>
            <?php else : // nenhum video cadastrado ainda ?>
                <div class="col-12 text-center">
                    <p>Ainda não há vídeos publicados. Adicione vídeos pelo painel em <strong>Vídeos → Adicionar novo</strong>.</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="epa-sem-resultado" class="text-center py-5">
            <i class="fa fa-video-slash fa-3x mb-3" style="color:#B0BEC5;"></i>
            <p style="color:#566F7B;">Nenhum vídeo encontrado com esses filtros. Tente outra palavra ou selecione outra área.</p>
        </div>
    </div>
</div>

<!-- CTA registro -->
<div class="container-xxl py-5 background_secondary">
    <div class="container text-center">
        <h2 class="mb-3">Quer receber novos vídeos toda semana?</h2>
        <p class="mb-4">Registre-se gratuitamente e receba notificações sobre novos conteúdos diretamente no seu e-mail.</p>
        <a class="btn btnDefault py-3 px-5" href="<?php echo esc_url( epa_url_pagina( 'registrar' ) ); ?>">Criar conta grátis</a>
    </div>
</div>

<script>
// Filtro de videos que roda no navegador (sem recarregar a pagina): mostra/esconde os cards ja carregados.
// Envolvido numa funcao anonima (IIFE) para as variaveis nao vazarem para o resto do site.
(function () {
    // Guarda referencias dos elementos da pagina que o script vai usar.
    var busca    = document.getElementById('epa-busca-videos');
    var botoes   = Array.prototype.slice.call(document.querySelectorAll('.epa-filtro-btn'));
    var btnTodas = document.getElementById('epa-filtro-todas');
    var cards    = Array.prototype.slice.call(document.querySelectorAll('.epa-video-item'));
    var vazio    = document.getElementById('epa-sem-resultado');

    // Deixa o texto minusculo e sem acentos, para a busca encontrar "matematica" mesmo digitando "Matemática".
    function normaliza(s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }
    // Retorna a lista de filtros (slugs) dos botoes que estao marcados como "ativo".
    function areasAtivas() {
        return botoes.filter(function (b) { return b.classList.contains('ativo'); })
                     .map(function (b) { return b.getAttribute('data-area'); });
    }
    // Funcao central: decide quais cards aparecem conforme o texto buscado e os filtros marcados.
    function filtrar() {
        var termo = normaliza(busca ? busca.value.trim() : '');
        var sel   = areasAtivas();
        var visiveis = 0;
        // Percorre todos os cards e verifica se cada um passa nos dois criterios (area e texto).
        cards.forEach(function (card) {
            var areas = (card.getAttribute('data-areas') || '').split(' ');
            var texto = normaliza(card.getAttribute('data-nome'));
            // okArea: passa se nenhum filtro esta marcado, ou se o card tem alguma das areas selecionadas.
            var okArea  = sel.length === 0 || sel.some(function (a) { return areas.indexOf(a) !== -1; });
            // okTexto: passa se a busca esta vazia, ou se o texto do card contem o que foi digitado.
            var okTexto = termo === '' || texto.indexOf(termo) !== -1;
            var mostrar = okArea && okTexto;
            // style.display '' volta ao padrao (visivel); 'none' esconde.
            card.style.display = mostrar ? '' : 'none';
            if (mostrar) visiveis++;
        });
        // Mostra o aviso "nenhum video encontrado" so quando nada passou no filtro.
        if (vazio) vazio.style.display = visiveis === 0 ? 'block' : 'none';
        // O botao "Todas as areas" fica ativo quando nenhum filtro especifico esta marcado.
        if (btnTodas) btnTodas.classList.toggle('ativo', sel.length === 0);
    }
    // Clicar num botao de filtro liga/desliga ele e refaz a filtragem.
    botoes.forEach(function (b) {
        b.addEventListener('click', function () {
            b.classList.toggle('ativo');
            b.setAttribute('aria-pressed', b.classList.contains('ativo') ? 'true' : 'false');
            filtrar();
        });
    });
    // Clicar em "Todas as areas" desmarca todos os filtros e mostra tudo.
    if (btnTodas) {
        btnTodas.addEventListener('click', function () {
            botoes.forEach(function (b) { b.classList.remove('ativo'); b.setAttribute('aria-pressed', 'false'); });
            filtrar();
        });
    }
    // A cada tecla digitada na busca, refiltra na hora.
    if (busca) busca.addEventListener('input', filtrar);
    // Chamada inicial: garante o estado correto assim que a pagina abre.
    filtrar();
})();
</script>

<?php get_footer(); // carrega o rodape do tema (footer.php) ?>
