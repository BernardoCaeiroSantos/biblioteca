-- SQL para criar a VIEW requisicoes_completa no Supabase
-- Execute este código no SQL Editor do Supabase

-- Primeiro, dropar a VIEW existente (se houver)
DROP VIEW IF EXISTS requisicoes_completa;

-- Recriar a VIEW com SECURITY DEFINER (ignora RLS)
CREATE OR REPLACE VIEW requisicoes_completa
WITH (security_invoker = false) AS
SELECT 
    r.id,
    r.id_aluno,
    r.id_livro,
    r.status,
    r.data_pedido,
    r.observacao,
    -- Dados do usuário/aluno
    u.nome as nome_aluno,
    u.email as email_aluno,
    u.tipo as tipo_aluno,
    -- Dados do livro
    l.li_cod,
    l.li_titulo,
    l.li_qtd_disponivel,
    -- Dados do autor
    a.au_nome as nome_autor,
    -- Dados da editora
    e.ed_nome as nome_editora
FROM requisicoes r
LEFT JOIN usuarios u ON r.id_aluno = u.id
LEFT JOIN livro l ON r.id_livro = l.li_cod
LEFT JOIN autor a ON l.li_autor = a.au_cod
LEFT JOIN editora e ON l.li_editora = e.ed_cod;

-- IMPORTANTE: No Supabase, a tabela que recebe os pedidos do Flutter pode ser:
-- - 'requisicoes' (plural) - se for a tabela específica para pedidos do Flutter
-- - 'requisicao' (singular) - se for a mesma tabela do MySQL local
-- 
-- Se a tabela for 'requisicao', ajuste o FROM para:
-- FROM requisicao r
-- E ajuste as colunas:
-- - r.id_aluno pode ser r.re_ut_cod
-- - r.id_livro pode ser r.re_li_cod
-- - r.status pode ser r.re_status
-- - r.data_pedido pode ser r.re_data_requisicao
--
-- Nota: Ajuste os nomes das tabelas e colunas conforme sua estrutura real no Supabase
-- Se as tabelas tiverem nomes diferentes, ajuste:
-- - usuarios pode ser 'users' ou 'utente'
-- - requisicoes/requisicao pode ter outro nome
-- - livro pode ter colunas diferentes
-- - autor pode ter au_cod ou id
-- - editora pode ter ed_cod ou id

