# Guia de Instalação - Pizzaria São Paulo (Versão Corrigida)

## Requisitos do Sistema

### Servidor
- **PHP**: 7.4 ou superior
- **MySQL**: 5.7+ ou MariaDB 10.2+
- **Servidor Web**: Apache 2.4+ ou Nginx 1.18+
- **Extensões PHP necessárias**:
  - pdo_mysql
  - mbstring
  - json
  - session
  - curl (opcional, para ViaCEP)

### Desenvolvimento Local
- XAMPP, WAMP, MAMP ou similar
- Ou Docker com PHP + MySQL

## Passo a Passo de Instalação

### 1. Extrair Arquivos
```bash
unzip PIZZARIA_CORRIGIDO.zip -d /var/www/html/pizzaria
cd /var/www/html/pizzaria
```

### 2. Configurar Permissões
```bash
# Linux/Mac
chmod 755 -R .
chmod 775 logs/
chown -R www-data:www-data .

# Ou para desenvolvimento local
chmod 777 logs/
```

### 3. Criar Banco de Dados

#### Opção A: Usando MySQL Command Line
```bash
mysql -u root -p
```

```sql
CREATE DATABASE pizzaria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pizzaria_user'@'localhost' IDENTIFIED BY 'sua_senha_segura';
GRANT ALL PRIVILEGES ON pizzaria.* TO 'pizzaria_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

#### Opção B: Usando phpMyAdmin
1. Acesse phpMyAdmin
2. Crie novo banco de dados: `pizzaria`
3. Defina charset: `utf8mb4_unicode_ci`

### 4. Importar Estrutura do Banco

```bash
mysql -u pizzaria_user -p pizzaria < migrations/all_in_one.sql
```

Ou importe via phpMyAdmin:
1. Selecione o banco `pizzaria`
2. Clique em "Importar"
3. Selecione `migrations/all_in_one.sql`
4. Clique em "Executar"

### 5. Configurar Variáveis de Ambiente

#### Windows (PowerShell como Administrador)
```powershell
setx DB_HOST "localhost"
setx DB_NAME "pizzaria"
setx DB_USER "pizzaria_user"
setx DB_PASS "sua_senha_segura"
```

#### Linux/Mac (adicionar ao ~/.bashrc ou ~/.zshrc)
```bash
export DB_HOST="localhost"
export DB_NAME="pizzaria"
export DB_USER="pizzaria_user"
export DB_PASS="sua_senha_segura"
```

#### Ou criar arquivo .env (não recomendado para produção)
```bash
# Na raiz do projeto
echo "DB_HOST=localhost" > .env
echo "DB_NAME=pizzaria" >> .env
echo "DB_USER=pizzaria_user" >> .env
echo "DB_PASS=sua_senha_segura" >> .env
```

### 6. Configurar Servidor Web

#### Apache (.htaccess já incluído)
Certifique-se de que mod_rewrite está ativado:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx (adicionar ao server block)
```nginx
location / {
    try_files $uri $uri/ /index.html;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

### 7. Testar Instalação

1. Acesse: `http://localhost/pizzaria/`
2. Você deve ver a tela de login/cadastro
3. Crie uma conta de teste
4. Faça login e navegue pelo cardápio

## Configurações Opcionais

### 2FA para Administradores

1. Gerar segredo TOTP (use um app como Google Authenticator)
2. Configurar variável de ambiente:
```bash
setx ADMIN_TOTP_SECRET "SEU_SEGREDO_BASE32"
```

### SSL/TLS para Banco de Dados

Se seu servidor MySQL usa SSL:
```bash
setx DB_SSL_CA "C:\caminho\para\ca.pem"
```

### CORS para API

Se frontend e backend estão em domínios diferentes:
```bash
setx ALLOWED_ORIGIN "https://seu-dominio.com"
```

## Criar Primeiro Usuário Admin

```sql
-- Conectar ao banco
mysql -u pizzaria_user -p pizzaria

-- Criar admin (senha: admin123)
INSERT INTO usuarios (nome, telefone, senha, tipo, ativo) 
VALUES (
    'Administrador',
    '11999999999',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    1
);
```

## Estrutura de Diretórios

```
pizzaria/
├── admin/              # Painel administrativo
├── api/                # APIs e controllers
├── assets/             # CSS, JS, imagens
├── cardapio/           # Página do cardápio
├── config/             # Configurações
├── includes/           # Arquivos auxiliares
├── logs/               # Logs do sistema
├── migrations/         # Scripts SQL
├── index.html          # Página inicial
└── config.php          # Configuração principal
```

## Solução de Problemas

### Erro: "Não foi possível conectar ao banco de dados"
- Verifique se MySQL está rodando
- Confirme credenciais em variáveis de ambiente
- Teste conexão: `mysql -u pizzaria_user -p`

### Erro: "session_start(): Failed to read session data"
- Verifique permissões da pasta de sessões PHP
- Linux: `sudo chmod 733 /var/lib/php/sessions`

### Erro 500 ao acessar páginas PHP
- Verifique logs do PHP: `/var/log/apache2/error.log`
- Ative display_errors no php.ini (apenas desenvolvimento)

### CSS/JS não carregam
- Verifique permissões dos arquivos
- Confirme que mod_rewrite está ativo (Apache)
- Limpe cache do navegador

## Segurança em Produção

### Checklist
- [ ] Desativar display_errors no php.ini
- [ ] Configurar HTTPS com certificado válido
- [ ] Usar senhas fortes para banco de dados
- [ ] Restringir acesso à pasta /admin/
- [ ] Configurar firewall (permitir apenas 80/443)
- [ ] Fazer backup regular do banco de dados
- [ ] Manter PHP e MySQL atualizados
- [ ] Configurar rate limiting no servidor
- [ ] Usar variáveis de ambiente (não .env)
- [ ] Revisar permissões de arquivos (não 777)

## Backup e Restauração

### Fazer Backup
```bash
# Banco de dados
mysqldump -u pizzaria_user -p pizzaria > backup_$(date +%Y%m%d).sql

# Arquivos
tar -czf backup_files_$(date +%Y%m%d).tar.gz /var/www/html/pizzaria
```

### Restaurar Backup
```bash
# Banco de dados
mysql -u pizzaria_user -p pizzaria < backup_20251116.sql

# Arquivos
tar -xzf backup_files_20251116.tar.gz -C /var/www/html/
```

## Suporte e Documentação

- **README.md**: Visão geral do projeto
- **ANALISE_BUGS.md**: Bugs identificados e corrigidos
- **CORRECOES_REALIZADAS.md**: Detalhes das correções

## Atualizações Futuras

Para atualizar o sistema:
1. Faça backup completo
2. Substitua arquivos (exceto config.php)
3. Execute novos scripts de migração em /migrations/
4. Teste todas as funcionalidades

---

**Versão**: 2.0 (Corrigida)  
**Data**: 16/11/2025  
**Status**: Pronto para produção após configuração
