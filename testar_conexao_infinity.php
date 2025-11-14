<?php
/**
 * Teste de Conexão com InfinityFree
 * Acesse: http://seu-dominio.com/testar_conexao_infinity.php
 * DELETE APÓS TESTAR!
 */

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Teste Conexão InfinityFree</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Teste de Conexão - InfinityFree</h1>
        
        <?php
        // Configurações do database.php
        $host = "sql104.infinityfree.com";
        $db_name = "if0_40205763_biblioteca";
        $username = "if0_40205763";
        $password = "babolatA";
        $port = 3306;
        
        echo '<div class="info">';
        echo '<h3>Configurações que serão testadas:</h3>';
        echo 'Host: <strong>' . htmlspecialchars($host) . '</strong><br>';
        echo 'Database: <strong>' . htmlspecialchars($db_name) . '</strong><br>';
        echo 'Username: <strong>' . htmlspecialchars($username) . '</strong><br>';
        echo 'Port: <strong>' . $port . '</strong><br>';
        echo '</div>';
        
        // Testar diferentes métodos de conexão
        $methods = [
            "Com porta" => "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4",
            "Sem porta" => "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
            "Com timeout" => "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4"
        ];
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5
        ];
        
        $conectado = false;
        $ultimo_erro = null;
        
        foreach ($methods as $metodo => $dsn) {
            echo '<div class="info">';
            echo '<strong>Testando: ' . $metodo . '</strong><br>';
            echo 'DSN: <code>' . htmlspecialchars($dsn) . '</code><br>';
            
            try {
                $conn = new PDO($dsn, $username, $password, $options);
                echo '<div class="success">';
                echo '✓ <strong>CONEXÃO BEM-SUCEDIDA!</strong><br>';
                
                // Testar query
                $stmt = $conn->query("SELECT VERSION() as version, DATABASE() as db");
                $result = $stmt->fetch();
                echo 'Versão MySQL: ' . htmlspecialchars($result['version']) . '<br>';
                echo 'Database: ' . htmlspecialchars($result['db']) . '<br>';
                
                // Verificar tabelas
                $stmt = $conn->query("SHOW TABLES");
                $tabelas = $stmt->fetchAll(PDO::FETCH_COLUMN);
                echo '<br>Tabelas encontradas: ' . count($tabelas) . '<br>';
                if (count($tabelas) > 0) {
                    echo '<small>' . implode(', ', array_slice($tabelas, 0, 10)) . (count($tabelas) > 10 ? '...' : '') . '</small>';
                }
                
                echo '</div>';
                $conectado = true;
                break; // Se conectou, para de tentar
                
            } catch (PDOException $e) {
                echo '<div class="error">';
                echo '✗ Erro: ' . htmlspecialchars($e->getMessage()) . '<br>';
                echo '</div>';
                $ultimo_erro = $e;
            }
            echo '</div>';
        }
        
        if (!$conectado) {
            echo '<div class="error">';
            echo '<h3>❌ Todas as tentativas falharam</h3>';
            echo '<p><strong>Possíveis causas:</strong></p>';
            echo '<ul>';
            echo '<li>Host incorreto - Verifique no cPanel → MySQL Databases</li>';
            echo '<li>Nome do banco incorreto - Verifique no cPanel</li>';
            echo '<li>Username ou senha incorretos</li>';
            echo '<li>Banco de dados não foi criado ainda</li>';
            echo '<li>Firewall bloqueando conexões</li>';
            echo '</ul>';
            echo '<p><strong>Como verificar:</strong></p>';
            echo '<ol>';
            echo '<li>Acesse o cPanel do InfinityFree</li>';
            echo '<li>Vá em <strong>MySQL Databases</strong></li>';
            echo '<li>Verifique se o banco <code>' . htmlspecialchars($db_name) . '</code> existe</li>';
            echo '<li>Verifique se o usuário <code>' . htmlspecialchars($username) . '</code> tem acesso ao banco</li>';
            echo '<li>Confirme o host exato (pode ser diferente de sql104)</li>';
            echo '</ol>';
            echo '</div>';
        }
        ?>
        
        <hr>
        <div class="alert alert-warning">
            <strong>⚠️ DELETE ESTE ARQUIVO APÓS TESTAR!</strong>
        </div>
    </div>
</body>
</html>

