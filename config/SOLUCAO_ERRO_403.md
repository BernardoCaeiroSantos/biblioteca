# Solução para Erro HTTP 403 na VIEW requisicoes_completa

## Problema
Mesmo com Service Role Key configurada, ainda aparece erro **HTTP 403 "permission denied for table users"** ao acessar a VIEW `requisicoes_completa`.

## Possíveis Causas

1. **A VIEW pode estar usando SECURITY INVOKER**
   - VIEWs criadas com `SECURITY INVOKER` ainda respeitam RLS mesmo com Service Role Key
   - Solução: Recriar a VIEW com `SECURITY DEFINER`

2. **A tabela `users` pode ter restrições especiais**
   - Algumas tabelas do Supabase têm proteções adicionais
   - Solução: Verificar permissões da tabela

3. **A VIEW pode estar malformada**
   - A definição da VIEW pode ter problemas
   - Solução: Verificar e corrigir a definição

## Soluções

### Opção 1: Recriar a VIEW com SECURITY DEFINER (Recomendado)

No SQL Editor do Supabase, execute:

```sql
-- Primeiro, dropar a VIEW existente (se houver)
DROP VIEW IF EXISTS requisicoes_completa;

-- Recriar a VIEW com SECURITY DEFINER
CREATE OR REPLACE VIEW requisicoes_completa
WITH (security_invoker = false) AS
SELECT 
    r.id,
    r.id_aluno,
    r.id_livro,
    r.status,
    r.data_pedido,
    r.observacao,
    u.nome as nome_aluno,
    u.email as email_aluno,
    u.tipo as tipo_aluno,
    l.li_cod,
    l.li_titulo,
    l.li_qtd_disponivel,
    a.au_nome as nome_autor,
    e.ed_nome as nome_editora
FROM requisicoes r
LEFT JOIN usuarios u ON r.id_aluno = u.id
LEFT JOIN livro l ON r.id_livro = l.li_cod
LEFT JOIN autor a ON l.li_autor = a.au_cod
LEFT JOIN editora e ON l.li_editora = e.ed_cod;
```

**Nota:** 
- A tabela `livro` usa `li_autor` (não `li_autor_cod`) e `li_editora` (não `li_editora_cod`)
- A tabela `autor` usa `au_cod` (não `autor_cod`) e `au_nome` (não `nome_autor`)
- A tabela `editora` usa `ed_cod` (não `editora_cod`) e `ed_nome` (não `nome_editora`)
- Ajuste os nomes das tabelas conforme sua estrutura real no Supabase

### Opção 2: Usar uma Função SQL em vez de VIEW

Criar uma função que retorna os dados:

```sql
CREATE OR REPLACE FUNCTION get_requisicoes_pendentes()
RETURNS TABLE (
    id INTEGER,
    id_aluno INTEGER,
    id_livro INTEGER,
    status TEXT,
    data_pedido TIMESTAMP,
    observacao TEXT,
    nome_aluno TEXT,
    email_aluno TEXT,
    tipo_aluno TEXT,
    li_cod INTEGER,
    li_titulo TEXT,
    li_qtd_disponivel INTEGER,
    nome_autor TEXT,
    nome_editora TEXT
) 
LANGUAGE plpgsql
SECURITY DEFINER
AS $$
BEGIN
    RETURN QUERY
    SELECT 
        r.id,
        r.id_aluno,
        r.id_livro,
        r.status,
        r.data_pedido,
        r.observacao,
        u.nome as nome_aluno,
        u.email as email_aluno,
        u.tipo as tipo_aluno,
        l.li_cod,
        l.li_titulo,
        l.li_qtd_disponivel,
        a.nome_autor,
        e.nome_editora
    FROM requisicoes r
    LEFT JOIN usuarios u ON r.id_aluno = u.id
    LEFT JOIN livro l ON r.id_livro = l.li_cod
    LEFT JOIN autor a ON l.li_autor_cod = a.autor_cod
    LEFT JOIN editora e ON l.li_editora_cod = e.editora_cod
    WHERE r.status = 'pendente' OR r.status IS NULL OR r.status = ''
    ORDER BY r.data_pedido DESC;
END;
$$;
```

Depois, atualizar o código PHP para usar a função:

```php
$url = $this->supabase_url . '/rest/v1/rpc/get_requisicoes_pendentes';
```

### Opção 3: Verificar Permissões da Tabela users/usuarios

No SQL Editor do Supabase:

```sql
-- Verificar se RLS está habilitado
SELECT tablename, rowsecurity 
FROM pg_tables 
WHERE tablename IN ('usuarios', 'users');

-- Se necessário, desabilitar RLS temporariamente (apenas para desenvolvimento)
ALTER TABLE usuarios DISABLE ROW LEVEL SECURITY;
-- ou
ALTER TABLE users DISABLE ROW LEVEL SECURITY;
```

### Opção 4: Acessar Diretamente a Tabela requisicoes

Se a VIEW não funcionar, podemos buscar diretamente da tabela base:

```php
// Em vez de requisicoes_completa, usar requisicoes diretamente
$url = $this->supabase_url . '/rest/v1/requisicoes?status=eq.pendente&select=*,usuarios(*),livro(*)';
```

## Verificação

Após aplicar uma das soluções, teste novamente:
```
http://localhost/GM_BIBLIOTECA/testar_supabase.php
```

## Recomendação

Para produção, recomendo a **Opção 1** (recriar VIEW com SECURITY DEFINER) ou **Opção 2** (usar função SQL), pois são mais seguras e eficientes.

