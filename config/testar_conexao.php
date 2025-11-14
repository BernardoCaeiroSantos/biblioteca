<?php
/**
 * Script para testar conexão com o banco de dados
 * Acesse: http://seu-dominio.com/config/testar_conexao.php
 * DELETE ESTE ARQUIVO APÓS TESTAR!
 */

require_once 'database.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste de Conexão</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Teste de Conexão com Banco de Dados</h1>
        
        <?php
        echo '<div class="info">';
        echo '<strong>Configurações Detectadas:</strong><br>';
        $prod_file = __DIR__ . '/database_producao.php';
        $prod_exists = file_exists($prod_file);
        echo 'Arquivo de produção existe: ' . ($prod_exists ? 'SIM ✓' : 'NÃO ✗') . '<br>';
        echo 'Caminho do arquivo: ' . htmlspecialchars($prod_file) . '<br>';
        
        if ($prod_exists) {
            echo '<br><strong>Conteúdo do arquivo database_producao.php:</strong><br>';
            $content = file_get_contents($prod_file);
            if ($content) {
                // Remover senha antes de exibir
                $safe_content = preg_replace("/'password'\s*=>\s*'[^']*'/", "'password' => '***'", $content);
                echo '<pre style="background: #f0f0f0; padding: 10px; border-radius: 3px; font-size: 11px;">';
                echo htmlspecialchars($safe_content);
                echo '</pre>';
            }
            
            require_once $prod_file;
            if (isset($GLOBALS['db_config_producao'])) {
                $config = $GLOBALS['db_config_producao'];
                echo '<br><strong>Configurações carregadas:</strong><br>';
                echo 'Host: ' . htmlspecialchars($config['host'] ?? 'não definido') . '<br>';
                echo 'Database: ' . htmlspecialchars($config['db_name'] ?? 'não definido') . '<br>';
                echo 'Username: ' . htmlspecialchars($config['username'] ?? 'não definido') . '<br>';
                echo 'Port: ' . htmlspecialchars($config['port'] ?? '3306') . '<br>';
            } else {
                echo '<br><span style="color: red;">⚠️ Arquivo existe mas $GLOBALS[\'db_config_producao\'] não está definido!</span><br>';
            }
        } else {
            echo '<br><strong>Usando configurações padrão (desenvolvimento):</strong><br>';
            echo 'Host: localhost<br>';
            echo 'Database: gm_biblioteca<br>';
            echo 'Username: root<br>';
            echo '<br><span style="color: orange;">⚠️ Crie o arquivo database_producao.php com as configurações do servidor!</span><br>';
        }
        echo '</div>';
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            if ($conn) {
                echo '<div class="success">';
                echo '<strong>✓ CONEXÃO BEM-SUCEDIDA!</strong><br><br>';
                
                // Testar algumas queries
                try {
                    $stmt = $conn->query("SELECT VERSION() as version");
                    $version = $stmt->fetch();
                    echo 'Versão MySQL: ' . htmlspecialchars($version['version']) . '<br>';
                    
                    $stmt = $conn->query("SELECT DATABASE() as db");
                    $db_name = $stmt->fetch();
                    echo 'Database atual: ' . htmlspecialchars($db_name['db']) . '<br>';
                    
                    // Verificar se algumas tabelas existem
                    $tabelas = ['livro', 'utente', 'requisicao', 'autor'];
                    echo '<br><strong>Tabelas encontradas:</strong><br>';
                    foreach ($tabelas as $tabela) {
                        $stmt = $conn->query("SHOW TABLES LIKE '$tabela'");
                        $existe = $stmt->rowCount() > 0;
                        echo ($existe ? '✓' : '✗') . ' ' . $tabela . '<br>';
                    }
                    
                } catch (PDOException $e) {
                    echo '<br>Erro ao executar queries: ' . htmlspecialchars($e->getMessage());
                }
                
                echo '</div>';
            } else {
                echo '<div class="error">';
                echo '<strong>✗ FALHA NA CONEXÃO</strong><br>';
                echo 'A conexão retornou null. Verifique as configurações.';
                echo '</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">';
            echo '<strong>✗ ERRO:</strong><br>';
            echo htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        ?>
        
        <div class="info" style="margin-top: 20px;">
            <strong>⚠️ IMPORTANTE:</strong><br>
            Delete este arquivo após testar por questões de segurança!
        </div>
    </div>
</body>
</html>

