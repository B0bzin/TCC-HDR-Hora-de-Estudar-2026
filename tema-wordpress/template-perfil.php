<?php
/**
 * Template Name: Hora de Estudar - Meu Perfil
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Carrega o cabecalho padrao do tema (abertura do HTML, menu, estilos).
// Esta pagina mostra e edita o perfil do usuario; ela se adapta se o perfil ativo for do responsavel ou de um filho.
get_header();
?>

<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9"><div class="detail-box">
            <h1>Meu Perfil</h1>
            <p>Personalize sua foto, seu apelido e suas informações.</p>
        </div></div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
        <div class="col-lg-8 mx-auto">
        <!-- Portao de acesso (if/else): o perfil e uma area privada.
             Se o usuario NAO estiver logado, mostramos so o convite para entrar/criar conta;
             o conteudo real do perfil fica no else, garantindo que so quem esta logado o veja. -->
        <?php if ( ! is_user_logged_in() ) : ?>
            <div class="register-section text-center">
                <i class="fa fa-user-lock fa-3x mb-3" style="color:#1A77D2;"></i>
                <h2 class="mb-3">Faça login para acessar seu perfil</h2>
                <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( wp_login_url( epa_url_pagina( 'meu-perfil' ) ) ); ?>">Entrar</a>
                <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( epa_url_pagina( 'registrar' ) ); ?>" style="background:#2E7D32 !important;border-color:#2E7D32 !important;">Criar conta</a>
            </div>
        <?php else :
            // Usuario esta logado: preparamos os dados que a pagina vai usar.
            $u        = wp_get_current_user(); // objeto com os dados do usuario logado (o responsavel que fez login)
            // hde_perfil_ativo() diz qual perfil esta "em uso" agora (o do responsavel ou o de um filho).
            // function_exists() e uma protecao: so chamamos a funcao se ela existir, evitando erro fatal caso o plugin/arquivo nao esteja carregado.
            $perfil   = function_exists( 'hde_perfil_ativo' ) ? hde_perfil_ativo() : null;
            // $eh_filho vira true somente quando existe perfil ativo E o tipo dele e 'filho'.
            $eh_filho = ( $perfil && $perfil['tipo'] === 'filho' );
            // So buscamos os dados do filho se o perfil ativo for de filho (evita trabalho desnecessario).
            $filho    = ( $eh_filho && function_exists( 'hde_get_filho' ) ) ? hde_get_filho( $u->ID, $perfil['id'] ) : null;
            // Seguranca: se por algum motivo o filho nao foi encontrado, voltamos a tratar como perfil do responsavel.
            if ( $eh_filho && ! $filho ) $eh_filho = false;

            // Avisos de resultado: ao salvar, o usuario volta com ?perfil=ok (sucesso) ou ?perfil=<outro> (erro).
            if ( isset( $_GET['perfil'] ) && $_GET['perfil'] === 'ok' ) : ?>
                <div class="epa-notice epa-notice-success"><i class="fa fa-check-circle me-2"></i>Perfil atualizado com sucesso!</div>
            <?php elseif ( isset( $_GET['perfil'] ) ) : ?>
                <div class="epa-notice epa-notice-error"><i class="fa fa-exclamation-circle me-2"></i>Não foi possível salvar. Tente novamente.</div>
            <?php endif;

            // Avisos da exclusao de conta: o processamento (inc/conta.php) volta para ca com ?conta=<codigo>
            // quando algo impede a exclusao. Cada codigo vira uma mensagem clara para a pessoa.
            $avisos_conta = array(
                'confirme' => 'Para excluir a conta, marque a caixa de confirmação.',
                'admin'    => 'Contas de administrador não podem ser excluídas por aqui. Use o painel do WordPress.',
                'erro'     => 'Não foi possível excluir a conta. Tente novamente.',
            );
            if ( isset( $_GET['conta'] ) && isset( $avisos_conta[ $_GET['conta'] ] ) ) : ?>
                <div class="epa-notice epa-notice-error"><i class="fa fa-exclamation-circle me-2"></i><?php echo esc_html( $avisos_conta[ $_GET['conta'] ] ); ?></div>
            <?php endif; ?>

            <?php
            // Decisao de qual formulario mostrar:
            // se o perfil ativo for de um filho, exibimos o formulario de edicao DA CRIANCA;
            // senao (else, mais abaixo), exibimos o formulario de edicao do RESPONSAVEL.
            if ( $eh_filho ) :
                $foto_filho = hde_filho_foto_url( $filho ); // monta a URL da foto do filho (ou uma imagem padrao) ?>
            <!-- PERFIL DE UMA CRIANÇA (perfil ativo) -->
            <div class="register-section">
                <div class="epa-perfil-topo">
                    <!-- esc_url() sanitiza o endereco da imagem antes de colocar no src. -->
                    <img class="epa-perfil-foto" src="<?php echo esc_url( $foto_filho ); ?>" alt="Foto do perfil">
                    <div>
                        <h2 class="mb-0"><?php echo esc_html( $filho['nome'] ); ?></h2>
                        <p style="color:#566F7B;margin:0;"><i class="fa fa-child me-2"></i>Perfil de criança, gerenciado por <?php echo esc_html( $u->display_name ); ?></p>
                    </div>
                </div>

                <hr>

                <!-- Formulario de edicao do filho.
                     enctype="multipart/form-data" e obrigatorio aqui porque o formulario ENVIA ARQUIVO (a foto); sem isso o upload nao chega ao servidor.
                     method="post" porque estamos alterando dados. -->
                <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data">
                    <!-- Qual rotina do tema vai tratar o envio (hook admin_post_hde_editar_filho). -->
                    <input type="hidden" name="action" value="hde_editar_filho">
                    <!-- Qual filho esta sendo editado; esc_attr() escapa o valor por estar dentro de um atributo HTML. -->
                    <input type="hidden" name="fid" value="<?php echo esc_attr( $filho['id'] ); ?>">
                    <!-- Nonce contra CSRF: garante que o envio veio deste formulario, e nao de um site forjado. -->
                    <?php wp_nonce_field( 'hde_edit_filho', 'hde_edit_filho_nonce' ); ?>

                    <div class="mb-3">
                        <label class="epa-label-coment" for="foto">Foto do perfil</label>
                        <input type="file" id="foto" name="foto" accept="image/*" class="form-control formDefault">
                        <p class="epa-nota-coment">JPG, PNG, GIF ou WEBP. Deixe em branco para manter a atual.</p>
                    </div>
                    <!-- Nos campos abaixo, value="..." ja vem preenchido com os dados atuais do filho.
                         esc_attr() escapa esses valores porque estao DENTRO de um atributo HTML (value); assim aspas no texto nao quebram a tag. -->
                    <div class="row g-3">
                        <div class="col-sm-8">
                            <label class="epa-label-coment" for="nome">Nome</label>
                            <input type="text" id="nome" name="nome" class="form-control formDefault" value="<?php echo esc_attr( $filho['nome'] ); ?>" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="epa-label-coment" for="idade">Idade</label>
                            <input type="number" id="idade" name="idade" class="form-control formDefault" value="<?php echo esc_attr( $filho['idade'] ); ?>" min="1" max="18">
                        </div>
                    </div>
                    <div class="row g-3 mt-0">
                        <!-- O operador "?? ''" (null coalescing) evita aviso de erro: se a chave 'serie' nao existir, usa texto vazio no lugar. -->
                        <div class="col-sm-6">
                            <label class="epa-label-coment" for="serie">Série / ano escolar</label>
                            <input type="text" id="serie" name="serie" class="form-control formDefault" value="<?php echo esc_attr( $filho['serie'] ?? '' ); ?>" placeholder="Ex: 3º ano">
                        </div>
                        <div class="col-sm-6">
                            <label class="epa-label-coment" for="escola">Escola</label>
                            <input type="text" id="escola" name="escola" class="form-control formDefault" value="<?php echo esc_attr( $filho['escola'] ?? '' ); ?>" placeholder="Nome da escola">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btnDefault py-2 px-4"><i class="fa fa-save me-2"></i>&nbsp;Salvar meu perfil</button>
                        <a href="<?php echo esc_url( epa_url_pagina( 'meu-calendario' ) ); ?>" class="btn btnDefault py-2 px-4" style="background:#2E7D32 !important;border-color:#2E7D32 !important;"><i class="fa fa-calendar me-2"></i>&nbsp;Meu Calendário</a>
                        <a href="<?php echo esc_url( epa_url_pagina( 'quem-esta-usando' ) ); ?>" class="btn btnDefault py-2 px-4" style="background:#F5A623 !important;border-color:#F5A623 !important;"><i class="fa fa-users me-2"></i>&nbsp;Trocar de perfil</a>
                    </div>
                </form>
            </div>

            <?php else : ?>
            <!-- PERFIL DO RESPONSÁVEL (perfil ativo nao e de filho) -->
            <div class="register-section">
                <div class="epa-perfil-topo">
                    <!-- epa_avatar_url() devolve a URL da foto do responsavel; esc_url() a sanitiza. -->
                    <img class="epa-perfil-foto" src="<?php echo esc_url( epa_avatar_url( $u->ID ) ); ?>" alt="Foto de perfil">
                    <div>
                        <!-- esc_html() escapa nome e e-mail antes de imprimir (protecao contra XSS). -->
                        <h2 class="mb-0"><?php echo esc_html( $u->display_name ); ?></h2>
                        <p style="color:#566F7B;margin:0;"><i class="fa fa-envelope me-2"></i><?php echo esc_html( $u->user_email ); ?></p>
                    </div>
                </div>

                <hr>

                <!-- Formulario de edicao do responsavel. Tambem usa enctype="multipart/form-data" porque permite enviar a foto de perfil. -->
                <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data">
                    <!-- action que identifica a rotina de tratamento (hook admin_post_epa_perfil). -->
                    <input type="hidden" name="action" value="epa_perfil">
                    <!-- Nonce de seguranca (CSRF) proprio deste formulario. -->
                    <?php wp_nonce_field( 'epa_perfil', 'epa_perfil_nonce' ); ?>

                    <div class="mb-3">
                        <label class="epa-label-coment" for="epa_foto">Foto de perfil</label>
                        <input type="file" id="epa_foto" name="epa_foto" accept="image/*" class="form-control formDefault">
                        <p class="epa-nota-coment">JPG, PNG, GIF ou WEBP. Deixe em branco para manter a atual.</p>
                    </div>
                    <div class="mb-3">
                        <label class="epa-label-coment" for="epa_apelido">Apelido (como você aparece no site)</label>
                        <input type="text" id="epa_apelido" name="epa_apelido" class="form-control formDefault" value="<?php echo esc_attr( $u->display_name ); ?>" placeholder="Ex: Pai do Lucas">
                    </div>
                    <div class="mb-3">
                        <label class="epa-label-coment" for="epa_nome">Nome</label>
                        <input type="text" id="epa_nome" name="epa_nome" class="form-control formDefault" value="<?php echo esc_attr( $u->first_name ); ?>" placeholder="Seu nome">
                    </div>
                    <div class="mb-4">
                        <label class="epa-label-coment" for="epa_bio">Sobre você</label>
                        <!-- esc_textarea() e a versao de escape propria para texto dentro de <textarea>, preservando quebras de linha com seguranca. -->
                        <textarea id="epa_bio" name="epa_bio" class="form-control formDefault" rows="3" placeholder="Conte um pouco sobre você..."><?php echo esc_textarea( $u->description ); ?></textarea>
                    </div>
                    <button type="submit" class="btn btnDefault py-2 px-4">Salvar alterações</button>
                    <a href="<?php echo esc_url( epa_url_pagina( 'meu-calendario' ) ); ?>" class="btn btnDefault py-2 px-4" style="background:#2E7D32 !important;border-color:#2E7D32 !important;"><i class="fa fa-calendar me-2"></i>&nbsp;Meu Calendário</a>
                    <a href="<?php echo esc_url( epa_url_pagina( 'meus-filhos' ) ); ?>" class="btn btnDefault py-2 px-4" style="background:#F5A623 !important;border-color:#F5A623 !important;"><i class="fa fa-child me-2"></i>&nbsp;Meus Filhos</a>
                </form>
            </div>

            <?php
            // EXCLUIR A PROPRIA CONTA (direito do titular dos dados, conforme a LGPD).
            // So aparece para contas comuns: administradores nao se excluem por aqui (mesma regra do painel
            // de gestao), para o site nunca ficar sem administrador por um clique acidental.
            if ( ! current_user_can( 'manage_options' ) ) : ?>
            <div class="register-section mt-4" style="border:2px solid #FFCDD2;background:#FFF8F8;">
                <h2 class="h4 mb-2" style="color:#C62828;"><i class="fa fa-user-times me-2" aria-hidden="true"></i>Excluir minha conta</h2>
                <p style="color:#546E7A;">Ao excluir a conta, apagamos de forma definitiva o seu cadastro, os perfis dos seus filhos, o histórico, o calendário e os comentários que você publicou. Essa ação não pode ser desfeita.</p>
                <!-- Formulario POST para o admin-post.php, tratado pela funcao hde_excluir_conta (inc/conta.php). -->
                <form class="hde-form-excluir-conta" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
                    <input type="hidden" name="action" value="hde_excluir_conta">
                    <!-- Nonce contra CSRF: so o proprio formulario consegue gerar este codigo. -->
                    <?php wp_nonce_field( 'hde_excluir_conta', 'hde_excluir_conta_nonce' ); ?>
                    <div class="form-check mb-3">
                        <!-- A caixa precisa ser marcada: evita exclusao por clique acidental (o servidor confere de novo). -->
                        <input class="form-check-input" type="checkbox" id="hde_confirmo" name="hde_confirmo" value="1">
                        <label class="form-check-label" for="hde_confirmo">Entendi que a exclusão é definitiva e quero excluir minha conta.</label>
                    </div>
                    <button type="submit" class="btn btnDefault py-2 px-4" style="background:#C62828 !important;border-color:#C62828 !important;"><i class="fa fa-trash me-2" aria-hidden="true"></i>Excluir minha conta</button>
                </form>
            </div>
            <?php endif; // fim da zona de exclusao (so para contas comuns) ?>
            <?php endif; // fecha o if/else que escolhe entre perfil de filho e perfil do responsavel ?>
        <?php endif; // fecha o if/else do is_user_logged_in() ?>
        </div>
    </div>
</div>

<?php
// Rodape padrao do tema (fechamento do HTML e scripts finais).
get_footer();
?>
