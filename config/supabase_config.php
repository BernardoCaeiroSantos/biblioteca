<?php
/**
 * Configuração do Supabase
 * Configure aqui as credenciais do seu projeto Supabase
 */

// URL do seu projeto Supabase (ex: https://xxxxx.supabase.co)
define('SUPABASE_URL', 'https://yvnjdcuokbscehwotpgx.supabase.co');

// API Key do Supabase (anon key ou service_role key)
define('SUPABASE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inl2bmpkY3Vva2JzY2Vod290cGd4Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc1OTMxOTk5NSwiZXhwIjoyMDc0ODk1OTk1fQ.uc3rbBd7ZVvG2YmoLaT6OmozU05jDJ9MGF7uRv_rZPY');

// Configurar Database com Supabase
if (defined('SUPABASE_URL') && !empty(SUPABASE_URL) && defined('SUPABASE_KEY') && !empty(SUPABASE_KEY)) {
    if (isset($db) && method_exists($db, 'configurarSupabase')) {
        $db->configurarSupabase(SUPABASE_URL, SUPABASE_KEY);
    }
}

