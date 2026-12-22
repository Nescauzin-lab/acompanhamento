<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

iniciar_sessao();

if (usuario_logado()) {
    header('Location: index.php');
    exit;
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = 'Informe o e-mail e a senha.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        try {
            if (fazer_login($email, $senha)) {
                header('Location: ' . redirecionar_apos_login());
                exit;
            }
            $erro = 'E-mail ou senha inválidos.';
        } catch (Throwable $e) {
            error_log('Falha no login: ' . $e->getMessage());
            $erro = 'Não foi possível acessar o banco de dados. Tente novamente em instantes.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar — Controle</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="auth-wrap">
        <main id="conteudo-principal" class="container container--estreito auth-card" tabindex="-1">
            <div class="card">
                <p class="auth-marca">Controle</p>
                <h1 class="pagina-titulo">Entrar</h1>
                <p class="pagina-subtitulo">Acesse o painel com seu e-mail e senha.</p>

                <?php if ($erro !== ''): ?>
                    <div class="alerta alerta--erro" role="alert">
                        <span class="alerta__icone" aria-hidden="true">!</span>
                        <p><?= escapar_html($erro) ?></p>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" autocomplete="username" required maxlength="190" value="<?= escapar_html($email) ?>" placeholder="nome@exemplo.com">
                    </div>
                    <div class="campo">
                        <label for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="botao botao--bloco">Entrar</button>
                </form>

                <p class="ajuda-campo" style="margin-top:14px;">Acesso de teste: <code>admin@controle.com.br</code> / <code>Contr013</code></p>

                <nav class="auth-links" aria-label="Páginas públicas">
                    <a href="quem-somos.php">Quem somos</a>
                    <a href="como-chegar.php">Como chegar</a>
                </nav>
            </div>
        </main>
    </div>
</body>
</html>
