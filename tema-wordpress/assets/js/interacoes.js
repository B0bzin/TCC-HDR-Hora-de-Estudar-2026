/**
 * Hora de Estudar — Curtir / Não curtir dos vídeos.
 * Um voto por navegador (guardado no localStorage).
 *
 * Este script conversa com o PHP (interacoes.php) por AJAX: ao clicar em um
 * botao, envia o voto pela rede e atualiza os numeros na hora, SEM recarregar
 * a pagina. Assim a experiencia fica mais rapida e fluida.
 */
(function () {
    "use strict";

    // Procura a caixa de votos na pagina. Se ela nao existe, ou se o objeto epaVote
    // (criado pelo PHP com a URL e o nonce) nao chegou, encerra sem fazer nada.
    var caixa = document.querySelector('.epa-votos');
    if ( ! caixa || typeof epaVote === 'undefined' ) return;

    // Pega o ID do video (guardado no HTML em data-post-id) e monta a chave usada
    // no localStorage. A chave inclui o postId para o voto ser por video.
    var postId  = caixa.getAttribute('data-post-id');
    var chave   = 'epa_voto_' + postId;
    // Guarda referencias aos elementos da tela que vamos usar/alterar.
    var btnLike = caixa.querySelector('.epa-voto-like');
    var btnDis  = caixa.querySelector('.epa-voto-dislike');
    var obrig   = caixa.querySelector('.epa-votos-obrigado');

    // Se já votou antes, marca a escolha e bloqueia
    // POR QUE localStorage: ele guarda dados no proprio navegador do usuario.
    // Usamos para lembrar que este navegador ja votou neste video e assim
    // permitir apenas um voto por navegador (um controle simples, sem login).
    var jaVotou = localStorage.getItem(chave);
    if ( jaVotou ) marcarVotado( jaVotou );

    // Deixa a interface no estado "ja votou": desabilita os botoes, destaca a
    // escolha feita e mostra a mensagem de agradecimento.
    function marcarVotado( tipo ) {
        btnLike.disabled = true;
        btnDis.disabled  = true;
        caixa.classList.add('votado');
        if ( tipo === 'like' )    btnLike.classList.add('escolhido');
        if ( tipo === 'dislike' ) btnDis.classList.add('escolhido');
        if ( obrig ) obrig.hidden = false;
    }

    // Envia o voto ao servidor e, se der certo, atualiza a tela e trava novos votos.
    function votar( tipo ) {
        if ( localStorage.getItem(chave) ) return; // já votou

        // Monta os dados do formulario que serao enviados (action, nonce, video e voto).
        // O nonce e o codigo de seguranca que o PHP vai conferir.
        var dados = new URLSearchParams();
        dados.append('action', 'epa_vote');
        dados.append('nonce', epaVote.nonce);
        dados.append('post_id', postId);
        dados.append('vote', tipo);

        // fetch faz a chamada AJAX (um pedido HTTP em segundo plano) ao admin-ajax.php.
        // Enviamos por POST, no formato de formulario.
        fetch( epaVote.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: dados.toString()
        })
        // O primeiro .then converte a resposta em JSON (objeto JavaScript).
        .then(function(r){ return r.json(); })
        // O segundo .then recebe o resultado ja pronto.
        .then(function(res){
            if ( res && res.success ) {
                // Atualiza os numeros na tela com os contadores que o PHP devolveu.
                caixa.querySelector('.epa-like-num').textContent    = res.data.likes;
                caixa.querySelector('.epa-dislike-num').textContent = res.data.dislikes;
                // Marca no navegador que este video ja foi votado (um voto por navegador).
                localStorage.setItem(chave, tipo);
                marcarVotado( tipo );
            }
        })
        // Se houver erro de rede, ignora silenciosamente (nao quebra a pagina).
        .catch(function(){ /* silencioso */ });
    }

    // addEventListener "escuta" o clique em cada botao e chama votar() com o tipo certo.
    // E a forma moderna de reagir a acoes do usuario sem misturar JS dentro do HTML.
    btnLike.addEventListener('click', function(){ votar('like'); });
    btnDis.addEventListener('click',  function(){ votar('dislike'); });
})();
