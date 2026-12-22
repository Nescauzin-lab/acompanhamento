<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/atividades.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

$atividade = null;
$erroCarregamento = '';
if ($id <= 0) {
    header('Location: atividades.php?status=nao_encontrado');
    exit;
}

try {
    $pdo = obter_pdo();
    $atividade = atividade_buscar($pdo, $usuarioId, $id);
} catch (Throwable $e) {
    error_log('Erro ao buscar atividade: ' . $e->getMessage());
    $erroCarregamento = 'Não foi possível carregar os dados da atividade.';
}

if ($erroCarregamento === '' && $atividade === null) {
    header('Location: atividades.php?status=nao_encontrado');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalhes da atividade — Controle</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .detalhes { margin: 0; }
        .detalhes dt { font-size:.85rem; color:var(--secundario); font-weight:600; margin-top:14px; }
        .detalhes dt:first-child { margin-top:0; }
        .detalhes dd { margin:4px 0 0; font-size:1rem; white-space:pre-wrap; }
        .acoes-detalhe { display:flex; gap:10px; flex-wrap:wrap; margin-top:20px; align-items:center; }
        .form-inline { margin:0; }
        .botao-perigo { background:#fff8f8; color:var(--erro); border-color:#efcaca; }
        .badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:.78rem; font-weight:600; border:1px solid #ddd; background:#f7f7f5; color:#444; }
        .badge--PENDENTE { background:#fff8e8; color:#8a5600; border-color:#f0dea8; }
        .badge--EM_ANDAMENTO { background:#eef4ff; color:#0849b8; border-color:#cddcff; }
        .badge--CONCLUIDA { background:#edf7f0; color:#1b6b3a; border-color:#c9e3d1; }
        .badge--CANCELADA { background:#f7f7f7; color:#666; border-color:#ddd; }
        .badge--INATIVA { background:#fff1f0; color:#b3261e; border-color:#f0c2bf; }
    </style>
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="container container--medio">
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
            <p class="auth-marca">Cadastro</p>
            <h1 class="pagina-titulo">Detalhes da atividade</h1>
            <p class="pagina-subtitulo"><a href="atividades.php">Voltar para a lista</a></p>

            <?php if ($erroCarregamento !== ''): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p><?= escapar_html($erroCarregamento) ?></p>
                </div>
            <?php elseif ($atividade !== null): ?>
                <?php $statusA = (string) ($atividade['status'] ?? ''); ?>
                <dl class="detalhes">
                    <dt>Título</dt>
                    <dd><?= escapar_html((string) $atividade['titulo']) ?></dd>

                    <dt>Disciplina</dt>
                    <dd><?= escapar_html((string) ($atividade['disciplina_nome'] ?? '')) ?> <span class="sub">(<?= escapar_html((string) ($atividade['disciplina_codigo'] ?? '')) ?>)</span></dd>

                    <dt>Descrição</dt>
                    <dd><?= nl2br(escapar_html((string) $atividade['descricao']), false) ?></dd>

                    <dt>Prazo</dt>
                    <dd><?= escapar_html(formatar_data_hora_br(isset($atividade['prazo_em']) ? (string) $atividade['prazo_em'] : null)) ?></dd>

                    <dt>Status</dt>
                    <dd><span class="badge badge--<?= escapar_html($statusA) ?>"><?= escapar_html(atividade_status_rotulo($statusA)) ?></span></dd>

                    <dt>Concluída em</dt>
                    <dd><?= escapar_html(formatar_data_hora_br(isset($atividade['concluida_em']) ? (string) $atividade['concluida_em'] : null)) ?></dd>

                    <dt>Concluída por</dt>
                    <dd><?= escapar_html((string) ($atividade['concluida_por_nome'] ?? '') !== '' ? (string) $atividade['concluida_por_nome'] : '-') ?></dd>
                </dl>

                <div class="acoes-detalhe">
                    <a class="botao" href="atividade_form.php?id=<?= (int) $atividade['id'] ?>">Editar</a>
                    <form class="form-inline" method="post" action="atividade_excluir.php" onsubmit="return confirm('Excluir esta atividade? Esta ação não pode ser desfeita.');">
                        <input type="hidden" name="id" value="<?= (int) $atividade['id'] ?>">
                        <button type="submit" class="botao botao--secundario botao-perigo">Excluir</button>
                    </form>
                    <a class="botao botao--secundario" href="atividades.php">Voltar</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
