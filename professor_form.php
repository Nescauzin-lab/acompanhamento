<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/professores.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);

$id = 0;
if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $id = (int) $_GET['id'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $id = (int) $_POST['id'];
}

$edicao = $id > 0;
$erros = [];
$valores = ['nome' => '', 'email' => ''];
$erroCarregamento = '';

try {
    $pdo = obter_pdo();

    if ($edicao) {
        $professor = professor_buscar($pdo, $usuarioId, $id);
        if ($professor === null) {
            header('Location: professores.php?status=nao_encontrado');
            exit;
        }
        $valores['nome'] = (string) ($professor['nome'] ?? '');
        $valores['email'] = (string) ($professor['email'] ?? '');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $resultado = professor_validar($_POST);
        $erros = $resultado['erros'];
        $valores = $resultado['valores'];

        if ($erros === []) {
            if ($edicao) {
                $ok = professor_atualizar($pdo, $usuarioId, $id, $valores);
                header('Location: professores.php?status=' . ($ok ? 'atualizado' : 'erro'));
                exit;
            }

            professor_criar($pdo, $usuarioId, $valores);
            header('Location: professores.php?status=criado');
            exit;
        }
    }
} catch (Throwable $e) {
    error_log('Erro no formulário de professor: ' . $e->getMessage());
    $erroCarregamento = 'Não foi possível salvar os dados agora. Tente novamente.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $edicao ? 'Editar professor' : 'Novo(a) professor(a)' ?> — Controle</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .acoes-form { display:flex; gap:10px; flex-wrap:wrap; margin-top:18px; }
        .erro-campo { color: var(--erro); font-size: .88rem; margin: 6px 0 0; }
        .campo-com-erro input { border-color: #d07a75; background: #fffafa; }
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
            <h1 class="pagina-titulo"><?= $edicao ? 'Editar professor' : 'Novo(a) professor(a)' ?></h1>
            <p class="pagina-subtitulo"><?= $edicao ? 'Atualize os dados do professor.' : 'Preencha os dados para cadastrar um professor.' ?></p>

            <?php if ($erroCarregamento !== ''): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p><?= escapar_html($erroCarregamento) ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="professor_form.php<?= $edicao ? '?id=' . $id : '' ?>" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="campo <?= isset($erros['nome']) ? 'campo-com-erro' : '' ?>">
                    <label for="nome">Nome <span aria-hidden="true">*</span></label>
                    <input type="text" id="nome" name="nome" required maxlength="120" value="<?= escapar_html($valores['nome']) ?>" autocomplete="name" aria-describedby="<?= isset($erros['nome']) ? 'erro-nome' : '' ?>">
                    <?php if (isset($erros['nome'])): ?>
                        <p class="erro-campo" id="erro-nome" role="alert"><?= escapar_html($erros['nome']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo <?= isset($erros['email']) ? 'campo-com-erro' : '' ?>">
                    <label for="email">E-mail (opcional)</label>
                    <input type="email" id="email" name="email" maxlength="190" value="<?= escapar_html($valores['email']) ?>" autocomplete="email" placeholder="nome@exemplo.com" aria-describedby="<?= isset($erros['email']) ? 'erro-email' : '' ?>">
                    <?php if (isset($erros['email'])): ?>
                        <p class="erro-campo" id="erro-email" role="alert"><?= escapar_html($erros['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="acoes-form">
                    <button type="submit" class="botao"><?= $edicao ? 'Salvar alterações' : 'Cadastrar professor' ?></button>
                    <a class="botao botao--secundario" href="professores.php">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</body>
</html>
