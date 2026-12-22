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
    <title>Quem somos — Controle</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
    <div class="container container--medio">
        <header class="topo">
            <a class="marca" href="<?= $logado ? 'index.php' : 'login.php' ?>">Controle</a>
            <nav class="nav" aria-label="Navegação principal">
                <a href="quem-somos.php" aria-current="page">Quem somos</a>
                <a href="como-chegar.php">Como chegar</a>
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
            <h1 class="pagina-titulo">Quem somos</h1>
            <p class="pagina-subtitulo">Conheça o propósito do Controle.</p>

            <div class="bloco-info">
                <p><span class="rotulo">O que é o Controle</span>
                O <strong>Controle</strong> é uma ferramenta web para ajudar estudantes do ensino técnico federal a acompanhar prazos de tarefas publicadas pelos professores.</p>
            </div>
            <div class="bloco-info">
                <p><span class="rotulo">Nosso objetivo</span>
                Reunir em um painel claro o que vence hoje, o que vence em breve e o que já está atrasado, evitando esquecimentos.</p>
            </div>
            <div class="bloco-info">
                <p><span class="rotulo">Como usar</span>
                Faça login para acessar o painel de prazos. As páginas “Quem somos” e “Como chegar” podem ser consultadas sem autenticação.</p>
            </div>

            <p class="rodape-pagina">Para ver suas tarefas e prazos, <a href="<?= $logado ? 'index.php' : 'login.php' ?>"><?= $logado ? 'acesse o painel' : 'faça login' ?></a>.</p>
        </main>
    </div>
</body>
</html>
