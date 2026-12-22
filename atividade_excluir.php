<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/atividades.php';

exigir_login();
$usuario = usuario_atual();
$usuarioId = (int) ($usuario['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: atividades.php');
    exit;
}

$id = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    header('Location: atividades.php?status=erro');
    exit;
}

try {
    $pdo = obter_pdo();
    $existe = atividade_buscar($pdo, $usuarioId, $id);
    if ($existe === null) {
        header('Location: atividades.php?status=nao_encontrado');
        exit;
    }
    $ok = atividade_excluir($pdo, $usuarioId, $id);
    header('Location: atividades.php?status=' . ($ok ? 'excluido' : 'erro'));
    exit;
} catch (Throwable $e) {
    error_log('Erro ao excluir atividade: ' . $e->getMessage());
    header('Location: atividades.php?status=erro');
    exit;
}
