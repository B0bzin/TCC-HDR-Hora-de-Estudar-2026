<?php
/**
 * Cabeçalho do tema — abertura do HTML, spinner e navbar.
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<!DOCTYPE html>
<!-- language_attributes() imprime o idioma do site (ex.: lang="pt-BR"), bom para acessibilidade e SEO -->
<html <?php language_attributes(); ?>>
<head>
    <!-- bloginfo('charset') traz a codificacao configurada no WP (normalmente UTF-8) -->
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <!-- Viewport responsivo: faz o layout se adaptar a celular/tablet -->
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <!-- Icones do site (favicon). esc_url() limpa/valida a URL antes de imprimir, evitando URL quebrada ou maliciosa. O "?v=" forca o navegador a baixar de novo quando mudamos a versao. -->
    <link rel="icon" type="image/png" href="<?php echo esc_url( EPA_URI . '/assets/img/favicon.png?v=' . EPA_VERSION ); ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo esc_url( EPA_URI . '/assets/img/favicon.png?v=' . EPA_VERSION ); ?>">
    <link rel="apple-touch-icon" href="<?php echo esc_url( EPA_URI . '/assets/img/apple-touch-icon.png?v=' . EPA_VERSION ); ?>">
    <!-- preconnect: avisa o navegador para ja abrir conexao com o servidor das fontes, deixando o carregamento mais rapido -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Sem JavaScript, o spinner não deve cobrir o conteúdo -->
    <noscript><style>#spinner{display:none !important;}</style></noscript>
    <!-- wp_head() e OBRIGATORIO: e por aqui que o WP e os plugins injetam CSS, JS e metadados no <head>. Sem ele, os assets enfileirados em functions.php nao aparecem. -->
    <?php wp_head(); ?>
</head>
<!-- body_class() imprime classes uteis no <body> (ex.: pagina atual, logado/deslogado), que usamos no CSS -->
<body <?php body_class(); ?>>
<!-- wp_body_open() e um gancho logo apos abrir o <body>, usado por plugins (ex.: codigos de analytics) -->
<?php wp_body_open(); ?>

<!-- Link para pular a navegação (acessibilidade 2.4.1) -->
<a class="epa-skip-link" href="#conteudo">Pular para o conteúdo</a>

<div class="container-xxl p-0">

    <!-- Spinner: tela de carregamento que cobre a pagina ate o JS escondê-la quando tudo esta pronto. aria-hidden="true" esconde do leitor de tela, pois e so visual. -->
    <div id="spinner" class="show position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center" style="background:#fff; z-index:9999;" aria-hidden="true">
        <div class="spinner-border text-primary" style="width:3rem;height:3rem;" role="status"><span class="sr-only">Carregando...</span></div>
    </div>

    <!-- Cabeçalho / Navbar -->
    <header>
        <!-- Barra de navegacao do Bootstrap. aria-label nomeia a regiao para leitores de tela. -->
        <nav class="menu navbar navbar-expand-xl navbar-light sticky-top px-3 px-xl-4 py-xl-0" aria-label="Navegação principal">
            <!-- Logo que leva a home. home_url('/') monta a URL da pagina inicial do site. -->
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="navbar-brand">
                <!-- bloginfo('name') imprime o nome do site configurado no painel -->
                <span class="m-0 mainTitle"><img class="img_logo" src="<?php echo esc_url( EPA_URI . '/assets/img/hde-penguin.png' ); ?>" alt="Logo Hora de Estudar"><?php bloginfo( 'name' ); ?></span>
            </a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-controls="navbarCollapse" aria-expanded="false" aria-label="Abrir menu de navegação">
                <span class="navbar-toggler-icon"></span>
            </button>
            <!-- Area que "colapsa" no celular (abre/fecha pelo botao acima) -->
            <div class="collapse navbar-collapse" id="navbarCollapse">
                <div class="navbar-nav mx-auto">
                    <!-- Funcao nossa (em /inc/helpers.php) que imprime o Menu Principal cadastrado no painel -->
                    <?php epa_menu_principal(); ?>
                </div>
                <div class="epa-navbar-right">
                    <!-- Formulario de busca. method="get" porque a busca do WP espera os dados na URL (?s=...). action aponta para a home, que o WP redireciona para a pagina de resultados. -->
                    <form class="epa-busca" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <!-- name="s" e o nome que o WP usa para a palavra buscada. esc_attr() escapa o texto para uso seguro dentro de um atributo HTML (impede quebrar o atributo/injetar codigo). get_search_query() reexibe o que foi digitado. -->
                        <input id="epa-busca" type="search" name="s" placeholder="Buscar conteúdo no site" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="Buscar conteúdo no site">
                        <button type="submit" aria-label="Buscar"><i class="fa fa-search" aria-hidden="true"></i></button>
                    </form>
                    <!-- Funcao nossa que mostra "Entrar" ou o link da conta, conforme o usuario estiver logado -->
                    <?php epa_link_conta(); ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Inicio do conteudo principal. O id="conteudo" e o alvo do link "Pular para o conteudo" la em cima. tabindex="-1" permite focar nesse ponto ao pular a navegacao. Esta <main> e fechada no footer.php. -->
    <main id="conteudo" tabindex="-1">
