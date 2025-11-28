-- Tabela de tamanhos de pizza
CREATE TABLE IF NOT EXISTS tamanhos_pizza (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao VARCHAR(100) NOT NULL,
    fatias INT NOT NULL,
    icone VARCHAR(10) NOT NULL,
    preco_pequena DECIMAL(10,2) NOT NULL,
    preco_media DECIMAL(10,2) NOT NULL,
    preco_grande DECIMAL(10,2) NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    ordem INT DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_tamanho_nome (nome),
    INDEX idx_tamanho_ordem (ordem, ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir tamanhos padrão
INSERT INTO tamanhos_pizza (nome, descricao, fatias, icone, preco_pequena, preco_media, preco_grande, ativo, ordem) VALUES
('Pequena', '4 pedaços', 4, '🍕', 29.90, 0, 0, 1, 1),
('Média', '8 pedaços', 8, '🍕🍕', 0, 59.90, 0, 1, 2),
('Grande', '12 pedaços', 12, '🍕🍕🍕', 0, 0, 89.90, 1, 3),
('Gigante', '16 pedaços', 16, '🍕🍕🍕🍕', 0, 0, 109.90, 1, 4);

-- Adicionar permissões
GRANT ALL PRIVILEGES ON tamanhos_pizza TO 'pizzaria_user'@'localhost';

-- Atualizar a tabela de produtos para referenciar os tamanhos
ALTER TABLE produtos 
ADD COLUMN tamanho_id INT NULL AFTER categoria_id,
ADD CONSTRAINT fk_produto_tamanho 
FOREIGN KEY (tamanho_id) REFERENCES tamanhos_pizza(id) ON DELETE SET NULL,
ADD INDEX idx_produto_tamanho (tamanho_id);
