-- Tabela de endereços do usuário
CREATE TABLE IF NOT EXISTS enderecos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    apelido VARCHAR(50) NOT NULL,
    cep VARCHAR(9) NOT NULL,
    logradouro VARCHAR(255) NOT NULL,
    numero VARCHAR(20) NOT NULL,
    complemento VARCHAR(100),
    bairro VARCHAR(100) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    padrao BOOLEAN DEFAULT FALSE,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_endereco (usuario_id),
    INDEX idx_cep (cep)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de pedidos
CREATE TABLE IF NOT EXISTS pedidos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero_pedido VARCHAR(50) UNIQUE NOT NULL,
    usuario_id INT NOT NULL,
    endereco_id INT NOT NULL,
    status ENUM('pendente', 'confirmado', 'preparando', 'saiu_entrega', 'entregue', 'cancelado') DEFAULT 'pendente',
    subtotal DECIMAL(10,2) NOT NULL,
    taxa_servico DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    tipo_entrega ENUM('imediata', 'agendada') DEFAULT 'imediata',
    data_entrega DATETIME,
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (endereco_id) REFERENCES enderecos(id) ON DELETE RESTRICT,
    INDEX idx_usuario_pedido (usuario_id),
    INDEX idx_status (status),
    INDEX idx_data_criacao (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de itens do pedido (bebidas)
CREATE TABLE IF NOT EXISTS pedido_bebidas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pedido_id INT NOT NULL,
    bebida_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id) ON DELETE RESTRICT,
    INDEX idx_pedido (pedido_id),
    INDEX idx_bebida (bebida_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de histórico de status do pedido
CREATE TABLE IF NOT EXISTS pedido_status_historico (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pedido_id INT NOT NULL,
    status_anterior VARCHAR(50),
    status_novo VARCHAR(50) NOT NULL,
    observacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    INDEX idx_pedido_status (pedido_id, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de pagamentos
CREATE TABLE IF NOT EXISTS pagamentos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pedido_id INT NOT NULL,
    metodo_pagamento ENUM('cartao_credito', 'cartao_debito', 'pix', 'dinheiro') NOT NULL,
    status ENUM('pendente', 'processando', 'aprovado', 'rejeitado', 'cancelado', 'reembolsado') DEFAULT 'pendente',
    valor DECIMAL(10,2) NOT NULL,
    troco DECIMAL(10,2),
    data_pagamento DATETIME,
    dados_pagamento JSON,
    transacao_id VARCHAR(100),
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    INDEX idx_pedido_pagamento (pedido_id),
    INDEX idx_status_pagamento (status),
    INDEX idx_transacao (transacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de carrinho de compras (temporário até finalizar pedido)
CREATE TABLE IF NOT EXISTS carrinho_bebidas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    bebida_id INT NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    status ENUM('ativo', 'removido') DEFAULT 'ativo',
    data_adicionado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_usuario_bebida (usuario_id, bebida_id, status),
    INDEX idx_usuario_carrinho (usuario_id, status),
    INDEX idx_data_adicionado (data_adicionado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adicionar colunas extras às tabelas existentes
ALTER TABLE bebidas 
ADD COLUMN IF NOT EXISTS volume VARCHAR(20) AFTER descricao,
ADD COLUMN IF NOT EXISTS imagem_url VARCHAR(255) AFTER volume,
ADD COLUMN IF NOT EXISTS ativo BOOLEAN DEFAULT TRUE AFTER imagem_url,
ADD INDEX idx_ativo (ativo);

-- Criar índices adicionais para performance
CREATE INDEX IF NOT EXISTS idx_bebidas_categoria ON bebidas(categoria_id);
CREATE INDEX IF NOT EXISTS idx_bebidas_preco ON bebidas(preco);
CREATE INDEX IF NOT EXISTS idx_bebidas_nome ON bebidas(nome);

-- Inserir dados de exemplo (apenas para demonstração)
INSERT INTO bebidas_categorias (nome, descricao, ordem) VALUES
('Refrigerantes', 'Bebidas gaseificadas', 1),
('Sucos', 'Sucos naturais e artificiais', 2),
('Águas', 'Águas minerais e gasosas', 3),
('Cervejas', 'Cervejas artesanais e industriais', 4),
('Drinks', 'Drinks e coqueteis', 5),
('Energéticos', 'Bebidas energéticas', 6);

INSERT INTO bebidas (categoria_id, nome, descricao, volume, preco, imagem_url, ativo) VALUES
(1, 'Coca-Cola', 'Refrigerante cola tradicional', '350ml', 6.50, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=coca%20cola%20garrafa%20350ml%20fotografia%20realista&image_size=square', 1),
(1, 'Guaraná Antarctica', 'Refrigerante de guaraná', '350ml', 5.90, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=guarana%20antarctica%20garrafa%20350ml%20fotografia%20realista&image_size=square', 1),
(2, 'Suco de Laranja', 'Suco natural de laranja', '300ml', 8.50, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=suco%20laranja%20natural%20copo%20300ml%20fotografia%20realista&image_size=square', 1),
(2, 'Suco de Maracujá', 'Suco natural de maracujá', '300ml', 9.00, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=suco%20maracuja%20natural%20copo%20300ml%20fotografia%20realista&image_size=square', 1),
(3, 'Água Mineral', 'Água mineral sem gás', '500ml', 3.50, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=garrafa%20agua%20mineral%20500ml%20fotografia%20realista&image_size=square', 1),
(3, 'Água com Gás', 'Água mineral com gás', '500ml', 4.00, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=garrafa%20agua%20gas%20500ml%20fotografia%20realista&image_size=square', 1),
(4, 'Heineken', 'Cerveja premium lager', '330ml', 8.90, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=cerveja%20heineken%20garrafa%20330ml%20fotografia%20realista&image_size=square', 1),
(4, 'Brahma', 'Cerveja pilsen tradicional', '330ml', 6.50, 'https://trae-api-us.mchost.guru/api/ide/v1/text_to_image?prompt=cerveja%20brahma%20garrafa%20330ml%20fotografia%20realista&image_size=square', 1);

-- Permissões para as tabelas
GRANT ALL PRIVILEGES ON enderecos TO 'pizzaria_user'@'localhost';
GRANT ALL PRIVILEGES ON pedidos TO 'pizzaria_user'@'localhost';
GRANT ALL PRIVILEGES ON pedido_bebidas TO 'pizzaria_user'@'localhost';
GRANT ALL PRIVILEGES ON pedido_status_historico TO 'pizzaria_user'@'localhost';
GRANT ALL PRIVILEGES ON pagamentos TO 'pizzaria_user'@'localhost';
GRANT ALL PRIVILEGES ON carrinho_bebidas TO 'pizzaria_user'@'localhost';