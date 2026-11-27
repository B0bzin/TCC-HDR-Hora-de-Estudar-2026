<?php
/**
 * Template Name: Hora de Estudar - Meu Calendário
 * Calendário pessoal do usuário, com link para o Google Agenda.
 * @package Hora de Estudar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Carrega o cabecalho padrao do tema.
// Esta pagina desenha um calendario mensal, lista os eventos do mes e permite criar/remover eventos e manda-los ao Google Agenda.
get_header();
?>

<section class="slider_section">
    <div class="container py-5">
        <div class="col-md-9"><div class="detail-box">
            <h1>Meu Calendário</h1>
            <p>Organize seus estudos: adicione datas importantes e leve-as para o Google Agenda.</p>
        </div></div>
    </div>
</section>

<div class="container-xxl py-5">
    <div class="container">
    <!-- Portao de acesso: o calendario e pessoal, entao sem login mostramos apenas o convite para entrar. -->
    <?php if ( ! is_user_logged_in() ) : ?>
        <div class="col-lg-8 mx-auto">
            <div class="register-section text-center">
                <i class="fa fa-calendar-alt fa-3x mb-3" style="color:#1A77D2;"></i>
                <h2 class="mb-3">Faça login para usar seu calendário</h2>
                <a class="btn btnDefault py-2 px-4" href="<?php echo esc_url( wp_login_url( epa_url_pagina( 'meu-calendario' ) ) ); ?>">Entrar</a>
            </div>
        </div>
    <?php else :
        $user_id = get_current_user_id(); // ID do responsavel logado
        // Perfil ativo (para filtrar o calendário por filho)
        // function_exists() protege contra erro fatal: so chamamos a funcao se ela existir.
        $hde_filhos_cal  = function_exists( 'hde_get_filhos' ) ? hde_get_filhos( $user_id ) : array(); // filhos do responsavel (para o seletor do formulario)
        $hde_perfil_cal  = function_exists( 'hde_perfil_ativo' ) ? hde_perfil_ativo() : null;            // qual perfil esta em uso agora
        // Se o perfil ativo for de um filho, guardamos o id dele; senao, string vazia (sem filtro).
        $hde_filho_ativo = ( $hde_perfil_cal && $hde_perfil_cal['tipo'] === 'filho' ) ? $hde_perfil_cal['id'] : '';
        // Mês exibido
        // Lemos o mes da URL (?mes=AAAA-MM). O preg_match com /^\d{4}-\d{2}$/ VALIDA o formato (4 digitos, hifen, 2 digitos):
        // isso impede que um valor estranho vindo da URL seja usado direto; se nao bater, caimos no mes atual date('Y-m').
        $mes = ( isset( $_GET['mes'] ) && preg_match( '/^\d{4}-\d{2}$/', $_GET['mes'] ) ) ? $_GET['mes'] : date( 'Y-m' );
        $primeiro   = strtotime( $mes . '-01' );          // timestamp do dia 1 do mes (base para os calculos)
        $dias_mes   = (int) date( 't', $primeiro );         // quantos dias o mes tem (28 a 31); "t" faz esse trabalho
        $inicio_sem = (int) date( 'w', $primeiro );         // em que dia da semana o mes comeca (0=Dom ... 6=Sab) -> quantas celulas vazias por antes
        $mes_ant    = date( 'Y-m', strtotime( $mes . '-01 -1 month' ) ); // mes anterior (para o botao "<")
        $mes_prox   = date( 'Y-m', strtotime( $mes . '-01 +1 month' ) ); // proximo mes (para o botao ">")
        // Array dos nomes dos meses em portugues; a chave 1 e Janeiro, 2 Fevereiro... usado para montar o titulo.
        $meses_pt = array( 1=>'Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro' );
        $nome_mes = $meses_pt[ (int) date( 'n', $primeiro ) ] . ' de ' . date( 'Y', $primeiro ); // ex.: "Novembro de 2026"

        // Eventos do mês, agrupados por dia
        $eventos = epa_eventos_usuario( $user_id, $mes ); // busca os eventos deste usuario no mes escolhido
        // Filtra pelo filho ativo (mantém também os eventos gerais)
        // Se estamos vendo o perfil de um filho, escondemos eventos de OUTROS filhos, mas mantemos os gerais.
        if ( $hde_filho_ativo ) {
            // array_filter() mantem no array so os itens em que a funcao retorna true; a closure decide item a item.
            // "use ( $hde_filho_ativo )" leva a variavel de fora para dentro da funcao anonima.
            $eventos = array_values( array_filter( $eventos, function ( $ev ) use ( $hde_filho_ativo ) {
                $ef = get_post_meta( $ev->ID, '_hde_filho', true ); // a qual filho o evento pertence ('' = geral)
                return ( $ef === '' || $ef === $hde_filho_ativo );  // mantem se for geral OU se for do filho ativo
            } ) ); // array_values() reindexa as chaves depois do filtro (0,1,2...)
        }
        // Agrupa os eventos por dia do mes, para o calendario saber quais dias tem "bolinha".
        $por_dia = array();
        foreach ( $eventos as $ev ) {
            $d = get_post_meta( $ev->ID, '_epa_data', true );   // data do evento no formato AAAA-MM-DD
            // substr($d, 8, 2) pega os 2 caracteres do DIA (posicao 8); (int) vira numero para usar como chave.
            // O [] no final "empilha" o evento na lista daquele dia (varios eventos no mesmo dia).
            $por_dia[ (int) substr( $d, 8, 2 ) ][] = $ev;
        }
        $hoje = date( 'Y-m-d' );                 // data de hoje, para destacar o dia atual no calendario
        $url_cal = epa_url_pagina( 'meu-calendario' ); // URL desta propria pagina (usada nos links de navegacao)

        // Avisos de resultado: ao criar/remover evento, o usuario volta com ?evento=ok / removido / (erro).
        if ( isset( $_GET['evento'] ) ) {
            if ( $_GET['evento'] === 'ok' )        echo '<div class="epa-notice epa-notice-success"><i class="fa fa-check-circle me-2"></i>Evento adicionado!</div>';
            elseif ( $_GET['evento'] === 'removido' ) echo '<div class="epa-notice epa-notice-success"><i class="fa fa-trash me-2"></i>Evento removido.</div>';
            else echo '<div class="epa-notice epa-notice-error"><i class="fa fa-exclamation-circle me-2"></i>Informe um título e uma data válidos.</div>';
        }
        ?>
        <?php if ( $hde_filho_ativo && $hde_perfil_cal ) : ?>
            <div class="epa-notice" style="background:#E3F2FD;border-left:4px solid #1A77D2;"><i class="fa fa-child me-2"></i>Exibindo o calendário de <strong><?php echo esc_html( $hde_perfil_cal['nome'] ); ?></strong> (mais os eventos gerais).</div>
        <?php endif; ?>
        <div class="row g-5">
            <!-- Calendário -->
            <div class="col-lg-8">
                <div class="epa-cal">
                    <!-- Topo do calendario: setas de navegacao entre meses e o nome do mes.
                         add_query_arg() reescreve a URL trocando so o parametro "mes" (anterior/proximo), mantendo o resto. -->
                    <div class="epa-cal-topo">
                        <a class="epa-cal-nav" href="<?php echo esc_url( add_query_arg( 'mes', $mes_ant, $url_cal ) ); ?>" aria-label="Mês anterior"><i class="fa fa-chevron-left"></i></a>
                        <strong class="epa-cal-mes"><?php echo esc_html( $nome_mes ); ?></strong>
                        <a class="epa-cal-nav" href="<?php echo esc_url( add_query_arg( 'mes', $mes_prox, $url_cal ) ); ?>" aria-label="Próximo mês"><i class="fa fa-chevron-right"></i></a>
                    </div>
                    <table class="epa-cal-grade">
                        <thead><tr>
                            <!-- Cabecalho com os dias da semana: foreach percorre a lista e imprime um <th> para cada um. -->
                            <?php foreach ( array('Dom','Seg','Ter','Qua','Qui','Sex','Sáb') as $ds ) echo '<th>' . $ds . '</th>'; ?>
                        </tr></thead>
                        <tbody><tr>
                        <?php
                        // 1) Celulas VAZIAS antes do dia 1: se o mes comeca numa quarta, por exemplo, precisamos pular Dom/Seg/Ter.
                        // Usamos "for" porque sabemos exatamente quantas repeticoes (de 0 ate $inicio_sem).
                        for ( $i = 0; $i < $inicio_sem; $i++ ) echo '<td class="vazio"></td>';
                        $col = $inicio_sem; // conta em qual coluna da semana estamos (para quebrar a linha a cada 7)
                        // 2) "for" que desenha os dias do mes, do dia 1 ate o ultimo ($dias_mes). Contagem conhecida -> for e a escolha natural.
                        for ( $dia = 1; $dia <= $dias_mes; $dia++ ) {
                            $data_dia = sprintf( '%s-%02d', $mes, $dia ); // monta AAAA-MM-DD (%02d forca 2 digitos, ex.: 05)
                            $classe = 'epa-dia';
                            if ( $data_dia === $hoje )         $classe .= ' hoje';       // marca visualmente o dia de hoje
                            if ( isset( $por_dia[ $dia ] ) )   $classe .= ' tem-evento'; // dia que tem evento ganha destaque
                            echo '<td class="' . $classe . '">';
                            echo '<span class="epa-num">' . $dia . '</span>';
                            // Se existe algum evento neste dia, desenha a "bolinha"; o title mostra a quantidade ao passar o mouse.
                            if ( isset( $por_dia[ $dia ] ) ) {
                                echo '<span class="epa-marca" title="' . count( $por_dia[ $dia ] ) . ' evento(s)"></span>';
                            }
                            echo '</td>';
                            $col++;
                            // A cada 7 colunas preenchidas, fecha a linha e abre outra (nova semana) - menos no ultimo dia.
                            // "% 7 === 0" e o resto da divisao por 7: so da zero quando completamos uma semana inteira.
                            if ( $col % 7 === 0 && $dia < $dias_mes ) echo '</tr><tr>';
                        }
                        // 3) Celulas VAZIAS depois do ultimo dia, ate completar a ultima semana (deixa a tabela alinhada).
                        // "while" aqui porque nao sabemos de antemao quantas faltam: repetimos ate $col ser multiplo de 7.
                        while ( $col % 7 !== 0 ) { echo '<td class="vazio"></td>'; $col++; }
                        ?>
                        </tr></tbody>
                    </table>
                    <p class="epa-cal-legenda"><span class="epa-marca"></span> dia com evento &nbsp;·&nbsp; <span class="epa-hoje-leg"></span> hoje</p>
                </div>

                <!-- Lista de eventos do mês -->
                <div id="lista" class="mt-4">
                    <h3 class="mb-3">Eventos de <?php echo esc_html( $nome_mes ); ?></h3>
                    <!-- Se ha eventos, o foreach monta um cartao para cada um; senao (else, la embaixo), mostra um aviso. -->
                    <?php if ( $eventos ) : foreach ( $eventos as $ev ) :
                        $d = get_post_meta( $ev->ID, '_epa_data', true ); // data do evento (AAAA-MM-DD)
                        $h = get_post_meta( $ev->ID, '_epa_hora', true ); // horario (pode estar vazio)
                        // Monta o link que abre o Google Agenda ja preenchido com titulo, data, hora e descricao.
                        $link_g = epa_link_google_agenda( $ev->post_title, $d, $h, $ev->post_content );
                        // Link de exclusao com nonce (acao destrutiva protegida contra CSRF); id diz qual evento remover.
                        $del = wp_nonce_url( admin_url( 'admin-post.php?action=epa_del_evento&id=' . $ev->ID ), 'epa_del_evento' );
                    ?>
                        <div class="epa-evento-item">
                            <!-- "Selo" com o dia e o mes abreviado (ex.: 09 / NOV). strtotime() transforma a data em timestamp para formatar. -->
                            <div class="epa-evento-data">
                                <span class="epa-evento-dia"><?php echo esc_html( date( 'd', strtotime( $d ) ) ); ?></span>
                                <!-- Pega o nome do mes em portugues, corta as 3 primeiras letras (substr) e deixa em maiusculas (strtoupper). -->
                                <span class="epa-evento-mes"><?php echo esc_html( strtoupper( substr( $meses_pt[ (int) date( 'n', strtotime( $d ) ) ], 0, 3 ) ) ); ?></span>
                            </div>
                            <div class="epa-evento-info">
                                <strong><?php echo esc_html( $ev->post_title ); ?></strong>
                                <!-- So mostra o horario se ele existir. -->
                                <?php if ( $h ) echo '<span class="epa-evento-hora"><i class="fa fa-clock me-1"></i>' . esc_html( $h ) . '</span>'; ?>
                                <?php
                                // Se o evento esta vinculado a um filho, mostra uma etiqueta com o nome dele.
                                // A atribuicao dentro do if ( $cf = hde_get_filho(...) ) guarda o filho em $cf E so entra se ele existir.
                                $ev_filho = get_post_meta( $ev->ID, '_hde_filho', true );
                                if ( $ev_filho && function_exists( 'hde_get_filho' ) && ( $cf = hde_get_filho( $user_id, $ev_filho ) ) ) {
                                    echo '<span class="epa-evento-hora" style="background:#FFF3CD;color:#8A6D1A;"><i class="fa fa-child me-1"></i>' . esc_html( $cf['nome'] ) . '</span>';
                                } ?>
                                <!-- So mostra a descricao se houver texto; esc_html() escapa para evitar HTML indevido. -->
                                <?php if ( $ev->post_content ) echo '<p>' . esc_html( $ev->post_content ) . '</p>'; ?>
                                <div class="epa-evento-acoes">
                                    <!-- target="_blank" abre o Google Agenda em nova aba; rel="noopener" e uma protecao de seguranca para links que abrem em nova aba. -->
                                    <a class="epa-btn-google" href="<?php echo esc_url( $link_g ); ?>" target="_blank" rel="noopener">
                                        <i class="fab fa-google me-1"></i>Adicionar ao Google Agenda
                                    </a>
                                    <!-- Remover: o confirm() pede confirmacao antes de seguir o link; se cancelar, nada acontece. -->
                                    <a class="epa-btn-del" href="<?php echo esc_url( $del ); ?>" onclick="return confirm('Remover este evento?');"><i class="fa fa-trash"></i> Remover</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; else : // fim do foreach dos eventos; o else atende ao caso "nenhum evento" ?>
                        <p style="color:#566F7B;">Nenhum evento neste mês. Adicione um ao lado.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário novo evento -->
            <div class="col-lg-4">
                <div class="register-section">
                    <h3 class="mb-3">Novo evento</h3>
                    <!-- Formulario para criar um novo evento. method="post" porque grava um dado novo. -->
                    <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
                        <!-- action identifica a rotina que salva o evento (hook admin_post_epa_evento). -->
                        <input type="hidden" name="action" value="epa_evento">
                        <!-- Nonce de seguranca (CSRF) deste formulario. -->
                        <?php wp_nonce_field( 'epa_evento', 'epa_evento_nonce' ); ?>
                        <div class="mb-3">
                            <label class="epa-label-coment" for="ev_titulo">Título *</label>
                            <input type="text" id="ev_titulo" name="epa_ev_titulo" class="form-control formDefault" required placeholder="Ex: Prova de matemática">
                        </div>
                        <div class="mb-3">
                            <label class="epa-label-coment" for="ev_data">Data *</label>
                            <input type="date" id="ev_data" name="epa_ev_data" class="form-control formDefault" required value="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="epa-label-coment" for="ev_hora">Horário (opcional)</label>
                            <input type="time" id="ev_hora" name="epa_ev_hora" class="form-control formDefault">
                        </div>
                        <div class="mb-3">
                            <label class="epa-label-coment" for="ev_desc">Descrição (opcional)</label>
                            <textarea id="ev_desc" name="epa_ev_desc" class="form-control formDefault" rows="2" placeholder="Detalhes..."></textarea>
                        </div>
                        <!-- O seletor de filho so aparece se o responsavel tiver pelo menos um filho cadastrado (empty() evita mostrar vazio). -->
                        <?php if ( ! empty( $hde_filhos_cal ) ) : ?>
                        <div class="mb-3">
                            <label class="epa-label-coment" for="ev_filho">Para qual filho?</label>
                            <select id="ev_filho" name="epa_ev_filho" class="form-control formDefault">
                                <option value="">Todos / geral</option>
                                <!-- foreach cria uma <option> para cada filho. esc_attr() escapa o id (vai num atributo value). -->
                                <?php foreach ( $hde_filhos_cal as $cf ) : ?>
                                    <!-- selected() imprime "selected" quando o filho ativo e este, ja deixando a opcao certa marcada. -->
                                    <option value="<?php echo esc_attr( $cf['id'] ); ?>" <?php selected( $hde_filho_ativo, $cf['id'] ); ?>><?php echo esc_html( $cf['nome'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btnDefault w-100 py-2"><i class="fa fa-plus me-2"></i>Adicionar evento</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; // fecha o if/else do is_user_logged_in() ?>
    </div>
</div>

<?php
// Rodape padrao do tema.
get_footer();
?>
