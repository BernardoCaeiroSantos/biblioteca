    # Como Obter a Service Role Key do Supabase

## ⚠️ IMPORTANTE
A Service Role Key tem **acesso total** ao banco de dados e **ignora todas as políticas RLS**. 
**NUNCA** exponha esta key no frontend ou em código público!

## Passo a Passo

### 1. Acesse o Supabase Dashboard
- Vá para: https://supabase.com/dashboard
- Faça login na sua conta

### 2. Selecione seu Projeto
- Clique no projeto: `yvnjdcuokbscehwotpgx`

### 3. Vá para Settings → API
- No menu lateral esquerdo, clique em **Settings** (⚙️)
- Depois clique em **API**

### 4. Encontre a Service Role Key
- Role para baixo até a seção **Project API keys**
- Você verá duas keys:
  - **anon** `public` - Esta é a que você está usando agora (tem restrições RLS)
  - **service_role** `secret` - Esta é a que você precisa! ⭐

### 5. Copie a Service Role Key
- Clique no ícone de **olho** 👁️ ao lado de "service_role" para revelar a key
- Clique no ícone de **cópia** 📋 para copiar
- ⚠️ **CUIDADO**: Esta key é secreta! Não compartilhe publicamente.

### 6. Cole no arquivo de configuração
- Abra: `config/supabase_config.php`
- Substitua a linha 11:
  ```php
  define('SUPABASE_KEY', 'COLE_A_SERVICE_ROLE_KEY_AQUI');
  ```
- Salve o arquivo

### 7. Teste novamente
- Acesse: `http://localhost/GM_BIBLIOTECA/testar_supabase.php`
- Agora deve mostrar "Service Role Key detectada" em verde ✅
- E a VIEW deve ser acessível sem erros 401

## Diferença entre as Keys

| Tipo | Uso | RLS | Segurança |
|------|-----|-----|-----------|
| **anon** `public` | Frontend/Cliente | Respeita RLS | Segura para expor |
| **service_role** `secret` | Backend/Servidor | Ignora RLS | ⚠️ NUNCA exponha |

## Verificação

Para verificar se está usando a key correta, o JWT decodificado deve conter:
```json
{
  "role": "service_role"  // ✅ Correto
}
```

Se mostrar `"role": "anon"`, você ainda está usando a key errada.

## Dica

A Service Role Key geralmente é **mais longa** que a Anon Key e começa com `eyJ...` (como todas as JWT).

