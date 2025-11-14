<?php
/**
 * Script para criar o arquivo database_producao.php automaticamente
 * Acesse: http://seu-dominio.com/config/criar_database_producao.php
 * 
 * ⚠️ DELETE ESTE ARQUIVO APÓS USAR!
 */

header('Content-Type: text/html; charset=utf-8');

$arquivo = __DIR__ . '/database_producao.php';
$arquivo_existe = file_exists($arquivo);

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar database_producao.php</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .code-block {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3>📝 Criar database_producao.php</h3>
            </div>
            <div class="card-body">
                <?php
                if ($arquivo_existe) {
                    echo '<div class="alert alert-info">';
                    echo 'ℹ️ O arquivo <code>database_producao.php</code> já existe!<br>';
                    echo 'Caminho: <code>' . htmlspecialchars($arquivo) . '</code><br>';
                    echo '<br>';
                    echo '<a href="verificar_database_producao.php" class="btn btn-primary">Verificar Conteúdo</a> ';
                    echo '<a href="?delete=1" class="btn btn-danger" onclick="return confirm(\'Tem certeza que deseja deletar o arquivo?\')">Deletar e Recriar</a>';
                    echo '</div>';
                    
                    // Se quiser deletar
                    if (isset($_GET['delete']) && $_GET['delete'] == '1') {
                        if (unlink($arquivo)) {
                            echo '<div class="alert alert-success">Arquivo deletado! Preencha o formulário abaixo para criar novamente.</div>';
                            $arquivo_existe = false; // Permitir criar novamente
                        } else {
                            echo '<div class="alert alert-danger">Erro ao deletar arquivo. Verifique as permissões.</div>';
                        }
                    }
                } else {
                    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                        $host = $_POST['host'] ?? '';
                        $db_name = $_POST['db_name'] ?? '';
                        $username = $_POST['username'] ?? '';
                        $password = $_POST['password'] ?? '';
                        $port = $_POST['port'] ?? '3306';
                        
                        if (empty($host) || empty($db_name) || empty($username) || empty($password)) {
                            echo '<div class="alert alert-danger">Preencha todos os campos!</div>';
                        } else {
                            $conteudo = "<?php\n";
                            $conteudo .= "/**\n";
                            $conteudo .= " * Configuração da Base de Dados para PRODUÇÃO\n";
                            $conteudo .= " * Gerado automaticamente\n";
                            $conteudo .= " */\n\n";
                            $conteudo .= "\$GLOBALS['db_config_producao'] = [\n";
                            $conteudo .= "    'host' => '" . addslashes($host) . "',\n";
                            $conteudo .= "    'db_name' => '" . addslashes($db_name) . "',\n";
                            $conteudo .= "    'username' => '" . addslashes($username) . "',\n";
                            $conteudo .= "    'password' => '" . addslashes($password) . "',\n";
                            $conteudo .= "    'port' => " . intval($port) . "\n";
                            $conteudo .= "];\n";
                            
                            if (file_put_contents($arquivo, $conteudo)) {
                                chmod($arquivo, 0644); // Permissões seguras
                                echo '<div class="alert alert-success">';
                                echo '✓ Arquivo criado com sucesso!<br>';
                                echo 'Caminho: <code>' . htmlspecialchars($arquivo) . '</code><br>';
                                echo '<br><a href="../test.php" class="btn btn-primary">Testar Conexão</a>';
                                echo '</div>';
                            } else {
                                echo '<div class="alert alert-danger">';
                                echo '✗ Erro ao criar arquivo. Verifique as permissões da pasta config.';
                                echo '</div>';
                            }
                        }
                    } else {
                        echo '<div class="alert alert-info">';
                        echo 'Preencha o formulário abaixo para criar o arquivo <code>database_producao.php</code>';
                        echo '</div>';
                        
                        echo '<form method="POST">';
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">Host MySQL *</label>';
                        echo '<input type="text" class="form-control" name="host" placeholder="sql200.infinityfree.com" required>';
                        echo '<small class="form-text text-muted">Ex: sql200.infinityfree.com</small>';
                        echo '</div>';
                        
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">Nome do Banco de Dados *</label>';
                        echo '<input type="text" class="form-control" name="db_name" placeholder="epiz_123456_gm_biblioteca" required>';
                        echo '<small class="form-text text-muted">Ex: epiz_123456_gm_biblioteca</small>';
                        echo '</div>';
                        
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">Username *</label>';
                        echo '<input type="text" class="form-control" name="username" placeholder="epiz_123456" required>';
                        echo '<small class="form-text text-muted">Ex: epiz_123456</small>';
                        echo '</div>';
                        
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">Password *</label>';
                        echo '<input type="password" class="form-control" name="password" required>';
                        echo '</div>';
                        
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">Porta</label>';
                        echo '<input type="number" class="form-control" name="port" value="3306">';
                        echo '</div>';
                        
                        echo '<button type="submit" class="btn btn-primary">Criar Arquivo</button>';
                        echo '</form>';
                    }
                }
                ?>
                
                <hr>
                <div class="mt-4">
                    <h5>Onde encontrar esses dados:</h5>
                    <ol>
                        <li>Acesse o <strong>cPanel do InfinityFree</strong></li>
                        <li>Vá em <strong>MySQL Databases</strong></li>
                        <li>As informações estarão lá:
                            <ul>
                                <li><strong>Host:</strong> Geralmente <code>sqlXXX.infinityfree.com</code></li>
                                <li><strong>Database:</strong> Geralmente <code>epiz_XXXXXX_gm_biblioteca</code></li>
                                <li><strong>Username:</strong> Geralmente <code>epiz_XXXXXX</code></li>
                                <li><strong>Password:</strong> A senha que você definiu</li>
                            </ul>
                        </li>
                    </ol>
                </div>
                
                <div class="alert alert-warning mt-4">
                    <strong>⚠️ IMPORTANTE:</strong><br>
                    Delete este arquivo (<code>criar_database_producao.php</code>) após usar por questões de segurança!
                </div>
            </div>
        </div>
    </div>
</body>
</html>

