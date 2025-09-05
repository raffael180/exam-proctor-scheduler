<?php
// get_professores_por_disciplina.php
require 'db.php';

header('Content-Type: application/json');

$id_disciplina = $_GET['id_disciplina'] ?? 0;

if (!$id_disciplina) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT p.id, p.nome 
     FROM professores p
     JOIN professor_disciplina pd ON p.id = pd.id_professor
     WHERE pd.id_disciplina = ?
     ORDER BY p.nome"
);
$stmt->execute([$id_disciplina]);
$professores = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($professores);