# Solução Rápida: Editar database.php Diretamente

Se você não conseguir criar o arquivo `database_producao.php`, pode editar diretamente o `database.php`.

## ⚠️ ATENÇÃO
Esta solução altera o arquivo principal. Você precisará reverter quando voltar a trabalhar localmente.

## Passo a Passo

### 1. Acesse o File Manager do cPanel

### 2. Navegue até:
```
htdocs/GM_BIBLIOTECA/config/database.php
```

### 3. Clique em "Edit" para editar

### 4. Encontre estas linhas (por volta da linha 8-12):
```php
private $host = "localhost";
private $db_name = "gm_biblioteca";
private $username = "root";
private $password = "";
private $port = 3306;
```

### 5. Substitua por (com seus dados do InfinityFree):
```php
private $host = "sqlXXX.infinityfree.com"; // Seu host (ex: sql200.infinityfree.com)
private $db_name = "epiz_XXXXXX_gm_biblioteca"; // Seu banco (ex: epiz_123456_gm_biblioteca)
private $username = "epiz_XXXXXX"; // Seu usuário (ex: epiz_123456)
private $password = "sua_senha_aqui"; // Sua senha
private $port = 3306;
```

### 6. Salve o arquivo

### 7. Teste novamente

Agora deve conectar ao banco do InfinityFree em vez de localhost.

## ⚠️ Lembrete

Quando voltar a trabalhar localmente, você precisará reverter essas alterações para:
```php
private $host = "localhost";
private $db_name = "gm_biblioteca";
private $username = "root";
private $password = "";
```

## Alternativa: Criar database_producao.php

Se preferir não alterar o arquivo principal, crie `config/database_producao.php` com:
```php
<?php
$GLOBALS['db_config_producao'] = [
    'host' => 'sqlXXX.infinityfree.com',
    'db_name' => 'epiz_XXXXXX_gm_biblioteca',
    'username' => 'epiz_XXXXXX',
    'password' => 'sua_senha',
    'port' => 3306
];
```

