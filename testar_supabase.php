<?php
/**
 * Script rápido para testar a conexão com Supabase
 * Acesse: http://localhost/GM_BIBLIOTECA/testar_supabase.php
 */

require_once 'config/database.php';
require_once 'config/supabase_config.php';

header('Content-Type: text/html; charset=utf-8');

$db = new Database();

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste Supabase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .code-block {
            background: #f4f4f4;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            overflow-x: auto;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3><i class="bi bi-lightning-charge"></i> Teste Rápido - Supabase</h3>
            </div>
            <div class="card-body">
                <?php
                if (defined('SUPABASE_URL') && !empty(SUPABASE_URL) && defined('SUPABASE_KEY') && !empty(SUPABASE_KEY)) {
                    echo '<div class="alert alert-info"><i class="bi bi-info-circle"></i> <strong>Configuração detectada</strong></div>';
                    
                    // Decodificar JWT para verificar o tipo de key
                    $keyParts = explode('.', SUPABASE_KEY);
                    if (count($keyParts) == 3) {
                        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $keyParts[1])), true);
                        if (isset($payload['role'])) {
                            $role = $payload['role'];
                            if ($role == 'service_role') {
                                echo '<div class="alert alert-success"><i class="bi bi-check-circle"></i> <strong>Service Role Key detectada</strong> - Esta key ignora RLS policies</div>';
                            } else {
                                echo '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> <strong>Anon Key detectada</strong> - Pode ter problemas com RLS. Considere usar Service Role Key.</div>';
                            }
                        }
                    }
                    
                    // Testar acesso à VIEW
                    echo '<h5 class="mt-4"><i class="bi bi-database"></i> Teste: Acessar VIEW requisicoes_completa</h5>';
                    try {
                        $url = SUPABASE_URL . '/rest/v1/requisicoes_completa?limit=1';
                        
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, [
                            'apikey: ' . SUPABASE_KEY,
                            'Authorization: Bearer ' . SUPABASE_KEY,
                            'Content-Type: application/json'
                        ]);
                        
                        $response = curl_exec($ch);
                        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        $curlError = curl_error($ch);
                        curl_close($ch);
                        
                        if ($curlError) {
                            echo '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> <strong>Erro de conexão:</strong> ' . htmlspecialchars($curlError) . '</div>';
                        } else if ($httpCode == 200) {
                            $data = json_decode($response, true);
                            $count = is_array($data) ? count($data) : 0;
                            echo '<div class="alert alert-success"><i class="bi bi-check-circle"></i> <strong>SUCESSO!</strong> VIEW acessível (HTTP 200)';
                            echo '<br><small>Registros retornados: ' . $count . '</small></div>';
                            
                            if ($count > 0) {
                                echo '<div class="code-block mt-2">';
                                echo '<strong>Primeiro registro:</strong><br>';
                                echo htmlspecialchars(json_encode($data[0], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                                echo '</div>';
                            }
                        } else if ($httpCode == 500) {
                            $errorData = json_decode($response, true);
                            echo '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> <strong>Erro 500:</strong> ';
                            if (isset($errorData['message'])) {
                                echo htmlspecialchars($errorData['message']);
                                if (strpos($errorData['message'], 'infinite recursion') !== false) {
                                    echo '<br><small class="text-muted">Ainda há problema com RLS. Verifique se está usando Service Role Key.</small>';
                                }
                            } else {
                                echo 'Erro interno do servidor';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> <strong>HTTP ' . $httpCode . '</strong>';
                            if ($response) {
                                $errorData = json_decode($response, true);
                                if (isset($errorData['message'])) {
                                    echo '<br>' . htmlspecialchars($errorData['message']);
                                } else {
                                    echo '<br><small>' . htmlspecialchars(substr($response, 0, 200)) . '</small>';
                                }
                            }
                            echo '</div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> <strong>Exceção:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                    
                    // Testar função getRequisicoesPendentes
                    echo '<h5 class="mt-4"><i class="bi bi-list-check"></i> Teste: getRequisicoesPendentes()</h5>';
                    try {
                        $db->configurarSupabase(SUPABASE_URL, SUPABASE_KEY);
                        $pendentes = $db->getRequisicoesPendentes();
                        $count = is_array($pendentes) ? count($pendentes) : 0;
                        echo '<div class="alert alert-success"><i class="bi bi-check-circle"></i> <strong>Função funcionando!</strong>';
                        echo '<br><small>Requisições pendentes encontradas: ' . $count . '</small></div>';
                    } catch (Exception $e) {
                        echo '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> <strong>Erro:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                    
                } else {
                    echo '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Configuração incompleta</div>';
                }
                ?>
                
                <hr>
                <div class="mt-4">
                    <a href="verificar_supabase.php" class="btn btn-primary"><i class="bi bi-arrow-left"></i> Verificação Completa</a>
                    <a href="pages/requisicoes.php" class="btn btn-secondary"><i class="bi bi-list"></i> Requisições</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

