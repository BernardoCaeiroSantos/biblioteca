<?php
/**
 * Configuração da Base de Dados para PRODUÇÃO (InfinityFree)
 * 
 * ⚠️ IMPORTANTE: Preencha com os dados do seu banco de dados no InfinityFree
 * 
 * Como obter os dados:
 * 1. Acesse o cPanel do InfinityFree
 * 2. Vá em "MySQL Databases"
 * 3. Anote: Host, Database Name, Username, Password
 */

$GLOBALS['db_config_producao'] = [
    'host' => 'sql101.infinityfree.com', // ✅ Correto
    'db_name' => 'if0_40411180_biblioteca', // ⚠️ Verifique no cPanel se este é o nome correto (pode ser if0_40411180_gm_biblioteca)
    'username' => 'if0_40411180', // ✅ Correto
    'password' => 'Z8xEOohZxw', // ✅ Correto
    'port' => 3306 // ✅ Correto
];

// ✅ Credenciais configuradas!
// Se o nome do banco estiver incorreto, verifique no cPanel → MySQL Databases
// O nome geralmente é: if0_40411180_biblioteca ou if0_40411180_gm_biblioteca

// EXEMPLO (substitua pelos seus dados reais):
// $GLOBALS['db_config_producao'] = [
//     'host' => 'sql200.infinityfree.com',
//     'db_name' => 'epiz_123456_gm_biblioteca',
//     'username' => 'epiz_123456',
//     'password' => 'minhasenha123',
//     'port' => 3306
// ];

