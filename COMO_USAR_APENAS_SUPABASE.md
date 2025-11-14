# 🚀 Como Usar APENAS Supabase como Banco de Dados

## 📋 Visão Geral

Este guia explica como configurar o sistema para usar **apenas Supabase** como banco de dados, sem precisar do MySQL do InfinityFree.

## ⚠️ Importante

O sistema atual foi projetado para usar **MySQL/PDO** como banco principal. Para usar apenas Supabase, você precisará:

1. ✅ **Configurar o Supabase** com todas as tabelas necessárias
2. ✅ **Usar a REST API do Supabase** em vez de SQL direto
3. ⚠️ **Adaptar o código** que usa PDO/SQL para usar a REST API

---

## 📝 Passo a Passo

### Passo 1: Verificar Configuração do Supabase

1. **Verifique o arquivo `config/supabase_config.php`:**
   ```php
   define('SUPABASE_URL', 'https://yvnjdcuokbscehwotpgx.supabase.co');
   define('SUPABASE_KEY', 'sua-service-role-key-aqui');
   ```

2. **Certifique-se de usar a Service Role Key** (não a anon key)
   - A Service Role Key ignora RLS e tem acesso total
   - Obtenha em: Supabase Dashboard → Settings → API → service_role

### Passo 2: Criar Tabelas no Supabase

Você precisa criar todas as tabelas no Supabase. O arquivo `database/biblioteca_ginestal.sql` tem a estrutura MySQL, mas precisa ser adaptado para PostgreSQL (Supabase usa PostgreSQL).

**Tabelas necessárias:**
- `autor`
- `editora`
- `codigo_postal`
- `genero`
- `utente`
- `livro`
- `requisicao`
- `livro_exemplar` (se usado)

**Como criar:**
1. Acesse o Supabase Dashboard
2. Vá em **SQL Editor**
3. Execute os comandos CREATE TABLE adaptados para PostgreSQL

### Passo 3: Escolher Método de Implementação

Você tem **2 opções**:

#### **Opção A: Usar database_supabase.php (Recomendado para testes)**

1. **Faça backup do arquivo original:**
   ```bash
   cp config/database.php config/database.php.backup
   ```

2. **Renomeie o arquivo:**
   ```bash
   cp config/database_supabase.php config/database.php
   ```

3. **⚠️ LIMITAÇÃO:** Este método funciona apenas para operações básicas. O código que usa SQL direto (como `$conn->query()`, `$conn->prepare()`) **não funcionará**.

#### **Opção B: Modificar database.php para usar Supabase (Recomendado)**

Modifique o `config/database.php` existente para detectar se deve usar Supabase ou MySQL.

---

## 🔧 Implementação Recomendada: Modificar database.php

### 1. Adicionar Flag de Configuração

Crie um arquivo `config/use_supabase_only.php`:

```php
<?php
// Flag para usar apenas Supabase
define('USE_SUPABASE_ONLY', true);
```

### 2. Modificar database.php

Adicione no início do `config/database.php`:

```php
<?php
// Verificar se deve usar apenas Supabase
$use_supabase_only = file_exists(__DIR__ . '/use_supabase_only.php') && 
                     defined('USE_SUPABASE_ONLY') && 
                     USE_SUPABASE_ONLY === true;

if ($use_supabase_only) {
    // Carregar configuração do Supabase
    require_once __DIR__ . '/supabase_config.php';
    
    // Usar Supabase em vez de MySQL
    // (implementar lógica aqui)
}
```

### 3. Adaptar Métodos que Usam SQL

Todos os métodos que usam SQL direto precisam ser adaptados para usar a REST API do Supabase.

**Exemplo - Antes (MySQL):**
```php
$stmt = $conn->query("SELECT * FROM livro");
$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);
```

**Depois (Supabase):**
```php
$response = $conn->get('livro');
$livros = $response['data'] ?? [];
```

---

## 📚 Endpoints Supabase Necessários

### Tabelas Básicas

| Tabela | Endpoint | Operações |
|--------|----------|-----------|
| `autor` | `/rest/v1/autor` | GET, POST, PATCH, DELETE |
| `editora` | `/rest/v1/editora` | GET, POST, PATCH, DELETE |
| `genero` | `/rest/v1/genero` | GET, POST, PATCH, DELETE |
| `codigo_postal` | `/rest/v1/codigo_postal` | GET, POST, PATCH, DELETE |
| `utente` | `/rest/v1/utente` | GET, POST, PATCH, DELETE |
| `livro` | `/rest/v1/livro` | GET, POST, PATCH, DELETE |
| `requisicao` | `/rest/v1/requisicao` | GET, POST, PATCH, DELETE |

### Exemplos de Uso

#### Buscar todos os livros:
```php
$response = $conn->get('livro');
$livros = $response['data'] ?? [];
```

#### Buscar livro por ID:
```php
$response = $conn->get('livro?id=eq.1');
$livro = $response['data'][0] ?? null;
```

#### Criar novo livro:
```php
$response = $conn->post('livro', [
    'titulo' => 'Título do Livro',
    'autor_id' => 1,
    'editora_id' => 1,
    // ... outros campos
]);
```

#### Atualizar livro:
```php
$response = $conn->patch('livro', 
    ['titulo' => 'Novo Título'],
    ['id' => 'eq.1']
);
```

#### Deletar livro:
```php
$response = $conn->delete('livro', ['id' => 'eq.1']);
```

---

## ⚠️ Limitações e Considerações

### 1. **SQL Direto Não Funciona**
- Não é possível executar SQL direto como `SELECT * FROM livro`
- Use sempre a REST API: `GET /rest/v1/livro`

### 2. **JOINs e Queries Complexas**
- JOINs precisam ser feitos via queries aninhadas ou Views
- Exemplo: `GET /rest/v1/livro?select=*,autor(*),editora(*)`

### 3. **Transações**
- Supabase REST API não suporta transações tradicionais
- Use RPC functions para operações complexas

### 4. **Performance**
- REST API pode ser mais lenta que SQL direto
- Considere usar Views e RPC functions para queries complexas

### 5. **Código Existente**
- Muito código atual usa PDO/SQL direto
- Será necessário adaptar cada página que usa o banco

---

## 🧪 Testar Configuração

1. **Crie o arquivo de teste:**
   ```php
   // testar_supabase_only.php
   <?php
   require_once 'config/database.php';
   
   $db = new Database();
   $conn = $db->getConnection();
   
   // Testar conexão
   try {
       $response = $conn->get('livro?limit=1');
       echo "✅ Supabase conectado!<br>";
       echo "Status: " . $response['status'] . "<br>";
       echo "Dados: " . json_encode($response['data']);
   } catch (Exception $e) {
       echo "❌ Erro: " . $e->getMessage();
   }
   ```

2. **Acesse:** `http://seu-dominio.com/GM_BIBLIOTECA/testar_supabase_only.php`

---

## 📋 Checklist

- [ ] Supabase configurado com Service Role Key
- [ ] Todas as tabelas criadas no Supabase
- [ ] Arquivo `config/supabase_config.php` configurado
- [ ] Código adaptado para usar REST API em vez de SQL
- [ ] Testado conexão básica
- [ ] Testado operações CRUD (Create, Read, Update, Delete)

---

## 🎯 Recomendação

**Para um sistema completo funcionando apenas com Supabase:**

1. ✅ Use o Supabase para **novas funcionalidades**
2. ⚠️ **Adapte gradualmente** o código existente
3. 🔄 Considere criar **helpers/funções** que abstraiam a diferença entre MySQL e Supabase
4. 📚 Use **Views e RPC Functions** no Supabase para queries complexas

---

## 📞 Próximos Passos

1. **Criar todas as tabelas no Supabase** (adaptar SQL para PostgreSQL)
2. **Configurar RLS (Row Level Security)** se necessário
3. **Criar Views** para queries complexas
4. **Criar RPC Functions** para operações que precisam de transações
5. **Adaptar código PHP** página por página

---

## 💡 Dica

Se você já tem dados no MySQL e quer migrar para Supabase:
1. Exporte os dados do MySQL
2. Adapte o formato para PostgreSQL
3. Importe no Supabase via SQL Editor ou API

