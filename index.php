<?php declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
exigir_login();

/*
 * Protótipo da página inicial (F2/F4): painel de prazos com dados fictícios.
 * A integração real (F1), o MySQL (F3) e o conector ainda não fazem parte desta etapa.
 * Simulação funcional: filtros, conclusão e atualização usam parâmetros GET.
 */

date_default_timezone_set('America/Sao_Paulo');

$usuario_atual = usuario_atual();

if (!function_exists('escapar_html')) {
    function escapar_html(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function formatar_prazo(string $prazo): string
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $prazo);

    return $data === false ? $prazo : $data->format('d/m/Y');
}

function ids_concluidas_simulados(string $valor): array
{
    if ($valor === '') {
        return [];
    }

    $ids = [];
    foreach (explode(',', $valor) as $parte) {
        $parte = trim($parte);
        if ($parte !== '' && ctype_digit($parte)) {
            $ids[] = (int) $parte;
        }
    }

    return array_values(array_unique($ids));
}

function cartao_tarefa(array $tarefa, bool $pendente, string $matricula, string $disciplina, bool $importado, string $concluidas_param): string
{
    $titulo = escapar_html((string) $tarefa['titulo']);
    $disciplina_tarefa = escapar_html((string) $tarefa['disciplina']);
    $prazo_iso = (string) $tarefa['prazo'];
    $prazo = formatar_prazo($prazo_iso);
    $id_tarefa = (int) $tarefa['id'];

    if ($pendente) {
        $acao = '<form class="form-concluir" action="index.php" method="get">'
            . '<input type="hidden" name="matricula" value="' . escapar_html($matricula) . '">'
            . '<input type="hidden" name="disciplina" value="' . escapar_html($disciplina) . '">'
            . '<input type="hidden" name="importado" value="' . ($importado ? '1' : '0') . '">'
            . '<input type="hidden" name="concluidas" value="' . escapar_html($concluidas_param) . '">'
            . '<input type="hidden" name="concluir" value="' . $id_tarefa . '">'
            . '<button type="submit" class="small" data-loading-text="Concluindo..." '
            . 'aria-label="Concluir tarefa: ' . $titulo . '">Concluir</button>'
            . '</form>';
    } else {
        $acao = '<span class="chip small green-container green-text" aria-label="Status: concluída">Concluída</span>';
    }

    return '<li class="item-tarefa" data-prazo="' . escapar_html($prazo_iso) . '" data-disciplina="' . $disciplina_tarefa . '">'
        . '<article class="item-tarefa__cartao border no-elevate">'
        . '<h3 class="item-tarefa__titulo">' . $titulo . '</h3>'
        . '<p class="item-tarefa__detalhe">' . $disciplina_tarefa . ' <span aria-hidden="true">·</span> '
        . 'Prazo: <time datetime="' . escapar_html($prazo_iso) . '">' . $prazo . '</time></p>'
        . '<nav class="item-tarefa__acoes" aria-label="Ações da tarefa ' . $titulo . '">' . $acao . '</nav>'
        . '</article>'
        . '</li>';
}

$hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$prazo_hoje = $hoje->format('Y-m-d');
$prazo_2_dias = $hoje->add(new DateInterval('P2D'))->format('Y-m-d');
$prazo_5_dias = $hoje->add(new DateInterval('P5D'))->format('Y-m-d');
$prazo_13_dias = $hoje->add(new DateInterval('P13D'))->format('Y-m-d');
$prazo_7_dias_atras = $hoje->sub(new DateInterval('P7D'))->format('Y-m-d');
$prazo_12_dias_atras = $hoje->sub(new DateInterval('P12D'))->format('Y-m-d');

// Dados inventados, no formato devolvido pelo futuro conector (F1).
$tarefas_ficticias = [
    ['id' => 101, 'titulo' => 'Enviar relatório do projeto integrador', 'disciplina' => 'Programação Web', 'prazo' => $prazo_hoje, 'status' => 'pendente'],
    ['id' => 102, 'titulo' => 'Responder fórum sobre normalização', 'disciplina' => 'Banco de Dados', 'prazo' => $prazo_hoje, 'status' => 'pendente'],
    ['id' => 103, 'titulo' => 'Lista de exercícios: modelo relacional', 'disciplina' => 'Banco de Dados', 'prazo' => $prazo_2_dias, 'status' => 'pendente'],
    ['id' => 104, 'titulo' => 'Enviar maquete da topologia de rede', 'disciplina' => 'Redes de Computadores', 'prazo' => $prazo_5_dias, 'status' => 'pendente'],
    ['id' => 105, 'titulo' => 'Planejar apresentação do seminário', 'disciplina' => 'Engenharia de Software', 'prazo' => $prazo_13_dias, 'status' => 'pendente'],
    ['id' => 106, 'titulo' => 'Entrega da atividade de subnetting', 'disciplina' => 'Redes de Computadores', 'prazo' => $prazo_7_dias_atras, 'status' => 'pendente'],
    ['id' => 107, 'titulo' => 'Relatório de experimento de química aplicada', 'disciplina' => 'Química Aplicada', 'prazo' => $prazo_12_dias_atras, 'status' => 'pendente'],
    ['id' => 108, 'titulo' => 'Leitura dirigida: requisitos funcionais', 'disciplina' => 'Engenharia de Software', 'prazo' => $prazo_12_dias_atras, 'status' => 'concluida'],
];

$disciplinas = array_values(array_unique(array_column($tarefas_ficticias, 'disciplina')));
sort($disciplinas, SORT_STRING);

$fonte_requisicao = $_GET;
if (array_key_exists('matricula', $_POST) && !array_key_exists('matricula', $_GET)) {
    $fonte_requisicao = $_POST;
}

$tem_matricula = array_key_exists('matricula', $fonte_requisicao);
$matricula = '';
if ($tem_matricula) {
    $valor_matricula = $fonte_requisicao['matricula'];
    $matricula = is_string($valor_matricula) ? trim($valor_matricula) : '';
}

$matricula_valida = $tem_matricula && $matricula !== '' && ctype_digit($matricula);

$disciplina = '';
if (array_key_exists('disciplina', $fonte_requisicao) && is_string($fonte_requisicao['disciplina'])) {
    $disciplina = trim($fonte_requisicao['disciplina']);
}

$acao = array_key_exists('acao', $fonte_requisicao) && is_string($fonte_requisicao['acao']) ? trim($fonte_requisicao['acao']) : '';
$importado_param = array_key_exists('importado', $fonte_requisicao) && is_string($fonte_requisicao['importado']) ? $fonte_requisicao['importado'] : '';
$importado = $importado_param !== '0';

$concluidas_param = array_key_exists('concluidas', $fonte_requisicao) && is_string($fonte_requisicao['concluidas']) ? $fonte_requisicao['concluidas'] : '';
$ids_concluidas = ids_concluidas_simulados($concluidas_param);

$concluir = array_key_exists('concluir', $fonte_requisicao) && is_string($fonte_requisicao['concluir']) ? trim($fonte_requisicao['concluir']) : '';
if ($matricula_valida && ctype_digit($concluir)) {
    $ids_concluidas[] = (int) $concluir;
    $ids_concluidas = array_values(array_unique($ids_concluidas));
}
$concluidas_param = implode(',', array_map('strval', $ids_concluidas));

$limite_5_dias = $hoje->add(new DateInterval('P5D'))->format('Y-m-d');
$grupos = [
    'vence_hoje' => ['titulo' => 'Vence hoje', 'classe' => 'grupo-hoje', 'itens' => []],
    'ate_5_dias' => ['titulo' => 'Vence em até 5 dias', 'classe' => 'grupo-5dias', 'itens' => []],
    'demais' => ['titulo' => 'Demais pendentes', 'classe' => 'grupo-demais', 'itens' => []],
    'atrasadas' => ['titulo' => 'Atrasadas', 'classe' => 'grupo-atrasadas', 'itens' => []],
    'concluidas' => ['titulo' => 'Concluídas', 'classe' => 'grupo-concluidas', 'itens' => []],
];

if ($matricula_valida && $importado) {
    foreach ($tarefas_ficticias as $tarefa) {
        if ($disciplina !== '' && $tarefa['disciplina'] !== $disciplina) {
            continue;
        }

        $status = in_array((int) $tarefa['id'], $ids_concluidas, true) ? 'concluida' : (string) $tarefa['status'];
        $tarefa['status'] = $status;

        if ($status === 'concluida') {
            $grupos['concluidas']['itens'][] = $tarefa;
            continue;
        }

        if ($tarefa['prazo'] < $prazo_hoje) {
            $grupos['atrasadas']['itens'][] = $tarefa;
        } elseif ($tarefa['prazo'] === $prazo_hoje) {
            $grupos['vence_hoje']['itens'][] = $tarefa;
        } elseif ($tarefa['prazo'] <= $limite_5_dias) {
            $grupos['ate_5_dias']['itens'][] = $tarefa;
        } else {
            $grupos['demais']['itens'][] = $tarefa;
        }
    }
}

$mensagens = [
    'importadas' => ['tipo' => 'sucesso', 'texto' => count($tarefas_ficticias) . ' tarefas importadas.'],
    'vazia' => ['tipo' => 'sucesso', 'texto' => 'Nenhuma tarefa encontrada na fonte.'],
    'erro_importacao' => ['tipo' => 'erro', 'texto' => 'Não foi possível atualizar as tarefas. Nenhuma alteração foi salva.'],
    'concluida' => ['tipo' => 'sucesso', 'texto' => 'Tarefa concluída.'],
    'erro_conclusao' => ['tipo' => 'erro', 'texto' => 'Não foi possível concluir a tarefa.'],
];

$resultado = array_key_exists('resultado', $fonte_requisicao) && is_string($fonte_requisicao['resultado']) ? $fonte_requisicao['resultado'] : '';
$mensagem = null;
if ($matricula_valida && array_key_exists($resultado, $mensagens)) {
    $mensagem = $mensagens[$resultado];
} elseif ($matricula_valida && $acao === 'atualizar') {
    $mensagem = $mensagens['importadas'];
} elseif ($matricula_valida && $concluir !== '' && ctype_digit($concluir)) {
    $mensagem = $mensagens['concluida'];
}

if (!$tem_matricula) {
    $mensagem_identificacao = 'Informe sua matrícula para ver os prazos.';
} elseif ($matricula === '') {
    $mensagem_identificacao = 'Informe sua matrícula para ver os prazos.';
} elseif (!$matricula_valida) {
    $mensagem_identificacao = 'Matrícula inválida. Use somente números.';
} else {
    $mensagem_identificacao = '';
}

$total_visivel = array_sum(array_map(static fn(array $grupo): int => count($grupo['itens']), $grupos));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel de acompanhamento de prazos das tarefas do estudante.">
    <title>Meus prazos — Painel do estudante</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --fundo: #f7f7f5;
            --superficie: #ffffff;
            --texto: #1f2328;
            --secundario: #57606a;
            --borda: #d8d8d4;
            --foco: #0b5fff;
            --sucesso: #1b6b3a;
            --erro: #b3261e;
            --aviso: #8a5600;
            --info: #0b5fff;
        }

        body.light {
            background-color: var(--fundo) !important;
            color: var(--texto);
            padding: 16px;
        }

        .painel {
            max-width: 960px;
            margin-inline: auto;
        }

        .skip-link {
            position: absolute;
            left: -9999px;
            top: 8px;
            z-index: 100;
            padding: 8px 12px;
            background: var(--superficie);
            border: 2px solid var(--foco);
            border-radius: 8px;
            font-weight: 600;
        }

        .skip-link:focus {
            left: 16px;
        }

        :focus-visible {
            outline: 3px solid var(--foco) !important;
            outline-offset: 2px !important;
        }

        .cabecalho,
        .filtro,
        .mensagem,
        .estado-vazio,
        .rodape-painel {
            background: var(--superficie);
            border: 1px solid var(--borda);
            border-radius: 12px;
        }

        .barra-usuario {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            padding: 10px 14px;
            background: var(--superficie);
            border: 1px solid var(--borda);
            border-radius: 12px;
            flex-wrap: wrap;
        }
        .barra-usuario__info { color: var(--secundario); font-size: 0.92rem; }
        .barra-usuario__info strong { color: var(--texto); }
        .barra-usuario__acoes { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .barra-usuario__acoes a { color: #0849b8; font-size: 0.92rem; }

        .identificacao,
        .painel-prazos,
        .secao-concluidas {
            background: transparent;
        }

        .faixa-area {
            margin: 0 0 10px !important;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--secundario);
        }

        .cabecalho {
            padding: 20px;
            margin-bottom: 16px;
            gap: 16px;
        }

        #titulo-pagina {
            font-size: 1.75rem;
            line-height: 1.2;
            margin: 0 !important;
            color: var(--texto);
        }

        .subtitulo {
            margin: 4px 0 0 !important;
            color: var(--secundario);
        }

        .etiqueta-demo {
            margin-inline-start: 8px;
            vertical-align: middle;
        }

        .formulario-identificacao,
        .formulario-filtro {
            display: grid;
            gap: 12px;
            margin: 0 !important;
        }

        .formulario-identificacao .campo,
        .formulario-filtro .campo {
            min-width: 0;
        }

        .acoes {
            display: grid;
            gap: 8px;
        }

        .acoes button {
            width: 100%;
        }

        .campo label {
            font-weight: 600;
        }

        .mensagem {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            margin: 0 0 16px !important;
        }

        .mensagem p {
            margin: 0 !important;
        }

        .mensagem__simbolo {
            font-weight: 700;
            font-size: 1.1rem;
            line-height: 1.4;
        }

        .mensagem--sucesso {
            background: #edf7f0;
            border-color: #bcdccb;
            color: var(--sucesso);
        }

        .mensagem--erro {
            background: #fff1f0;
            border-color: #f0c2bf;
            color: var(--erro);
        }

        .filtro {
            padding: 16px;
            margin: 0 0 8px !important;
        }

        .grupos {
            margin-top: 16px !important;
        }

        .painel-prazos,
        .secao-concluidas,
        .faixa-mensagens {
            margin-bottom: 20px;
        }

        .grupo-prazos {
            min-width: 0;
            margin: 0 0 20px !important;
        }

        .grupo-prazos h2 {
            margin: 0 0 10px !important;
            padding-inline-start: 12px;
            border-inline-start: 4px solid var(--borda);
            color: var(--texto);
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .grupo-hoje h2 { border-color: var(--aviso); color: #6b4200; }
        .grupo-5dias h2 { border-color: var(--info); color: #0849b8; }
        .grupo-demais h2 { border-color: var(--secundario); color: #3f4750; }
        .grupo-atrasadas h2 { border-color: var(--erro); color: #8f1d17; }
        .grupo-concluidas h2 { border-color: var(--sucesso); color: #15512c; }

        .lista-tarefas {
            list-style: none;
            margin: 0 !important;
            padding: 0;
            display: grid;
            gap: 10px;
        }

        .item-tarefa {
            margin: 0 !important;
        }

        .item-tarefa__cartao {
            padding: 14px;
            box-shadow: none;
            background: var(--superficie);
        }

        .item-tarefa__titulo {
            margin: 0 0 4px !important;
            font-size: 1rem;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .item-tarefa__detalhe {
            margin: 0 0 10px !important;
            color: var(--secundario);
            overflow-wrap: anywhere;
        }

        .item-tarefa__acoes {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .estado-vazio {
            border-style: dashed;
            padding: 14px;
            color: var(--secundario);
        }

        .estado-vazio p {
            margin: 0 !important;
        }

        .estado-vazio .acoes {
            margin-top: 12px;
        }

        .erro-campo {
            color: var(--erro);
            font-weight: 600;
        }

        .ok-campo {
            color: var(--sucesso);
            font-weight: 600;
        }

        .resumo-prazos {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin: 12px 0 0;
        }

        .resumo-prazos__rotulo {
            margin: 0 !important;
            color: var(--secundario);
            font-size: 0.92rem;
            font-weight: 600;
        }

        .resumo-prazos__botao {
            cursor: pointer;
        }

        .grupo-destacado {
            border-radius: 10px;
            box-shadow: 0 0 0 3px rgba(11, 95, 255, 0.18);
            transition: box-shadow 0.2s ease;
        }

        .grupo-urgente h2::after {
            content: " (atenção)";
            font-size: 0.8em;
            font-weight: 600;
            letter-spacing: normal;
            text-transform: none;
        }

        .grupo-prazos__cabecalho {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }

        .grupo-prazos__cabecalho h2 {
            margin: 0 !important;
        }

        .grupo-prazos__conteudo[hidden] {
            display: none !important;
        }

        .calendario-atividades {
            background: var(--superficie);
            border: 1px solid var(--borda);
            border-radius: 12px;
            padding: 16px;
            margin: 16px 0;
        }

        .calendario-atividades__cabecalho {
            display: grid;
            gap: 12px;
            margin-bottom: 12px;
        }

        .calendario-atividades__titulo {
            margin: 0 !important;
            font-size: 1rem;
            color: var(--texto);
        }

        .calendario-atividades__controles {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .calendario-atividades__mes {
            margin: 0 !important;
            min-width: 170px;
            text-align: center;
            font-weight: 600;
            text-transform: capitalize;
        }

        .calendario-atividades__filtros {
            display: grid;
            gap: 12px;
            margin-bottom: 12px;
        }

        .campo-calendario {
            display: grid;
            gap: 4px;
            font-size: 0.92rem;
        }

        .campo-calendario span {
            font-weight: 600;
        }

        .campo-calendario select,
        .campo-calendario input {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            background: #fff;
            color: var(--texto);
        }

        .calendario-atividades__layout {
            display: grid;
            gap: 16px;
        }

        .calendario-grade__semana,
        .calendario-grade__dias {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 6px;
        }

        .calendario-grade__semana span {
            text-align: center;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--secundario);
            padding: 4px 0;
        }

        .calendario-dia {
            min-height: 44px;
            border: 1px solid var(--borda);
            border-radius: 8px;
            background: #fff;
            color: var(--texto);
            padding: 6px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            font: inherit;
            cursor: pointer;
        }

        .calendario-dia:hover {
            border-color: #9aa4b2;
        }

        .calendario-dia--fora {
            color: #8a8f98;
            background: #fafafa;
        }

        .calendario-dia--hoje {
            border-color: var(--aviso);
            box-shadow: inset 0 0 0 1px var(--aviso);
        }

        .calendario-dia--selecionado {
            border-color: var(--foco);
            background: #eef4ff;
            box-shadow: inset 0 0 0 1px var(--foco);
        }

        .calendario-dia--tem-tarefa .calendario-dia__marcador {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--info);
            display: inline-block;
        }

        .calendario-dia__numero {
            font-size: 0.9rem;
            line-height: 1;
        }

        .calendario-dia__contagem {
            font-size: 0.72rem;
            color: var(--secundario);
        }

        .calendario-agenda {
            border: 1px solid var(--borda);
            border-radius: 10px;
            padding: 12px;
            background: #fcfcfb;
        }

        .calendario-agenda__titulo {
            margin: 0 0 4px !important;
            font-weight: 700;
        }

        .calendario-agenda__lista {
            list-style: none;
            margin: 10px 0 !important;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .calendario-agenda__item {
            padding: 8px 10px;
            border: 1px solid var(--borda);
            border-radius: 8px;
            background: #fff;
        }

        .calendario-agenda__item strong {
            display: block;
        }

        .item-tarefa--oculto {
            display: none !important;
        }

        .grupo-vazio-filtrado > .estado-vazio {
            display: block;
        }

        .rodape-painel {
            margin-top: 4px !important;
            padding: 14px 16px;
            color: var(--secundario);
            font-size: 0.92rem;
        }

        .rodape-painel p {
            margin: 0 !important;
        }

        kbd {
            padding: 1px 6px;
            border: 1px solid var(--borda);
            border-radius: 4px;
            background: var(--fundo);
            font-size: 0.85em;
        }

        @media (min-width: 760px) {
            body.light {
                padding: 24px;
            }

            .cabecalho {
                grid-template-columns: minmax(220px, 1fr) minmax(420px, auto);
                align-items: end;
            }

            .formulario-identificacao {
                grid-template-columns: minmax(220px, 300px) auto auto;
                align-items: end;
            }

            .acoes {
                display: flex;
            }

            .acoes button {
                width: auto;
            }

            .formulario-filtro {
                grid-template-columns: minmax(240px, 360px) auto;
                align-items: end;
            }

            .calendario-atividades__cabecalho {
                grid-template-columns: 1fr auto;
                align-items: end;
            }

            .calendario-atividades__filtros {
                grid-template-columns: minmax(180px, 260px) minmax(220px, 1fr);
                align-items: end;
            }

            .calendario-atividades__layout {
                grid-template-columns: minmax(280px, 420px) minmax(0, 1fr);
                align-items: start;
            }

            .grupos {
                align-items: start;
            }
        }
    </style>
</head>
<body class="light">
    <div class="painel">
        <div class="barra-usuario" aria-label="Usuário autenticado">
            <div class="barra-usuario__info">
                Logado como <strong><?= escapar_html((string) ($usuario_atual['nome'] ?? 'Usuário')) ?></strong>
                <span>(<?= escapar_html((string) ($usuario_atual['email'] ?? '')) ?>)</span>
            </div>
            <nav class="barra-usuario__acoes" aria-label="Navegação do sistema">
                <a href="professores.php">Professores</a>
                <a href="atividades.php">Atividades</a>
                <a href="quem-somos.php">Quem somos</a>
                <a href="como-chegar.php">Como chegar</a>
                <a href="logout.php">Sair</a>
            </nav>
        </div>
    </div>
    <header class="cabecalho painel identificacao" aria-labelledby="titulo-pagina">
        <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

        <div>
            <p class="faixa-area" aria-hidden="true">Identificação do estudante</p>
            <h1 id="titulo-pagina">Meus prazos</h1>
            <p class="subtitulo">Acompanhe as tarefas das suas disciplinas e veja o que precisa de atenção.</p>
        </div>

        <?php if ($mensagem_identificacao !== ''): ?>
            <div class="mensagem <?= !$tem_matricula ? 'mensagem--sucesso' : 'mensagem--erro' ?>" role="<?= !$tem_matricula ? 'status' : 'alert' ?>">
                <span class="mensagem__simbolo" aria-hidden="true"><?= !$tem_matricula ? '✓' : '!' ?></span>
                <p><?= escapar_html($mensagem_identificacao) ?></p>
            </div>
        <?php endif; ?>

        <form class="formulario-identificacao" action="index.php" method="get" aria-label="Identificação do estudante">
            <input type="hidden" name="disciplina" value="<?= escapar_html($disciplina) ?>">
            <input type="hidden" name="importado" value="1">
            <input type="hidden" name="concluidas" value="<?= escapar_html($concluidas_param) ?>">
            <div class="campo field label border">
                <input
                    type="text"
                    id="matricula"
                    name="matricula"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    autocomplete="off"
                    maxlength="12"
                    placeholder=" "
                    value="<?= escapar_html($matricula) ?>"
                    aria-describedby="ajuda-matricula"
                >
                <label for="matricula">Matrícula</label>
            </div>
            <span id="ajuda-matricula" class="small-text secundario">Somente números.</span>
            <nav class="acoes" aria-label="Ações da identificação">
                <button type="submit" class="primary" data-loading-text="Carregando...">Ver tarefas</button>
                <?php if ($matricula_valida): ?>
                    <button type="submit" class="border" name="acao" value="atualizar" data-loading-text="Atualizando...">Atualizar tarefas</button>
                <?php endif; ?>
            </nav>
        </form>
        <noscript>
            <p class="small-text secundario">A validação automática e os atalhos do calendário precisam de JavaScript. O formulário continua funcionando sem ele.</p>
        </noscript>
    </header>

    <main id="conteudo-principal" class="painel responsive" tabindex="-1">
        <?php if (!$tem_matricula): ?>
            <?php // Estado inicial: apenas a faixa de identificação no cabeçalho. ?>
        <?php elseif (!$matricula_valida): ?>
            <?php if ($matricula !== '' && !ctype_digit($matricula)): ?>
                <div class="estado-vazio" role="status">
                    <p>Corrija a matrícula para ver os prazos.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <section class="faixa-mensagens" aria-labelledby="titulo-mensagens">
                <p class="faixa-area" id="titulo-mensagens">Mensagens de feedback</p>
                <?php if ($mensagem !== null): ?>
                    <div class="mensagem <?= $mensagem['tipo'] === 'erro' ? 'mensagem--erro' : 'mensagem--sucesso' ?>"
                         role="<?= $mensagem['tipo'] === 'erro' ? 'alert' : 'status' ?>" aria-live="polite">
                        <span class="mensagem__simbolo" aria-hidden="true"><?= $mensagem['tipo'] === 'erro' ? '!' : '✓' ?></span>
                        <p><?= escapar_html($mensagem['texto']) ?></p>
                    </div>
                <?php else: ?>
                    <div class="mensagem mensagem--sucesso" role="status" aria-live="polite">
                        <span class="mensagem__simbolo" aria-hidden="true">✓</span>
                        <p>As mensagens de atualização e conclusão aparecerão aqui.</p>
                    </div>
                <?php endif; ?>
            </section>
            <?php if (!$importado): ?>
                <div class="estado-vazio" role="status">
                    <p>Nenhuma tarefa importada ainda.</p>
                    <form action="index.php" method="get" class="acoes" aria-label="Ações do painel vazio">
                        <input type="hidden" name="matricula" value="<?= escapar_html($matricula) ?>">
                        <input type="hidden" name="disciplina" value="<?= escapar_html($disciplina) ?>">
                        <input type="hidden" name="importado" value="1">
                        <input type="hidden" name="concluidas" value="<?= escapar_html($concluidas_param) ?>">
                        <input type="hidden" name="acao" value="atualizar">
                        <button type="submit" class="primary" data-loading-text="Atualizando...">Atualizar tarefas</button>
                    </form>
                </div>
            <?php elseif ($total_visivel === 0 && $disciplina !== ''): ?>
                <div class="estado-vazio" role="status">
                    <p>Nenhuma tarefa desta disciplina.</p>
                    <nav class="acoes" aria-label="Ações do filtro">
                        <a class="button border" href="index.php?matricula=<?= escapar_html($matricula) ?>&amp;importado=1&amp;concluidas=<?= escapar_html($concluidas_param) ?>">Limpar filtro</a>
                    </nav>
                </div>
            <?php else: ?>
                <section class="painel-prazos" aria-labelledby="titulo-painel-prazos">
                    <p class="faixa-area" id="titulo-painel-prazos">Painel de prazos</p>

                <form class="filtro" action="index.php" method="get" aria-labelledby="titulo-filtro">
                    <h2 id="titulo-filtro" class="small-text">Filtrar por disciplina</h2>
                    <input type="hidden" name="matricula" value="<?= escapar_html($matricula) ?>">
                    <input type="hidden" name="importado" value="1">
                    <input type="hidden" name="concluidas" value="<?= escapar_html($concluidas_param) ?>">
                    <div class="campo field label border">
                        <select id="disciplina" name="disciplina" aria-describedby="ajuda-disciplina">
                            <option value=""<?= $disciplina === '' ? ' selected' : '' ?>>Todas as disciplinas</option>
                            <?php foreach ($disciplinas as $nome_disciplina): ?>
                                <option value="<?= escapar_html($nome_disciplina) ?>"<?= $disciplina === $nome_disciplina ? ' selected' : '' ?>>
                                    <?= escapar_html($nome_disciplina) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="disciplina">Disciplina</label>
                    </div>
                    <span id="ajuda-disciplina" class="small-text secundario">O filtro vale para todos os grupos.</span>
                    <nav class="acoes" aria-label="Ações do filtro">
                        <button type="submit" class="primary" data-loading-text="Filtrando...">Filtrar</button>
                        <a class="button border" href="index.php?matricula=<?= escapar_html($matricula) ?>&amp;importado=1&amp;concluidas=<?= escapar_html($concluidas_param) ?>">Limpar filtro</a>
                        <button type="submit" class="border" name="acao" value="atualizar" data-loading-text="Atualizando...">Atualizar tarefas</button>
                    </nav>
                </form>

                <div class="calendario-atividades" aria-labelledby="titulo-calendario">
                    <div class="calendario-atividades__cabecalho">
                        <div>
                            <h2 id="titulo-calendario" class="calendario-atividades__titulo">Calendário de atividades</h2>
                            <p class="small-text secundario" id="ajuda-calendario">Selecione um dia para ver as tarefas com prazo naquela data. Use as setas para mudar de mês.</p>
                        </div>
                        <div class="calendario-atividades__controles">
                            <button type="button" class="border small" id="calendario-anterior" aria-label="Mês anterior">&#8249;</button>
                            <p class="calendario-atividades__mes" id="calendario-mes" aria-live="polite"></p>
                            <button type="button" class="border small" id="calendario-proximo" aria-label="Próximo mês">&#8250;</button>
                        </div>
                    </div>
                    <div class="calendario-atividades__filtros">
                        <label class="campo-calendario" for="calendario-periodo">
                            <span>Período</span>
                            <select id="calendario-periodo" class="border">
                                <option value="todos">Todos os prazos</option>
                                <option value="hoje">Hoje</option>
                                <option value="semana">Próximos 7 dias</option>
                                <option value="mes">Este mês</option>
                            </select>
                        </label>
                        <label class="campo-calendario" for="calendario-busca">
                            <span>Buscar tarefa</span>
                            <input type="search" id="calendario-busca" class="border" placeholder="Título ou disciplina" autocomplete="off">
                        </label>
                    </div>
                    <div class="calendario-atividades__layout">
                        <div class="calendario-grade" aria-label="Calendário mensal">
                            <div class="calendario-grade__semana" aria-hidden="true">
                                <span>Dom</span><span>Seg</span><span>Ter</span><span>Qua</span><span>Qui</span><span>Sex</span><span>Sáb</span>
                            </div>
                            <div class="calendario-grade__dias" id="calendario-dias" role="grid" aria-label="Dias do mês"></div>
                        </div>
                        <div class="calendario-agenda" aria-live="polite">
                            <p class="calendario-agenda__titulo" id="calendario-selecao">Dia selecionado: nenhum</p>
                            <p class="small-text secundario" id="calendario-resumo">Clique em um dia marcado para filtrar a agenda. Clique novamente para limpar. Use as setas do teclado para navegar pelos dias.</p>
                            <ul class="calendario-agenda__lista" id="calendario-lista"></ul>
                            <div class="acoes">
                                <button type="button" class="border small" id="calendario-limpar">Mostrar todos os dias</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grupos">
                    <?php
                    $ordem_grupos = ['vence_hoje', 'ate_5_dias', 'demais', 'atrasadas'];
                    foreach ($ordem_grupos as $chave_grupo):
                        $grupo = $grupos[$chave_grupo];
                        $id_titulo = 'titulo-' . $chave_grupo;
                        $id_conteudo = 'conteudo-' . $chave_grupo;
                        ?>
                        <div class="s12 m6">
                            <section class="grupo-prazos <?= escapar_html($grupo['classe']) ?>" aria-labelledby="<?= $id_titulo ?>" data-grupo="<?= escapar_html($chave_grupo) ?>">
                                <div class="grupo-prazos__cabecalho">
                                    <h2 id="<?= $id_titulo ?>"><?= escapar_html($grupo['titulo']) ?></h2>
                                    <button type="button" class="border small grupo-toggle" data-target="<?= escapar_html($id_conteudo) ?>" aria-expanded="true" aria-controls="<?= escapar_html($id_conteudo) ?>">Recolher</button>
                                </div>

                                <div id="<?= escapar_html($id_conteudo) ?>" class="grupo-prazos__conteudo">
                                    <?php if ($grupo['itens'] === []): ?>
                                        <div class="estado-vazio" role="status">
                                            <p>Nenhuma tarefa neste grupo.</p>
                                        </div>
                                    <?php else: ?>
                                        <ul class="lista-tarefas">
                                            <?php foreach ($grupo['itens'] as $tarefa): ?>
                                                <?= cartao_tarefa($tarefa, true, $matricula, $disciplina, $importado, $concluidas_param) ?>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </section>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="secao-concluidas" aria-labelledby="titulo-concluidas">
                <p class="faixa-area">Concluídas</p>
                <div class="grupo-prazos grupo-concluidas" data-grupo="concluidas">
                    <div class="grupo-prazos__cabecalho">
                        <h2 id="titulo-concluidas">
                            Concluídas
                            <?php if ($disciplina !== ''): ?>
                                <span class="small-text">· filtro ativo</span>
                            <?php endif; ?>
                        </h2>
                        <button type="button" class="border small grupo-toggle" data-target="conteudo-concluidas" aria-expanded="true" aria-controls="conteudo-concluidas">Recolher</button>
                    </div>

                    <div id="conteudo-concluidas" class="grupo-prazos__conteudo">
                        <?php if ($grupos['concluidas']['itens'] === []): ?>
                            <div class="estado-vazio" role="status">
                                <p>Nenhuma tarefa concluída ainda.</p>
                            </div>
                        <?php else: ?>
                            <ul class="lista-tarefas">
                                <?php foreach ($grupos['concluidas']['itens'] as $tarefa): ?>
                                    <?= cartao_tarefa($tarefa, false, $matricula, $disciplina, $importado, $concluidas_param) ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <div class="rodape-painel">
                            <p>A conclusão é registrada apenas neste painel e não altera SUAP/Moodle.</p>
                        </div>
                    </div>
                </div>
            </section>

            <p class="small-text rodape-painel">
                Dados fictícios de demonstração. Use <kbd>Tab</kbd> para navegar entre campos e botões e
                <kbd>Enter</kbd> para confirmar.
            </p>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script src="js/script.js" defer></script>
</body>
</html>
