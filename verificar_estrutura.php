<?php
/**
 * Script para verificar a estrutura de pastas no servidor
 * Acesse: http://seu-dominio.com/GM_BIBLIOTECA/verificar_estrutura.php
 * DELETE APÓS VERIFICAR!
 */

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Verificar Estrutura</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 5px; margin: 5px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 3px; font-size: 11px; }
        .file-list { list-style: none; padding-left: 0; }
        .file-list li { padding: 5px; border-bottom: 1px solid #eee; }
        .file-list li:before { content: "📄 "; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📁 Verificação de Estrutura de Pastas</h1>
        
        <?php
        $base_dir = __DIR__;
        $document_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        
        echo '<div class="info">';
        echo '<h3>Informações do Servidor</h3>';
        echo 'Document Root: <code>' . htmlspecialchars($document_root) . '</code><br>';
        echo 'Script Path: <code>' . htmlspecialchars(__FILE__) . '</code><br>';
        echo 'Base Directory: <code>' . htmlspecialchars($base_dir) . '</code><br>';
        echo 'URL Atual: <code>' . htmlspecialchars($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) . '</code><br>';
        echo '</div>';
        
        // Verificar arquivos importantes
        $arquivos_importantes = [
            'index.php' => 'Página principal',
            'config/database.php' => 'Configuração do banco',
            'config/database_producao.php' => 'Configuração de produção',
            'pages/livros.php' => 'Página de livros',
            'pages/requisicoes.php' => 'Página de requisições',
            '.htaccess' => 'Configurações Apache'
        ];
        
        echo '<div class="info">';
        echo '<h3>Verificação de Arquivos Importantes</h3>';
        echo '<ul class="file-list">';
        foreach ($arquivos_importantes as $arquivo => $descricao) {
            $caminho_completo = $base_dir . '/' . $arquivo;
            $existe = file_exists($caminho_completo);
            $classe = $existe ? 'success' : 'error';
            $icone = $existe ? '✓' : '✗';
            echo '<li class="' . $classe . '">';
            echo $icone . ' <strong>' . htmlspecialchars($arquivo) . '</strong> - ' . $descricao;
            if ($existe) {
                $tamanho = filesize($caminho_completo);
                echo ' <small>(' . number_format($tamanho) . ' bytes)</small>';
            } else {
                echo ' <small style="color: red;">NÃO ENCONTRADO!</small>';
            }
            echo '</li>';
        }
        echo '</ul>';
        echo '</div>';
        
        // Verificar estrutura de pastas
        echo '<div class="info">';
        echo '<h3>Estrutura de Pastas</h3>';
        echo '<pre>';
        function listar_estrutura($dir, $prefix = '', $max_depth = 3, $depth = 0) {
            if ($depth > $max_depth) return '';
            $output = '';
            $items = @scandir($dir);
            if ($items === false) return '';
            
            $items = array_filter($items, function($item) {
                return $item != '.' && $item != '..';
            });
            
            $items = array_slice($items, 0, 20); // Limitar a 20 itens
            
            foreach ($items as $item) {
                $path = $dir . '/' . $item;
                $is_dir = is_dir($path);
                $icon = $is_dir ? '📁' : '📄';
                $output .= $prefix . $icon . ' ' . $item . "\n";
                
                if ($is_dir && $depth < 2) {
                    $output .= listar_estrutura($path, $prefix . '  ', $max_depth, $depth + 1);
                }
            }
            return $output;
        }
        
        $estrutura = listar_estrutura($base_dir);
        echo htmlspecialchars($estrutura ?: 'Não foi possível listar a estrutura');
        echo '</pre>';
        echo '</div>';
        
        // Verificar se index.php está acessível
        echo '<div class="info">';
        echo '<h3>Teste de Acesso</h3>';
        $index_path = $base_dir . '/index.php';
        if (file_exists($index_path)) {
            echo '<div class="success">';
            echo '✓ Arquivo index.php encontrado!<br>';
            echo 'Caminho: <code>' . htmlspecialchars($index_path) . '</code><br>';
            echo '<br>Teste acessar: <a href="index.php" target="_blank">index.php</a>';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '✗ Arquivo index.php NÃO encontrado!<br>';
            echo 'Caminho esperado: <code>' . htmlspecialchars($index_path) . '</code><br>';
            echo '<br><strong>SOLUÇÃO:</strong> Mova o arquivo index.php para esta pasta.';
            echo '</div>';
        }
        echo '</div>';
        
        // Verificar database_producao.php
        echo '<div class="info">';
        echo '<h3>Configuração de Produção</h3>';
        $db_prod_path = $base_dir . '/config/database_producao.php';
        if (file_exists($db_prod_path)) {
            echo '<div class="success">';
            echo '✓ Arquivo database_producao.php encontrado!<br>';
            echo 'Caminho: <code>' . htmlspecialchars($db_prod_path) . '</code>';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '✗ Arquivo database_producao.php NÃO encontrado!<br>';
            echo 'Caminho esperado: <code>' . htmlspecialchars($db_prod_path) . '</code><br>';
            echo '<br><strong>SOLUÇÃO:</strong> Crie o arquivo em: <code>config/database_producao.php</code>';
            echo '</div>';
        }
        echo '</div>';
        ?>
        
        <hr>
        <div class="alert alert-warning">
            <strong>⚠️ DELETE ESTE ARQUIVO APÓS VERIFICAR!</strong>
        </div>
    </div>
</body>
</html>

