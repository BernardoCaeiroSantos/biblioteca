<?php
/**
 * Verificar se database_producao.php está configurado corretamente
 * Acesse: http://seu-dominio.com/GM_BIBLIOTECA/config/verificar_database_producao.php
 * DELETE APÓS VERIFICAR!
 */

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Verificar database_producao.php</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 3px; overflow-x: auto; font-size: 12px; }
        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Verificar database_producao.php</h1>
        
        <?php
        $arquivo = __DIR__ . '/database_producao.php';
        $existe = file_exists($arquivo);
        
        echo '<div class="' . ($existe ? 'success' : 'error') . '">';
        echo '<h3>1. Arquivo</h3>';
        echo 'Existe: ' . ($existe ? 'SIM ✓' : 'NÃO ✗') . '<br>';
        echo 'Caminho: <code>' . htmlspecialchars($arquivo) . '</code><br>';
        
        if ($existe) {
            $tamanho = filesize($arquivo);
            $permissoes = substr(sprintf('%o', fileperms($arquivo)), -4);
            echo 'Tamanho: ' . number_format($tamanho) . ' bytes<br>';
            echo 'Permissões: ' . $permissoes . '<br>';
        }
        echo '</div>';
        
        if ($existe) {
            // Ler conteúdo
            $conteudo = file_get_contents($arquivo);
            
            echo '<div class="info">';
            echo '<h3>2. Conteúdo do Arquivo</h3>';
            // Remover senha antes de exibir
            $conteudo_seguro = preg_replace("/'password'\s*=>\s*'[^']*'/", "'password' => '***'", $conteudo);
            echo '<pre>' . htmlspecialchars($conteudo_seguro) . '</pre>';
            echo '</div>';
            
            // Tentar carregar
            echo '<div class="info">';
            echo '<h3>3. Carregar Configurações</h3>';
            
            try {
                require_once $arquivo;
                
                if (isset($GLOBALS['db_config_producao'])) {
                    echo '<div class="success">';
                    echo '✓ Variável $GLOBALS[\'db_config_producao\'] está definida!<br><br>';
                    
                    $config = $GLOBALS['db_config_producao'];
                    echo '<strong>Configurações carregadas:</strong><br>';
                    echo 'Host: <code>' . htmlspecialchars($config['host'] ?? 'não definido') . '</code><br>';
                    echo 'Database: <code>' . htmlspecialchars($config['db_name'] ?? 'não definido') . '</code><br>';
                    echo 'Username: <code>' . htmlspecialchars($config['username'] ?? 'não definido') . '</code><br>';
                    echo 'Port: <code>' . htmlspecialchars($config['port'] ?? '3306') . '</code><br>';
                    
                    // Verificar se ainda tem valores padrão
                    if (strpos($config['host'] ?? '', 'XXX') !== false || 
                        strpos($config['db_name'] ?? '', 'XXXXXX') !== false ||
                        strpos($config['username'] ?? '', 'XXXXXX') !== false) {
                        echo '<div class="warning" style="margin-top: 10px;">';
                        echo '⚠️ <strong>ATENÇÃO:</strong> O arquivo ainda contém valores de exemplo (XXX, XXXXXX)!<br>';
                        echo 'Substitua pelos seus dados reais do InfinityFree.';
                        echo '</div>';
                    }
                    
                    echo '</div>';
                } else {
                    echo '<div class="error">';
                    echo '✗ Variável $GLOBALS[\'db_config_producao\'] NÃO está definida!<br>';
                    echo 'Verifique a sintaxe do arquivo. Deve conter:<br>';
                    echo '<code>$GLOBALS[\'db_config_producao\'] = [...];</code>';
                    echo '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">';
                echo '✗ Erro ao carregar arquivo: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
            }
            echo '</div>';
            
            // Testar conexão
            echo '<div class="info">';
            echo '<h3>4. Teste de Conexão</h3>';
            
            if (isset($GLOBALS['db_config_producao'])) {
                $config = $GLOBALS['db_config_producao'];
                $host = $config['host'] ?? '';
                $db_name = $config['db_name'] ?? '';
                $username = $config['username'] ?? '';
                $password = $config['password'] ?? '';
                $port = $config['port'] ?? 3306;
                
                if (empty($host) || empty($db_name) || empty($username) || empty($password)) {
                    echo '<div class="warning">';
                    echo '⚠️ Configurações incompletas. Preencha todos os campos.';
                    echo '</div>';
                } else {
                    try {
                        $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
                        $options = [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_TIMEOUT => 5
                        ];
                        
                        $conn = new PDO($dsn, $username, $password, $options);
                        
                        echo '<div class="success">';
                        echo '✓ <strong>CONEXÃO BEM-SUCEDIDA!</strong><br><br>';
                        
                        $stmt = $conn->query("SELECT VERSION() as version, DATABASE() as db");
                        $result = $stmt->fetch();
                        echo 'Versão MySQL: ' . htmlspecialchars($result['version']) . '<br>';
                        echo 'Database conectado: ' . htmlspecialchars($result['db']) . '<br>';
                        
                        // Verificar tabelas
                        $stmt = $conn->query("SHOW TABLES");
                        $tabelas = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        echo '<br>Tabelas encontradas: <strong>' . count($tabelas) . '</strong><br>';
                        if (count($tabelas) > 0) {
                            echo '<small>' . implode(', ', array_slice($tabelas, 0, 10)) . (count($tabelas) > 10 ? '...' : '') . '</small>';
                        }
                        
                        echo '</div>';
                    } catch (PDOException $e) {
                        echo '<div class="error">';
                        echo '✗ <strong>Erro na conexão:</strong><br>';
                        echo htmlspecialchars($e->getMessage()) . '<br><br>';
                        echo '<strong>Possíveis causas:</strong><br>';
                        echo '<ul>';
                        echo '<li>Host incorreto - Verifique no cPanel</li>';
                        echo '<li>Nome do banco incorreto</li>';
                        echo '<li>Username ou senha incorretos</li>';
                        echo '<li>Banco de dados não foi criado ainda</li>';
                        echo '</ul>';
                        echo '</div>';
                    }
                }
            }
            echo '</div>';
        }
        ?>
        
        <hr>
        <div class="alert alert-warning">
            <strong>⚠️ DELETE ESTE ARQUIVO APÓS VERIFICAR!</strong>
        </div>
        
        <div class="mt-3">
            <a href="../index.php" class="btn btn-primary">Testar index.php</a>
            <a href="criar_database_producao.php" class="btn btn-secondary">Editar database_producao.php</a>
        </div>
    </div>
</body>
</html>

