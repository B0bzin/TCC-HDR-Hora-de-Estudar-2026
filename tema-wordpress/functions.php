<?php
/**
 * Tema Hora de Estudar - Hora de Estudar
 * Funções principais do tema.
 *
 * @package Hora de Estudar
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Segurança: bloqueia acesso direto

// Constantes do tema: definimos uma vez aqui para reutilizar no projeto inteiro.
// EPA_VERSION e usada para "versionar" o CSS/JS (evita o navegador usar cache antigo
// quando atualizamos o tema). EPA_DIR e o caminho fisico da pasta do tema no servidor
// (usado para incluir arquivos PHP com require). EPA_URI e o endereco (URL) da pasta do
// tema (usado para apontar imagens, CSS e JS no navegador).
define( 'EPA_VERSION', '3.2' );
define( 'EPA_DIR', get_template_directory() );
define( 'EPA_URI', get_template_directory_uri() );

/* -------------------------------------------------------------------------
 * 1. Suportes do tema
 * ---------------------------------------------------------------------- */
/**
 * Declara os recursos que o tema suporta.
 * Roda no gancho "after_setup_theme", ou seja, logo depois que o WordPress
 * termina de carregar o tema. E aqui que "ligamos" os recursos nativos do WP.
 */
function epa_theme_support() {
    add_theme_support( 'title-tag' );          // Deixa o WP gerar a tag <title> da pagina automaticamente
    add_theme_support( 'post-thumbnails' );    // Habilita imagem destacada (capa) nos posts/paginas
    add_theme_support( 'automatic-feed-links' ); // Adiciona os links de feed RSS no <head>
    // Pede ao WP para gerar formularios/galerias em HTML5 moderno (em vez de XHTML antigo)
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
    // Habilita o logo personalizavel pelo painel (Aparencia > Personalizar)
    add_theme_support( 'custom-logo', array( 'height' => 90, 'width' => 90, 'flex-height' => true, 'flex-width' => true ) );

    // Registra os locais de menu do tema. A "chave" (principal/rodape) e usada no codigo
    // e o texto a direita e o nome que aparece no painel. __() prepara o texto para traducao.
    register_nav_menus( array(
        'principal' => __( 'Menu Principal', 'epa' ),
        'rodape'    => __( 'Links do Rodapé', 'epa' ),
    ) );

    // Tamanho de imagem para os cards
    // Cria um recorte de imagem proprio (600x400, cortado) para os cards de conteudo,
    // assim o WP gera essa versao ao enviar a imagem e nao precisamos redimensionar na tela.
    add_image_size( 'epa-card', 600, 400, true );
}
// add_action "pendura" nossa funcao no gancho do WP para que ela seja executada no momento certo.
add_action( 'after_setup_theme', 'epa_theme_support' );

/* -------------------------------------------------------------------------
 * 2. Enfileirar estilos e scripts
 * ---------------------------------------------------------------------- */
/**
 * Carrega (enfileira) os estilos CSS e scripts JS do tema.
 * Usamos wp_enqueue_style/script em vez de escrever <link>/<script> na mao
 * porque assim o WordPress controla a ORDEM de carregamento, resolve as
 * dependencias entre arquivos e evita carregar o mesmo arquivo duas vezes.
 */
function epa_assets() {
    // --- Fontes e ícones (CDN) ---
    wp_enqueue_style( 'epa-google-fonts', 'https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Inter:wght@400;600&display=swap', array(), null );
    wp_enqueue_style( 'epa-fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css', array(), '5.10.0' );
    wp_enqueue_style( 'epa-bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css', array(), '1.4.1' );

    // --- CSS local (ordem importa: bootstrap -> style -> animate -> cores) ---
    // O 3o argumento (array) sao as DEPENDENCIAS: o WP so carrega este CSS depois
    // dos listados ali. Assim garantimos que o "style" vem depois do "bootstrap" e
    // nossas "cores" vem por ultimo, sobrescrevendo o que precisar. O 4o argumento
    // (EPA_VERSION) e a versao, que entra na URL (?ver=3.1) para furar o cache.
    wp_enqueue_style( 'epa-bootstrap', EPA_URI . '/assets/css/bootstrap.css', array(), EPA_VERSION );
    wp_enqueue_style( 'epa-animate', EPA_URI . '/assets/lib/animate/animate.min.css', array(), EPA_VERSION );
    wp_enqueue_style( 'epa-style', EPA_URI . '/assets/css/style.css', array( 'epa-bootstrap' ), EPA_VERSION );
    wp_enqueue_style( 'epa-cores', EPA_URI . '/assets/css/epa-cores.css', array( 'epa-style' ), EPA_VERSION );
    // style.css do tema (cabeçalho + ajustes WP)
    // get_stylesheet_uri() aponta para o style.css da raiz do tema (o que tem o cabecalho do tema).
    wp_enqueue_style( 'epa-theme', get_stylesheet_uri(), array( 'epa-cores' ), EPA_VERSION );

    // --- JavaScript ---
    // Usa o jQuery embutido do WordPress
    // Nos scripts, o ultimo argumento "true" manda carregar o arquivo no RODAPE
    // (antes de fechar o <body>), o que deixa a pagina aparecer mais rapido.
    // O array de dependencias (ex.: 'jquery') garante que o jQuery ja esteja pronto antes.
    wp_enqueue_script( 'epa-bootstrap-bundle', 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js', array(), '5.0.0', true );
    wp_enqueue_script( 'epa-wow', EPA_URI . '/assets/lib/wow/wow.min.js', array(), EPA_VERSION, true );
    wp_enqueue_script( 'epa-easing', EPA_URI . '/assets/lib/easing/easing.min.js', array( 'jquery' ), EPA_VERSION, true );
    wp_enqueue_script( 'epa-waypoints', EPA_URI . '/assets/lib/waypoints/waypoints.min.js', array( 'jquery' ), EPA_VERSION, true );
    wp_enqueue_script( 'epa-main', EPA_URI . '/assets/js/main.js', array( 'jquery', 'epa-wow', 'epa-easing' ), EPA_VERSION, true );
    // Acessibilidade — controle de tamanho de fonte (sem dependências)
    wp_enqueue_script( 'epa-acessibilidade', EPA_URI . '/assets/js/acessibilidade.js', array(), EPA_VERSION, true );
}
// "wp_enqueue_scripts" e o gancho oficial para carregar CSS/JS no site publico (front-end).
add_action( 'wp_enqueue_scripts', 'epa_assets' );

/* -------------------------------------------------------------------------
 * 3. Carrega módulos do tema
 * ---------------------------------------------------------------------- */
// Para nao deixar o functions.php gigante, o codigo foi dividido em arquivos
// dentro da pasta /inc. require_once inclui cada arquivo UMA so vez (o "once"
// evita incluir de novo e dar erro de funcao declarada duas vezes).
require_once EPA_DIR . '/inc/tipos-conteudo.php';  // CPTs de Vídeos e Artigos
require_once EPA_DIR . '/inc/formularios.php';      // Contato + Cadastro
require_once EPA_DIR . '/inc/setup-inicial.php';    // Cria páginas/menu/conteúdo na ativação
require_once EPA_DIR . '/inc/helpers.php';          // Funções auxiliares (menu fallback, etc.)
require_once EPA_DIR . '/inc/login.php';            // Personalização da tela de login
require_once EPA_DIR . '/inc/interacoes.php';       // Curtir/Não curtir + comentários dos vídeos e artigos
require_once EPA_DIR . '/inc/conta.php';            // Perfil, calendário, notificações, exclusão da própria conta
require_once EPA_DIR . '/inc/filhos.php';           // Perfis de filhos geridos pelo responsável
require_once EPA_DIR . '/inc/acesso.php';           // Papel assinante, esconder barra e bloquear wp-admin
require_once EPA_DIR . '/inc/sync-tabelas.php';     // Sincroniza tabelas hde_videos/artigos/contas
require_once EPA_DIR . '/inc/admin-usuarios.php';   // Painel de gestão de usuários e comentários (só admin)
require_once EPA_DIR . '/inc/login-popup.php';      // Pop-up de convite ao login ao abrir vídeos e artigos

/* -------------------------------------------------------------------------
 * 4. Ajustes gerais
 * ---------------------------------------------------------------------- */
// Adiciona classe no body para o WP
// add_filter deixa a funcao "interceptar" um valor e devolve-lo modificado.
// Aqui recebemos a lista de classes do <body>, acrescentamos 'epa-site' e devolvemos.
function epa_body_classes( $classes ) {
    $classes[] = 'epa-site'; // adiciona nossa classe sem apagar as que o WP ja colocou
    return $classes;
}
add_filter( 'body_class', 'epa_body_classes' );

// Comprimento do resumo (excerpt)
// Define que o resumo automatico tera no maximo 22 palavras.
function epa_excerpt_length( $length ) { return 22; }
add_filter( 'excerpt_length', 'epa_excerpt_length' );

// Troca o "[...]" padrao do resumo por reticencias (…).
function epa_excerpt_more( $more ) { return '…'; }
add_filter( 'excerpt_more', 'epa_excerpt_more' );

// Faz a busca do site incluir Vídeos, Artigos e Páginas
// pre_get_posts roda ANTES do WP ir ao banco buscar os posts, entao conseguimos
// ajustar a consulta. As 3 condicoes garantem que so mexemos na busca do site
// publico (nao no painel: !is_admin), na consulta PRINCIPAL da pagina
// (is_main_query, para nao afetar listas secundarias) e so quando e uma busca.
function epa_busca_inclui_cpts( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        // Diz a busca para procurar nesses tipos de conteudo (nossos CPTs + paginas e posts)
        $query->set( 'post_type', array( 'epa_video', 'epa_artigo', 'page', 'post' ) );
    }
}
add_action( 'pre_get_posts', 'epa_busca_inclui_cpts' );
