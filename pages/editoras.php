<?php
/**
 * Página de Gestão de Editoras - Biblioteca Ginestal Machado
 */

require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$mensagem = '';
$tipo_mensagem = '';

// Processar formulário de adição/edição/eliminação de editora
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao'])) {
    if ($_POST['acao'] == 'adicionar') {
        try {
            $nome = trim($_POST['nome'] ?? '');
            $endereco = trim($_POST['endereco'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $website = trim($_POST['website'] ?? '');
            
            // Validações
            if (empty($nome)) {
                throw new Exception("Nome da editora é obrigatório!");
            }
            
            // Verificar se a tabela existe
            if (!$db->tabelaExiste('editora')) {
                throw new Exception("Tabela 'editora' não existe. Execute o instalador primeiro.");
            }
            
            // Verificar se já existe editora com mesmo nome
            $stmt = $conn->prepare("SELECT ed_cod FROM editora WHERE ed_nome = ?");
            $stmt->execute([$nome]);
            if ($stmt->fetch()) {
                throw new Exception("Já existe uma editora com este nome!");
            }
            
            $sql = "INSERT INTO editora (ed_nome, ed_morada, ed_tlm, ed_email, ed_pais) VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nome, $endereco, $telefone, $email, 'Portugal']); // Usar Portugal como país padrão
            
            $mensagem = "Editora '$nome' adicionada com sucesso!";
            $tipo_mensagem = "success";
            
            // Limpar formulário após sucesso
            $_POST = [];
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao adicionar editora: " . $e->getMessage();
            $tipo_mensagem = "danger";
        } catch (Exception $e) {
            $mensagem = $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
    
    // Processar edição de editora
    elseif ($_POST['acao'] == 'editar') {
        try {
            $id = $_POST['id'] ?? '';
            $nome = trim($_POST['nome'] ?? '');
            $endereco = trim($_POST['endereco'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            
            if (empty($nome) || empty($id)) {
                throw new Exception("Nome da editora e ID são obrigatórios!");
            }
            
            // Verificar se já existe outra editora com mesmo nome (excluindo a atual)
            $stmt = $conn->prepare("SELECT ed_cod FROM editora WHERE ed_nome = ? AND ed_cod != ?");
            $stmt->execute([$nome, $id]);
            if ($stmt->fetch()) {
                throw new Exception("Já existe outra editora com este nome!");
            }
            
            $sql = "UPDATE editora SET ed_nome = ?, ed_morada = ?, ed_tlm = ?, ed_email = ? WHERE ed_cod = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nome, $endereco, $telefone, $email, $id]);
            
            $mensagem = "Editora '$nome' actualizada com sucesso!";
            $tipo_mensagem = "success";
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao actualizar editora: " . $e->getMessage();
            $tipo_mensagem = "danger";
        } catch (Exception $e) {
            $mensagem = $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
    
    // Processar eliminação de editora
    elseif ($_POST['acao'] == 'eliminar') {
        try {
            $id = $_POST['id'] ?? '';
            
            if (empty($id)) {
                throw new Exception("ID da editora é obrigatório!");
            }
            
            // Verificar se a editora tem livros associados
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM livro WHERE li_editora = ?");
            $stmt->execute([$id]);
            $total_livros = $stmt->fetch()['total'];
            
            if ($total_livros > 0) {
                throw new Exception("Não é possível eliminar esta editora pois tem $total_livros livro(s) associado(s).");
            }
            
            $sql = "DELETE FROM editora WHERE ed_cod = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
            
            $mensagem = "Editora eliminada com sucesso!";
            $tipo_mensagem = "success";
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao eliminar editora: " . $e->getMessage();
            $tipo_mensagem = "danger";
        } catch (Exception $e) {
            $mensagem = $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// Obter lista de editoras
$editoras = [];
try {
    if ($db->tabelaExiste('editora')) {
        // Tentar primeiro com JOIN, se falhar, usar consulta simples
        try {
            $sql = "SELECT e.*, COUNT(l.li_cod) as total_livros 
                    FROM editora e 
                    LEFT JOIN livro l ON e.ed_cod = l.li_editora 
                    GROUP BY e.ed_cod 
                    ORDER BY e.ed_nome";
            $stmt = $conn->query($sql);
            $editoras = $stmt->fetchAll();
        } catch (PDOException $e) {
            // Se falhar, usar consulta simples sem JOIN
            $sql = "SELECT e.*, 0 as total_livros 
                    FROM editora e 
                    ORDER BY e.ed_nome";
            $stmt = $conn->query($sql);
            $editoras = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar editoras: " . $e->getMessage();
    $tipo_mensagem = "danger";
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Editoras - Biblioteca Ginestal Machado</title>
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

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            border: none;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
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

        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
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
                        <a class="nav-link" href="autores.php">
                            <i class="bi bi-person"></i> Autores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="utentes.php">
                            <i class="bi bi-people"></i> Utentes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="requisicoes.php">
                            <i class="bi bi-arrow-left-right"></i> Requisições
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-gear"></i> Gestão
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="editoras.php"><i class="bi bi-building"></i> Editoras</a></li>
                            <li><a class="dropdown-item" href="generos.php"><i class="bi bi-tags"></i> Géneros</a></li>
                            <li><a class="dropdown-item" href="codigos_postais.php"><i class="bi bi-geo-alt"></i> Códigos Postais</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="controlo_livros.php"><i class="bi bi-toggle-on"></i> Controlo de Livros</a></li>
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

        <!-- Formulário de Adicionar Editora -->
        <div class="content-section">
            <h2 class="mb-4">
                <i class="bi bi-building"></i> Adicionar Nova Editora
            </h2>
            
            <form method="POST" action="">
                <input type="hidden" name="acao" value="adicionar">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nome" class="form-label">Nome da Editora *</label>
                        <input type="text" class="form-control" id="nome" name="nome" 
                               value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>" required>
                        <div class="form-text">Nome completo da editora</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="tel" class="form-control" id="telefone" name="telefone" 
                               value="<?php echo htmlspecialchars($_POST['telefone'] ?? ''); ?>" 
                               placeholder="Ex: +351 225 191 700">
                        <div class="form-text">Número de telefone</div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="Ex: info@editora.pt">
                        <div class="form-text">Endereço de email</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control" id="website" name="website" 
                               value="<?php echo htmlspecialchars($_POST['website'] ?? ''); ?>" 
                               placeholder="Ex: www.editora.pt">
                        <div class="form-text">Endereço do website</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="endereco" class="form-label">Endereço</label>
                    <textarea class="form-control" id="endereco" name="endereco" rows="3" 
                              placeholder="Endereço completo da editora..."><?php echo htmlspecialchars($_POST['endereco'] ?? ''); ?></textarea>
                    <div class="form-text">Endereço físico da editora</div>
                </div>
                
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary btn-custom btn-primary-custom">
                        <i class="bi bi-plus-circle"></i> Adicionar Editora
                    </button>
                    <button type="button" class="btn btn-outline-warning btn-custom" onclick="limparFormulario()">
                        <i class="bi bi-arrow-clockwise"></i> Limpar
                    </button>
                    <a href="../index.php" class="btn btn-outline-secondary btn-custom">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                </div>
            </form>
        </div>

        <!-- Lista de Editoras -->
        <?php if (!empty($editoras)): ?>
        <div class="content-section">
            <h2 class="mb-4">
                <i class="bi bi-building"></i> Editoras Cadastradas
                <span class="badge bg-primary"><?php echo count($editoras); ?></span>
            </h2>
            
            <div class="row">
                <?php foreach ($editoras as $editora): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-building"></i> <?php echo htmlspecialchars($editora['ed_nome']); ?>
                            </h5>
                            
                            <?php if ($editora['ed_tlm']): ?>
                                <p class="card-text">
                                    <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($editora['ed_tlm']); ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($editora['ed_email']): ?>
                                <p class="card-text">
                                    <i class="bi bi-envelope"></i> 
                                    <a href="mailto:<?php echo htmlspecialchars($editora['ed_email']); ?>">
                                        <?php echo htmlspecialchars($editora['ed_email']); ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            
                            <p class="card-text">
                                <strong>País:</strong> <?php echo htmlspecialchars($editora['ed_pais']); ?>
                            </p>
                            
                            <p class="card-text">
                                <strong>Livros:</strong> 
                                <span class="badge bg-success"><?php echo $editora['total_livros']; ?></span>
                            </p>
                            
                            <?php if ($editora['ed_morada']): ?>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="bi bi-geo-alt"></i> 
                                        <?php echo htmlspecialchars(substr($editora['ed_morada'], 0, 80)); ?>
                                        <?php if (strlen($editora['ed_morada']) > 80): ?>...<?php endif; ?>
                                    </small>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-outline-warning btn-sm" title="Editar" 
                                        onclick="editarEditora(<?php echo $editora['ed_cod']; ?>, '<?php echo htmlspecialchars($editora['ed_nome'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($editora['ed_morada'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($editora['ed_tlm'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($editora['ed_email'] ?? '', ENT_QUOTES); ?>')">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-outline-danger btn-sm" title="Eliminar" 
                                        onclick="eliminarEditora(<?php echo $editora['ed_cod']; ?>, '<?php echo htmlspecialchars($editora['ed_nome'], ENT_QUOTES); ?>')">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <button class="btn btn-outline-info btn-sm" title="Ver livros">
                                    <i class="bi bi-book"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="content-section text-center">
            <i class="bi bi-building" style="font-size: 4rem; color: #ccc;"></i>
            <h3 class="mt-3">Nenhuma editora encontrada</h3>
            <p class="text-muted">Adicione a primeira editora à biblioteca.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal de Edição -->
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarLabel">Editar Editora</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_nome" class="form-label">Nome da Editora *</label>
                            <input type="text" class="form-control" id="edit_nome" name="nome" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_endereco" class="form-label">Endereço</label>
                            <textarea class="form-control" id="edit_endereco" name="endereco" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_telefone" class="form-label">Telefone</label>
                            <input type="tel" class="form-control" id="edit_telefone" name="telefone">
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Eliminação -->
    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarLabel">Eliminar Editora</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="acao" value="eliminar">
                        <input type="hidden" name="id" id="delete_id">
                        
                        <p>Tem certeza que deseja eliminar a editora <strong id="delete_nome"></strong>?</p>
                        <p class="text-danger"><small>Esta ação não pode ser desfeita.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Função para limpar o formulário
        function limparFormulario() {
            document.getElementById('nome').value = '';
            document.getElementById('telefone').value = '';
            document.getElementById('email').value = '';
            document.getElementById('website').value = '';
            document.getElementById('endereco').value = '';
            document.getElementById('nome').focus();
        }

        // Função para editar editora
        function editarEditora(id, nome, endereco, telefone, email) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nome').value = nome;
            document.getElementById('edit_endereco').value = endereco;
            document.getElementById('edit_telefone').value = telefone;
            document.getElementById('edit_email').value = email;
            
            var modal = new bootstrap.Modal(document.getElementById('modalEditar'));
            modal.show();
        }

        // Função para eliminar editora
        function eliminarEditora(id, nome) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_nome').textContent = nome;
            
            var modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
            modal.show();
        }

        // Focar no campo nome quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('nome').focus();
        });
    </script>
</body>
</html>
