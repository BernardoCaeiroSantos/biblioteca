# Solução Rápida para Erro de Conexão em Produção

## ⚠️ Erro: "SQLSTATE[HY000] [2002] No such file or directory"

Este erro significa que o PHP não consegue encontrar o servidor MySQL. Isso acontece porque o host `localhost` não funciona em servidores de hospedagem.

## Solução Rápida (2 opções)

### Opção 1: Criar arquivo database_producao.php (Recomendado)

1. **No servidor** (via FTP ou File Manager do cPanel), crie o arquivo:
   ```
   config/database_producao.php
   ```

2. **Cole este código** (substitua pelos seus dados do InfinityFree):

```php
<?php
$GLOBALS['db_config_producao'] = [
    'host' => 'sqlXXX.infinityfree.com', // Ex: sql200.infinityfree.com
    'db_name' => 'epiz_XXXXXX_gm_biblioteca', // Ex: epiz_123456_gm_biblioteca
    'username' => 'epiz_XXXXXX', // Ex: epiz_123456
    'password' => 'SUA_SENHA_AQUI',
    'port' => 3306
];
```

3. **Onde encontrar esses dados:**
   - Acesse o cPanel do InfinityFree
   - Vá em **MySQL Databases**
   - As informações estarão lá

### Opção 2: Editar diretamente database.php (Temporário)

Se a Opção 1 não funcionar, edite diretamente o arquivo `config/database.php`:

1. Encontre estas linhas (por volta da linha 8-11):
```php
private $host = "localhost";
private $db_name = "gm_biblioteca";
private $username = "root";
private $password = "";
```

2. **Substitua por:**
```php
private $host = "sqlXXX.infinityfree.com"; // Seu host do InfinityFree
private $db_name = "epiz_XXXXXX_gm_biblioteca"; // Seu banco de dados
private $username = "epiz_XXXXXX"; // Seu usuário
private $password = "sua_senha"; // Sua senha
```

**⚠️ ATENÇÃO:** Esta opção altera o arquivo principal. Você precisará reverter quando voltar a trabalhar localmente.

## Verificar se Funcionou

1. Faça upload do arquivo `config/testar_conexao.php` para o servidor
2. Acesse: `http://seu-dominio.com/config/testar_conexao.php`
3. Deve mostrar "✓ CONEXÃO BEM-SUCEDIDA!"

## Problemas Comuns

### "Ainda mostra erro mesmo com database_producao.php criado"

- Verifique se o arquivo está em: `config/database_producao.php` (não em outra pasta)
- Verifique se não há espaços no nome do arquivo
- Verifique se o conteúdo do arquivo está correto (sem erros de sintaxe)
- Verifique se os dados (host, database, username, password) estão corretos

### "Não sei qual é o host do meu banco"

1. Acesse o cPanel do InfinityFree
2. Vá em **MySQL Databases**
3. Procure por "Current Databases" ou "Database Server"
4. O host geralmente é algo como: `sql200.infinityfree.com` ou `sql201.infinityfree.com`

### "O banco de dados tem um nome diferente"

- O nome do banco no InfinityFree geralmente começa com `epiz_` seguido de números
- Exemplo: `epiz_123456_gm_biblioteca`
- Verifique no cPanel → MySQL Databases

## Depois de Funcionar

1. **DELETE** o arquivo `config/testar_conexao.php` (por segurança)
2. Se usou a Opção 2, considere criar o `database_producao.php` para não perder as configurações locais

