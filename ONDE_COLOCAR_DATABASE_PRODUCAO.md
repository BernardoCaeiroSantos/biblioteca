# Onde Colocar o Arquivo database_producao.php no Servidor

## 📍 Localização Exata

O arquivo deve estar na mesma pasta que o arquivo `database.php`, ou seja:

```
htdocs/ (ou public_html/)
└── GM_BIBLIOTECA/
    ├── index.php
    ├── config/
    │   ├── database.php          ← Este arquivo já existe
    │   └── database_producao.php ← CRIE ESTE ARQUIVO AQUI
    ├── pages/
    └── ...
```

## 🎯 Passo a Passo

### Opção 1: Via File Manager do cPanel (Mais Fácil)

1. **Acesse o cPanel do InfinityFree**
   - Faça login no seu painel de controle

2. **Abra o File Manager**
   - Procure por "File Manager" ou "Gerenciador de Arquivos"
   - Clique para abrir

3. **Navegue até a pasta do projeto**
   - Vá para: `htdocs` ou `public_html`
   - Entre na pasta: `GM_BIBLIOTECA`
   - Entre na pasta: `config`

4. **Criar o arquivo**
   - Clique em "New File" ou "Novo Arquivo"
   - Digite o nome: `database_producao.php` (exatamente assim, sem espaços)
   - Clique em "Create" ou "Criar"

5. **Editar o arquivo**
   - Clique com botão direito no arquivo criado
   - Escolha "Edit" ou "Editar"
   - Cole o código:
   ```php
   <?php
   $GLOBALS['db_config_producao'] = [
       'host' => 'sqlXXX.infinityfree.com',
       'db_name' => 'epiz_XXXXXX_gm_biblioteca',
       'username' => 'epiz_XXXXXX',
       'password' => 'sua_senha_aqui',
       'port' => 3306
   ];
   ```
   - Substitua pelos seus dados
   - Clique em "Save" ou "Salvar"

### Opção 2: Via FTP

1. **Conecte-se via FTP**
   - Use um cliente FTP (FileZilla, WinSCP, etc.)
   - Host: `ftp.epizy.com` ou o host FTP do InfinityFree
   - Username e Password: os mesmos do cPanel

2. **Navegue até a pasta**
   ```
   /htdocs/GM_BIBLIOTECA/config/
   ```
   ou
   ```
   /public_html/GM_BIBLIOTECA/config/
   ```

3. **Criar o arquivo**
   - Crie um novo arquivo chamado `database_producao.php`
   - Abra para editar
   - Cole o código acima
   - Salve e faça upload

### Opção 3: Criar Localmente e Fazer Upload

1. **No seu computador**
   - Crie o arquivo: `config/database_producao.php`
   - Cole o código com seus dados
   - Salve

2. **Fazer upload**
   - Via FTP ou File Manager
   - Faça upload para: `config/database_producao.php`
   - Certifique-se de que está na pasta `config`, junto com `database.php`

## ✅ Verificação

Após criar o arquivo, verifique:

1. **Caminho correto:**
   ```
   config/database_producao.php
   ```
   (deve estar na mesma pasta que `database.php`)

2. **Nome correto:**
   - ✅ `database_producao.php` (correto)
   - ❌ `database_producao.php.example` (errado)
   - ❌ `database_producao.txt` (errado)
   - ❌ `database_producao.php ` (com espaço no final - errado)

3. **Conteúdo correto:**
   - Deve começar com `<?php`
   - Deve ter `$GLOBALS['db_config_producao'] = [...]`
   - Deve ter todos os campos: host, db_name, username, password, port

## 🧪 Testar

Após criar o arquivo, acesse:
```
http://seu-dominio.com/config/verificar_config.php
```

Deve mostrar:
- ✓ Arquivo existe: SIM
- ✓ Variável definida: SIM
- ✓ Host correto (não localhost)

## 📝 Exemplo Completo

Se sua estrutura no servidor for:
```
htdocs/
└── GM_BIBLIOTECA/
    ├── index.php
    ├── .htaccess
    ├── config/
    │   ├── database.php
    │   ├── database_producao.php  ← AQUI!
    │   └── supabase_config.php
    └── pages/
```

O arquivo `database_producao.php` deve estar **dentro da pasta `config`**, na **mesma pasta** que `database.php`.

## ⚠️ Importante

- O arquivo deve ter permissão de leitura (644 ou 755)
- Não deve ter espaços no nome do arquivo
- Deve terminar com `.php` (não `.txt` ou `.php.example`)
- Deve estar na pasta `config`, não na raiz

