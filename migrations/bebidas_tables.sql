-- Tabela de bebidas com categorização
CREATE TABLE IF NOT EXISTS bebidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    categoria VARCHAR(50) NOT NULL,
    subcategoria VARCHAR(50),
    volume VARCHAR(20),
    preco DECIMAL(10,2) NOT NULL,
    imagem VARCHAR(255),
    codigo_barras VARCHAR(50),
    fornecedor VARCHAR(100),
    estoque INT DEFAULT 0,
    ativo BOOLEAN DEFAULT TRUE,
    destaque BOOLEAN DEFAULT FALSE,
    ordem_exibicao INT DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_categoria (categoria),
    INDEX idx_ativo (ativo),
    INDEX idx_destaque (destaque),
    INDEX idx_ordem (ordem_exibicao)
);

-- Tabela de categorias de bebidas
CREATE TABLE IF NOT EXISTS bebidas_categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE,
    icone VARCHAR(50),
    cor VARCHAR(7) DEFAULT '#333333',
    ordem_exibicao INT DEFAULT 0,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de histórico de seleção de bebidas
CREATE TABLE IF NOT EXISTS bebidas_selecao_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    sessao_id VARCHAR(100),
    bebida_id INT NOT NULL,
    quantidade INT DEFAULT 1,
    preco_unitario DECIMAL(10,2) NOT NULL,
    preco_total DECIMAL(10,2) NOT NULL,
    acao ENUM('adicionar', 'remover', 'atualizar') DEFAULT 'adicionar',
    pedido_id INT,
    endereco_ip VARCHAR(45),
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    INDEX idx_usuario_sessao (usuario_id, sessao_id),
    INDEX idx_timestamp (timestamp),
    INDEX idx_pedido (pedido_id)
);

-- Tabela de bebidas selecionadas em pedidos
CREATE TABLE IF NOT EXISTS pedido_bebidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    bebida_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    preco_total DECIMAL(10,2) NOT NULL,
    observacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id),
    INDEX idx_pedido (pedido_id)
);

-- Tabela de preferências de bebidas do usuário
CREATE TABLE IF NOT EXISTS usuario_bebidas_preferencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    bebida_id INT NOT NULL,
    frequencia ENUM('sempre', 'frequentemente', 'as_vezes', 'nunca') DEFAULT 'as_vezes',
    ultima_compra TIMESTAMP,
    total_compras INT DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (bebida_id) REFERENCES bebidas(id),
    UNIQUE KEY unique_usuario_bebida (usuario_id, bebida_id),
    INDEX idx_frequencia (frequencia)
);

-- Inserir categorias padrão
INSERT INTO bebidas_categorias (nome, icone, cor, ordem_exibicao) VALUES
('Refrigerantes', 'fas fa-glass-whiskey', '#e74c3c', 1),
('Sucos', 'fas fa-glass-orange', '#f39c12', 2),
('Águas', 'fas fa-tint', '#3498db', 3),
('Cervejas', 'fas fa-beer', '#f1c40f', 4),
('Energéticos', 'fas fa-bolt', '#9b59b6', 5),
('Chás', 'fas fa-leaf', '#27ae60', 6);

-- Inserir bebidas de exemplo
INSERT INTO bebidas (nome, descricao, categoria, subcategoria, volume, preco, imagem, estoque, ordem_exibicao) VALUES
('Coca-Cola', 'Refrigerante cola tradicional', 'Refrigerantes', 'Cola', '350ml', 5.90, '/assets/img/bebidas/coca-cola-350.jpg', 100, 1),
('Coca-Cola Zero', 'Refrigerante cola sem açúcar', 'Refrigerantes', 'Cola', '350ml', 5.90, '/assets/img/bebidas/coca-zero-350.jpg', 100, 2),
('Guaraná Antarctica', 'Refrigerante de guaraná', 'Refrigerantes', 'Guaraná', '350ml', 4.90, '/assets/img/bebidas/guarana-350.jpg', 100, 3),
('Fanta Laranja', 'Refrigerante sabor laranja', 'Refrigerantes', 'Citrus', '350ml', 4.90, '/assets/img/bebidas/fanta-laranja-350.jpg', 100, 4),
('Sprite', 'Refrigerante limão-limão', 'Refrigerantes', 'Citrus', '350ml', 4.90, '/assets/img/bebidas/sprite-350.jpg', 100, 5),
('Água Mineral', 'Água mineral sem gás', 'Águas', 'Sem gás', '500ml', 3.50, '/assets/img/bebidas/agua-mineral-500.jpg', 200, 1),
('Água com Gás', 'Água mineral com gás', 'Águas', 'Com gás', '500ml', 3.80, '/assets/img/bebidas/agua-gas-500.jpg', 150, 2),
('Suco de Laranja', 'Suco natural de laranja', 'Sucos', 'Citrus', '300ml', 6.90, '/assets/img/bebidas/suco-laranja-300.jpg', 80, 1),
('Suco de Maracujá', 'Suco natural de maracujá', 'Sucos', 'Tropical', '300ml', 6.90, '/assets/img/bebidas/suco-maracuja-300.jpg', 80, 2),
('Suco de Uva', 'Suco natural de uva', 'Sucos', 'Vermelhas', '300ml', 7.90, '/assets/img/bebidas/suco-uva-300.jpg', 80, 3),
('Heineken', 'Cerveja premium lager', 'Cervejas', 'Lager', '330ml', 8.90, '/assets/img/bebidas/heineken-330.jpg', 60, 1),
('Brahma', 'Cerveja tradicional', 'Cervejas', 'Lager', '350ml', 5.90, '/assets/img/bebidas/brahma-350.jpg', 120, 2),
('Red Bull', 'Energético com cafeína', 'Energéticos', 'Energético', '250ml', 9.90, '/assets/img/bebidas/red-bull-250.jpg', 40, 1),
('Monster', 'Energético com cafeína', 'Energéticos', 'Energético', '473ml', 11.90, '/assets/img/bebidas/monster-473.jpg', 35, 2);