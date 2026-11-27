/**
 * Hora de Estudar — interações da conta.
 * - Abre/fecha o painel de notificações (sininho).
 * - Botão demonstrativo "Entrar com o Google".
 */
(function () {
    "use strict";

    // --- Notificações ---
    // Pega o botao do sininho e o painel que ele abre/fecha.
    var btn = document.querySelector('.epa-notif-btn');
    var painel = document.querySelector('.epa-notif-painel');
    if ( btn && painel ) {
        // Clique no sininho: alterna entre mostrar e esconder o painel.
        btn.addEventListener('click', function (e) {
            e.stopPropagation(); // impede que este clique seja captado pelo "clicar fora" abaixo
            var aberto = painel.hidden;          // estava escondido?
            painel.hidden = ! aberto;            // inverte: se estava escondido, mostra
            // aria-expanded informa leitores de tela se o painel esta aberto (acessibilidade).
            btn.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        });
        // Clique em qualquer lugar fora do bloco de notificacoes: fecha o painel.
        document.addEventListener('click', function (e) {
            // closest sobe pelos "pais" do elemento clicado; se nao achar .epa-notif,
            // o clique foi fora e devemos fechar.
            if ( ! e.target.closest('.epa-notif') ) {
                painel.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // --- Botão demonstrativo do Google ---
    // querySelectorAll pega TODOS os botoes "Entrar com o Google" da pagina, e o
    // forEach percorre cada um para ligar o mesmo comportamento a todos eles.
    document.querySelectorAll('.epa-google-btn').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.preventDefault(); // nao segue o link: apenas mostra o aviso abaixo
            alert('Login com Google: demonstração.\n\nEsta é uma demonstração visual para o TCC. A integração real com o Google exige credenciais do Google Cloud.');
        });
    });
})();

/* Excluir minha conta: pede uma confirmacao extra (janela do navegador) antes de enviar o formulario.
   A caixa "entendi que e definitivo" continua sendo conferida no servidor (inc/conta.php). */
(function () {
    "use strict";
    var form = document.querySelector('.hde-form-excluir-conta');
    if ( ! form ) return; // a secao so existe na pagina Meu Perfil de contas comuns
    form.addEventListener('submit', function (e) {
        var caixa = form.querySelector('#hde_confirmo');
        if ( caixa && ! caixa.checked ) {
            e.preventDefault(); // nao envia: a pessoa precisa marcar a caixa primeiro
            alert('Marque a caixa de confirmação para excluir a conta.');
            return;
        }
        if ( ! confirm('Tem certeza? A conta, os perfis dos filhos, o histórico e os comentários serão apagados para sempre.') ) {
            e.preventDefault(); // a pessoa desistiu na janela de confirmacao
        }
    });
})();
