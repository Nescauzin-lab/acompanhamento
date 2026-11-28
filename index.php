<?php declare(strict_types=1);

/*
 * Protótipo da página inicial (F2/F4): painel de prazos com dados fictícios.
 * A integração real (F1), o MySQL (F3) e o conector ainda não fazem parte desta etapa.
 * Simulação funcional: filtros, conclusão e atualização usam parâmetros GET.
 */

date_default_timezone_set('America/Sao_Paulo');

function escapar_html(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
    $prazo = formatar_prazo((string) $tarefa['prazo']);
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

    return '<li class="item-tarefa">'
        . '<article class="item-tarefa__cartao border no-elevate">'
        . '<h3 class="item-tarefa__titulo">' . $titulo . '</h3>'
        . '<p class="item-tarefa__detalhe">' . $disciplina_tarefa . ' <span aria-hidden="true">·</span> '
        . 'Prazo: ' . $prazo . '</p>'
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

$tem_matricula = array_key_exists('matricula', $_GET);
$matricula = '';
if ($tem_matricula) {
    $matricula = is_string($_GET['matricula']) ? trim($_GET['matricula']) : '';
}

$matricula_valida = $tem_matricula && $matricula !== '' && ctype_digit($matricula);

$disciplina = '';
if (array_key_exists('disciplina', $_GET) && is_string($_GET['disciplina'])) {
    $disciplina = trim($_GET['disciplina']);
}

$acao = array_key_exists('acao', $_GET) && is_string($_GET['acao']) ? trim($_GET['acao']) : '';
$importado_param = array_key_exists('importado', $_GET) && is_string($_GET['importado']) ? $_GET['importado'] : '';
$importado = $importado_param === '1' || $acao === 'atualizar';

$concluidas_param = array_key_exists('concluidas', $_GET) && is_string($_GET['concluidas']) ? $_GET['concluidas'] : '';
$ids_concluidas = ids_concluidas_simulados($concluidas_param);

$concluir = array_key_exists('concluir', $_GET) && is_string($_GET['concluir']) ? trim($_GET['concluir']) : '';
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

$resultado = array_key_exists('resultado', $_GET) && is_string($_GET['resultado']) ? $_GET['resultado'] : '';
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
    <link href="https://cdn.jsdelivr.net/npm/beercss@5.0.3/dist/cdn/beer.min.css" rel="stylesheet">
    <script type="module" src="https://cdn.jsdelivr.net/npm/beercss@5.0.3/dist/cdn/beer.min.js"></script>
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

            .grupos {
                align-items: start;
            }
        }
    </style>
</head>
<body class="light">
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

                <div class="grid grupos">
                    <?php
                    $ordem_grupos = ['vence_hoje', 'ate_5_dias', 'demais', 'atrasadas'];
                    foreach ($ordem_grupos as $chave_grupo):
                        $grupo = $grupos[$chave_grupo];
                        $id_titulo = 'titulo-' . $chave_grupo;
                        ?>
                        <div class="s12 m6">
                            <section class="grupo-prazos <?= escapar_html($grupo['classe']) ?>" aria-labelledby="<?= $id_titulo ?>">
                                <h2 id="<?= $id_titulo ?>"><?= escapar_html($grupo['titulo']) ?></h2>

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
                            </section>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="secao-concluidas" aria-labelledby="titulo-concluidas">
                <p class="faixa-area">Concluídas</p>
                <div class="grupo-prazos grupo-concluidas">
                    <h2 id="titulo-concluidas">
                        Concluídas
                        <?php if ($disciplina !== ''): ?>
                            <span class="small-text">· filtro ativo</span>
                        <?php endif; ?>
                    </h2>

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
            </section>

            <p class="small-text rodape-painel">
                Dados fictícios de demonstração. Use <kbd>Tab</kbd> para navegar entre campos e botões e
                <kbd>Enter</kbd> para confirmar.
            </p>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script>
        // Protótipo visual: estado de carregamento nos botões; formulários enviam GET para simular ações.
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var botao = event.submitter;
                if (!botao || botao.disabled) {
                    return;
                }

                var textoCarregando = botao.getAttribute('data-loading-text');
                if (!textoCarregando) {
                    return;
                }

                event.preventDefault();
                botao.disabled = true;
                botao.setAttribute('aria-busy', 'true');
                botao.textContent = textoCarregando;

                form.querySelectorAll('button, input, select, a.button').forEach(function (el) {
                    if (el !== botao) {
                        el.setAttribute('aria-disabled', 'true');
                        if (el.tagName === 'BUTTON' || el.tagName === 'INPUT' || el.tagName === 'SELECT') {
                            el.disabled = true;
                        }
                    }
                });

                window.setTimeout(function () {
                    form.submit();
                }, 450);
            });
        });
    </script>
</body>
</html>
