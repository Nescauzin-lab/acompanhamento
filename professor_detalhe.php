<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/professores.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

$professor = null;
$erroCarregamento = '';
if ($id <= 0) {
    header('Location: professores.php?status=nao_encontrado');
    exit;
}

try {
    $pdo = obter_pdo();
    $professor = professor_buscar($pdo, $usuarioId, $id);
} catch (Throwable $e) {
    error_log('Erro ao buscar professor: ' . $e->getMessage());
    $erroCarregamento = 'Não foi possível carregar os dados do professor.';
}

if ($erroCarregamento === '' && $professor === null) {
    header('Location: professores.php?status=nao_encontrado');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalhes do professor — Controle</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .detalhes { margin: 0; }
        .detalhes dt { font-size:.85rem; color:var(--secundario); font-weight:600; margin-top:14px; }
        .detalhes dt:first-child { margin-top:0; }
        .detalhes dd { margin:4px 0 0; font-size:1rem; }
        .acoes-detalhe { display:flex; gap:10px; flex-wrap:wrap; margin-top:20px; align-items:center; }
        .form-inline { margin:0; }
        .botao-perigo { background:#fff8f8; color:var(--erro); border-color:#efcaca; }
    </style>
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="container container--medio">
        <header class="topo">
            <a class="marca" href="index.php">Controle</a>
            <nav class="nav" aria-label="Navegação principal">
                <a href="index.php">Painel</a>
                <a href="professores.php" aria-current="page">Professores</a>
                <a href="atividades.php">Atividades</a>
                <a href="quem-somos.php">Quem somos</a>
                <a href="como-chegar.php">Como chegar</a>
                <a href="logout.php">Sair</a>
            </nav>
        </header>

        <main id="conteudo-principal" class="card" tabindex="-1">
            <p class="auth-marca">Cadastro</p>
            <h1 class="pagina-titulo">Detalhes do professor</h1>
            <p class="pagina-subtitulo"><a href="professores.php">Voltar para a lista</a></p>

            <?php if ($erroCarregamento !== ''): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p><?= escapar_html($erroCarregamento) ?></p>
                </div>
            <?php elseif ($professor !== null): ?>
                <dl class="detalhes">
                    <dt>Nome</dt>
                    <dd><?= escapar_html((string) $professor['nome']) ?></dd>

                    <dt>E-mail</dt>
                    <dd><?= escapar_html((string) ($professor['email'] ?? '') !== '' ? (string) $professor['email'] : 'Não informado') ?></dd>

                    <dt>Cadastrado em</dt>
                    <dd><?= escapar_html(formatar_data_hora_br(isset($professor['criado_em']) ? (string) $professor['criado_em'] : null)) ?></dd>

                    <dt>Última atualização</dt>
                    <dd><?= escapar_html(formatar_data_hora_br(isset($professor['atualizado_em']) ? (string) $professor['atualizado_em'] : null)) ?></dd>
                </dl>

                <div class="acoes-detalhe">
                    <a class="botao" href="professor_form.php?id=<?= (int) $professor['id'] ?>">Editar</a>
                    <form class="form-inline" method="post" action="professor_excluir.php" onsubmit="return confirm('Excluir este professor? Esta ação não pode ser desfeita.');">
                        <input type="hidden" name="id" value="<?= (int) $professor['id'] ?>">
                        <button type="submit" class="botao botao--secundario botao-perigo">Excluir</button>
                    </form>
                    <a class="botao botao--secundario" href="professores.php">Voltar</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
