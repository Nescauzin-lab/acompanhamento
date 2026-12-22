<?php

declare(strict_types=1);

require_once __DIR__ . '/../db/conexao.php';

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $config = obter_config();
    $nome = (string) ($config['app']['session_name'] ?? 'controle_sessao');
    if ($nome === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $nome)) {
        $nome = 'controle_sessao';
    }

    session_name($nome);
    session_start();
}

function usuario_logado(): bool
{
    iniciar_sessao();
    return isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']) && $_SESSION['usuario_id'] > 0;
}

function usuario_atual(): ?array
{
    if (!usuario_logado()) {
        return null;
    }

    return [
        'id' => $_SESSION['usuario_id'],
        'nome' => (string) ($_SESSION['usuario_nome'] ?? ''),
        'email' => (string) ($_SESSION['usuario_email'] ?? ''),
        'perfil' => (string) ($_SESSION['usuario_perfil'] ?? ''),
    ];
}

function exigir_login(): void
{
    if (usuario_logado()) {
        return;
    }

    $destino = $_SERVER['REQUEST_URI'] ?? '/controle/index.php';
    iniciar_sessao();
    $_SESSION['redirigir_apos_login'] = is_string($destino) ? $destino : '/controle/index.php';

    header('Location: login.php');
    exit;
}

function fazer_login(string $email, string $senha): bool
{
    iniciar_sessao();

    $email = trim(mb_strtolower($email));
    if ($email === '' || $senha === '') {
        return false;
    }

    try {
        $pdo = obter_pdo();
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('Erro ao autenticar usuário: ' . $e->getMessage());
        throw new RuntimeException('Não foi possível conectar ao banco de dados.');
    }

    if (!is_array($usuario) || !isset($usuario['password_hash']) || !is_string($usuario['password_hash'])) {
        return false;
    }

    if (!password_verify($senha, $usuario['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = (string) ($usuario['name'] ?? '');
    $_SESSION['usuario_email'] = (string) ($usuario['email'] ?? '');
    $_SESSION['usuario_perfil'] = (string) ($usuario['role'] ?? '');

    return true;
}

function fazer_logout(): void
{
    iniciar_sessao();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', (bool) ($params['secure'] ?? false), (bool) ($params['httponly'] ?? true));
    }

    session_destroy();
}

function redirecionar_apos_login(): string
{
    iniciar_sessao();
    $destino = $_SESSION['redirigir_apos_login'] ?? 'index.php';
    unset($_SESSION['redirigir_apos_login']);

    if (!is_string($destino) || $destino === '' || strpos($destino, "\n") !== false || strpos($destino, "\r") !== false) {
        return 'index.php';
    }

    // Aceita apenas caminhos locais do sistema.
    if (preg_match('#^/controle/[a-zA-Z0-9_\-./?=&%]*$#', $destino) === 1) {
        return $destino;
    }

    if (preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $destino) === 1) {
        return $destino;
    }

    return 'index.php';
}

if (!function_exists('escapar_html')) {
    function escapar_html(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
