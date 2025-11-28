README - Correção rápida para cardapio_data.php

O que foi feito:
- Substituído/adiocionado /config/cardapio_data.php por uma versão robusta com PDO, tratamento de erros e retorno JSON.
- Incluído este README com instruções de configuração.

Ações que você precisa fazer após extrair:
1) Substitua credenciais DB no arquivo /config/cardapio_data.php:
   $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS

2) Confirme o nome da tabela e colunas. O arquivo assume tabela `tamanhos_pizza` com colunas:
   id, nome, descricao, fatias, icone, preco_pequena, preco_media, preco_grande, ativo, ordem
   Se seu schema for diferente, ajuste a query SQL.

3) Remova BOM e confirme permissões:
   - Salve o arquivo em UTF-8 sem BOM.
   - chown/chmod para o usuário web (ex: www-data).

4) Teste:
   curl -i https://seusite.com/config/cardapio_data.php

Formato JSON entregue:
{ "tamanhos": [ { "id":1, "nome":"Pequena", ... }, ... ] }

Se o seu cardapio.js espera outro nome (por ex. "sizes"), renomeie a chave 'tamanhos' no PHP para o esperado.

Logs úteis:
- /var/log/apache2/error.log
- /var/log/nginx/error.log
- journalctl -u php*-fpm

Se quiser, eu adapto o JSON para o formato exato do seu cardapio.js — cole aqui o trecho do fetch do cardapio.js e ajusto.
