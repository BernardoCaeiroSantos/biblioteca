<?php
/**
 * Arquivo de teste simples para verificar se o servidor está funcionando
 * DELETE ESTE ARQUIVO APÓS TESTAR!
 */

echo "<h1>✓ Servidor PHP Funcionando!</h1>";
echo "<p>Se você está vendo esta mensagem, o PHP está funcionando.</p>";

echo "<h2>Informações do Servidor:</h2>";
echo "<ul>";
echo "<li>PHP Version: " . phpversion() . "</li>";
echo "<li>Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "</li>";
echo "<li>Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "</li>";
echo "<li>Script Path: " . __FILE__ . "</li>";
echo "</ul>";

echo "<h2>Teste de Conexão:</h2>";
try {
    require_once __DIR__ . '/config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($conn) {
        echo "<p style='color: green;'>✓ Conexão com banco de dados: OK</p>";
    } else {
        echo "<p style='color: red;'>✗ Erro na conexão com banco de dados</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>⚠️ DELETE ESTE ARQUIVO APÓS TESTAR!</strong></p>";
?>

