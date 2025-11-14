<?php
/**
 * Configuração da Base de Dados usando APENAS Supabase
 * 
 * Este arquivo substitui o MySQL e usa apenas Supabase via REST API
 * 
 * Para usar: Renomeie este arquivo para database.php (faça backup do original primeiro!)
 */

require_once __DIR__ . '/supabase_config.php';

class Database {
    private $supabase_url;
    private $supabase_key;
    public $conn; // Mantido para compatibilidade, mas será um objeto SupabaseClient
    
    public function __construct() {
        // Carregar configuração do Supabase
        $this->supabase_url = defined('SUPABASE_URL') ? SUPABASE_URL : '';
        $this->supabase_key = defined('SUPABASE_KEY') ? SUPABASE_KEY : '';
        
        if (empty($this->supabase_url) || empty($this->supabase_key)) {
            throw new Exception("Supabase não configurado! Verifique config/supabase_config.php");
        }
        
        // Criar objeto de conexão (wrapper para compatibilidade)
        $this->conn = new SupabaseClient($this->supabase_url, $this->supabase_key);
    }
    
    /**
     * Retorna o objeto de conexão (compatibilidade com código existente)
     */
    public function getConnection() {
        return $this->conn;
    }
    
    /**
     * Fechar conexão (compatibilidade)
     */
    public function closeConnection() {
        $this->conn = null;
    }
    
    /**
     * Verificar se tabela existe
     */
    public function tabelaExiste($nomeTabela) {
        try {
            $response = $this->conn->get($nomeTabela . '?limit=1');
            return $response['status'] === 200;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obter estatísticas do banco
     */
    public function getEstatisticas() {
        $estatisticas = [
            'total_livros' => 0,
            'total_utentes' => 0,
            'emprestimos_ativos' => 0,
            'emprestimos_atrasados' => 0
        ];
        
        try {
            // Total de livros
            $livros = $this->conn->get('livro?select=id');
            $estatisticas['total_livros'] = is_array($livros['data']) ? count($livros['data']) : 0;
            
            // Total de utentes
            $utentes = $this->conn->get('utente?select=id');
            $estatisticas['total_utentes'] = is_array($utentes['data']) ? count($utentes['data']) : 0;
            
            // Empréstimos ativos
            $requisicoes_ativas = $this->conn->get('requisicao?status=eq.ativa&select=id');
            $estatisticas['emprestimos_ativos'] = is_array($requisicoes_ativas['data']) ? count($requisicoes_ativas['data']) : 0;
            
            // Empréstimos atrasados
            $requisicoes_atrasadas = $this->conn->get('requisicao?status=eq.atrasada&select=id');
            $estatisticas['emprestimos_atrasados'] = is_array($requisicoes_atrasadas['data']) ? count($requisicoes_atrasadas['data']) : 0;
            
        } catch (Exception $e) {
            error_log("Erro ao obter estatísticas: " . $e->getMessage());
        }
        
        return $estatisticas;
    }
    
    /**
     * Buscar requisições pendentes
     */
    public function getRequisicoesPendentes() {
        try {
            $response = $this->conn->get('requisicoes_completa?status=eq.pendente&order=data_pedido.desc');
            return $response['data'] ?? [];
        } catch (Exception $e) {
            error_log("Erro ao buscar requisições pendentes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Aprovar requisição
     */
    public function aprovarRequisicao($requisicao_id) {
        try {
            $response = $this->conn->post('rpc/aprovar_requisicao', ['requisicao_id' => $requisicao_id]);
            return [
                'success' => true,
                'message' => 'Requisição aprovada com sucesso!',
                'data' => $response['data'] ?? null
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Recusar requisição
     */
    public function recusarRequisicao($requisicao_id) {
        try {
            $response = $this->conn->post('rpc/recusar_requisicao', ['requisicao_id' => $requisicao_id]);
            return [
                'success' => true,
                'message' => 'Requisição recusada com sucesso!',
                'data' => $response['data'] ?? null
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}

/**
 * Classe Wrapper para Supabase REST API
 * Simula algumas operações PDO para compatibilidade
 */
class SupabaseClient {
    private $url;
    private $key;
    
    public function __construct($url, $key) {
        $this->url = rtrim($url, '/');
        $this->key = $key;
    }
    
    /**
     * GET request
     */
    public function get($endpoint, $params = []) {
        $url = $this->url . '/rest/v1/' . ltrim($endpoint, '/');
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erro cURL: " . $error);
        }
        
        $data = json_decode($response, true);
        
        return [
            'status' => $httpCode,
            'data' => $data,
            'raw' => $response
        ];
    }
    
    /**
     * POST request
     */
    public function post($endpoint, $data = []) {
        $url = $this->url . '/rest/v1/' . ltrim($endpoint, '/');
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erro cURL: " . $error);
        }
        
        if ($httpCode >= 400) {
            $errorData = json_decode($response, true);
            throw new Exception($errorData['message'] ?? "Erro HTTP $httpCode");
        }
        
        $data = json_decode($response, true);
        
        return [
            'status' => $httpCode,
            'data' => $data,
            'raw' => $response
        ];
    }
    
    /**
     * PATCH request (atualizar)
     */
    public function patch($endpoint, $data = [], $filters = []) {
        $url = $this->url . '/rest/v1/' . ltrim($endpoint, '/');
        if (!empty($filters)) {
            $url .= '?' . http_build_query($filters);
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erro cURL: " . $error);
        }
        
        if ($httpCode >= 400) {
            $errorData = json_decode($response, true);
            throw new Exception($errorData['message'] ?? "Erro HTTP $httpCode");
        }
        
        $data = json_decode($response, true);
        
        return [
            'status' => $httpCode,
            'data' => $data,
            'raw' => $response
        ];
    }
    
    /**
     * DELETE request
     */
    public function delete($endpoint, $filters = []) {
        $url = $this->url . '/rest/v1/' . ltrim($endpoint, '/');
        if (!empty($filters)) {
            $url .= '?' . http_build_query($filters);
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erro cURL: " . $error);
        }
        
        return [
            'status' => $httpCode,
            'data' => json_decode($response, true),
            'raw' => $response
        ];
    }
    
    /**
     * Simular query() do PDO (para compatibilidade)
     */
    public function query($sql) {
        // Esta função não funciona com Supabase REST API
        // É apenas para compatibilidade - não use SQL direto
        throw new Exception("Não é possível executar SQL direto com Supabase. Use os métodos GET/POST/PATCH/DELETE.");
    }
    
    /**
     * Simular prepare() do PDO (para compatibilidade)
     */
    public function prepare($sql) {
        // Esta função não funciona com Supabase REST API
        throw new Exception("Não é possível usar prepare() com Supabase. Use os métodos GET/POST/PATCH/DELETE.");
    }
    
    /**
     * Simular exec() do PDO (para compatibilidade)
     */
    public function exec($sql) {
        // Esta função não funciona com Supabase REST API
        throw new Exception("Não é possível executar SQL direto com Supabase. Use os métodos GET/POST/PATCH/DELETE.");
    }
}

// Criar instância global (compatibilidade)
$db = new Database();

