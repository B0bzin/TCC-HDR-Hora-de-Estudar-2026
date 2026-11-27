/**
 * Pop-up de convite ao login (ver inc/login-popup.php).
 *
 * O que este script faz:
 *  - intercepta o clique em qualquer link que leve a UM video ou UM artigo (ex.: /videos/nome-do-video/)
 *    e abre o pop-up em vez de ir direto;
 *  - se a pessoa chegou na pagina de um video/artigo (link compartilhado, busca), abre o pop-up ao carregar;
 *  - "Entrar" leva para o login e, depois dele, devolve a pessoa ao conteudo que ela queria ver;
 *  - "Continuar sem entrar" (modo suave) segue para o conteudo.
 *
 * O pop-up aparece SEMPRE que um visitante sem login vai ver um conteudo. A unica excecao e
 * tecnica: quando a pessoa clica em "Continuar sem entrar" na lista, a pagina do conteudo que abre
 * em seguida nao repete o pop-up (seria a mesma pergunta duas vezes no mesmo clique).
 *
 * Os dados (URLs e modo) chegam pelo objeto epaLoginPopup, impresso pelo PHP com wp_localize_script.
 */
(function () {
    'use strict';
    var cfg = window.epaLoginPopup;
    var el  = document.getElementById('epaLoginPopup');
    if (!cfg || !el || !window.bootstrap || !window.bootstrap.Modal) return;

    var CHAVE       = 'epaLoginPopupPular';         // "pule o pop-up uma vez, nesta URL"
    var obrigatorio = (cfg.modo === 'obrigatorio');
    var destino     = '';                           // para onde a pessoa queria ir

    // sessionStorage pode nao existir (modo privado, bloqueio de dados): por isso o try/catch.
    function marcarPular(url) { try { sessionStorage.setItem(CHAVE, url); } catch (e) { /* sem memoria: tudo bem */ } }
    function devePularAgora() {
        try {
            var v = sessionStorage.getItem(CHAVE);
            sessionStorage.removeItem(CHAVE);           // vale uma unica vez
            return v === window.location.href;
        } catch (e) { return false; }
    }

    // No modo obrigatorio o fundo nao fecha o pop-up e o Esc tambem nao.
    var modal = new bootstrap.Modal(el, { backdrop: obrigatorio ? 'static' : true, keyboard: !obrigatorio });

    var btnEntrar    = el.querySelector('.epa-login-popup-entrar');
    var btnContinuar = el.querySelector('.epa-login-popup-continuar');

    // E o link de UM conteudo? Comeca com a base (/videos/ ou /artigos/), tem algo depois dela
    // e esse algo nao e uma pagina da lista (?busca, #ancora, page/2/).
    function ehConteudo(href) {
        if (!href) return false;
        var bases = [cfg.baseVideos, cfg.baseArtigos];
        for (var i = 0; i < bases.length; i++) {
            var base = bases[i];
            if (base && href.indexOf(base) === 0) {
                var resto = href.slice(base.length);
                return resto !== '' && resto.charAt(0) !== '?' && resto.charAt(0) !== '#' && resto.indexOf('page/') !== 0;
            }
        }
        return false;
    }

    function abrir(url) {
        destino = url || window.location.href;
        // Depois do login, o WordPress volta para o endereco informado em redirect_to.
        btnEntrar.href = cfg.login + (cfg.login.indexOf('?') > -1 ? '&' : '?') + 'redirect_to=' + encodeURIComponent(destino);
        modal.show();
    }

    // Segue para o conteudo sem repetir a pergunta na pagina que vai abrir.
    function seguir() {
        if (destino && destino !== window.location.href) {
            marcarPular(destino);
            window.location.href = destino;
        }
    }

    // 1) Clique em um cartao de video/artigo (qualquer link da pagina que leve a um conteudo).
    document.addEventListener('click', function (ev) {
        if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
        var a = ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!a || a.target === '_blank' || !ehConteudo(a.href)) return;
        ev.preventDefault();
        abrir(a.href);
    }, true);

    // 3) "Continuar sem entrar": fecha e segue para o conteudo.
    if (btnContinuar) {
        btnContinuar.addEventListener('click', function () { modal.hide(); });
    }

    // O botao flutuante do VLibras e desenhado numa camada propria e passaria por cima do pop-up;
    // enquanto o pop-up esta aberto ele fica escondido, e volta ao fechar.
    // Feito por uma classe no <body> + CSS (login-popup.css), porque o VLibras cria seus elementos
    // depois que este script roda: a regra de CSS vale para o que ainda vai aparecer.
    function vlibras(mostrar) {
        document.body.classList.toggle('epa-login-popup-aberto', !mostrar);
    }
    el.addEventListener('show.bs.modal', function () { vlibras(false); });

    // Fechar pelo X, pelo fundo, pelo Esc ou por "Continuar sem entrar" leva ao conteudo (modo suave).
    el.addEventListener('hidden.bs.modal', function () {
        vlibras(true);
        if (obrigatorio) return;
        seguir();
    });

    // 2) Chegou na pagina de um video ou artigo (fica por ultimo: os listeners acima ja precisam existir).
    // wp_localize_script entrega tudo como texto: "0" seria verdadeiro, por isso a comparacao explicita.
    if (String(cfg.abrirAgora) === '1' && !devePularAgora()) {
        abrir(window.location.href);
    }
})();
