CREATE TABLE IF NOT EXISTS bairros (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    taxa_entrega DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    ativo BOOLEAN DEFAULT TRUE,
    UNIQUE KEY uniq_bairro_cidade_uf (nome, cidade, uf),
    INDEX idx_cidade_uf (cidade, uf)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bairros (nome, cidade, uf, taxa_entrega, ativo) VALUES
('Centro', 'Guarapari', 'ES', 1.00, 1),
('Muquiçaba', 'Guarapari', 'ES', 1.00, 1),
('Praia do Morro', 'Guarapari', 'ES', 1.00, 1),
('Aeroporto', 'Guarapari', 'ES', 1.00, 1),
('Itapebussu', 'Guarapari', 'ES', 1.00, 1),
('Olaria', 'Guarapari', 'ES', 1.00, 1),
('Santa Mônica', 'Guarapari', 'ES', 1.00, 1),
('Meaipe', 'Guarapari', 'ES', 1.00, 1),
('Enseada Azul', 'Guarapari', 'ES', 1.00, 1),
('Perocão', 'Guarapari', 'ES', 1.00, 1),
('Setiba', 'Guarapari', 'ES', 1.00, 1);