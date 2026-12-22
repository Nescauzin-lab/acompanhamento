<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function atividade_status_permitidos(): array
{
    return ['PENDENTE', 'EM_ANDAMENTO', 'CONCLUIDA', 'CANCELADA', 'INATIVA'];
}

function atividade_status_rotulo(string $status): string
{
    $mapa = [
        'PENDENTE' => 'Pendente',
        'EM_ANDAMENTO' => 'Em andamento',
        'CONCLUIDA' => 'ConcluÃ­da',
        'CANCELADA' => 'Cancelada',
        'INATIVA' => 'Inativa',
    ];
    return $mapa[$status] ?? $status;
}

function atividade_listar(PDO $pdo, int $usuarioId): array
{
    $sql = 'SELECT a.id, a.titulo, a.descricao, a.prazo_em, a.status, a.criada_em,
                   d.nome AS disciplina_nome, d.codigo AS disciplina_codigo
            FROM atividades a
            INNER JOIN disciplinas d ON d.id = a.disciplina_id AND d.usuario_id = a.usuario_id
            WHERE a.usuario_id = ?
            ORDER BY (a.prazo_em IS NULL) ASC, a.prazo_em ASC, d.nome ASC, a.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuarioId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

function atividade_buscar(PDO $pdo, int $usuarioId, int $id): ?array
{
    $sql = 'SELECT a.id, a.usuario_id, a.disciplina_id, a.titulo, a.descricao, a.prazo_em, a.status,
                   a.concluida_em, a.concluida_por_usuario_id, a.criada_em, a.atualizada_em,
                   d.nome AS disciplina_nome, d.codigo AS disciplina_codigo, d.situacao AS disciplina_situacao,
                   u.name AS concluida_por_nome
            FROM atividades a
            INNER JOIN disciplinas d ON d.id = a.disciplina_id AND d.usuario_id = a.usuario_id
            LEFT JOIN users u ON u.id = a.concluida_por_usuario_id
            WHERE a.id = ? AND a.usuario_id = ?
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $usuarioId]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function atividade_listar_disciplinas(PDO $pdo, int $usuarioId): array
{
    $stmt = $pdo->prepare('SELECT id, codigo, nome, situacao FROM disciplinas WHERE usuario_id = ? ORDER BY nome ASC, codigo ASC');
    $stmt->execute([$usuarioId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

function atividade_disciplina_valida(PDO $pdo, int $usuarioId, int $disciplinaId): bool
{
    $stmt = $pdo->prepare('SELECT id FROM disciplinas WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$disciplinaId, $usuarioId]);
    return $stmt->fetch() !== false;
}

function atividade_normalizar_prazo(string $valor): ?string
{
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }
    // aceita formato datetime-local (Y-m-d\TH:i) ou Y-m-d H:i
    $valor = str_replace('T', ' ', $valor);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $valor) === 1) {
        $valor .= ':00';
    }
    $data = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $valor);
    $erros = DateTimeImmutable::getLastErrors();
    if ($data === false || ($erros !== false && (($erros['warning_count'] ?? 0) > 0 || ($erros['error_count'] ?? 0) > 0))) {
        return null;
    }
    return $data->format('Y-m-d H:i:s');
}

function atividade_validar(PDO $pdo, int $usuarioId, array $dados): array
{
    $erros = [];
    $titulo = trim((string) ($dados['titulo'] ?? ''));
    $descricao = trim((string) ($dados['descricao'] ?? ''));
    $disciplinaIdRaw = (string) ($dados['disciplina_id'] ?? '');
    $prazoRaw = (string) ($dados['prazo_em'] ?? '');
    $status = strtoupper(trim((string) ($dados['status'] ?? 'PENDENTE')));

    $disciplinaId = 0;
    if ($disciplinaIdRaw === '' || !ctype_digit($disciplinaIdRaw) || (int) $disciplinaIdRaw <= 0) {
        $erros['disciplina_id'] = 'Selecione uma disciplina.';
    } else {
        $disciplinaId = (int) $disciplinaIdRaw;
        if (!atividade_disciplina_valida($pdo, $usuarioId, $disciplinaId)) {
            $erros['disciplina_id'] = 'Disciplina invÃ¡lida.';
        }
    }

    if ($titulo === '') {
        $erros['titulo'] = 'Informe o tÃ­tulo da atividade.';
    } elseif (mb_strlen($titulo) > 150) {
        $erros['titulo'] = 'O tÃ­tulo deve ter no mÃ¡ximo 150 caracteres.';
    }

    if ($descricao === '') {
        $erros['descricao'] = 'Informe a descriÃ§Ã£o da atividade.';
    }

    $prazoEm = null;
    if (trim($prazoRaw) !== '') {
        $prazoEm = atividade_normalizar_prazo($prazoRaw);
        if ($prazoEm === null) {
            $erros['prazo_em'] = 'Informe um prazo vÃ¡lido (data e hora).';
        }
    }

    if (!in_array($status, atividade_status_permitidos(), true)) {
        $erros['status'] = 'Selecione um status vÃ¡lido.';
    }

    return [
        'erros' => $erros,
        'valores' => [
            'disciplina_id' => $disciplinaId,
            'titulo' => $titulo,
            'descricao' => $descricao,
            'prazo_em' => $prazoEm,
            'status' => $status,
        ],
    ];
}

function atividade_criar(PDO $pdo, int $usuarioId, array $dados): int
{
    $concluidaEm = null;
    $concluidaPor = null;
    if ($dados['status'] === 'CONCLUIDA') {
        $concluidaEm = date('Y-m-d H:i:s');
        $concluidaPor = $usuarioId;
    }

    $stmt = $pdo->prepare('INSERT INTO atividades (usuario_id, disciplina_id, titulo, descricao, prazo_em, status, concluida_em, concluida_por_usuario_id)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $usuarioId,
        $dados['disciplina_id'],
        $dados['titulo'],
        $dados['descricao'],
        $dados['prazo_em'],
        $dados['status'],
        $concluidaEm,
        $concluidaPor,
    ]);
    return (int) $pdo->lastInsertId();
}

function atividade_atualizar(PDO $pdo, int $usuarioId, int $id, array $dados, ?array $atual = null): bool
{
    $concluidaEm = $atual['concluida_em'] ?? null;
    $concluidaPor = $atual['concluida_por_usuario_id'] ?? null;

    if ($dados['status'] === 'CONCLUIDA') {
        // registra/sobrescreve ao concluir
        if (($atual['status'] ?? '') !== 'CONCLUIDA' || $concluidaEm === null) {
            $concluidaEm = date('Y-m-d H:i:s');
        }
        $concluidaPor = $usuarioId;
    } elseif (($atual['status'] ?? '') === 'CONCLUIDA' && $dados['status'] === 'EM_ANDAMENTO') {
        // desmarcar concluÃ­da: volta para em andamento e sobrescreve/limpa registro
        $concluidaEm = null;
        $concluidaPor = null;
    } elseif ($dados['status'] !== 'CONCLUIDA') {
        // mantÃ©m consistÃªncia: estados nÃ£o concluÃ­dos nÃ£o guardam conclusÃ£o
        if ($dados['status'] === 'PENDENTE' || $dados['status'] === 'CANCELADA' || $dados['status'] === 'INATIVA') {
            $concluidaEm = null;
            $concluidaPor = null;
        }
    }

    $stmt = $pdo->prepare('UPDATE atividades
                           SET disciplina_id = ?, titulo = ?, descricao = ?, prazo_em = ?, status = ?, concluida_em = ?, concluida_por_usuario_id = ?
                           WHERE id = ? AND usuario_id = ?');
    $stmt->execute([
        $dados['disciplina_id'],
        $dados['titulo'],
        $dados['descricao'],
        $dados['prazo_em'],
        $dados['status'],
        $concluidaEm,
        $concluidaPor,
        $id,
        $usuarioId,
    ]);
    return $stmt->rowCount() > 0;
}

function atividade_excluir(PDO $pdo, int $usuarioId, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM atividades WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $usuarioId]);
    return $stmt->rowCount() > 0;
}

if (!function_exists('formatar_data_hora_br')) {
function formatar_data_hora_br(?string $valor): string
{
    if ($valor === null || trim($valor) === '') {
        return '-';
    }
    $data = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($valor));
    return $data ? $data->format('d/m/Y H:i') : $valor;
}
}

function formatar_datetime_local(?string $valor): string
{
    if ($valor === null || trim($valor) === '') {
        return '';
    }
    $data = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($valor));
    return $data ? $data->format('Y-m-d\TH:i') : '';
}
