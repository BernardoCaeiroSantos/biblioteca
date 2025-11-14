# Solução para Erro 403 Forbidden no InfinityFree

## Problema
Ao acessar o site no InfinityFree, aparece erro **403 Forbidden**.

## Causas Comuns

1. **Pasta `config` bloqueada** - Muitas hospedagens bloqueiam pastas com esse nome
2. **Falta de arquivo `.htaccess`** - Pode ser necessário configurar permissões
3. **Permissões de arquivos incorretas** - Arquivos podem não ter permissão de leitura
4. **Estrutura de pastas incorreta** - Arquivos podem estar na pasta errada

## Soluções

### Solução 1: Verificar Estrutura de Pastas

No InfinityFree, a estrutura deve ser:

```
htdocs/ (ou public_html/)
└── GM_BIBLIOTECA/
    ├── index.php
    ├── .htaccess
    ├── config/
    │   ├── .htaccess
    │   ├── database.php
    │   └── database_producao.php
    ├── pages/
    └── ...
```

**IMPORTANTE:** Todos os arquivos devem estar dentro de `htdocs` ou `public_html`, não em subpastas bloqueadas.

### Solução 2: Verificar Permissões de Arquivos

Via FTP ou File Manager do cPanel:

1. **Arquivos PHP**: Permissão `644` ou `755`
2. **Pastas**: Permissão `755`
3. **Arquivo `.htaccess`**: Permissão `644`

### Solução 3: Criar/Atualizar .htaccess

Já foram criados dois arquivos `.htaccess`:
- `.htaccess` na raiz do projeto
- `config/.htaccess` na pasta config

Certifique-se de que ambos foram enviados para o servidor.

### Solução 4: Verificar se index.php Existe

1. Via File Manager do cPanel, verifique se `index.php` existe na raiz
2. Se não existir, faça upload novamente
3. Certifique-se de que o arquivo não está corrompido

### Solução 5: Testar Acesso Direto

Tente acessar diretamente:
- `http://seu-dominio.com/index.php`
- `http://seu-dominio.com/GM_BIBLIOTECA/index.php` (se estiver em subpasta)

### Solução 6: Verificar Logs de Erro

No cPanel do InfinityFree:
1. Vá em **Error Log** ou **Logs**
2. Verifique se há erros específicos
3. Os logs podem indicar qual arquivo está causando o problema

## Checklist

- [ ] Arquivo `index.php` existe na raiz
- [ ] Arquivo `.htaccess` existe na raiz
- [ ] Arquivo `config/.htaccess` existe
- [ ] Permissões de arquivos estão corretas (644 para arquivos, 755 para pastas)
- [ ] Todos os arquivos estão em `htdocs` ou `public_html`
- [ ] Arquivo `config/database_producao.php` foi criado com as configurações corretas

## Se Nada Funcionar

1. **Renomear pasta config** (último recurso):
   - Renomeie `config` para `cfg` ou `settings`
   - Atualize todos os `require_once 'config/database.php'` para `require_once 'cfg/database.php'`
   - Isso requer alterar vários arquivos

2. **Verificar com suporte do InfinityFree**:
   - Alguns recursos podem estar bloqueados no plano gratuito
   - Entre em contato com o suporte se necessário

## Teste Rápido

Crie um arquivo `test.php` na raiz com:
```php
<?php
phpinfo();
?>
```

Se este arquivo também der 403, o problema é mais geral (permissões ou configuração do servidor).

