<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
iniciar_sessao();
$logado = usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Como chegar — Controle</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="container container--medio">
        <header class="topo">
            <a class="marca" href="<?= $logado ? 'index.php' : 'login.php' ?>">Controle</a>
            <nav class="nav" aria-label="Navegação principal">
                <a href="quem-somos.php">Quem somos</a>
                <a href="como-chegar.php" aria-current="page">Como chegar</a>
                <?php if ($logado): ?>
                    <a href="index.php">Painel</a>
                    <a href="atividades.php">Atividades</a>
                    <a href="logout.php">Sair</a>
                <?php else: ?>
                    <a href="login.php">Entrar</a>
                <?php endif; ?>
            </nav>
        </header>

        <main id="conteudo-principal" class="card" tabindex="-1">
            <p class="auth-marca">Página pública</p>
            <h1 class="pagina-titulo">Como chegar</h1>
            <p class="pagina-subtitulo">Informações de localização e atendimento.</p>

            <div class="bloco-info">
                <p><span class="rotulo">Endereço</span>
                Instituto Federal (ambiente de teste) — bloco didático, sala do suporte acadêmico.</p>
            </div>
            <div class="bloco-info">
                <p><span class="rotulo">Horário de atendimento</span>
                Segunda a sexta, das 8h às 17h.</p>
            </div>
            <div class="bloco-info">
                <p><span class="rotulo">Contato</span>
                E-mail: <a href="mailto:suporte@controle.local">suporte@controle.local</a></p>
            </div>

            <p class="rodape-pagina">Esta página é pública. O painel de prazos exige <a href="<?= $logado ? 'index.php' : 'login.php' ?>"><?= $logado ? 'acesso pelo painel' : 'login' ?></a>.</p>
        </main>
    </div>
</body>
</html>
