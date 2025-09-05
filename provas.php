<?php
// provas.php - CRUD de Provas (com seleção dinâmica de professor)
require 'db.php';
$acao = $_REQUEST['acao'] ?? 'listar';
$id = $_REQUEST['id'] ?? null;

$turmas = ['101', '102', '103', '104', '201', '202', '203', '204', '301', '302', '303', '304'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {
    $id_disciplina = $_POST['id_disciplina'];
    $id_professor = $_POST['id_professor']; // Agora vem direto do formulário
    $id_turma = $_POST['id_turma'];
    $data_prova = $_POST['data_prova'];
    
    if (empty($id)) {
        $stmt = $pdo->prepare("INSERT INTO provas (id_disciplina, id_professor, id_turma, data_prova) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_disciplina, $id_professor, $id_turma, $data_prova]);
    } else {
        $stmt = $pdo->prepare("UPDATE provas SET id_disciplina = ?, id_professor = ?, id_turma = ?, data_prova = ? WHERE id = ?");
        $stmt->execute([$id_disciplina, $id_professor, $id_turma, $data_prova, $id]);
    }
    header("Location: provas.php");
    exit;
}

if ($acao === 'deletar' && $id) {
    $stmt = $pdo->prepare("DELETE FROM provas WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: provas.php");
    exit;
}

$prova = null;
if ($acao === 'form' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM provas WHERE id = ?");
    $stmt->execute([$id]);
    $prova = $stmt->fetch(PDO::FETCH_ASSOC);
}

$provas = $pdo->query("SELECT pr.id, pr.data_prova, pr.id_turma, d.nome as disciplina_nome, p.nome as professor_nome FROM provas pr JOIN disciplinas d ON pr.id_disciplina = d.id JOIN professores p ON pr.id_professor = p.id ORDER BY pr.data_prova DESC, pr.id_turma ASC")->fetchAll(PDO::FETCH_ASSOC);
$disciplinas = $pdo->query("SELECT id, nome FROM disciplinas ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Provas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">Gerenciar Provas</h1>
    <a href="index.php" class="btn btn-secondary mb-3">Voltar ao Menu</a>

    <div class="card mb-4">
        <div class="card-header"><?= $id ? 'Editar Prova' : 'Agendar Nova Prova' ?></div>
        <div class="card-body">
            <form action="provas.php" method="post">
                <input type="hidden" name="id" value="<?= $prova['id'] ?? '' ?>">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="data_prova" class="form-label">Data da Prova</label>
                        <input type="date" class="form-control" id="data_prova" name="data_prova" value="<?= $prova['data_prova'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="id_turma" class="form-label">Turma</label>
                        <select class="form-select" id="id_turma" name="id_turma" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($turmas as $turma): ?>
                            <option value="<?= $turma ?>" <?= (($prova['id_turma'] ?? '') == $turma) ? 'selected' : '' ?>>Turma <?= $turma ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="id_disciplina" class="form-label">Disciplina</label>
                        <select class="form-select" id="id_disciplina" name="id_disciplina" required>
                            <option value="">Selecione uma disciplina...</option>
                            <?php foreach ($disciplinas as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= (($prova['id_disciplina'] ?? '') == $d['id']) ? 'selected' : '' ?>><?= htmlspecialchars($d['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="id_professor" class="form-label">Professor da Prova</label>
                        <select class="form-select" id="id_professor" name="id_professor" required disabled>
                            <option value="">Selecione a disciplina primeiro</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="salvar" class="btn btn-primary">Salvar Prova</button>
                <a href="provas.php" class="btn btn-light">Cancelar</a>
            </form>
        </div>
    </div>

    <h2 class="mt-5">Provas Agendadas</h2>
    <table class="table table-striped table-hover">
        <thead><tr><th>Data</th><th>Turma</th><th>Disciplina</th><th>Professor da Prova</th><th>Ações</th></tr></thead>
        <tbody>
            <?php foreach ($provas as $p): ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($p['data_prova']))) ?></td>
                <td><?= htmlspecialchars($p['id_turma']) ?></td>
                <td><?= htmlspecialchars($p['disciplina_nome']) ?></td>
                <td><?= htmlspecialchars($p['professor_nome']) ?></td>
                <td>
                    <a href="?acao=form&id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                    <a href="?acao=deletar&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza?')">Deletar</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// Lógica para carregar professores dinamicamente
document.addEventListener('DOMContentLoaded', function() {
    const disciplinaSelect = document.getElementById('id_disciplina');
    const professorSelect = document.getElementById('id_professor');
    const idProfessorSalvo = '<?= $prova['id_professor'] ?? '' ?>';

    disciplinaSelect.addEventListener('change', function() {
        const disciplinaId = this.value;
        professorSelect.innerHTML = '<option value="">Carregando...</option>';
        professorSelect.disabled = true;

        if (!disciplinaId) {
            professorSelect.innerHTML = '<option value="">Selecione a disciplina primeiro</option>';
            return;
        }

        fetch(`get_professores_por_disciplina.php?id_disciplina=${disciplinaId}`)
            .then(response => response.json())
            .then(data => {
                professorSelect.innerHTML = '<option value="">Selecione um professor...</option>';
                data.forEach(professor => {
                    const option = document.createElement('option');
                    option.value = professor.id;
                    option.textContent = professor.nome;
                    professorSelect.appendChild(option);
                });
                professorSelect.disabled = false;
            })
            .catch(error => {
                console.error('Erro ao buscar professores:', error);
                professorSelect.innerHTML = '<option value="">Erro ao carregar</option>';
            });
    });
    
    // Se for um formulário de edição, carrega os professores da disciplina já salva
    if (disciplinaSelect.value) {
        // Simula o evento de change para carregar a lista de professores
        disciplinaSelect.dispatchEvent(new Event('change'));
        // Aguarda um pouco para a requisição terminar e depois seleciona o professor salvo
        setTimeout(() => {
            if(idProfessorSalvo) {
                professorSelect.value = idProfessorSalvo;
            }
        }, 500); // 500ms de espera
    }
});
</script>

</body>
</html>