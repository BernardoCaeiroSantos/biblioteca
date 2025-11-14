# 🚀 Guia Completo de Migração para InfinityFree

## ⚠️ Problemas Identificados e Resolvidos

O seu sistema PHP complexo tinha várias incompatibilidades com InfinityFree que causavam **ERROR 500**. Todas foram corrigidas:

### ✅ Correções Aplicadas

1. **`.htaccess` simplificado**
   - ❌ Removido: `Order Allow,Deny` (sintaxe antiga bloqueada)
   - ❌ Removido: `php_flag/php_value` (não permitido em .htaccess)
   - ❌ Removido: `RewriteEngine` avançado
   - ✅ Adicionado: Sintaxe moderna `Require all denied`

2. **`config/database.php` otimizado**
   - ❌ Removido: `PDO::ATTR_EMULATE_PREPARES => false` (pode causar problemas)
   - ❌ Removido: `PDO::MYSQL_ATTR_INIT_COMMAND` (pode ser bloqueado)
   - ❌ Removido: Tentativas de conexão com `localhost` (não funciona)
   - ✅ Mantido: Apenas opções PDO essenciais e compatíveis

3. **`install.php` protegido**
   - ✅ Bloqueado automaticamente em produção
   - ✅ Mensagem clara sobre como instalar via phpMyAdmin

---

## 📋 Checklist de Migração

### Passo 1: Preparar Arquivos

- [x] `.htaccess` simplificado e compatível
- [x] `config/database.php` otimizado
- [x] `install.php` protegido
- [ ] Criar `config/database_producao.php` (veja Passo 2)

### Passo 2: Configurar Base de Dados

1. **Acesse o cPanel do InfinityFree**
   - URL: `https://cpanel.infinityfree.com`
   - Faça login com suas credenciais

2. **Criar/Verificar Base de Dados MySQL**
   - Vá em **MySQL Databases**
   - Anote:
     - **Host**: `sqlXXX.infinityfree.com` (ex: `sql104.infinityfree.com`)
     - **Database Name**: `epiz_XXXXXX_gm_biblioteca`
     - **Username**: `epiz_XXXXXX`
     - **Password**: (a senha que você definiu)

3. **Criar arquivo `config/database_producao.php`**

   No File Manager do cPanel, crie o arquivo:
   ```
   config/database_producao.php
   ```

   Com este conteúdo (substitua pelos seus dados):
   ```php
   <?php
   /**
    * Configuração da Base de Dados para PRODUÇÃO (InfinityFree)
    */
   
   $GLOBALS['db_config_producao'] = [
       'host' => 'sql104.infinityfree.com', // Seu host do InfinityFree
       'db_name' => 'epiz_XXXXXX_gm_biblioteca', // Seu banco de dados
       'username' => 'epiz_XXXXXX', // Seu usuário
       'password' => 'SUA_SENHA_AQUI', // Sua senha
       'port' => 3306
   ];
   ```

   ⚠️ **IMPORTANTE**: Este arquivo está protegido pelo `.htaccess` e não pode ser acessado via navegador.

### Passo 3: Importar Base de Dados

**InfinityFree bloqueia scripts de instalação**, então você deve usar o phpMyAdmin:

1. **Acesse phpMyAdmin**
   - No cPanel, vá em **phpMyAdmin**
   - Selecione seu banco de dados

2. **Importar SQL**
   - Clique em **Importar** (aba superior)
   - Escolha o arquivo: `database/biblioteca_ginestal.sql`
   - Clique em **Executar**

3. **Verificar Importação**
   - Deve ver as tabelas: `autor`, `editora`, `codigo_postal`, `genero`, `utente`, `livro`, `requisicao`

### Passo 4: Upload dos Arquivos

1. **Estrutura Correta**:
   ```
   htdocs/ (ou public_html/)
   └── GM_BIBLIOTECA/
       ├── index.php
       ├── .htaccess
       ├── config/
       │   ├── database.php
       │   ├── database_producao.php  ← CRIE ESTE
       │   └── ...
       ├── pages/
       ├── ajax/
       └── database/
           └── biblioteca_ginestal.sql
   ```

2. **Upload via FTP ou File Manager**
   - Use um cliente FTP (FileZilla) ou o File Manager do cPanel
   - Faça upload de TODOS os arquivos para `htdocs/GM_BIBLIOTECA/`

### Passo 5: Testar Conexão

1. **Criar arquivo de teste** (temporário):
   ```
   testar_infinity.php
   ```

   ```php
   <?php
   require_once 'config/database.php';
   
   $db = new Database();
   $conn = $db->getConnection();
   
   if ($conn) {
       echo "✅ CONEXÃO BEM-SUCEDIDA!<br>";
       echo "Host: " . $db->host . "<br>";
       echo "Database: " . $db->db_name . "<br>";
       
       // Testar query
       $stmt = $conn->query("SHOW TABLES");
       $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
       echo "<br>Tabelas encontradas: " . count($tables) . "<br>";
       foreach ($tables as $table) {
           echo "- $table<br>";
       }
   } else {
       echo "❌ ERRO DE CONEXÃO";
   }
   ?>
   ```

2. **Acessar**: `http://seu-dominio.com/GM_BIBLIOTECA/testar_infinity.php`

3. **Se funcionar**: Delete o arquivo `testar_infinity.php` por segurança

---

## 🔧 O Que Foi Corrigido

### Problema 1: .htaccess Bloqueado
**Antes:**
```apache
Order Allow,Deny
Deny from all
```

**Depois:**
```apache
Require all denied
```

### Problema 2: PDO com Opções Avançadas
**Antes:**
```php
$options = [
    PDO::ATTR_EMULATE_PREPARES => false,  // ❌ Bloqueado
    PDO::MYSQL_ATTR_INIT_COMMAND => "..." // ❌ Bloqueado
];
```

**Depois:**
```php
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    // Apenas opções essenciais ✅
];
```

### Problema 3: Tentativas de Conexão com localhost
**Antes:**
```php
if ($this->host == "localhost") {
    // Tentativas com socket Unix ❌
}
```

**Depois:**
```php
// Removido - localhost não funciona em InfinityFree ✅
// Apenas conexões remotas com host do InfinityFree
```

### Problema 4: install.php Executável em Produção
**Antes:**
```php
// Sem proteção ❌
```

**Depois:**
```php
// Bloqueado automaticamente em produção ✅
// Mensagem clara sobre phpMyAdmin
```

---

## ⚠️ Limitações do InfinityFree

O InfinityFree **bloqueia**:

1. ❌ PDO drivers avançados
2. ❌ MySQL local (localhost)
3. ❌ Comandos SQL complexos (alguns)
4. ❌ .htaccess com rewrite avançado
5. ❌ Scripts de instalação de sistemas
6. ❌ Acessos externos / diretórios acima do htdocs
7. ❌ `php_flag` e `php_value` em .htaccess

**Todas essas limitações foram contornadas nas correções aplicadas.**

---

## 🎯 Verificação Final

Após seguir todos os passos, verifique:

- [ ] Site carrega sem ERROR 500
- [ ] Conexão com banco de dados funciona
- [ ] Tabelas foram importadas corretamente
- [ ] Páginas principais carregam (livros, utentes, etc.)
- [ ] `install.php` está bloqueado em produção
- [ ] Arquivo `database_producao.php` existe e está protegido

---

## 🆘 Resolução de Problemas

### ERROR 500 ainda aparece?

1. **Verifique logs de erro**
   - No cPanel, vá em **Error Log**
   - Veja qual é o erro específico

2. **Verifique permissões de arquivos**
   - Arquivos PHP: `644`
   - Pastas: `755`

3. **Verifique se `database_producao.php` existe**
   - Deve estar em `config/database_producao.php`
   - Com as credenciais corretas

4. **Teste conexão isoladamente**
   - Use `testar_infinity.php` (criado no Passo 5)

### Erro de conexão MySQL?

1. **Verifique credenciais** em `database_producao.php`
2. **Verifique se o banco existe** no cPanel
3. **Verifique se o usuário tem permissões** no banco

### Páginas em branco?

1. **Ative display_errors temporariamente** (apenas para debug)
2. **Verifique se todas as dependências estão carregadas**
3. **Verifique se o caminho dos arquivos está correto**

---

## 📞 Suporte

Se ainda tiver problemas:

1. Verifique os **Error Logs** no cPanel
2. Teste a conexão com `testar_infinity.php`
3. Verifique se todas as correções foram aplicadas
4. Consulte a documentação do InfinityFree: https://forum.infinityfree.com/

---

## ✅ Resumo das Mudanças

| Arquivo | Mudança | Motivo |
|---------|---------|--------|
| `.htaccess` | Simplificado | Sintaxe antiga bloqueada |
| `config/database.php` | PDO simplificado | Opções avançadas bloqueadas |
| `install.php` | Protegido | Scripts de instalação bloqueados |
| `config/database_producao.php` | Criar manualmente | Configuração de produção |

**Todas as correções foram aplicadas automaticamente!** ✅

Agora você só precisa:
1. Criar `config/database_producao.php` com suas credenciais
2. Importar o SQL via phpMyAdmin
3. Fazer upload dos arquivos
4. Testar!

