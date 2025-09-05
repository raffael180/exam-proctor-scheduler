<?php
// disciplinas.php - CRUD de Disciplinas (simplificado)
require 'db.php';
$acao = $_REQUEST['acao'] ?? 'listar';
$id = $_REQUEST['id'] ?? null;

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {
    $nome = $_POST['nome'];
    if (empty($id)) {
        $stmt = $pdo->prepare("INSERT INTO disciplinas (nome) VALUES (?)");
        $stmt->execute([$nome]);
    } else {
        $stmt = $pdo->prepare("UPDATE disciplinas SET nome = ? WHERE id = ?");
        $stmt->execute([$nome, $id]);
    }
    header("Location: disciplinas.php");
    exit;
}

// Deletar
if ($acao === 'deletar' && $id) {
    $stmt = $pdo->prepare("DELETE FROM disciplinas WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: disciplinas.php");
    exit;
}

$disciplina = null;
if ($acao === 'form' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM disciplinas WHERE id = ?");
    $stmt->execute([$id]);
    $disciplina = $stmt->fetch(PDO::FETCH_ASSOC);
}

$disciplinas = $pdo->query("SELECT * FROM disciplinas ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Disciplinas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">Gerenciar Disciplinas</h1>
    <a href="index.php" class="btn btn-secondary mb-3">Voltar ao Menu</a>

    <div class="card mb-4">
        <div class="card-header"><?= $id ? 'Editar Disciplina' : 'Nova Disciplina' ?></div>
        <div class="card-body">
            <form action="disciplinas.php" method="post">
                <input type="hidden" name="id" value="<?= $disciplina['id'] ?? '' ?>">
                <div class="mb-3">
                    <label for="nome" class="form-label">Nome da Disciplina</label>
                    <input type="text" class="form-control" id="nome" name="nome" value="<?= $disciplina['nome'] ?? '' ?>" required>
                </div>
                <button type="submit" name="salvar" class="btn btn-primary">Salvar</button>
                <a href="disciplinas.php" class="btn btn-light">Cancelar</a>
            </form>
        </div>
    </div>

    <h2 class="mt-5">Disciplinas Cadastradas</h2>
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($disciplinas as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['id']) ?></td>
                <td><?= htmlspecialchars($d['nome']) ?></td>
                <td>
                    <a href="?acao=form&id=<?= $d['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                    <a href="?acao=deletar&id=<?= $d['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza?')">Deletar</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>