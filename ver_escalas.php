<?php
require 'db.php';

$escalas_finais = [];
$mensagem = '';
$tipo_mensagem = '';
$data_consulta = $_GET['data_consulta'] ?? null;

// O bloco de exclusão continua o mesmo e funciona corretamente.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'deletar') {
    $data_para_deletar = $_POST['data_escala_deletar'];
    $pdo->beginTransaction();
    try {
        $stmt_fiscais = $pdo->prepare("SELECT id_professor_fiscal FROM escala_provas WHERE data_prova = ?");
        $stmt_fiscais->execute([$data_para_deletar]);
        $ids_professores = $stmt_fiscais->fetchAll(PDO::FETCH_COLUMN, 0);

        if ($ids_professores) {
            $stmt_update = $pdo->prepare("UPDATE professores SET vezes_fiscalizou = GREATEST(0, vezes_fiscalizou - 1) WHERE id = ?");
            foreach ($ids_professores as $id_prof) {
                $stmt_update->execute([$id_prof]);
            }
        }
        $stmt_delete = $pdo->prepare("DELETE FROM escala_provas WHERE data_prova = ?");
        $stmt_delete->execute([$data_para_deletar]);
        
        $pdo->commit();
        $mensagem = "Escala de " . date('d/m/Y', strtotime($data_para_deletar)) . " foi excluída com sucesso!";
        $tipo_mensagem = 'success';
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensagem = "Erro ao excluir a escala: " . $e->getMessage();
        $tipo_mensagem = 'danger';
    }
    $data_consulta = null; 
}

// Buscar todas as datas que já possuem uma escala gerada
$stmt_datas = $pdo->query("SELECT DISTINCT data_prova FROM escala_provas ORDER BY data_prova DESC");
$datas_com_escala = $stmt_datas->fetchAll(PDO::FETCH_COLUMN, 0);

if ($data_consulta) {
    // Passo 1 - Buscar os fiscais de forma limpa, sem duplicar
    $fiscais_por_turma = [];
    $stmt_fiscais = $pdo->prepare(
        "SELECT e.id_turma, p.nome as fiscal_nome
         FROM escala_provas e 
         JOIN professores p ON e.id_professor_fiscal = p.id
         WHERE e.data_prova = ? 
         ORDER BY e.id_turma, p.nome"
    );
    $stmt_fiscais->execute([$data_consulta]);
    while ($row = $stmt_fiscais->fetch(PDO::FETCH_ASSOC)) {
        $fiscais_por_turma[$row['id_turma']][] = $row['fiscal_nome'];
    }

    // Passo 2 - Buscar as provas e seus respectivos professores, de forma separada
    $provas_por_turma = [];
    $stmt_provas = $pdo->prepare(
        "SELECT pr.id_turma, d.nome as disciplina_nome, p.nome as prof_prova_nome
         FROM provas pr
         JOIN disciplinas d ON pr.id_disciplina = d.id
         JOIN professores p ON pr.id_professor = p.id
         WHERE pr.data_prova = ?
         ORDER BY pr.id_turma, d.nome"
    );
    $stmt_provas->execute([$data_consulta]);
    while ($row = $stmt_provas->fetch(PDO::FETCH_ASSOC)) {
        // Formata a string para exibição
        $provas_por_turma[$row['id_turma']][] = "{$row['disciplina_nome']} ({$row['prof_prova_nome']})";
    }

    // Passo 3 - Juntar os dois resultados em uma estrutura final
    $turmas_do_dia = array_keys($fiscais_por_turma); // Pega as turmas que tiveram fiscalização
    foreach ($turmas_do_dia as $turma) {
        $escalas_finais[$turma] = [
            'fiscais' => $fiscais_por_turma[$turma] ?? [],
            'provas'  => $provas_por_turma[$turma] ?? ['Nenhuma prova agendada para esta turma'] // Garante que algo seja exibido
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Visualizar Escalas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">Visualizar Escalas Geradas</h1>
    <a href="index.php" class="btn btn-secondary mb-3">Voltar ao Menu</a>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipo_mensagem ?> mt-3"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header">Consultar escala salva</div>
        <div class="card-body">
            <form action="ver_escalas.php" method="get" id="formConsulta">
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <label for="data_consulta" class="form-label">Selecione a data da escala:</label>
                        <select class="form-select" id="data_consulta" name="data_consulta" onchange="this.form.submit()">
                            <option value="">Selecione uma data...</option>
                            <?php foreach ($datas_com_escala as $data): ?>
                                <option value="<?= htmlspecialchars($data) ?>" <?= ($data_consulta == $data) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(date('d/m/Y', strtotime($data))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if ($data_consulta && empty($escalas_finais) && !$mensagem): ?>
        <div class="alert alert-warning mt-4">Nenhuma escala encontrada para a data selecionada.</div>
    <?php elseif (!empty($escalas_finais)): ?>
        <div class="d-flex justify-content-between align-items-center mt-5">
            <h2 class="mb-0">Escala de <?= htmlspecialchars(date('d/m/Y', strtotime($data_consulta))) ?></h2>
            <form action="ver_escalas.php" method="post" onsubmit="return confirm('ATENÇÃO: Isso irá reverter a contagem de fiscalização de TODOS os professores nesta data. Deseja continuar?');">
                <input type="hidden" name="acao" value="deletar">
                <input type="hidden" name="data_escala_deletar" value="<?= htmlspecialchars($data_consulta) ?>">
                <button type="submit" class="btn btn-danger">Excluir Escala Deste Dia</button>
            </form>
        </div>
        <hr>
        <table class="table table-bordered table-hover">
            <thead class="table-primary">
                <tr>
                    <th>Turma</th>
                    <th>Fiscais Designados</th>
                    <th>Provas Aplicadas (Disciplina e Professor)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($escalas_finais as $turma => $dados): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($turma) ?></strong></td>
                    <td><?= implode('<br>', array_map('htmlspecialchars', $dados['fiscais'])) ?></td>
                    <td><?= implode('<br>', array_map('htmlspecialchars', $dados['provas'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>