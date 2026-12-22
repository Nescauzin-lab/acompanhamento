<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function professor_listar(PDO $pdo, int $usuarioId): array
{
    $stmt = $pdo->prepare('SELECT id, nome, email, criado_em, atualizado_em FROM professores WHERE usuario_id = ? ORDER BY nome ASC, id ASC');
    $stmt->execute([$usuarioId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

function professor_buscar(PDO $pdo, int $usuarioId, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, email, criado_em, atualizado_em FROM professores WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$id, $usuarioId]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function professor_validar(array $dados): array
{
    $erros = [];
    $nome = trim((string) ($dados['nome'] ?? ''));
    $email = trim((string) ($dados['email'] ?? ''));

    if ($nome === '') {
        $erros['nome'] = 'Informe o nome do professor.';
    } elseif (mb_strlen($nome) > 120) {
        $erros['nome'] = 'O nome deve ter no máximo 120 caracteres.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Informe um e-mail válido.';
    } elseif (mb_strlen($email) > 190) {
        $erros['email'] = 'O e-mail deve ter no máximo 190 caracteres.';
    }

    return [
        'erros' => $erros,
        'valores' => ['nome' => $nome, 'email' => $email],
    ];
}

function professor_criar(PDO $pdo, int $usuarioId, array $dados): int
{
    $stmt = $pdo->prepare('INSERT INTO professores (usuario_id, nome, email) VALUES (?, ?, ?)');
    $stmt->execute([$usuarioId, $dados['nome'], $dados['email'] !== '' ? $dados['email'] : null]);
    return (int) $pdo->lastInsertId();
}

function professor_atualizar(PDO $pdo, int $usuarioId, int $id, array $dados): bool
{
    $stmt = $pdo->prepare('UPDATE professores SET nome = ?, email = ? WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$dados['nome'], $dados['email'] !== '' ? $dados['email'] : null, $id, $usuarioId]);
    return $stmt->rowCount() > 0;
}

function professor_excluir(PDO $pdo, int $usuarioId, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM professores WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $usuarioId]);
    return $stmt->rowCount() > 0;
}

if (!function_exists('formatar_data_hora_br')) {
    function formatar_data_hora_br(?string $valor): string
    {
        if ($valor === null || trim($valor) === '') {
            return '-';
        }
        $data = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $valor);
        return $data ? $data->format('d/m/Y H:i') : $valor;
    }
}
