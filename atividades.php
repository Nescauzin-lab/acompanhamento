<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/atividades.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);
$mensagem = '';
$tipoMensagem = 'sucesso';
$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$mapa = [
    'criado' => 'Atividade cadastrada com sucesso.',
    'atualizado' => 'Atividade atualizada com sucesso.',
    'excluido' => 'Atividade excluída com sucesso.',
    'erro' => 'Não foi possível concluir a operação.',
    'nao_encontrado' => 'Atividade não encontrada.',
];
if (isset($mapa[$status])) {
    $mensagem = $mapa[$status];
    $tipoMensagem = in_array($status, ['erro', 'nao_encontrado'], true) ? 'erro' : 'sucesso';
}

$erroCarregamento = '';
$atividades = [];
try {
    $pdo = obter_pdo();
    $atividades = atividade_listar($pdo, $usuarioId);
} catch (Throwable $e) {
    error_log('Erro ao listar atividades: ' . $e->getMessage());
    $erroCarregamento = 'Não foi possível carregar as atividades agora.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atividades — Controle</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .pagina-cabecalho { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin-bottom:16px; flex-wrap:wrap; }
        .pagina-cabecalho .acoes-topo { margin-left:auto; }
        .tabela-wrap { overflow-x:auto; }
        table.lista { width:100%; border-collapse:collapse; }
        table.lista th, table.lista td { padding:12px 10px; border-bottom:1px solid #e6e6e3; text-align:left; vertical-align:middle; }
        table.lista th { font-size:.9rem; color:var(--secundario); }
        table.lista tr:hover td { background:#fafaf8; }
        .linha-link { color:inherit; text-decoration:none; display:block; }
        .linha-link:hover .nome-item { text-decoration:underline; color:#0849b8; }
        .nome-item { font-weight:600; color:var(--texto); }
        .sub { color:var(--secundario); font-size:.9rem; }
        .col-acoes { width:96px; text-align:right; white-space:nowrap; }
        .acoes { display:inline-flex; gap:6px; justify-content:flex-end; }
        .icone-btn { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--borda); border-radius:8px; background:#fff; color:var(--texto); text-decoration:none; cursor:pointer; padding:0; }
        .icone-btn:hover { background:#f3f3f1; }
        .icone-btn--perigo { color:var(--erro); border-color:#efcaca; background:#fff8f8; }
        .icone-btn svg { width:18px; height:18px; display:block; }
        .form-inline { display:inline; margin:0; }
        .estado-vazio { padding:18px; border:1px dashed var(--borda); border-radius:10px; color:var(--secundario); background:#fcfcfb; }
        .badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:.78rem; font-weight:600; border:1px solid #ddd; background:#f7f7f5; color:#444; }
        .badge--PENDENTE { background:#fff8e8; color:#8a5600; border-color:#f0dea8; }
        .badge--EM_ANDAMENTO { background:#eef4ff; color:#0849b8; border-color:#cddcff; }
        .badge--CONCLUIDA { background:#edf7f0; color:#1b6b3a; border-color:#c9e3d1; }
        .badge--CANCELADA { background:#f7f7f7; color:#666; border-color:#ddd; }
        .badge--INATIVA { background:#fff1f0; color:#b3261e; border-color:#f0c2bf; }
        @media (max-width:760px){ table.lista th:nth-child(3), table.lista td:nth-child(3), table.lista th:nth-child(4), table.lista td:nth-child(4){ display:none; } .pagina-cabecalho{ flex-direction:column; align-items:stretch; } .pagina-cabecalho .acoes-topo{ margin-left:0; } }
    </style>
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="container">
        <header class="topo">
            <a class="marca" href="index.php">Controle</a>
            <nav class="nav" aria-label="Navegação principal">
                <a href="index.php">Painel</a>
                <a href="professores.php">Professores</a>
                <a href="atividades.php" aria-current="page">Atividades</a>
                <a href="quem-somos.php">Quem somos</a>
                <a href="como-chegar.php">Como chegar</a>
                <a href="logout.php">Sair</a>
            </nav>
        </header>

        <main id="conteudo-principal" class="card" tabindex="-1">
            <div class="pagina-cabecalho">
                <div>
                    <p class="auth-marca">Cadastro</p>
                    <h1 class="pagina-titulo">Atividades</h1>
                    <p class="pagina-subtitulo">Gerencie as atividades/tarefas cadastradas por você.</p>
                </div>
                <div class="acoes-topo">
                    <a class="botao" href="atividade_form.php">Novo(a) Atividade/Tarefa</a>
                </div>
            </div>

            <?php if ($mensagem !== ''): ?>
                <div class="alerta <?= $tipoMensagem === 'erro' ? 'alerta--erro' : 'alerta--sucesso' ?>" role="<?= $tipoMensagem === 'erro' ? 'alert' : 'status' ?>">
                    <span class="alerta__icone" aria-hidden="true"><?= $tipoMensagem === 'erro' ? '!' : '✓' ?></span>
                    <p><?= escapar_html($mensagem) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($erroCarregamento !== ''): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p><?= escapar_html($erroCarregamento) ?></p>
                </div>
            <?php elseif ($atividades === []): ?>
                <div class="estado-vazio">
                    <p>Nenhuma atividade cadastrada ainda.</p>
                    <p style="margin-top:8px;"><a class="botao" href="atividade_form.php">Cadastrar primeira atividade</a></p>
                </div>
            <?php else: ?>
                <div class="tabela-wrap">
                    <table class="lista">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Disciplina</th>
                                <th>Prazo</th>
                                <th>Status</th>
                                <th class="col-acoes">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($atividades as $atividade): ?>
                                <?php $id = (int) $atividade['id']; $statusA = (string) ($atividade['status'] ?? ''); ?>
                                <tr>
                                    <td>
                                        <a class="linha-link" href="atividade_detalhe.php?id=<?= $id ?>" title="Ver detalhes">
                                            <span class="nome-item"><?= escapar_html((string) $atividade['titulo']) ?></span>
                                            <span class="sub" style="display:block;">Clique para ver detalhes</span>
                                        </a>
                                    </td>
                                    <td><a class="linha-link" href="atividade_detalhe.php?id=<?= $id ?>"><span class="sub"><?= escapar_html((string) ($atividade['disciplina_nome'] ?? '')) ?></span></a></td>
                                    <td><a class="linha-link" href="atividade_detalhe.php?id=<?= $id ?>"><span class="sub"><?= escapar_html(formatar_data_hora_br(isset($atividade['prazo_em']) ? (string) $atividade['prazo_em'] : null)) ?></span></a></td>
                                    <td><span class="badge badge--<?= escapar_html($statusA) ?>"><?= escapar_html(atividade_status_rotulo($statusA)) ?></span></td>
                                    <td class="col-acoes">
                                        <div class="acoes">
                                            <a class="icone-btn" href="atividade_form.php?id=<?= $id ?>" aria-label="Editar atividade <?= escapar_html((string) $atividade['titulo']) ?>" title="Editar">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            </a>
                                            <form class="form-inline" method="post" action="atividade_excluir.php" onsubmit="return confirm('Excluir esta atividade? Esta ação não pode ser desfeita.');">
                                                <input type="hidden" name="id" value="<?= $id ?>">
                                                <button type="submit" class="icone-btn icone-btn--perigo" aria-label="Excluir atividade <?= escapar_html((string) $atividade['titulo']) ?>" title="Excluir">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
