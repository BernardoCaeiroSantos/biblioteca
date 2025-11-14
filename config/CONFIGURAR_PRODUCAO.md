# Como Configurar para Produção (InfinityFree)

## Erro: "SQLSTATE[HY000] [2002] No such file or directory"

Este erro ocorre porque as configurações de conexão do XAMPP local não funcionam em servidores de hospedagem.

## Passo a Passo

### 1. Obter Dados do Banco de Dados no InfinityFree

1. Acesse o **cPanel** do InfinityFree
2. Vá em **MySQL Databases** ou **phpMyAdmin**
3. Anote as seguintes informações:
   - **Host**: Geralmente `sqlXXX.infinityfree.com` (onde XXX é um número)
   - **Nome do Banco**: Geralmente `epiz_XXXXXX_gm_biblioteca`
   - **Usuário**: Geralmente `epiz_XXXXXX`
   - **Senha**: A senha que você definiu
   - **Porta**: Geralmente `3306` (padrão MySQL)

### 2. Criar Arquivo de Configuração de Produção

1. No servidor (via FTP ou File Manager do cPanel), crie o arquivo: `config/database_producao.php`
2. **IMPORTANTE:** O nome do arquivo deve ser exatamente `database_producao.php` (sem .example)
3. Copie o conteúdo abaixo e preencha com seus dados:

```php
<?php
/**
 * Configuração da Base de Dados para PRODUÇÃO
 * NÃO COMMITE ESTE ARQUIVO NO GIT (adicione ao .gitignore)
 */

$GLOBALS['db_config_producao'] = [
    'host' => 'sqlXXX.infinityfree.com', // Substitua XXX pelo número (ex: sql200.infinityfree.com)
    'db_name' => 'epiz_XXXXXX_gm_biblioteca', // Substitua XXXXXX (ex: epiz_123456_gm_biblioteca)
    'username' => 'epiz_XXXXXX', // Substitua XXXXXX (ex: epiz_123456)
    'password' => 'sua_senha_aqui', // A senha que você definiu
    'port' => 3306 // Porta padrão MySQL
];
```

**⚠️ ATENÇÃO:** 
- O arquivo deve estar em: `config/database_producao.php` (não `database_producao.php.example`)
- Verifique se o arquivo foi criado corretamente no servidor
- Certifique-se de que não há espaços ou caracteres extras no nome do arquivo

### 3. Atualizar database.php para Usar Configuração de Produção

O arquivo `config/database.php` já foi atualizado para detectar automaticamente se existe `database_producao.php`.

### 4. Verificar Permissões

Certifique-se de que o arquivo `database_producao.php` tem as permissões corretas (não deve ser acessível publicamente).

### 5. Testar Conexão

1. **Faça upload do arquivo de teste:**
   - Faça upload do arquivo `config/testar_conexao.php` para o servidor
   - Acesse: `http://seu-dominio.com/config/testar_conexao.php`
   - O script mostrará se a conexão está funcionando

2. **Ou crie manualmente um arquivo de teste:**
   ```php
   <?php
   // test_connection.php (DELETE após testar!)
   require_once 'config/database.php';
   $db = new Database();
   $conn = $db->getConnection();
   
   if ($conn) {
       echo "✓ Conexão bem-sucedida!";
   } else {
       echo "✗ Erro na conexão";
   }
   ?>
   ```

3. **DELETE o arquivo de teste após verificar!**

## Soluções Alternativas

### Se ainda der erro "No such file or directory":

1. **Verificar se o MySQL está ativo** no cPanel
2. **Tentar conexão sem porta**:
   ```php
   $dsn = "mysql:host=" . $host . ";dbname=" . $db_name . ";charset=utf8mb4";
   ```
3. **Verificar firewall** - alguns servidores bloqueiam conexões externas
4. **Usar IP em vez de hostname** (se fornecido pelo InfinityFree)

### Configuração Manual no database.php

Se preferir, pode editar diretamente o `config/database.php` e alterar:

```php
private $host = "sqlXXX.infinityfree.com";
private $db_name = "epiz_XXXXXX_gm_biblioteca";
private $username = "epiz_XXXXXX";
private $password = "sua_senha";
```

**⚠️ ATENÇÃO:** Não commite senhas no Git! Use `database_producao.php` e adicione ao `.gitignore`.

## Checklist

- [ ] Dados do banco obtidos do cPanel
- [ ] Arquivo `database_producao.php` criado
- [ ] Dados preenchidos corretamente
- [ ] Teste de conexão realizado
- [ ] Arquivo de teste deletado
- [ ] `.gitignore` atualizado para incluir `database_producao.php`

