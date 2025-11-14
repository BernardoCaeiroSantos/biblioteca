<?php
/**
 * Script de teste de conexão para InfinityFree
 * 
 * ⚠️ IMPORTANTE: Delete este arquivo após testar por segurança!
 * 
 * Acesse: http://seu-dominio.com/GM_BIBLIOTECA/testar_infinity.php
 */

// Desabilitar exibição de erros em produção
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste de Conexão - InfinityFree</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .success { color: #27ae60; background: #d4edda; padding: 15px; border-radius: 5px; }
        .error { color: #d32f2f; background: #ffebee; padding: 15px; border-radius: 5px; }
        .info { color: #1976d2; background: #e3f2fd; padding: 15px; border-radius: 5px; }
        .warning { color: #f57c00; background: #fff3e0; padding: 15px; border-radius: 5px; }
        h1 { color: #2c3e50; }
        h2 { color: #34495e; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        ul { line-height: 1.8; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🔍 Teste de Conexão - InfinityFree</h1>
        <p>Este script testa se o sistema está configurado corretamente para o InfinityFree.</p>
    </div>

    <?php
    // Teste 1: Verificar se database.php existe
    echo '<div class="card">';
    echo '<h2>1. Verificar Arquivos</h2>';
    
    $files_to_check = [
        'config/database.php' => 'Arquivo principal de configuração',
        'config/database_producao.php' => 'Arquivo de configuração de produção'
    ];
    
    $all_files_ok = true;
    foreach ($files_to_check as $file => $description) {
        if (file_exists($file)) {
            echo "<p>✅ <code>$file</code> existe - $description</p>";
        } else {
            echo "<p>❌ <code>$file</code> NÃO existe - $description</p>";
            if ($file == 'config/database_producao.php') {
                echo '<div class="warning">';
                echo '<strong>⚠️ ATENÇÃO:</strong> Você precisa criar este arquivo com suas credenciais do InfinityFree.';
                echo '<br>Veja o guia: <code>GUIA_MIGRACAO_INFINITYFREE.md</code>';
                echo '</div>';
            }
            $all_files_ok = false;
        }
    }
    echo '</div>';
    
    // Teste 2: Verificar ambiente
    echo '<div class="card">';
    echo '<h2>2. Verificar Ambiente</h2>';
    
    $hostname = $_SERVER['HTTP_HOST'] ?? 'desconhecido';
    $is_production = false;
    
    if (strpos($hostname, 'infinityfree') !== false || 
        strpos($hostname, 'epizy') !== false ||
        (strpos($hostname, '.') !== false && $hostname != 'localhost' && strpos($hostname, '127.0.0.1') === false)) {
        $is_production = true;
        echo '<div class="info">';
        echo '<strong>🌐 Ambiente de Produção Detectado</strong><br>';
        echo "Hostname: <code>$hostname</code>";
        echo '</div>';
    } else {
        echo '<div class="warning">';
        echo '<strong>💻 Ambiente Local Detectado</strong><br>';
        echo "Hostname: <code>$hostname</code>";
        echo '</div>';
    }
    echo '</div>';
    
    // Teste 3: Testar conexão com banco de dados
    echo '<div class="card">';
    echo '<h2>3. Testar Conexão com Banco de Dados</h2>';
    
    try {
        require_once 'config/database.php';
        
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            echo '<div class="success">';
            echo '<strong>✅ CONEXÃO BEM-SUCEDIDA!</strong><br><br>';
            
            // Mostrar informações (sem senha)
            $reflection = new ReflectionClass($db);
            $host_prop = $reflection->getProperty('host');
            $host_prop->setAccessible(true);
            $db_name_prop = $reflection->getProperty('db_name');
            $db_name_prop->setAccessible(true);
            
            echo 'Host: <code>' . htmlspecialchars($host_prop->getValue($db)) . '</code><br>';
            echo 'Database: <code>' . htmlspecialchars($db_name_prop->getValue($db)) . '</code><br>';
            echo '</div>';
            
            // Testar query
            try {
                $stmt = $conn->query("SHOW TABLES");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                echo '<br><strong>📊 Tabelas encontradas: ' . count($tables) . '</strong><br>';
                if (count($tables) > 0) {
                    echo '<ul>';
                    foreach ($tables as $table) {
                        echo '<li><code>' . htmlspecialchars($table) . '</code></li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<div class="warning">';
                    echo '⚠️ Nenhuma tabela encontrada. Você precisa importar o SQL via phpMyAdmin.';
                    echo '<br>Arquivo: <code>database/biblioteca_ginestal.sql</code>';
                    echo '</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="error">';
                echo '<strong>❌ Erro ao listar tabelas:</strong><br>';
                echo htmlspecialchars($e->getMessage());
                echo '</div>';
            }
            
        } else {
            echo '<div class="error">';
            echo '<strong>❌ ERRO DE CONEXÃO</strong><br>';
            echo 'Não foi possível conectar ao banco de dados.';
            echo '</div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">';
        echo '<strong>❌ ERRO:</strong><br>';
        echo htmlspecialchars($e->getMessage());
        echo '</div>';
    }
    
    echo '</div>';
    
    // Teste 4: Verificar extensões PHP
    echo '<div class="card">';
    echo '<h2>4. Verificar Extensões PHP</h2>';
    
    $required_extensions = ['pdo', 'pdo_mysql', 'curl'];
    $all_extensions_ok = true;
    
    foreach ($required_extensions as $ext) {
        if (extension_loaded($ext)) {
            echo "<p>✅ Extensão <code>$ext</code> está carregada</p>";
        } else {
            echo "<p>❌ Extensão <code>$ext</code> NÃO está carregada</p>";
            $all_extensions_ok = false;
        }
    }
    
    if (!$all_extensions_ok) {
        echo '<div class="error">';
        echo 'Algumas extensões necessárias não estão disponíveis.';
        echo '<br>Contate o suporte do InfinityFree se necessário.';
        echo '</div>';
    }
    echo '</div>';
    
    // Resumo final
    echo '<div class="card">';
    echo '<h2>📋 Resumo</h2>';
    
    if ($conn && $all_files_ok && $all_extensions_ok) {
        echo '<div class="success">';
        echo '<strong>✅ TUDO OK!</strong><br>';
        echo 'O sistema está configurado corretamente para o InfinityFree.';
        echo '<br><br>';
        echo '<strong>⚠️ IMPORTANTE:</strong> Delete este arquivo (<code>testar_infinity.php</code>) por segurança após verificar.';
        echo '</div>';
    } else {
        echo '<div class="warning">';
        echo '<strong>⚠️ AÇÃO NECESSÁRIA</strong><br>';
        echo '<ul>';
        if (!$all_files_ok) {
            echo '<li>Crie o arquivo <code>config/database_producao.php</code> com suas credenciais</li>';
        }
        if (!$conn) {
            echo '<li>Verifique as credenciais do banco de dados</li>';
            echo '<li>Verifique se o banco de dados foi criado no cPanel</li>';
        }
        if (!$all_extensions_ok) {
            echo '<li>Verifique se as extensões PHP necessárias estão disponíveis</li>';
        }
        echo '</ul>';
        echo '<br>Consulte o guia: <code>GUIA_MIGRACAO_INFINITYFREE.md</code>';
        echo '</div>';
    }
    echo '</div>';
    ?>
    
    <div class="card">
        <p style="text-align: center; color: #666;">
            <small>Teste realizado em: <?php echo date('Y-m-d H:i:s'); ?></small>
        </p>
    </div>
</body>
</html>

