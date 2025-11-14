# 🗄️ Como Criar o Banco de Dados no InfinityFree

## ⚠️ Situação Atual

Você está vendo **"No databases found on this account"** porque **ainda não foi criado nenhum banco de dados**.

## ✅ Credenciais Confirmadas (Estão Corretas!)

Baseado na sua tela do cPanel:
- ✅ **MySQL Hostname:** `sql101.infinityfree.com`
- ✅ **MySQL Username:** `if0_40411180`
- ✅ **MySQL Port:** `3306`
- ✅ **Password:** `Z8xEOohZxw` (está oculta na tela, mas você já tem)

## 📋 Passo a Passo para Criar o Banco

### Passo 1: Criar o Banco de Dados

1. **Na tela do cPanel, procure o botão:**
   ```
   + Create Database
   ```
   (Deve estar em roxo/violeta)

2. **Clique no botão "+ Create Database"**

3. **Preencha o formulário:**
   - **Database Name:** Digite um nome (ex: `biblioteca` ou `gm_biblioteca`)
   - ⚠️ **IMPORTANTE:** O InfinityFree vai adicionar automaticamente o prefixo `if0_40411180_`
   - Então se você digitar `biblioteca`, o nome final será: `if0_40411180_biblioteca`
   - Se digitar `gm_biblioteca`, será: `if0_40411180_gm_biblioteca`

4. **Clique em "Create" ou "Criar"**

5. **Anote o nome completo do banco** que aparecerá na lista!

### Passo 2: Verificar o Nome do Banco Criado

Após criar, você verá o banco na lista com o nome completo, algo como:
- `if0_40411180_biblioteca` ou
- `if0_40411180_gm_biblioteca`

**Copie esse nome exato!**

### Passo 3: Atualizar o Arquivo de Configuração

1. **Abra o arquivo:** `config/database_producao.php`

2. **Substitua a linha:**
   ```php
   'db_name' => 'if0_40411180_biblioteca', // ⚠️ Use o nome EXATO que apareceu no cPanel
   ```

3. **Use o nome exato** que apareceu na lista após criar o banco

### Passo 4: Importar o SQL

1. **No cPanel, vá em "phpMyAdmin"** (geralmente no menu lateral)

2. **Selecione o banco de dados** que você acabou de criar (na lista à esquerda)

3. **Clique na aba "Importar"** (no topo)

4. **Clique em "Escolher arquivo"** e selecione:
   ```
   database/biblioteca_ginestal.sql
   ```

5. **Clique em "Executar"** ou "Go"

6. **Aguarde a importação** - deve mostrar "sucesso" quando terminar

---

## 🎯 Resumo Rápido

1. ✅ Credenciais estão corretas (host, username, port)
2. ❌ **Falta criar o banco de dados** (clique em "+ Create Database")
3. ⚠️ Anote o nome exato do banco após criar
4. 📝 Atualize `config/database_producao.php` com o nome exato
5. 📥 Importe o SQL via phpMyAdmin

---

## 💡 Dica

Se você não tem certeza do nome do banco:
- Crie com um nome simples como `biblioteca`
- O InfinityFree vai criar como `if0_40411180_biblioteca`
- Use esse nome exato no arquivo de configuração

---

## ✅ Após Criar o Banco

Depois de criar o banco e atualizar o arquivo, teste a conexão:
1. Faça upload dos arquivos para o servidor
2. Acesse: `http://seu-dominio.com/GM_BIBLIOTECA/testar_infinity.php`
3. Deve mostrar: ✅ CONEXÃO BEM-SUCEDIDA!

