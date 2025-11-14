<?php
/**
 * Configuração da Base de Dados - Biblioteca Ginestal Machado
 */

class Database {
    // Configurações padrão (desenvolvimento - XAMPP)
    private $host = "sql104.infinityfree.com";
    private $db_name = "if0_40205763_biblioteca";
    private $username = "if0_40205763";
    private $password = "babolatA";
    private $port = 3306;
    public $conn;
    
    // Configuração Supabase
    private $supabase_url = "https://yvnjdcuokbscehwotpgx.supabase.co"; // Configurar com a URL do seu projeto Supabase
    private $supabase_key = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inl2bmpkY3Vva2JzY2Vod290cGd4Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NTkzMTk5OTUsImV4cCI6MjA3NDg5NTk5NX0.WYhOhMk56tyEpXAo6xyJ6hfkEwYXoTsjiXNobKro3pU"; // Configurar com a API Key do Supabase

    public function __construct() {
        // Verificar se existe arquivo de configuração de produção
        $prod_config = __DIR__ . '/database_producao.php';
        if (file_exists($prod_config)) {
            require_once $prod_config;
            // As configurações serão carregadas do arquivo de produção
            if (isset($GLOBALS['db_config_producao'])) {
                $config = $GLOBALS['db_config_producao'];
                $this->host = $config['host'] ?? $this->host;
                $this->db_name = $config['db_name'] ?? $this->db_name;
                $this->username = $config['username'] ?? $this->username;
                $this->password = $config['password'] ?? $this->password;
                $this->port = $config['port'] ?? 3306;
            }
        }
        
        // Debug: Log para verificar se arquivo de produção foi carregado
        if (file_exists($prod_config)) {
            error_log("Arquivo database_producao.php encontrado em: " . $prod_config);
        } else {
            error_log("Arquivo database_producao.php NÃO encontrado. Caminho esperado: " . $prod_config);
        }
        
        // Verificar se está em produção através de variável de ambiente ou hostname
        // Se o host ainda for localhost após carregar config, tentar detectar produção
        if ($this->host == "localhost" && isset($_SERVER['HTTP_HOST'])) {
            $hostname = $_SERVER['HTTP_HOST'];
            // Se o hostname contém infinityfree ou outro domínio de hospedagem
            if (strpos($hostname, 'infinityfree') !== false || 
                strpos($hostname, 'epizy') !== false ||
                strpos($hostname, 'epizy.com') !== false ||
                (strpos($hostname, '.') !== false && $hostname != 'localhost' && strpos($hostname, '127.0.0.1') === false)) {
                
                error_log("Detectado ambiente de produção. Hostname: " . $hostname);
                
                // Tentar carregar configurações de produção novamente
                if (file_exists($prod_config)) {
                    require_once $prod_config;
                    if (isset($GLOBALS['db_config_producao'])) {
                        $config = $GLOBALS['db_config_producao'];
                        $this->host = $config['host'] ?? $this->host;
                        $this->db_name = $config['db_name'] ?? $this->db_name;
                        $this->username = $config['username'] ?? $this->username;
                        $this->password = $config['password'] ?? $this->password;
                        $this->port = $config['port'] ?? 3306;
                        error_log("Configurações de produção carregadas. Host: " . $this->host);
                    } else {
                        error_log("AVISO: Arquivo database_producao.php existe mas $GLOBALS['db_config_producao'] não está definido!");
                    }
                } else {
                    error_log("ERRO: Arquivo database_producao.php não encontrado em produção! Caminho: " . $prod_config);
                }
            }
        }
    }

    public function getConnection() {
        $this->conn = null;
        
        // Opções PDO simplificadas para compatibilidade com InfinityFree
        // InfinityFree pode bloquear algumas opções avançadas
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            // Removido ATTR_EMULATE_PREPARES => false (pode causar problemas)
            // Removido MYSQL_ATTR_INIT_COMMAND (pode ser bloqueado)
        ];
        
        // Tentar diferentes métodos de conexão (compatível com InfinityFree)
        $connection_methods = [];
        
        // Método 1: Com porta e charset (mais comum em hospedagem)
        $connection_methods[] = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4";
        
        // Método 2: Sem porta (alguns servidores InfinityFree)
        $connection_methods[] = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
        
        // Método 3: Sem charset (fallback se charset causar problema)
        $connection_methods[] = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name;
        
        // Método 4: Formato mais simples (último recurso)
        $connection_methods[] = "mysql:host=" . $this->host . ";dbname=" . $this->db_name;
        
        // NOTA: Removido métodos com localhost/127.0.0.1 pois não funcionam em InfinityFree
        
        $last_error = null;
        foreach ($connection_methods as $dsn) {
            try {
                $this->conn = new PDO($dsn, $this->username, $this->password, $options);
                // Se chegou aqui, conexão bem-sucedida
                return $this->conn;
            } catch(PDOException $e) {
                $last_error = $e;
                // Continuar para próxima tentativa
                continue;
            }
        }
        
        // Se todas as tentativas falharam
        error_log("Erro de conexão MySQL após todas as tentativas: " . $last_error->getMessage());
        error_log("Host: " . $this->host . ", DB: " . $this->db_name . ", User: " . $this->username);
        
        // Verificar se está em produção
        $is_production = file_exists(__DIR__ . '/database_producao.php');
        $is_production_host = isset($_SERVER['HTTP_HOST']) && 
                              (strpos($_SERVER['HTTP_HOST'], 'infinityfree') !== false || 
                               strpos($_SERVER['HTTP_HOST'], 'epizy') !== false ||
                               (strpos($_SERVER['HTTP_HOST'], '.') !== false && $_SERVER['HTTP_HOST'] != 'localhost'));
        
        // Em produção, não mostrar erro detalhado
        if ($is_production || $is_production_host) {
            echo "Erro de conexão com a base de dados. Por favor, contacte o administrador.";
            echo "<br><small>Verifique se o arquivo config/database_producao.php existe e está configurado corretamente.</small>";
        } else {
            echo "Erro de conexão: " . $last_error->getMessage() . "<br>";
            echo "Tentou conectar a: " . $this->host . ":" . $this->port . " / " . $this->db_name . "<br>";
            if ($this->host == "localhost") {
                echo "<br><strong>⚠️ Ainda está usando localhost!</strong><br>";
                echo "Crie o arquivo <code>config/database_producao.php</code> com as configurações do servidor.";
            }
        }
        
        return $this->conn;
    }

    public function closeConnection() {
        $this->conn = null;
    }

    public function tabelaExiste($nomeTabela) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$nomeTabela]);
        return $stmt->rowCount() > 0;
    }

    public function getEstatisticas() {
        $conn = $this->getConnection();
        $estatisticas = [];
        
        try {
            // Total de livros
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM livro");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $estatisticas['total_livros'] = $result['total'] ?? 0;
            
            // Total de utentes
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM utente");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $estatisticas['total_utentes'] = $result['total'] ?? 0;
            
            // Empréstimos ativos (requisições onde re_data_devolucao é uma data futura)
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM requisicao WHERE re_data_devolucao > CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $estatisticas['emprestimos_ativos'] = $result['total'] ?? 0;
            
            // Empréstimos atrasados (requisições onde re_data_devolucao é uma data passada)
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM requisicao WHERE re_data_devolucao < CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $estatisticas['emprestimos_atrasados'] = $result['total'] ?? 0;
            
        } catch (PDOException $e) {
            // Se houver erro, retorna valores padrão
            $estatisticas = [
                'total_livros' => 0,
                'total_utentes' => 0,
                'emprestimos_ativos' => 0,
                'emprestimos_atrasados' => 0
            ];
        }
        
        return $estatisticas;
    }
    
    /**
     * Configurar credenciais do Supabase
     * @param string $url URL do projeto Supabase
     * @param string $key API Key do Supabase
     */
    public function configurarSupabase($url, $key) {
        $this->supabase_url = rtrim($url, '/');
        $this->supabase_key = $key;
    }
    
    /**
     * Buscar requisições pendentes do Supabase
     * Endpoint: GET /rest/v1/requisicoes_completa?status=eq.pendente
     * @return array Lista de requisições pendentes
     */
    public function getRequisicoesPendentes() {
        if (empty($this->supabase_url) || empty($this->supabase_key)) {
            // Se não configurado, retorna vazio ou usa MySQL local
            return [];
        }
        
        try {
            // Tentar primeiro a VIEW requisicoes_completa
            // Se falhar, tentar buscar diretamente da tabela requisicoes
            $url = $this->supabase_url . '/rest/v1/requisicoes_completa?status=eq.pendente&order=data_pedido.desc';
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apikey: ' . $this->supabase_key,
                'Authorization: Bearer ' . $this->supabase_key,
                'Content-Type: application/json',
                'Prefer: return=representation'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                error_log("Erro cURL ao buscar requisições pendentes: " . $curlError);
                return [];
            }
            
            if ($httpCode == 200 && $response) {
                $data = json_decode($response, true);
                if (is_array($data) && !empty($data)) {
                    error_log("getRequisicoesPendentes: Retornou " . count($data) . " requisições da VIEW requisicoes_completa");
                }
                return $data ?: [];
            } else if ($httpCode == 401 || $httpCode == 403) {
                // Erro 401/403 indica problema de permissão (RLS)
                $errorData = json_decode($response, true);
                $errorMsg = $errorData['message'] ?? 'Permission denied';
                error_log("Erro HTTP $httpCode ao buscar requisições pendentes: " . $errorMsg);
                
                // Tentar buscar diretamente da tabela requisicao como fallback
                try {
                    error_log("Tentando fallback: buscar diretamente da tabela requisicao");
                    $urlFallback = $this->supabase_url . '/rest/v1/requisicao?re_status=eq.pendente&order=re_data_requisicao.desc';
                    
                    $chFallback = curl_init();
                    curl_setopt($chFallback, CURLOPT_URL, $urlFallback);
                    curl_setopt($chFallback, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chFallback, CURLOPT_HTTPHEADER, [
                        'apikey: ' . $this->supabase_key,
                        'Authorization: Bearer ' . $this->supabase_key,
                        'Content-Type: application/json',
                        'Prefer: return=representation'
                    ]);
                    
                    $responseFallback = curl_exec($chFallback);
                    $httpCodeFallback = curl_getinfo($chFallback, CURLINFO_HTTP_CODE);
                    curl_close($chFallback);
                    
                    if ($httpCodeFallback == 200 && $responseFallback) {
                        $dataFallback = json_decode($responseFallback, true);
                        error_log("Fallback bem-sucedido: " . count($dataFallback) . " registros encontrados");
                        return $dataFallback ?: [];
                    }
                } catch (Exception $e) {
                    error_log("Erro no fallback: " . $e->getMessage());
                }
                
                error_log("Sugestão: Verifique as permissões da VIEW requisicoes_completa ou use a tabela requisicoes diretamente");
                return [];
            } else if ($httpCode == 500) {
                // Erro 500 geralmente indica problema com RLS policies
                $errorData = json_decode($response, true);
                if (isset($errorData['message']) && strpos($errorData['message'], 'infinite recursion') !== false) {
                    error_log("Erro RLS no Supabase (recursão infinita): " . $errorData['message']);
                    error_log("Sugestão: Verifique as políticas RLS da tabela 'usuarios' no Supabase");
                }
                return [];
            } else {
                // Outros erros HTTP
                $errorData = json_decode($response, true);
                error_log("Erro HTTP $httpCode ao buscar requisições pendentes: " . ($errorData['message'] ?? $response));
                return [];
            }
        } catch (Exception $e) {
            error_log("Erro ao buscar requisições pendentes do Supabase: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Aprovar requisição via Supabase RPC
     * Endpoint: POST /rest/v1/rpc/aprovar_requisicao
     * @param int $requisicao_id ID da requisição
     * @return array Resultado da operação
     */
    public function aprovarRequisicao($requisicao_id) {
        if (empty($this->supabase_url) || empty($this->supabase_key)) {
            throw new Exception("Supabase não configurado!");
        }
        
        try {
            $url = $this->supabase_url . '/rest/v1/rpc/aprovar_requisicao';
            
            $data = json_encode(['requisicao_id' => $requisicao_id]);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apikey: ' . $this->supabase_key,
                'Authorization: Bearer ' . $this->supabase_key,
                'Content-Type: application/json',
                'Prefer: return=representation'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode >= 200 && $httpCode < 300) {
                $result = json_decode($response, true);
                return [
                    'success' => true,
                    'message' => 'Requisição aprovada com sucesso!',
                    'data' => $result
                ];
            } else {
                throw new Exception("Erro ao aprovar requisição. Código HTTP: $httpCode");
            }
        } catch (Exception $e) {
            error_log("Erro ao aprovar requisição no Supabase: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Recusar requisição via Supabase RPC
     * Endpoint: POST /rest/v1/rpc/recusar_requisicao
     * @param int $requisicao_id ID da requisição
     * @return array Resultado da operação
     */
    public function recusarRequisicao($requisicao_id) {
        if (empty($this->supabase_url) || empty($this->supabase_key)) {
            throw new Exception("Supabase não configurado!");
        }
        
        try {
            $url = $this->supabase_url . '/rest/v1/rpc/recusar_requisicao';
            
            $data = json_encode(['requisicao_id' => $requisicao_id]);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apikey: ' . $this->supabase_key,
                'Authorization: Bearer ' . $this->supabase_key,
                'Content-Type: application/json',
                'Prefer: return=representation'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode >= 200 && $httpCode < 300) {
                $result = json_decode($response, true);
                return [
                    'success' => true,
                    'message' => 'Requisição recusada com sucesso!',
                    'data' => $result
                ];
            } else {
                throw new Exception("Erro ao recusar requisição. Código HTTP: $httpCode");
            }
        } catch (Exception $e) {
            error_log("Erro ao recusar requisição no Supabase: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}

$db = new Database();
