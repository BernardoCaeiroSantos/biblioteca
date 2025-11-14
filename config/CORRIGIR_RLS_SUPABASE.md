# Como Corrigir o Erro de Recursão Infinita nas Políticas RLS

## Problema Identificado

O erro `infinite recursion detected in policy for relation "usuarios"` indica que há uma recursão infinita nas políticas de Row Level Security (RLS) da tabela `usuarios` no Supabase.

## Causa

Isso geralmente acontece quando:
1. Uma política RLS referencia a própria tabela em uma subquery
2. Uma VIEW que usa `usuarios` tem políticas RLS que criam um ciclo
3. Políticas RLS usam funções que por sua vez acessam a mesma tabela

## Soluções

### Opção 1: Desabilitar RLS temporariamente (apenas para desenvolvimento)

```sql
-- No SQL Editor do Supabase, execute:
ALTER TABLE usuarios DISABLE ROW LEVEL SECURITY;
```

**⚠️ ATENÇÃO:** Isso desabilita a segurança. Use apenas para testes ou se a tabela não precisa de RLS.

### Opção 2: Corrigir as Políticas RLS

1. **Acesse o Supabase Dashboard:**
   - Vá em **Authentication** → **Policies**
   - Ou use o **SQL Editor**

2. **Verifique as políticas da tabela `usuarios`:**
   ```sql
   SELECT * FROM pg_policies WHERE tablename = 'usuarios';
   ```

3. **Identifique políticas problemáticas:**
   - Procure por políticas que fazem SELECT na própria tabela `usuarios`
   - Procure por políticas que usam funções que acessam `usuarios`

4. **Exemplo de política problemática:**
   ```sql
   -- ❌ PROBLEMÁTICO - causa recursão
   CREATE POLICY "policy_name" ON usuarios
   FOR SELECT
   USING (
     EXISTS (
       SELECT 1 FROM usuarios WHERE id = auth.uid()
     )
   );
   ```

5. **Exemplo de política corrigida:**
   ```sql
   -- ✅ CORRETO - usa auth.uid() diretamente
   CREATE POLICY "policy_name" ON usuarios
   FOR SELECT
   USING (id = auth.uid());
   ```

### Opção 3: Usar Service Role Key (bypass RLS)

Se você precisa acessar os dados sem passar pelas políticas RLS, pode usar a **service_role key** em vez da **anon key**.

**⚠️ ATENÇÃO:** A service_role key ignora todas as políticas RLS e tem acesso total. Use com cuidado e apenas em ambientes seguros.

1. No Supabase Dashboard, vá em **Settings** → **API**
2. Copie a **service_role** key (não a anon key)
3. Atualize `config/supabase_config.php`:
   ```php
   define('SUPABASE_KEY', 'sua-service-role-key-aqui');
   ```

### Opção 4: Ajustar a VIEW requisicoes_completa

Se a VIEW `requisicoes_completa` está causando o problema, você pode:

1. **Criar a VIEW com SECURITY DEFINER:**
   ```sql
   CREATE OR REPLACE VIEW requisicoes_completa
   WITH (security_invoker = false) AS
   SELECT ...
   ```

2. **Ou usar uma função SQL em vez de VIEW:**
   ```sql
   CREATE OR REPLACE FUNCTION get_requisicoes_pendentes()
   RETURNS TABLE (...) AS $$
   BEGIN
     RETURN QUERY
     SELECT ... FROM requisicoes r
     JOIN usuarios u ON ...
     WHERE r.status = 'pendente';
   END;
   $$ LANGUAGE plpgsql SECURITY DEFINER;
   ```

## Verificação

Após corrigir, teste novamente acessando:
```
http://localhost/GM_BIBLIOTECA/verificar_supabase.php
```

## Recomendação

Para produção, recomendo:
1. **Usar Service Role Key** apenas no servidor (nunca exponha no frontend)
2. **Corrigir as políticas RLS** para evitar recursão
3. **Usar funções SQL com SECURITY DEFINER** para operações complexas

