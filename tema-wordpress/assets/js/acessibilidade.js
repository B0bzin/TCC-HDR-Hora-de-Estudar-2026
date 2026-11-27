/**
 * EPA — Acessibilidade: controle de tamanho de fonte.
 * Ajusta o tamanho base do site e guarda a preferência do usuário.
 *
 * Funciona mudando o tamanho de fonte do elemento <html>; como os tamanhos do
 * site sao em "rem" (relativos ao html), tudo cresce/diminui junto. A escolha
 * fica salva no localStorage para continuar valendo nas proximas visitas.
 */
(function () {
    "use strict";

    var HTML  = document.documentElement;       // o elemento <html> (raiz da pagina)
    var CHAVE = 'epa_font_scale';                // nome usado para salvar no localStorage
    var NIVEIS = [100, 112, 125, 138]; // percentuais do tamanho base

    // Recupera o nível salvo
    // parseInt le o numero guardado; se nao houver valor valido (ou estiver fora
    // da faixa de niveis), volta ao nivel 0 (tamanho padrao).
    var nivel = parseInt(localStorage.getItem(CHAVE), 10);
    if (isNaN(nivel) || nivel < 0 || nivel >= NIVEIS.length) nivel = 0;

    // Aplica imediatamente (evita "piscar" com o tamanho errado)
    // POR QUE aqui no topo (e nao so no DOMContentLoaded): aplicar o tamanho o quanto
    // antes evita o usuario ver a pagina pular do tamanho padrao para o aumentado.
    HTML.style.fontSize = NIVEIS[nivel] + '%';

    // Aplica o nivel atual: muda a fonte, salva a preferencia e atualiza o texto indicador.
    function aplicar() {
        HTML.style.fontSize = NIVEIS[nivel] + '%';
        localStorage.setItem(CHAVE, nivel);
        var ind = document.querySelector('.epa-acess-nivel');
        if (ind) {
            // Mostra "Tamanho padrão" no nivel 0 ou, nos demais, quanto aumentou (+12%, etc.).
            ind.textContent = (nivel === 0) ? 'Tamanho padrão' : '+' + (NIVEIS[nivel] - 100) + '%';
        }
    }

    // Sobe um nivel (sem passar do maior), desce um nivel (sem passar de 0) ou volta ao padrao.
    function aumentar() { if (nivel < NIVEIS.length - 1) { nivel++; aplicar(); } }
    function diminuir() { if (nivel > 0)                 { nivel--; aplicar(); } }
    function resetar()  { nivel = 0; aplicar(); }

    // POR QUE DOMContentLoaded: so procuramos os botoes depois que o HTML terminou de
    // carregar; antes disso eles ainda nao existiriam na pagina.
    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.querySelector('.epa-acess-toggle');
        var painel = document.querySelector('.epa-acess-painel');

        if (toggle && painel) {
            // Botao redondo: abre/fecha o painel de acessibilidade.
            toggle.addEventListener('click', function () {
                var aberto = painel.classList.toggle('aberto'); // toggle devolve true se ficou aberto
                toggle.setAttribute('aria-expanded', aberto ? 'true' : 'false');
            });
            // Fecha ao clicar fora
            document.addEventListener('click', function (e) {
                if (!e.target.closest('.epa-acessibilidade')) {
                    painel.classList.remove('aberto');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Liga cada botao do painel a sua acao (aumentar, diminuir, resetar).
        var bMais  = document.querySelector('.epa-acess-mais');
        var bMenos = document.querySelector('.epa-acess-menos');
        var bReset = document.querySelector('.epa-acess-reset');
        if (bMais)  bMais.addEventListener('click', aumentar);
        if (bMenos) bMenos.addEventListener('click', diminuir);
        if (bReset) bReset.addEventListener('click', resetar);

        aplicar(); // atualiza o indicador de nível
    });
})();
