# Análise de Bugs e Erros - Pizzaria São Paulo

## Bugs Identificados

### 1. **Duplicação da Classe Database**
- **Localização**: `/config/database.php` e `/api/Database.php`
- **Problema**: Duas classes Database diferentes com implementações distintas
- **Impacto**: Conflito de classes, inconsistência na conexão com banco de dados
- **Solução**: Unificar usando apenas `/api/Database.php` que é mais robusto

### 2. **Falta de Verificação do Campo `tipo` no Login**
- **Localização**: `/api/controllers/AuthController.php` linha 37
- **Problema**: Query não busca o campo `tipo` do usuário
- **Impacto**: Redirecionamento incorreto entre admin e cliente
- **Solução**: Adicionar campo `tipo` na query SELECT

### 3. **Inconsistência no Retorno do Login**
- **Localização**: `/api/controllers/AuthController.php` linha 42
- **Problema**: Não retorna o campo `tipo` do usuário
- **Impacto**: Frontend não consegue identificar tipo de usuário
- **Solução**: Incluir `tipo` no array de retorno

### 4. **Missing CSS File**
- **Localização**: `/cardapio/index.php` linha 13
- **Problema**: Referência a `../assets/css/pages/cardapio.css` que não existe
- **Impacto**: Estilos do cardápio não carregam corretamente
- **Solução**: Verificar se arquivo existe ou remover referência

### 5. **Falta de Validação de Sessão**
- **Localização**: Vários arquivos PHP
- **Problema**: Não há verificação consistente de sessão ativa
- **Impacto**: Usuários não logados podem acessar páginas restritas
- **Solução**: Adicionar includes/customer_access.php onde necessário

### 6. **Inconsistência em Caminhos de Require**
- **Localização**: Múltiplos arquivos
- **Problema**: Alguns usam caminhos relativos inconsistentes
- **Impacto**: Erros de include/require em diferentes contextos
- **Solução**: Padronizar usando __DIR__

### 7. **Falta de Tratamento de Erros em Queries**
- **Localização**: Vários arquivos de API
- **Problema**: Queries sem try-catch adequado
- **Impacto**: Erros não tratados podem expor informações sensíveis
- **Solução**: Adicionar tratamento de exceções

### 8. **Session Start Duplicado**
- **Localização**: `/config/login_corrigido.php` linha 3
- **Problema**: session_start() após require bootstrap que pode já ter iniciado
- **Impacto**: Warning de sessão já iniciada
- **Solução**: Verificar se sessão já está ativa antes de iniciar

### 9. **Falta de Escape em Outputs HTML**
- **Localização**: Vários arquivos PHP que geram HTML
- **Problema**: Dados não são escapados antes de exibir
- **Impacto**: Vulnerabilidade XSS
- **Solução**: Usar htmlspecialchars() em todos os outputs

### 10. **Inconsistência no Nome do Banco**
- **Localização**: `/config/database.php` vs `/api/Database.php`
- **Problema**: database.php usa 'pizzaria', Database.php usa 'ps642713_PizzariaSaoPaulo'
- **Impacto**: Conexões podem falhar dependendo do arquivo usado
- **Solução**: Unificar configuração usando variáveis de ambiente

## Prioridade de Correção

### Crítico (Impedem funcionamento)
1. Duplicação da Classe Database
2. Falta de campo `tipo` no login
3. Inconsistência no retorno do login

### Alto (Afetam funcionalidade)
4. Missing CSS File
5. Falta de validação de sessão
6. Session start duplicado

### Médio (Melhorias de qualidade)
7. Inconsistência em caminhos
8. Falta de tratamento de erros

### Baixo (Segurança adicional)
9. Falta de escape em outputs
10. Inconsistência no nome do banco

