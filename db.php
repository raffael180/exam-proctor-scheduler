<?php
// db.php - Configuração do Banco de Dados
$host = 'SUAHOSTAQUI';
$dbname = 'NOMEDASUABASE';
$user = 'SEUUSUARIO'; // Troque pelo seu usuário
$pass = 'SUASENHA'; // Troque pela sua senha

try {
    // Conexão usando PDO (mais seguro)
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Em caso de erro, exibe a mensagem e para a execução
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}
?>