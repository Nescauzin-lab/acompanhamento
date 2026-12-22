<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/professores.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: professores.php');
    exit;
}

$id = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    header('Location: professores.php?status=erro');
    exit;
}

try {
    $pdo = obter_pdo();
    $existe = professor_buscar($pdo, $usuarioId, $id);
    if ($existe === null) {
        header('Location: professores.php?status=nao_encontrado');
        exit;
    }

    $ok = professor_excluir($pdo, $usuarioId, $id);
    header('Location: professores.php?status=' . ($ok ? 'excluido' : 'erro'));
    exit;
} catch (Throwable $e) {
    error_log('Erro ao excluir professor: ' . $e->getMessage());
    header('Location: professores.php?status=erro');
    exit;
}
