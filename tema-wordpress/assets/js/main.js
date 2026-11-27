/*
 * Hora de Estudar - main.js
 * Comportamentos gerais do tema que rodam em todas as paginas:
 * animacoes de entrada, spinner inicial, sombra da navbar ao rolar,
 * botao "voltar ao topo" e o botao de pausar/reproduzir o carrossel.
 *
 * O arquivo e uma IIFE (funcao que se executa sozinha) recebendo o jQuery
 * como $. Isso mantem as variaveis isoladas, sem "vazar" para o resto da pagina.
 * "use strict" ativa o modo rigoroso do JavaScript, que ajuda a pegar erros.
 */
(function ($) {
    "use strict";

    // Inicia as animações WOW.js
    // (so inicia se a biblioteca WOW existir; evita erro caso ela nao tenha carregado)
    if (typeof WOW !== 'undefined') {
        new WOW().init();
    }

    // Spinner de carregamento
    // Esconde o indicador de "carregando" assim que a pagina esta pronta.
    var spinner = function () {
        setTimeout(function () {
            if ($('#spinner').length > 0) {
                $('#spinner').removeClass('show');
            }
        }, 1);
    };
    spinner();

    // Navbar fixa com sombra ao rolar
    // A cada rolagem da pagina, se ja descemos mais de 300px, adiciona uma sombra
    // na barra fixa (classe shadow-sm); senao, remove. Da sensacao de "flutuar".
    $(window).scroll(function () {
        if ($(this).scrollTop() > 300) {
            $('.sticky-top').addClass('shadow-sm');
        } else {
            $('.sticky-top').removeClass('shadow-sm');
        }
    });

    // Botão "voltar ao topo"
    // Mostra o botao (fadeIn) depois de rolar 300px e o esconde (fadeOut) perto do topo.
    $(window).scroll(function () {
        if ($(this).scrollTop() > 300) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    // Ao clicar, rola suavemente de volta ao topo (scrollTop 0) em 1,5s.
    $('.back-to-top').click(function () {
        // Usa a animacao 'easeInOutExpo' se o plugin de easing existir; senao, 'swing' (padrao).
        var temEasing = $.easing && $.easing.easeInOutExpo;
        $('html, body').animate({ scrollTop: 0 }, 1500, temEasing ? 'easeInOutExpo' : 'swing');
        return false; // impede o comportamento padrao do link (nao pula pela URL)
    });

    // Botão de pausar/reproduzir o carrossel (acessibilidade — WCAG 2.2.2)
    // POR QUE existe: a regra de acessibilidade WCAG 2.2.2 exige um jeito de pausar
    // conteudo que se move sozinho. Este botao liga/desliga a troca automatica de slides.
    var btnPause = document.querySelector('.epa-carousel-pause');
    var carouselEl = document.getElementById('customCarousel1');
    // So configura se o botao, o carrossel e a biblioteca Bootstrap existirem na pagina.
    if (btnPause && carouselEl && window.bootstrap) {
        // getInstance + new: compatível com Bootstrap 5.0 (getOrCreateInstance só existe no 5.1+)
        // Reaproveita a instancia do carrossel se ja houver uma; senao, cria uma nova.
        var carousel = bootstrap.Carousel.getInstance(carouselEl) || new bootstrap.Carousel(carouselEl);
        var rodando = true; // guarda o estado atual: true = passando os slides
        btnPause.addEventListener('click', function () {
            if (rodando) {
                // Estava rodando -> pausa e troca o icone/rotulo para "reproduzir".
                carousel.pause();
                btnPause.innerHTML = '<i class="fa fa-play" aria-hidden="true"></i>';
                btnPause.setAttribute('aria-label', 'Reproduzir troca automática de slides');
            } else {
                // Estava pausado -> volta a girar e troca o icone/rotulo para "pausar".
                carousel.cycle();
                btnPause.innerHTML = '<i class="fa fa-pause" aria-hidden="true"></i>';
                btnPause.setAttribute('aria-label', 'Pausar troca automática de slides');
            }
            rodando = !rodando; // inverte o estado para o proximo clique
        });
    }

})(jQuery);
