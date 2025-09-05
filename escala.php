<?php
require 'db.php';

$escala_gerada = [];
$mensagem = '';
$tipo_mensagem = 'danger'; // Default para erro
$data_escala = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gerar_escala'])) {
    $data_escala = $_POST['data_escala'];
    $pdo->beginTransaction();

    try {
        // 1. Verificar se já existe escala para esta data
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM escala_provas WHERE data_prova = ?");
        $stmt_check->execute([$data_escala]);
        if ($stmt_check->fetchColumn() > 0) {
            throw new Exception("Já existe uma escala gerada para esta data. Exclua a anterior para gerar uma nova.");
        }

        // 2. Buscar as turmas que têm prova na data selecionada
        $stmt_turmas_com_prova = $pdo->prepare("SELECT DISTINCT id_turma FROM provas WHERE data_prova = ? ORDER BY id_turma ASC");
        $stmt_turmas_com_prova->execute([$data_escala]);
        $turmas_com_prova = $stmt_turmas_com_prova->fetchAll(PDO::FETCH_COLUMN, 0);

        if (empty($turmas_com_prova)) {
            throw new Exception("Não é possível gerar a escala, pois não há nenhuma prova agendada para esta data.");
        }
        
        // 3. Identificar professores que NÃO PODEM fiscalizar
        $stmt_prof_com_prova = $pdo->prepare("SELECT DISTINCT id_professor FROM provas WHERE data_prova = ?");
        $stmt_prof_com_prova->execute([$data_escala]);
        $professores_impedidos = $stmt_prof_com_prova->fetchAll(PDO::FETCH_COLUMN, 0);
        $professores_impedidos[] = 0;

        // 4. Buscar professores disponíveis (já ordenados por justiça)
        $placeholders = implode(',', array_fill(0, count($professores_impedidos), '?'));
        $sql_disponiveis = "SELECT id, nome FROM professores WHERE id NOT IN ($placeholders) ORDER BY vezes_fiscalizou ASC, RAND()";
        $stmt_disponiveis = $pdo->prepare($sql_disponiveis);
        $stmt_disponiveis->execute($professores_impedidos);
        $professores_disponiveis = $stmt_disponiveis->fetchAll(PDO::FETCH_ASSOC);
        $total_disponiveis = count($professores_disponiveis);

        // 5. Calcular necessidade e definir mensagens de status
        $total_turmas_com_prova = count($turmas_com_prova);
        $total_fiscais_necessarios_minimo = $total_turmas_com_prova;
        $total_fiscais_necessarios_ideal = $total_turmas_com_prova * 2;

        if ($total_disponiveis < $total_fiscais_necessarios_minimo) {
            throw new Exception("ERRO CRÍTICO: Professores insuficientes. Necessário no mínimo $total_fiscais_necessarios_minimo para as $total_turmas_com_prova turmas com prova. Disponíveis: $total_disponiveis.");
        } elseif ($total_disponiveis < $total_fiscais_necessarios_ideal) {
            $mensagem = "Aviso: Não há professores suficientes ($total_disponiveis) para alocar 2 fiscais em todas as $total_turmas_com_prova turmas. A escala foi gerada garantindo no mínimo 1 fiscal por turma.";
            $tipo_mensagem = 'warning';
        } else {
            $mensagem = "Escala gerada com 2 fiscais por turma e salva no banco de dados com sucesso!";
            $tipo_mensagem = 'success';
        }

        // 6. Lógica de alocação em duas passagens
        $stmt_insert_escala = $pdo->prepare("INSERT INTO escala_provas (id_turma, data_prova, id_professor_fiscal) VALUES (?, ?, ?)");
        $stmt_update_fiscalizou = $pdo->prepare("UPDATE professores SET vezes_fiscalizou = vezes_fiscalizou + 1 WHERE id = ?");
        
        $fiscal_idx = 0;

        // Passagem 1: Garante UM fiscal para CADA turma (na ordem padrão).
        foreach ($turmas_com_prova as $turma) {
            $escala_gerada[$turma] = [];
            if (isset($professores_disponiveis[$fiscal_idx])) {
                $fiscal = $professores_disponiveis[$fiscal_idx];
                $stmt_insert_escala->execute([$turma, $data_escala, $fiscal['id']]);
                $stmt_update_fiscalizou->execute([$fiscal['id']]);
                $escala_gerada[$turma][] = $fiscal['nome'];
                $fiscal_idx++;
            }
        }

        // Embaralha a ordem das turmas ANTES de distribuir o segundo fiscal.
        $turmas_para_segundo_fiscal = $turmas_com_prova;
        shuffle($turmas_para_segundo_fiscal);

        // Passagem 2: Distribui os professores restantes como o SEGUNDO fiscal na ordem embaralhada.
        foreach ($turmas_para_segundo_fiscal as $turma) {
            if (isset($professores_disponiveis[$fiscal_idx])) {
                $fiscal = $professores_disponiveis[$fiscal_idx];
                $stmt_insert_escala->execute([$turma, $data_escala, $fiscal['id']]);
                $stmt_update_fiscalizou->execute([$fiscal['id']]);
                $escala_gerada[$turma][] = $fiscal['nome'];
                $fiscal_idx++;
            } else {
                break; 
            }
        }

        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $mensagem = $e->getMessage();
        $tipo_mensagem = 'danger';
        $escala_gerada = [];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gerar Escala de Fiscais</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">Gerar Escala de Fiscais (2 por Turma)</h1>
    <a href="index.php" class="btn btn-secondary mb-3">Voltar ao Menu</a>

    <div class="card">
        <div class="card-header">Selecione a data da prova</div>
        <div class="card-body">
            <form action="escala.php" method="post">
                <div class="row align-items-end">
                    <div class="col-md-4">
                        <label for="data_escala" class="form-label">Data</label>
                        <input type="date" class="form-control" id="data_escala" name="data_escala" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="gerar_escala" class="btn btn-primary">Gerar Escala Automática</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipo_mensagem ?> mt-4"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <?php if (!empty($escala_gerada)): ?>
        <h2 class="mt-5">Escala Gerada para <?= htmlspecialchars(date('d/m/Y', strtotime($data_escala))) ?></h2>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Turma</th>
                    <th>Professores Fiscais Designados</th>
                </tr>
            </thead>
            <tbody>
                <?php ksort($escala_gerada); // Ordena o array pela chave (turma) para exibição ?>
                <?php foreach ($escala_gerada as $turma => $fiscais): ?>
                <tr>
                    <td><?= htmlspecialchars($turma) ?></td>
                    <td>
                        <?= implode('<br>', array_map('htmlspecialchars', $fiscais)) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>