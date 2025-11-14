<?php
/**
 * Script para verificar se as configurações de produção estão corretas
 * Acesse: http://seu-dominio.com/config/verificar_config.php
 * DELETE ESTE ARQUIVO APÓS VERIFICAR!
 */

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Configuração</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 12px; }
        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Verificação de Configuração</h1>
        
        <?php
        $config_file = __DIR__ . '/database_producao.php';
        $config_exists = file_exists($config_file);
        
        echo '<div class="info">';
        echo '<h3>1. Informações do Servidor</h3>';
        echo 'Hostname: <strong>' . htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'N/A') . '</strong><br>';
        echo 'Document Root: <code>' . htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . '</code><br>';
        echo 'Script Path: <code>' . htmlspecialchars(__FILE__) . '</code><br>';
        echo 'PHP Version: ' . phpversion() . '<br>';
        echo '</div>';
        
        echo '<div class="' . ($config_exists ? 'success' : 'error') . '">';
        echo '<h3>2. Arquivo database_producao.php</h3>';
        echo 'Existe: ' . ($config_exists ? 'SIM ✓' : 'NÃO ✗') . '<br>';
        echo 'Caminho: <code>' . htmlspecialchars($config_file) . '</code><br>';
        
        if ($config_exists) {
            echo '<br><strong>Conteúdo do arquivo:</strong><br>';
            $content = file_get_contents($config_file);
            if ($content) {
                // Remover senha antes de exibir
                $safe_content = preg_replace("/'password'\s*=>\s*'[^']*'/", "'password' => '***'", $content);
                echo '<pre>' . htmlspecialchars($safe_content) . '</pre>';
                
                // Tentar carregar
                require_once $config_file;
                if (isset($GLOBALS['db_config_producao'])) {
                    echo '<div class="success">';
                    echo '✓ Variável $GLOBALS[\'db_config_producao\'] está definida!<br>';
                    $config = $GLOBALS['db_config_producao'];
                    echo 'Host: <strong>' . htmlspecialchars($config['host'] ?? 'não definido') . '</strong><br>';
                    echo 'Database: <strong>' . htmlspecialchars($config['db_name'] ?? 'não definido') . '</strong><br>';
                    echo 'Username: <strong>' . htmlspecialchars($config['username'] ?? 'não definido') . '</strong><br>';
                    echo 'Port: <strong>' . htmlspecialchars($config['port'] ?? '3306') . '</strong><br>';
                    echo '</div>';
                } else {
                    echo '<div class="error">';
                    echo '✗ Arquivo existe mas $GLOBALS[\'db_config_producao\'] NÃO está definido!<br>';
                    echo 'Verifique a sintaxe do arquivo.';
                    echo '</div>';
                }
            }
        } else {
            echo '<div class="warning">';
            echo '<strong>⚠️ AÇÃO NECESSÁRIA:</strong><br>';
            echo '1. Crie o arquivo <code>config/database_producao.php</code> no servidor<br>';
            echo '2. Cole o seguinte código (substitua pelos seus dados):<br>';
            echo '<pre>';
            echo htmlspecialchars('<?php
$GLOBALS[\'db_config_producao\'] = [
    \'host\' => \'sqlXXX.infinityfree.com\',
    \'db_name\' => \'epiz_XXXXXX_gm_biblioteca\',
    \'username\' => \'epiz_XXXXXX\',
    \'password\' => \'sua_senha\',
    \'port\' => 3306
];
');
            echo '</pre>';
            echo '</div>';
        }
        echo '</div>';
        
        echo '<div class="info">';
        echo '<h3>3. Teste de Conexão</h3>';
        try {
            require_once __DIR__ . '/database.php';
            $db = new Database();
            
            // Usar reflexão para verificar propriedades privadas (apenas para debug)
            $reflection = new ReflectionClass($db);
            $host_prop = $reflection->getProperty('host');
            $host_prop->setAccessible(true);
            $db_name_prop = $reflection->getProperty('db_name');
            $db_name_prop->setAccessible(true);
            $username_prop = $reflection->getProperty('username');
            $username_prop->setAccessible(true);
            
            $current_host = $host_prop->getValue($db);
            $current_db = $db_name_prop->getValue($db);
            $current_user = $username_prop->getValue($db);
            
            echo 'Host que será usado: <strong>' . htmlspecialchars($current_host) . '</strong><br>';
            echo 'Database que será usado: <strong>' . htmlspecialchars($current_db) . '</strong><br>';
            echo 'Username que será usado: <strong>' . htmlspecialchars($current_user) . '</strong><br>';
            
            if ($current_host == 'localhost') {
                echo '<div class="warning">';
                echo '⚠️ Ainda está usando localhost! O arquivo database_producao.php não está sendo carregado ou não existe.';
                echo '</div>';
            } else {
                echo '<div class="success">';
                echo '✓ Configurações de produção detectadas!';
                echo '</div>';
            }
            
            $conn = $db->getConnection();
            if ($conn) {
                echo '<div class="success">';
                echo '✓ CONEXÃO BEM-SUCEDIDA!';
                echo '</div>';
            } else {
                echo '<div class="error">';
                echo '✗ Falha na conexão';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div class="error">';
            echo '✗ Erro: ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        echo '</div>';
        ?>
        
        <div class="warning" style="margin-top: 20px;">
            <strong>⚠️ IMPORTANTE:</strong><br>
            Delete este arquivo após verificar por questões de segurança!
        </div>
    </div>
</body>
</html>

