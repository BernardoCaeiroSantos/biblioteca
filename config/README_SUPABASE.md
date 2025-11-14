# Configuração do Supabase

Este sistema foi configurado para integrar com Supabase via REST API para gerenciar requisições de livros.

## Configuração Inicial

1. **Edite o arquivo `config/supabase_config.php`** e configure as credenciais do seu projeto Supabase:

```php
// URL do seu projeto Supabase (ex: https://xxxxx.supabase.co)
define('SUPABASE_URL', 'https://seu-projeto.supabase.co');

// API Key do Supabase (anon key ou service_role key)
define('SUPABASE_KEY', 'sua-api-key-aqui');
```

## Endpoints Utilizados

### 1. Buscar Requisições Pendentes
- **Endpoint**: `GET /rest/v1/requisicoes_completa?status=eq.pendente`
- **Função PHP**: `Database::getRequisicoesPendentes()`
- **Descrição**: Busca todas as requisições com status 'pendente' da VIEW `requisicoes_completa`

### 2. Aprovar Requisição
- **Endpoint**: `POST /rest/v1/rpc/aprovar_requisicao`
- **Função PHP**: `Database::aprovarRequisicao($requisicao_id)`
- **Parâmetros**: `{ "requisicao_id": 123 }`
- **Ações**:
  - Atualiza `requisicoes.status = 'aprovado'`
  - Cria registro em `requisicao` com `status='ativa'`
  - Decrementa `livro.li_qtd_disponivel`

### 3. Recusar Requisição
- **Endpoint**: `POST /rest/v1/rpc/recusar_requisicao`
- **Função PHP**: `Database::recusarRequisicao($requisicao_id)`
- **Parâmetros**: `{ "requisicao_id": 123 }`
- **Ações**:
  - Atualiza `requisicoes.status = 'recusado'`

## Funções SQL Necessárias no Supabase

### Função: `aprovar_requisicao(requisicao_id INTEGER)`

```sql
CREATE OR REPLACE FUNCTION aprovar_requisicao(requisicao_id INTEGER)
RETURNS JSON AS $$
DECLARE
    req_record RECORD;
    livro_record RECORD;
    nova_requisicao_id INTEGER;
BEGIN
    -- Buscar dados da requisição pendente
    SELECT * INTO req_record
    FROM requisicoes_completa
    WHERE id = requisicao_id AND (status = 'pendente' OR status IS NULL OR status = '');
    
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Requisição não encontrada ou já processada';
    END IF;
    
    -- Verificar disponibilidade do livro
    SELECT * INTO livro_record
    FROM livro
    WHERE li_cod = req_record.id_livro;
    
    IF NOT FOUND OR livro_record.li_qtd_disponivel <= 0 THEN
        RAISE EXCEPTION 'Livro não disponível';
    END IF;
    
    -- Atualizar status da requisição para 'aprovado'
    UPDATE requisicoes
    SET status = 'aprovado'
    WHERE id = requisicao_id;
    
    -- Criar requisição ativa na tabela requisicao
    INSERT INTO requisicao (re_ut_cod, re_li_cod, re_data_requisicao, re_data_devolucao, re_status)
    VALUES (
        req_record.id_aluno,
        req_record.id_livro,
        NOW(),
        NOW() + INTERVAL '15 days',
        'ativa'
    )
    RETURNING re_cod INTO nova_requisicao_id;
    
    -- Decrementar quantidade disponível do livro
    UPDATE livro
    SET li_qtd_disponivel = li_qtd_disponivel - 1
    WHERE li_cod = req_record.id_livro;
    
    RETURN json_build_object(
        'success', true,
        'requisicao_id', nova_requisicao_id,
        'message', 'Requisição aprovada com sucesso'
    );
END;
$$ LANGUAGE plpgsql;
```

### Função: `recusar_requisicao(requisicao_id INTEGER)`

```sql
CREATE OR REPLACE FUNCTION recusar_requisicao(requisicao_id INTEGER)
RETURNS JSON AS $$
DECLARE
    req_record RECORD;
BEGIN
    -- Verificar se a requisição existe e está pendente
    SELECT * INTO req_record
    FROM requisicoes_completa
    WHERE id = requisicao_id AND (status = 'pendente' OR status IS NULL OR status = '');
    
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Requisição não encontrada ou já processada';
    END IF;
    
    -- Atualizar status para 'recusado'
    UPDATE requisicoes
    SET status = 'recusado'
    WHERE id = requisicao_id;
    
    RETURN json_build_object(
        'success', true,
        'message', 'Requisição recusada com sucesso'
    );
END;
$$ LANGUAGE plpgsql;
```

## Fallback para MySQL Local

Se o Supabase não estiver configurado, o sistema automaticamente usa o MySQL local como fallback. As páginas `requisicoes.php` e `controlo_livros.php` tentam primeiro buscar do Supabase e, se não houver dados, buscam do MySQL local.

## Requisitos

- PHP com extensão `curl` habilitada
- Acesso à internet para comunicação com Supabase
- API Key do Supabase com permissões adequadas

## Segurança

- **Nunca commite** o arquivo `supabase_config.php` com credenciais reais no controle de versão
- Use variáveis de ambiente ou um arquivo `.env` em produção
- Recomenda-se usar a `anon key` para operações de leitura e `service_role key` apenas para operações administrativas

