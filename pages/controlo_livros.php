<?php
/**
 * Página de Controlo de Livros para Requisição - Biblioteca Ginestal Machado
 */

require_once '../config/database.php';
require_once '../config/supabase_config.php';

$db = new Database();
$conn = $db->getConnection();

// Verificar e adicionar campo li_disponivel_requisicao se não existir
try {
    $stmt = $conn->query("SHOW COLUMNS FROM livro LIKE 'li_disponivel_requisicao'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE livro ADD COLUMN li_disponivel_requisicao BOOLEAN DEFAULT TRUE AFTER li_qtd_disponivel");
    }
} catch (PDOException $e) {
    // Se falhar, continua normalmente
}

$mensagem = '';
$tipo_mensagem = '';

// Processar ações de controlo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao'])) {
    if ($_POST['acao'] == 'alterar_disponibilidade') {
        try {
            $livro_id = $_POST['livro_id'] ?? '';
            $disponivel = isset($_POST['disponivel']) ? 1 : 0;
            
            if (empty($livro_id)) {
                throw new Exception("ID do livro é obrigatório!");
            }
            
            $sql = "UPDATE livro SET li_disponivel_requisicao = ? WHERE li_cod = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$disponivel, $livro_id]);
            
            $status_texto = $disponivel ? 'ativada' : 'desativada';
            $mensagem = "Disponibilidade para requisição $status_texto com sucesso!";
            $tipo_mensagem = "success";
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao alterar disponibilidade: " . $e->getMessage();
            $tipo_mensagem = "danger";
        } catch (Exception $e) {
            $mensagem = $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
    
    if ($_POST['acao'] == 'alterar_multiplos') {
        try {
            $livros_ids = $_POST['livros_ids'] ?? [];
            $disponivel = isset($_POST['disponivel']) ? 1 : 0;
            
            if (empty($livros_ids) || !is_array($livros_ids)) {
                throw new Exception("Selecione pelo menos um livro!");
            }
            
            $placeholders = implode(',', array_fill(0, count($livros_ids), '?'));
            $sql = "UPDATE livro SET li_disponivel_requisicao = ? WHERE li_cod IN ($placeholders)";
            $stmt = $conn->prepare($sql);
            $stmt->execute(array_merge([$disponivel], $livros_ids));
            
            $status_texto = $disponivel ? 'ativada' : 'desativada';
            $mensagem = "Disponibilidade para requisição $status_texto para " . count($livros_ids) . " livro(s)!";
            $tipo_mensagem = "success";
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao alterar disponibilidade: " . $e->getMessage();
            $tipo_mensagem = "danger";
        } catch (Exception $e) {
            $mensagem = $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// Obter filtro
$filtro = $_GET['filtro'] ?? 'todos';

// Estrutura da VIEW requisicoes_completa (conforme definição fornecida)
$tabela_pedidos = 'requisicoes_completa';
$colunas_pedidos = [
    'id' => 'id',
    'livro' => 'id_livro',
    'aluno' => 'id_aluno',
    'status' => 'status',
    'data_req' => 'data_pedido'  // Mapeamento: chave interna => nome da coluna na VIEW
];

// Obter lista de livros
$livros = [];
$estatisticas = [
    'total' => 0,
    'disponiveis' => 0,
    'indisponiveis' => 0,
    'com_pedidos_pendentes' => 0
];

try {
    if ($db->tabelaExiste('livro')) {
        $col_livro_pedidos = $colunas_pedidos['livro']; // 'id_livro'
        $col_status_pedidos = $colunas_pedidos['status']; // 'status'
        
        // Verificar se a VIEW existe e é acessível
        $view_existe = false;
        try {
            $stmt_test = $conn->query("SELECT 1 FROM $tabela_pedidos LIMIT 1");
            $view_existe = true;
        } catch (PDOException $e) {
            $view_existe = false;
        }
        
        if ($view_existe) {
            // Query com JOIN na VIEW
            $sql = "SELECT l.*, 
                           a.au_nome as autor_nome, 
                           e.ed_nome as editora_nome, 
                           g.ge_genero as genero_nome,
                           COALESCE(l.li_disponivel_requisicao, 1) as disponivel_requisicao,
                           COALESCE(COUNT(CASE WHEN rc.$col_status_pedidos = 'pendente' OR rc.$col_status_pedidos IS NULL OR rc.$col_status_pedidos = '' THEN 1 END), 0) as pedidos_pendentes
                    FROM livro l 
                    LEFT JOIN autor a ON l.li_autor = a.au_cod 
                    LEFT JOIN editora e ON l.li_editora = e.ed_cod 
                    LEFT JOIN genero g ON l.li_genero = g.ge_genero
                    LEFT JOIN $tabela_pedidos rc ON l.li_cod = rc.$col_livro_pedidos
                    GROUP BY l.li_cod";
        } else {
            // Query sem JOIN (VIEW não existe)
            $sql = "SELECT l.*, 
                           a.au_nome as autor_nome, 
                           e.ed_nome as editora_nome, 
                           g.ge_genero as genero_nome,
                           COALESCE(l.li_disponivel_requisicao, 1) as disponivel_requisicao,
                           0 as pedidos_pendentes
                    FROM livro l 
                    LEFT JOIN autor a ON l.li_autor = a.au_cod 
                    LEFT JOIN editora e ON l.li_editora = e.ed_cod 
                    LEFT JOIN genero g ON l.li_genero = g.ge_genero";
        }
        
        // Aplicar filtro
        if ($filtro == 'disponiveis') {
            $sql .= $view_existe ? " HAVING COALESCE(l.li_disponivel_requisicao, 1) = 1" : " WHERE COALESCE(l.li_disponivel_requisicao, 1) = 1";
        } elseif ($filtro == 'indisponiveis') {
            $sql .= $view_existe ? " HAVING COALESCE(l.li_disponivel_requisicao, 1) = 0" : " WHERE COALESCE(l.li_disponivel_requisicao, 1) = 0";
        } elseif ($filtro == 'com_pendentes') {
            if ($view_existe) {
                $sql .= " HAVING pedidos_pendentes > 0";
            } else {
                // Se a VIEW não existe, não há pedidos pendentes
                $sql .= " WHERE 1 = 0"; // Retorna vazio
            }
        }
        
        $sql .= " ORDER BY " . ($view_existe ? "pedidos_pendentes DESC, " : "") . "l.li_titulo";
        
        $stmt = $conn->query($sql);
        $livros = $stmt->fetchAll();
        
        // Calcular estatísticas
        $stmt = $conn->query("SELECT COUNT(*) as total FROM livro");
        $estatisticas['total'] = $stmt->fetch()['total'];
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM livro WHERE COALESCE(li_disponivel_requisicao, 1) = 1");
        $estatisticas['disponiveis'] = $stmt->fetch()['total'];
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM livro WHERE COALESCE(li_disponivel_requisicao, 1) = 0");
        $estatisticas['indisponiveis'] = $stmt->fetch()['total'];
        
        // Contar livros com pedidos pendentes
        try {
            $col_livro_pedidos = $colunas_pedidos['livro']; // 'id_livro'
            $col_status_pedidos = $colunas_pedidos['status']; // 'status'
            $stmt_test = $conn->query("SELECT 1 FROM $tabela_pedidos LIMIT 1");
            $sql_pendentes = "SELECT COUNT(DISTINCT l.li_cod) as total 
                             FROM livro l 
                             INNER JOIN $tabela_pedidos rc ON l.li_cod = rc.$col_livro_pedidos 
                             WHERE rc.$col_status_pedidos = 'pendente' OR rc.$col_status_pedidos IS NULL OR rc.$col_status_pedidos = ''";
            $stmt = $conn->query($sql_pendentes);
            $estatisticas['com_pedidos_pendentes'] = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            $estatisticas['com_pedidos_pendentes'] = 0;
        }
        
        // Obter lista de requisições pendentes (tentar Supabase primeiro, depois MySQL local)
        $requisicoes_pendentes = [];
        
        // Tentar buscar do Supabase primeiro
        if (method_exists($db, 'getRequisicoesPendentes')) {
            $requisicoes_pendentes = $db->getRequisicoesPendentes();
        }
        
        // Se não retornou dados do Supabase, buscar do MySQL local
        if (empty($requisicoes_pendentes)) {
            try {
                // Verificar se a VIEW existe e é acessível
                $stmt_test = $conn->query("SELECT 1 FROM $tabela_pedidos LIMIT 1");
                
                if (!empty($colunas_pedidos) && isset($colunas_pedidos['status'])) {
                    $col_status = $colunas_pedidos['status']; // 'status'
                    $col_data_req = $colunas_pedidos['data_req'] ?? 'data_pedido'; // 'data_pedido'
                    
                    // Buscar TODAS as requisições pendentes da VIEW requisicoes_completa
                    $sql_pendentes = "SELECT r.*, 
                                           r.nome_aluno as utente_nome,
                                           r.id_aluno as numero_utente,
                                           r.tipo_aluno as tipo_utente,
                                           r.li_titulo as livro_titulo,
                                           r.nome_autor as autor_nome,
                                           r.li_qtd_disponivel as qtd_disponivel,
                                           r.observacao
                                    FROM $tabela_pedidos r 
                                    WHERE r.$col_status = 'pendente' OR r.$col_status IS NULL OR r.$col_status = ''
                                    ORDER BY r.$col_data_req DESC";
                    $stmt = $conn->query($sql_pendentes);
                    $requisicoes_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                // Se houver erro, continua normalmente
                $requisicoes_pendentes = [];
            }
        }
    }
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar livros: " . $e->getMessage();
    $tipo_mensagem = "danger";
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controlo de Livros para Requisição - Biblioteca Ginestal Machado</title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg' x1='0%25' y1='0%25' x2='100%25' y2='100%25'><stop offset='0%25' style='stop-color:%230066cc;stop-opacity:1' /><stop offset='100%25' style='stop-color:%23003399;stop-opacity:1' /></linearGradient></defs><circle cx='50' cy='50' r='48' fill='url(%23bg)' stroke='%23fff' stroke-width='3'/><text x='50' y='65' font-family='Arial, sans-serif' font-size='36' font-weight='bold' text-anchor='middle' fill='%23fff'>GM</text></svg>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }

        .content-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin: 2rem 0;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .btn-custom {
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .table-custom {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .table-custom th {
            background: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
        }

        .table-custom td {
            border-color: #f8f9fa;
            vertical-align: middle;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .stats-card {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--success-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: var(--primary-color);">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-book-half"></i> Biblioteca Ginestal Machado
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="bi bi-house"></i> Início
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="livros.php">
                            <i class="bi bi-book"></i> Livros
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="requisicoes.php">
                            <i class="bi bi-arrow-left-right"></i> Requisições
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="gestaoDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i> Gestão
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="gestaoDropdown">
                            <li><a class="dropdown-item" href="editoras.php"><i class="bi bi-building"></i> Editoras</a></li>
                            <li><a class="dropdown-item" href="generos.php"><i class="bi bi-tags"></i> Géneros</a></li>
                            <li><a class="dropdown-item" href="codigos_postais.php"><i class="bi bi-geo-alt"></i> Códigos Postais</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item active" href="controlo_livros.php"><i class="bi bi-toggle-on"></i> Controlo de Livros</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Mensagens -->
        <?php if ($mensagem): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($mensagem); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <h5><i class="bi bi-book"></i> Total de Livros</h5>
                    <h2><?php echo $estatisticas['total']; ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, var(--success-color), #1e8449);">
                    <h5><i class="bi bi-check-circle"></i> Disponíveis para Requisição</h5>
                    <h2><?php echo $estatisticas['disponiveis']; ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, var(--accent-color), #c0392b);">
                    <h5><i class="bi bi-x-circle"></i> Indisponíveis para Requisição</h5>
                    <h2><?php echo $estatisticas['indisponiveis']; ?></h2>
                </div>
            </div>
        </div>

        <!-- Filtros e Ações em Massa -->
        <div class="content-section">
            <div class="row mb-3">
                <div class="col-md-6">
                    <h2 class="mb-0">
                        <i class="bi bi-toggle-on"></i> Controlo de Livros para Requisição
                    </h2>
                    <p class="text-muted">Ative ou desative a disponibilidade de livros para requisição</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="btn-group" role="group">
                        <a href="?filtro=todos" class="btn btn-<?php echo $filtro == 'todos' ? 'primary' : 'outline-primary'; ?>">
                            Todos (<?php echo $estatisticas['total']; ?>)
                        </a>
                        <a href="?filtro=disponiveis" class="btn btn-<?php echo $filtro == 'disponiveis' ? 'success' : 'outline-success'; ?>">
                            Disponíveis (<?php echo $estatisticas['disponiveis']; ?>)
                        </a>
                        <a href="?filtro=indisponiveis" class="btn btn-<?php echo $filtro == 'indisponiveis' ? 'danger' : 'outline-danger'; ?>">
                            Indisponíveis (<?php echo $estatisticas['indisponiveis']; ?>)
                        </a>
                        <?php if ($estatisticas['com_pedidos_pendentes'] > 0): ?>
                        <a href="?filtro=com_pendentes" class="btn btn-<?php echo $filtro == 'com_pendentes' ? 'warning' : 'outline-warning'; ?>">
                            <i class="bi bi-clock-history"></i> Com Pedidos Pendentes (<?php echo $estatisticas['com_pedidos_pendentes']; ?>)
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Ações em Massa -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-list-check"></i> Ações em Massa</h5>
                    <form method="POST" action="" id="formMultiplos" onsubmit="return confirm('Tem certeza que deseja alterar a disponibilidade dos livros selecionados?')">
                        <input type="hidden" name="acao" value="alterar_multiplos">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Selecione os livros:</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selecionarTodos" onchange="selecionarTodosLivros()">
                                    <label class="form-check-label" for="selecionarTodos">
                                        <strong>Selecionar Todos</strong>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ação:</label>
                                <div class="btn-group w-100" role="group">
                                    <button type="submit" name="disponivel" value="1" class="btn btn-success">
                                        <i class="bi bi-check-circle"></i> Ativar Requisição
                                    </button>
                                    <button type="submit" name="disponivel" value="0" class="btn btn-danger">
                                        <i class="bi bi-x-circle"></i> Desativar Requisição
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabela de Pedidos de Requisição Pendentes -->
        <div class="content-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">
                    <i class="bi bi-clock-history text-warning"></i> Pedidos de Requisição Pendentes
                    <?php if (!empty($requisicoes_pendentes)): ?>
                        <span class="badge bg-warning"><?php echo count($requisicoes_pendentes); ?></span>
                    <?php else: ?>
                        <span class="badge bg-success">0</span>
                    <?php endif; ?>
                </h3>
                <a href="requisicoes.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-right"></i> Ver Todas na Página de Requisições
                </a>
            </div>
            
            <?php if (empty($requisicoes_pendentes)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Não há pedidos de requisição pendentes da aplicação móvel no momento.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Aluno</th>
                                <th>Livro</th>
                                <th>Autor</th>
                                <th>Data Pedido</th>
                                <th>Disponibilidade</th>
                                <th>Observação</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requisicoes_pendentes as $req): 
                                $req_id = $req['id'] ?? '';
                                $req_data = $req['data_pedido'] ?? '';
                            ?>
                            <tr>
                                <td><strong>#<?php echo $req_id; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($req['utente_nome'] ?? $req['nome_aluno'] ?? 'N/A'); ?></strong>
                                    <br><small class="text-muted">ID: <?php echo htmlspecialchars($req['numero_utente'] ?? $req['id_aluno'] ?? ''); ?></small>
                                    <?php if (isset($req['tipo_aluno']) && !empty($req['tipo_aluno'])): ?>
                                        <br><small class="text-muted"><?php echo ucfirst($req['tipo_aluno']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($req['livro_titulo'] ?? $req['li_titulo'] ?? 'N/A'); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($req['autor_nome'] ?? $req['nome_autor'] ?? 'N/A'); ?></td>
                                <td><?php echo $req_data ? date('d/m/Y H:i', strtotime($req_data)) : 'N/A'; ?></td>
                                <td>
                                    <?php if (($req['qtd_disponivel'] ?? 0) > 0): ?>
                                        <span class="badge bg-success"><?php echo $req['qtd_disponivel']; ?> disponível(is)</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Indisponível</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($req['observacao'])): ?>
                                        <small><?php echo htmlspecialchars($req['observacao']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="requisicoes.php" class="btn btn-sm btn-outline-primary" title="Ver/Aprovar na página de requisições">
                                        <i class="bi bi-eye"></i> Ver
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function selecionarTodosLivros() {
            const checkTodos = document.getElementById('selecionarTodos') || document.getElementById('checkTodos');
            const checkLivros = document.querySelectorAll('.check-livro');
            
            checkLivros.forEach(function(check) {
                check.checked = checkTodos.checked;
            });
        }

        // Atualizar formulário de múltiplos com os IDs selecionados
        document.getElementById('formMultiplos').addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('.check-livro:checked');
            const livrosIds = Array.from(checkboxes).map(cb => cb.value);
            
            if (livrosIds.length === 0) {
                e.preventDefault();
                alert('Por favor, selecione pelo menos um livro!');
                return false;
            }
            
            // Adicionar inputs hidden com os IDs
            livrosIds.forEach(function(id) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'livros_ids[]';
                input.value = id;
                this.appendChild(input);
            }, this);
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

