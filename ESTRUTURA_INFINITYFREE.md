# Estrutura Correta de Pastas no InfinityFree

## 📁 Onde Colocar os Arquivos

No InfinityFree, os arquivos devem estar em uma destas pastas (dependendo do seu plano):

### Opção 1: htdocs/
```
htdocs/
└── GM_BIBLIOTECA/
    ├── index.php
    ├── .htaccess
    ├── config/
    │   ├── database.php
    │   └── database_producao.php
    └── pages/
```

### Opção 2: public_html/
```
public_html/
└── GM_BIBLIOTECA/
    ├── index.php
    ├── .htaccess
    ├── config/
    └── pages/
```

## 🎯 Como Verificar

### 1. Acesse o File Manager do cPanel

### 2. Procure por uma destas pastas:
- `htdocs`
- `public_html`
- `www`

### 3. Dentro dessa pasta, você deve ter:
- `index.php` (na raiz)
- Pasta `config/`
- Pasta `pages/`

## ⚠️ Problema Comum: Arquivos na Pasta Errada

Se você colocou os arquivos em:
- ❌ `htdocs/GM_BIBLIOTECA/GM_BIBLIOTECA/` (pasta duplicada)
- ❌ `htdocs/config/` (pasta config na raiz)
- ❌ Qualquer outra localização

**Solução:** Mova todos os arquivos para:
- ✅ `htdocs/GM_BIBLIOTECA/` (ou `public_html/GM_BIBLIOTECA/`)

## 📝 Checklist

- [ ] Arquivo `index.php` está na raiz de `htdocs/GM_BIBLIOTECA/` ou `public_html/GM_BIBLIOTECA/`
- [ ] Pasta `config/` está dentro de `GM_BIBLIOTECA/`
- [ ] Pasta `pages/` está dentro de `GM_BIBLIOTECA/`
- [ ] Arquivo `.htaccess` está na raiz de `GM_BIBLIOTECA/`

## 🔍 Como Testar

1. Acesse: `http://seu-dominio.com/GM_BIBLIOTECA/index.php`
   - Se funcionar, a estrutura está correta
   
2. Ou acesse: `http://seu-dominio.com/GM_BIBLIOTECA/`
   - Deve carregar o `index.php` automaticamente

3. Se der 404, verifique:
   - Se a pasta `GM_BIBLIOTECA` existe
   - Se o arquivo `index.php` está dentro dela
   - Se o nome da pasta está correto (sem espaços ou caracteres especiais)

## 🚀 Estrutura Completa Correta

```
htdocs/ (ou public_html/)
└── GM_BIBLIOTECA/
    ├── index.php                    ← Página principal
    ├── .htaccess                    ← Configurações Apache
    ├── test.php                     ← Teste (delete após usar)
    ├── config/
    │   ├── database.php
    │   ├── database_producao.php    ← CRIE ESTE ARQUIVO
    │   ├── supabase_config.php
    │   └── .htaccess
    ├── pages/
    │   ├── livros.php
    │   ├── requisicoes.php
    │   └── ...
    └── database/
        └── biblioteca_ginestal.sql
```

## 💡 Dica

Se você não tem certeza de qual pasta usar:
1. No File Manager, procure por `index.html` ou `index.php` existente
2. Essa é a pasta correta (geralmente `htdocs` ou `public_html`)
3. Coloque seus arquivos lá dentro de uma pasta `GM_BIBLIOTECA/`

