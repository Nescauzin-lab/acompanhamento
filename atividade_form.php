<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/atividades.php';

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
$valores = ['disciplina_id' => 0, 'titulo' => '', 'descricao' => '', 'prazo_em' => null, 'status' => 'PENDENTE'];
$erroCarregamento = '';
$disciplinas = [];
$atividadeAtual = null;

try {
    $pdo = obter_pdo();
    $disciplinas = atividade_listar_disciplinas($pdo, $usuarioId);

    if ($edicao) {
        $atividadeAtual = atividade_buscar($pdo, $usuarioId, $id);
        if ($atividadeAtual === null) {
            header('Location: atividades.php?status=nao_encontrado');
            exit;
        }
        $valores = [
            'disciplina_id' => (int) ($atividadeAtual['disciplina_id'] ?? 0),
            'titulo' => (string) ($atividadeAtual['titulo'] ?? ''),
            'descricao' => (string) ($atividadeAtual['descricao'] ?? ''),
            'prazo_em' => isset($atividadeAtual['prazo_em']) ? (string) $atividadeAtual['prazo_em'] : null,
            'status' => (string) ($atividadeAtual['status'] ?? 'PENDENTE'),
        ];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $resultado = atividade_validar($pdo, $usuarioId, $_POST);
        $erros = $resultado['erros'];
        $valores = $resultado['valores'];

        if ($erros === []) {
            if ($edicao) {
                atividade_atualizar($pdo, $usuarioId, $id, $valores, $atividadeAtual);
                header('Location: atividades.php?status=atualizado');
                exit;
            }
            atividade_criar($pdo, $usuarioId, $valores);
            header('Location: atividades.php?status=criado');
            exit;
        }
    }
} catch (Throwable $e) {
    error_log('Erro no formulário de atividade: ' . $e->getMessage());
    $erroCarregamento = 'Não foi possível salvar os dados agora. Tente novamente.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $edicao ? 'Editar atividade' : 'Nova atividade/tarefa' ?> — Controle</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .acoes-form { display:flex; gap:10px; flex-wrap:wrap; margin-top:18px; }
        .erro-campo { color: var(--erro); font-size: .88rem; margin: 6px 0 0; }
        .campo-com-erro input, .campo-com-erro select, .campo-com-erro textarea { border-color: #d07a75; background: #fffafa; }
        textarea { width:100%; min-height:120px; padding:10px 12px; border:1px solid #9aa4b2; border-radius:8px; font:inherit; resize:vertical; }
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
            <h1 class="pagina-titulo"><?= $edicao ? 'Editar atividade' : 'Nova atividade/tarefa' ?></h1>
            <p class="pagina-subtitulo"><?= $edicao ? 'Atualize os dados da atividade.' : 'Preencha os dados para cadastrar uma atividade.' ?></p>

            <?php if ($erroCarregamento !== ''): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p><?= escapar_html($erroCarregamento) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($disciplinas === []): ?>
                <div class="alerta alerta--erro" role="alert">
                    <span class="alerta__icone" aria-hidden="true">!</span>
                    <p>Nenhuma disciplina cadastrada. Cadastre uma disciplina antes de criar atividades.</p>
                </div>
            <?php endif; ?>

            <form method="post" action="atividade_form.php<?= $edicao ? '?id=' . $id : '' ?>" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="campo <?= isset($erros['disciplina_id']) ? 'campo-com-erro' : '' ?>">
                    <label for="disciplina_id">Disciplina <span aria-hidden="true">*</span></label>
                    <select id="disciplina_id" name="disciplina_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($disciplinas as $disciplina): ?>
                            <?php $did = (int) $disciplina['id']; ?>
                            <option value="<?= $did ?>" <?= ((int) $valores['disciplina_id'] === $did) ? 'selected' : '' ?>>
                                <?= escapar_html((string) $disciplina['nome']) ?> (<?= escapar_html((string) $disciplina['codigo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erros['disciplina_id'])): ?><p class="erro-campo" role="alert"><?= escapar_html($erros['disciplina_id']) ?></p><?php endif; ?>
                </div>

                <div class="campo <?= isset($erros['titulo']) ? 'campo-com-erro' : '' ?>">
                    <label for="titulo">Título <span aria-hidden="true">*</span></label>
                    <input type="text" id="titulo" name="titulo" required maxlength="150" value="<?= escapar_html((string) $valores['titulo']) ?>">
                    <?php if (isset($erros['titulo'])): ?><p class="erro-campo" role="alert"><?= escapar_html($erros['titulo']) ?></p><?php endif; ?>
                </div>

                <div class="campo <?= isset($erros['descricao']) ? 'campo-com-erro' : '' ?>">
                    <label for="descricao">Descrição <span aria-hidden="true">*</span></label>
                    <textarea id="descricao" name="descricao" required><?= escapar_html((string) $valores['descricao']) ?></textarea>
                    <?php if (isset($erros['descricao'])): ?><p class="erro-campo" role="alert"><?= escapar_html($erros['descricao']) ?></p><?php endif; ?>
                </div>

                <div class="campo <?= isset($erros['prazo_em']) ? 'campo-com-erro' : '' ?>">
                    <label for="prazo_em">Prazo (data e hora, opcional)</label>
                    <input type="datetime-local" id="prazo_em" name="prazo_em" value="<?= escapar_html(formatar_datetime_local(isset($valores['prazo_em']) ? (string) $valores['prazo_em'] : null)) ?>">
                    <p class="ajuda-campo">Deixe em branco se a atividade não tiver prazo.</p>
                    <?php if (isset($erros['prazo_em'])): ?><p class="erro-campo" role="alert"><?= escapar_html($erros['prazo_em']) ?></p><?php endif; ?>
                </div>

                <div class="campo <?= isset($erros['status']) ? 'campo-com-erro' : '' ?>">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (atividade_status_permitidos() as $st): ?>
                            <option value="<?= escapar_html($st) ?>" <?= ((string) $valores['status'] === $st) ? 'selected' : '' ?>><?= escapar_html(atividade_status_rotulo($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erros['status'])): ?><p class="erro-campo" role="alert"><?= escapar_html($erros['status']) ?></p><?php endif; ?>
                </div>

                <div class="acoes-form">
                    <button type="submit" class="botao"><?= $edicao ? 'Salvar alterações' : 'Cadastrar atividade' ?></button>
                    <a class="botao botao--secundario" href="atividades.php">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</body>
</html>
