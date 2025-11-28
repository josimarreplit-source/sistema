-- SQL Unificado - Pizzaria São Paulo
-- Ordem de Execução:
-- 1. Criação de todas as tabelas base (sem chaves estrangeiras)
-- 2. Criação de tabelas complementares (com chaves estrangeiras)
-- 3. Comandos ALTER TABLE (para adicionar colunas e chaves estrangeiras)
-- 4. Inserção de dados iniciais

-- ----------------------------------------------------------------------
-- 1. CRIAÇÃO DE TABELAS BASE (SEM CHAVES ESTRANGEIRAS)
-- ----------------------------------------------------------------------

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    telefone VARCHAR(20),
    cpf VARCHAR(14),
    data_nascimento DATE,
    tipo ENUM('cliente', 'admin') DEFAULT 'cliente',
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de categorias de produtos
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    ordem INT DEFAULT 0,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de produtos (Pizzas, Adicionais, etc.)
CREATE TABLE IF NOT EXISTS produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    preco_p DECIMAL(10,2),
    preco_m DECIMAL(10,2),
    preco_g DECIMAL(10,2),
    preco_gg DECIMAL(10,2),
    imagem VARCHAR(255),
    disponivel BOOLEAN DEFAULT TRUE,
    destaque BOOLEAN DEFAULT FALSE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de status de pedidos
CREATE TABLE IF NOT EXISTS status_pedido (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao TEXT,
    ordem INT DEFAULT 0,
    cor VARCHAR(7) DEFAULT '#000000'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de motoboys
CREATE TABLE IF NOT EXISTS motoboys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    cnh VARCHAR(20) NOT NULL,
    placa_moto VARCHAR(10) NOT NULL,
    modelo_moto VARCHAR(50) NOT NULL,
    cor_moto VARCHAR(30),
    ativo BOOLEAN DEFAULT TRUE,
    disponivel BOOLEAN DEFAULT TRUE,
    foto_documento VARCHAR(255),
    foto_cnh VARCHAR(255),
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de status de motoboys
CREATE TABLE IF NOT EXISTS motoboy_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao TEXT,
    cor VARCHAR(7) DEFAULT '#000000',
    ordem INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de categorias de bebidas
CREATE TABLE IF NOT EXISTS bebidas_categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE,
    icone VARCHAR(50),
    cor VARCHAR(7) DEFAULT '#333333',
    ordem_exibicao INT DEFAULT 0,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de bebidas
CREATE TABLE IF NOT EXISTS bebidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    categoria_id INT,
    volume VARCHAR(20),
    preco DECIMAL(10,2) NOT NULL,
    imagem VARCHAR(255),
    estoque INT DEFAULT 0,
    ativo BOOLEAN DEFAULT TRUE,
    destaque BOOLEAN DEFAULT FALSE,
    ordem_exibicao INT DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES bebidas_categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Tabela de bairros e taxas de entrega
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

-- ----------------------------------------------------------------------
-- 2. CRIAÇÃO DE TABELAS COMPLEMENTARES (COM CHAVES ESTRANGEIRAS)
-- ----------------------------------------------------------------------

-- Tabela de endereços do usuário
CREATE TABLE IF NOT EXISTS enderecos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    apelido VARCHAR(50) NOT NULL,
    logradouro VARCHAR(255) NOT NULL,
    numero VARCHAR(20) NOT NULL,
    complemento VARCHAR(100),
    bairro VARCHAR(100) NOT NULL,
    cidade VARCHAR(100) NOT NULL,
    estado VARCHAR(2) NOT NULL,
    cep VARCHAR(10) NOT NULL,
    padrao BOOLEAN DEFAULT FALSE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de pedidos
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    endereco_id INT NOT NULL,
    status_id INT NOT NULL,
    numero_pedido VARCHAR(20) UNIQUE NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    taxa_entrega DECIMAL(10,2) DEFAULT 0,
    desconto DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('dinheiro', 'cartao', 'pix') NOT NULL,
    troco DECIMAL(10,2) DEFAULT 0,
    observacoes TEXT,
    previsao_entrega TIMESTAMP,
    entregue_em TIMESTAMP NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (endereco_id) REFERENCES enderecos(id) ON DELETE RESTRICT,
    FOREIGN KEY (status_id) REFERENCES status_pedido(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de itens do pedido (pizzas e adicionais)
CREATE TABLE IF NOT EXISTS pedido_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    tamanho ENUM('P', 'M', 'G', 'GG') DEFAULT 'M',
    preco_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    observacoes TEXT,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de histórico de status do pedido
CREATE TABLE IF NOT EXISTS pedido_status_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    status_id INT NOT NULL,
    observacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (status_id) REFERENCES status_pedido(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de tokens para recuperação de senha
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de logs administrativos
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    acao VARCHAR(100) NOT NULL,
    detalhes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de motoboy_rastreamento
CREATE TABLE IF NOT EXISTS motoboy_rastreamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    motoboy_id INT NOT NULL,
    latitude DECIMAL(10,8) NOT NULL,
    longitude DECIMAL(11,8) NOT NULL,
    velocidade DECIMAL(5,2) DEFAULT 0,
    bateria INT DEFAULT 100,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (motoboy_id) REFERENCES motoboys(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de entregas atribuídas
CREATE TABLE IF NOT EXISTS entregas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    motoboy_id INT,
    status_entrega ENUM('pendente', 'atribuida', 'coletada', 'em_transito', 'entregue', 'cancelada') DEFAULT 'pendente',
    latitude_coleta DECIMAL(10,8),
    longitude_coleta DECIMAL(11,8),
    latitude_entrega DECIMAL(10,8),
    longitude_entrega DECIMAL(11,8),
    distancia_estimada DECIMAL(6,2),
    tempo_estimado INT,
    taxa_entrega DECIMAL(10,2),
    observacoes TEXT,
    atribuida_em TIMESTAMP NULL,
    coletada_em TIMESTAMP NULL,
    entregue_em TIMESTAMP NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (motoboy_id) REFERENCES motoboys(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de histórico de status de entregas
CREATE TABLE IF NOT EXISTS entrega_status_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entrega_id INT NOT NULL,
    status_anterior VARCHAR(50),
    status_novo VARCHAR(50) NOT NULL,
    observacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (entrega_id) REFERENCES entregas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de aniversariantes com documentos
CREATE TABLE IF NOT EXISTS aniversariantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    data_nascimento DATE NOT NULL,
    documento_tipo ENUM('rg', 'cnh', 'cpf') NOT NULL,
    documento_numero VARCHAR(20) NOT NULL,
    documento_frente VARCHAR(255),
    documento_verso VARCHAR(255),
    selfie_documento VARCHAR(255),
    verificado BOOLEAN DEFAULT FALSE,
    verificado_por INT,
    verificado_em TIMESTAMP NULL,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (verificado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de promoções de aniversário
CREATE TABLE IF NOT EXISTS promocoes_aniversario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    desconto_percentual DECIMAL(5,2) NOT NULL,
    produto_id INT,
    categoria_id INT,
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------
-- 3. COMANDOS ALTER TABLE (ADICIONAR COLUNAS E CHAVES ESTRANGEIRAS)
-- ----------------------------------------------------------------------

-- Atualizar a tabela de produtos para referenciar os tamanhos
ALTER TABLE produtos ADD COLUMN tamanho_id INT NULL AFTER categoria_id;
ALTER TABLE produtos ADD CONSTRAINT fk_produto_tamanho FOREIGN KEY (tamanho_id) REFERENCES tamanhos_pizza(id) ON DELETE SET NULL;
CREATE INDEX idx_produto_tamanho ON produtos(tamanho_id);

-- ----------------------------------------------------------------------
-- 4. INSERÇÃO DE DADOS INICIAIS
-- ----------------------------------------------------------------------

-- Inserir status de pedido padrão
INSERT IGNORE INTO status_pedido (nome, descricao, ordem, cor) VALUES
('Aguardando Confirmação', 'Pedido realizado, aguardando confirmação', 1, '#FFA500'),
('Em Preparação', 'Pedido está sendo preparado', 2, '#007BFF'),
('Saiu para Entrega', 'Pedido saiu para entrega', 3, '#28A745'),
('Entregue', 'Pedido foi entregue', 4, '#198754'),
('Cancelado', 'Pedido foi cancelado', 5, '#DC3545');

-- Inserir categorias
INSERT IGNORE INTO categorias (nome, descricao, ordem) VALUES
('Pizzas Tradicionais', 'Pizzas com sabores tradicionais - 6, 8 e 12 pedaços', 1),
('Pizzas Premium', 'Pizzas especiais e gourmet - 8 e 12 pedaços', 2),
('Pizzas Doces', 'Pizzas com sabores doces - 6 e 8 pedaços', 3),
('Calzones', 'Pizzas fechadas - mesmo valor das pizzas', 4),
('Bebidas', 'Refrigerantes, sucos e cervejas', 5),
('Adicionais', 'Ingredientes extras para sua pizza', 6);

-- Inserir tamanhos padrão
INSERT IGNORE INTO tamanhos_pizza (nome, descricao, fatias, icone, preco_pequena, preco_media, preco_grande, ativo, ordem) VALUES
('Pequena', '4 pedaços', 4, '🍕', 29.90, 0, 0, 1, 1),
('Média', '8 pedaços', 8, '🍕🍕', 0, 59.90, 0, 1, 2),
('Grande', '12 pedaços', 12, '🍕🍕🍕', 0, 0, 89.90, 1, 3),
('Gigante', '16 pedaços', 16, '🍕🍕🍕🍕', 0, 0, 109.90, 1, 4);

-- Inserir bairros de exemplo
INSERT IGNORE INTO bairros (nome, cidade, uf, taxa_entrega, ativo) VALUES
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

-- Inserir status padrão de motoboys
INSERT IGNORE INTO motoboy_status (nome, descricao, cor, ordem) VALUES
('Disponível', 'Motoboy disponível para entregas', '#28A745', 1),
('Em Rota', 'Motoboy em rota de entrega', '#FFC107', 2),
('Indisponível', 'Motoboy indisponível', '#DC3545', 3),
('Em Pausa', 'Motoboy em pausa', '#6C757D', 4);

-- Inserir motoboys de exemplo
INSERT IGNORE INTO motoboys (nome, telefone, cnh, placa_moto, modelo_moto, cor_moto, ativo, disponivel) VALUES
('João Silva', '(11) 98765-4321', '12345678901', 'ABC-1234', 'Honda CG 160', 'Preta', true, true),
('Maria Santos', '(11) 99876-5432', '09876543210', 'XYZ-5678', 'Yamaha Factor 125', 'Vermelha', true, true),
('Carlos Oliveira', '(11) 91234-5678', '11223344556', 'DEF-9012', 'Honda Pop 100', 'Azul', true, true);

-- Inserir categorias de bebidas
INSERT IGNORE INTO bebidas_categorias (nome, icone, cor, ordem_exibicao) VALUES
('Refrigerantes', 'fas fa-glass-whiskey', '#e74c3c', 1),
('Sucos', 'fas fa-glass-orange', '#f39c12', 2),
('Águas', 'fas fa-tint', '#3498db', 3),
('Cervejas', 'fas fa-beer', '#f1c40f', 4),
('Energéticos', 'fas fa-bolt', '#9b59b6', 5),
('Chás', 'fas fa-leaf', '#27ae60', 6);

-- Inserir bebidas de exemplo
INSERT IGNORE INTO bebidas (nome, descricao, categoria_id, volume, preco, imagem, estoque, ordem_exibicao) VALUES
('Coca-Cola', 'Refrigerante cola tradicional', 1, '350ml', 5.90, '/assets/img/bebidas/coca-cola-350.jpg', 100, 1),
('Coca-Cola Zero', 'Refrigerante cola sem açúcar', 1, '350ml', 5.90, '/assets/img/bebidas/coca-zero-350.jpg', 100, 2),
('Guaraná Antarctica', 'Refrigerante de guaraná', 1, '350ml', 4.90, '/assets/img/bebidas/guarana-350.jpg', 100, 3),
('Fanta Laranja', 'Refrigerante sabor laranja', 1, '350ml', 4.90, '/assets/img/bebidas/fanta-laranja-350.jpg', 100, 4),
('Sprite', 'Refrigerante limão-limão', 1, '350ml', 4.90, '/assets/img/bebidas/sprite-350.jpg', 100, 5),
('Água Mineral', 'Água mineral sem gás', 3, '500ml', 3.50, '/assets/img/bebidas/agua-mineral-500.jpg', 200, 1),
('Água com Gás', 'Água mineral com gás', 3, '500ml', 3.80, '/assets/img/bebidas/agua-gas-500.jpg', 150, 2),
('Suco de Laranja', 'Suco natural de laranja', 2, '300ml', 6.90, '/assets/img/bebidas/suco-laranja-300.jpg', 80, 1),
('Suco de Maracujá', 'Suco natural de maracujá', 2, '300ml', 6.90, '/assets/img/bebidas/suco-maracuja-300.jpg', 80, 2),
('Suco de Uva', 'Suco natural de uva', 2, '300ml', 7.90, '/assets/img/bebidas/suco-uva-300.jpg', 80, 3),
('Heineken', 'Cerveja premium lager', 4, '330ml', 8.90, '/assets/img/bebidas/heineken-330.jpg', 60, 1),
('Brahma', 'Cerveja tradicional', 4, '350ml', 5.90, '/assets/img/bebidas/brahma-350.jpg', 120, 2),
('Red Bull', 'Energético com cafeína', 5, '250ml', 9.90, '/assets/img/bebidas/red-bull-250.jpg', 40, 1),
('Monster', 'Energético com cafeína', 5, '473ml', 11.90, '/assets/img/bebidas/monster-473.jpg', 35, 2);

-- Inserir pizzas tradicionais (6, 8 e 12 pedaços)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, preco_g, imagem, disponivel, destaque) VALUES
(1, 'Americana', 'Presunto, palmito, ervilha, ovo e mussarela', 44.90, 66.00, 83.00, 'pizza-americana.jpg', true, false),
(1, 'À Moda da Casa', 'Palmito, ovo, catupiry, cebola e mussarela', 44.90, 66.00, 83.00, 'pizza-moda-casa.jpg', true, false),
(1, 'Atum', 'Atum, cebola e mussarela', 44.90, 68.00, 86.00, 'pizza-atum.jpg', true, false),
(1, 'Ariela', 'Lombo, palmito e mussarela', 44.90, 68.00, 85.00, 'pizza-ariela.jpg', true, false),
(1, 'À Moda do Pizzaiolo', 'Frango, milho, ervilha, palmito, bacon e mussarela', 44.90, 68.00, 85.00, 'pizza-moda-pizzaiolo.jpg', true, false),
(1, 'Bacon', 'Bacon, cebola e mussarela', 44.90, 65.00, 82.00, 'pizza-bacon.jpg', true, false),
(1, 'Baiana', 'Calabresa moída, ovo, cebola e pimenta', 44.90, 64.00, 81.00, 'pizza-baiana.jpg', true, false),
(1, 'Bambu', 'Presunto, ervilha, milho, ovo, cebola e mussarela', 44.90, 63.00, 80.00, 'pizza-bambu.jpg', true, false),
(1, 'Bauru', 'Presunto, tomate e mussarela', 44.90, 63.00, 82.00, 'pizza-bauru.jpg', true, false),
(1, 'Benvenutti', 'Frango, calabresa, presunto, ovo e mussarela', 44.90, 66.00, 83.00, 'pizza-benvenutti.jpg', true, false),
(1, 'Brasileira', 'Lombo, milho, ervilha, bacon e mussarela', 44.90, 67.00, 83.00, 'pizza-brasileira.jpg', true, false),
(1, 'Caipira', 'Frango, milho, catupiry e mussarela', 44.90, 65.00, 82.00, 'pizza-caipira.jpg', true, false),
(1, 'Calabresa', 'Calabresa fatiada e cebola', 44.90, 63.00, 82.00, 'pizza-calabresa.jpg', true, true),
(1, 'Cinco Queijos', 'Mussarela, catupiry, parmesão, gorgonzola e provolone', 44.90, 67.00, 84.00, 'pizza-cinco-queijos.jpg', true, false),
(1, 'Da Casa', 'Presunto, palmito, milho, cebola e mussarela', 44.90, 67.00, 83.00, 'pizza-da-casa.jpg', true, false),
(1, 'Frango c/ Catupiry', 'Frango desfiado com catupiry', 44.90, 64.00, 81.00, 'pizza-frango-catupiry.jpg', true, true),
(1, 'Franbacon', 'Frango, bacon, mussarela e milho', 44.90, 66.00, 83.00, 'pizza-franbacon.jpg', true, false),
(1, 'Catupyryone', 'Pepperoni, catupiry', 44.90, 65.00, 84.00, 'pizza-catupyryone.jpg', true, false),
(1, 'Jardineira', 'Presunto, ovo, bacon, catupiry e mussarela', 44.90, 66.00, 83.00, 'pizza-jardineira.jpg', true, false),
(1, 'Lasena', 'Atum, palmito, bacon e mussarela', 44.90, 66.00, 83.00, 'pizza-lasena.jpg', true, false),
(1, 'Liforno', 'Lombo, calabresa, catupiry e mussarela', 44.90, 66.00, 83.00, 'pizza-liforno.jpg', true, false),
(1, 'Lombo', 'Mussarela, lombo e cebola', 44.90, 65.00, 81.00, 'pizza-lombo.jpg', true, false),
(1, 'Marguerita', 'Mussarela, tomate, parmesão e manjericão', 44.90, 65.00, 82.00, 'pizza-marguerita.jpg', true, false),
(1, 'Mussarela', 'Mussarela, tomate e orégano', 44.90, 64.00, 82.00, 'pizza-mussarela.jpg', true, true),
(1, 'Maria Bonita', 'Calabresa moída, milho, bacon e ovos', 44.90, 64.00, 82.00, 'pizza-maria-bonita.jpg', true, false),
(1, 'São Paulo', 'Presunto, frango, calabresa, catupiry, bacon e mussarela', 44.90, 68.00, 85.00, 'pizza-sao-paulo.jpg', true, true),
(1, 'Napolitana', 'Palmito, tomate, mussarela e parmesão', 44.90, 66.00, 83.00, 'pizza-napolitana.jpg', true, false),
(1, 'Palmito', 'Palmito, mussarela e catupiry', 44.90, 66.00, 83.00, 'pizza-palmito.jpg', true, false),
(1, 'Portuguesa', 'Presunto, ervilha, ovos, mussarela e cebola', 44.90, 65.00, 81.00, 'pizza-portuguesa.jpg', true, true),
(1, 'Quatro Queijos', 'Mussarela, parmesão, catupiry e gorgonzola', 44.90, 66.00, 83.00, 'pizza-quatro-queijos.jpg', true, false),
(1, 'Sertaneja', 'Frango, bacon, champignon e mussarela', 44.90, 67.00, 84.00, 'pizza-sertaneja.jpg', true, false),
(1, 'Siciliana', 'Champignon, bacon e mussarela', 44.90, 66.00, 83.00, 'pizza-siciliana.jpg', true, false),
(1, 'Vegetariana', 'Ovo, palmito, milho, ervilha, champignon e mussarela', 44.90, 68.00, 85.00, 'pizza-vegetariana.jpg', true, false),
(1, 'Calacatu', 'Calabresa e catupiry', 44.90, 63.00, 82.00, 'pizza-calacatu.jpg', true, false),
(1, 'Gorgonzola', 'Gorgonzola, parmesão e mussarela', 44.90, 68.00, 85.00, 'pizza-gorgonzola.jpg', true, false);

-- Inserir pizzas premium (8 e 12 pedaços)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_m, preco_g, imagem, disponivel, destaque) VALUES
(2, 'Peppe Cheese', 'Mussarela, pepperoni, cream cheese e bacon', 70.00, 85.00, 'pizza-peppe-cheese.jpg', true, false),
(2, 'Pepperoni', 'Mussarela, pepperoni, champignon e cebola', 65.00, 85.00, 'pizza-pepperoni.jpg', true, false),
(2, 'À Moda do Pizzaiolo II', 'Frango, champignon, palmito, lombo, bacon e mussarela', 68.00, 82.00, 'pizza-moda-pizzaiolo-2.jpg', true, false),
(2, 'Seis Queijos', 'Mussarela, catupiry, parmesão, gorgonzola, provolone e cheddar', 72.00, 85.00, 'pizza-seis-queijos.jpg', true, false),
(2, 'Maluca', 'Calabresa moída, bacon, mussarela, tomate, parmesão e manjericão', 70.00, 83.00, 'pizza-maluca.jpg', true, false),
(2, 'Frango com Cheddar', 'Frango, cheddar, mussarela e bacon', 70.00, 83.00, 'pizza-frango-cheddar.jpg', true, false),
(2, 'Do Cliente', 'Monte sua pizza com 5 itens à sua escolha', 72.00, 85.00, 'pizza-do-cliente.jpg', true, true);

-- Inserir pizzas doces (6 e 8 pedaços)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, imagem, disponivel, destaque) VALUES
(3, 'Brigadeiro', 'Chocolate granulado e cereja', 44.90, 62.00, 'pizza-brigadeiro.jpg', true, false),
(3, 'Romeu e Julieta', 'Leite condensado, mussarela e goiabada', 44.90, 62.00, 'pizza-romeu-julieta.jpg', true, false),
(3, 'Banana', 'Banana, mussarela, leite condensado e canela', 44.90, 60.00, 'pizza-banana.jpg', true, false),
(3, 'Prestígio', 'Chocolate, coco ralado e leite condensado', 44.90, 62.00, 'pizza-prestigio.jpg', true, false);

-- Inserir calzones (mesmo valor das pizzas)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, preco_g, imagem, disponivel, destaque) VALUES
(4, 'Calzone Tradicional', 'Pizza fechada com sabores tradicionais', 44.90, 66.00, 83.00, 'calzone-tradicional.jpg', true, false);

-- Inserir bebidas (como produtos)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(5, 'Coca-Cola 2L', 'Refrigerante Coca-Cola 2 litros', 15.00, 'coca-cola-2l.jpg', true, false),
(5, 'Coca-Cola 1.5L', 'Refrigerante Coca-Cola 1.5 litros', 12.00, 'coca-cola-1-5l.jpg', true, false),
(5, 'Guaraná Coroa 2L', 'Refrigerante Guaraná Coroa 2 litros', 8.00, 'guarana-coroa-2l.jpg', true, false),
(5, 'Refri Lata', 'Refrigerante em lata 350ml', 6.00, 'refri-lata.jpg', true, false),
(5, 'Suco Caixinha 1L', 'Suco de caixinha 1 litro', 12.00, 'suco-caixinha.jpg', true, false),
(5, 'Latão Brahma', 'Cerveja Brahma latão 473ml', 8.00, 'latao-brahma.jpg', true, false),
(5, 'Latão Budweiser', 'Cerveja Budweiser latão 473ml', 8.00, 'latao-budweiser.jpg', true, false);

-- Inserir adicionais (como produtos)
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(6, 'Catupiry Original', 'Catupiry original extra', 12.00, 'catupiry-extra.jpg', true, false),
(6, 'Bacon', 'Bacon extra', 10.00, 'bacon-extra.jpg', true, false),
(6, 'Mussarela', 'Mussarela extra', 12.00, 'mussarela-extra.jpg', true, false),
(6, 'Cheddar', 'Cheddar extra', 10.00, 'cheddar-extra.jpg', true, false);

-- Promoções especiais
INSERT IGNORE INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(1, 'Promoção Especial - 8 Fatias', 'Sabores: Americana, Mussarela, Calabresa, Milho, Calacatu, Lombo, Bauru, À Moda da Casa, Portuguesa, 2 Queijos', 54.99, 'promocao-especial.jpg', true, true);

-- ----------------------------------------------------------------------
-- 5. CRIAÇÃO DE ÍNDICES
-- ----------------------------------------------------------------------

-- Índices para melhor performance
CREATE INDEX idx_password_reset_tokens_token ON password_reset_tokens(token);
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_usuarios_ativo ON usuarios(ativo);
CREATE INDEX idx_enderecos_usuario ON enderecos(usuario_id);
CREATE INDEX idx_enderecos_padrao ON enderecos(padrao);
CREATE INDEX idx_produtos_categoria ON produtos(categoria_id);
CREATE INDEX idx_produtos_disponivel ON produtos(disponivel);
CREATE INDEX idx_produtos_destaque ON produtos(destaque);
CREATE INDEX idx_pedidos_usuario ON pedidos(usuario_id);
CREATE INDEX idx_pedidos_status ON pedidos(status_id);
CREATE INDEX idx_pedidos_numero ON pedidos(numero_pedido);
CREATE INDEX idx_pedido_itens_pedido ON pedido_itens(pedido_id);
CREATE INDEX idx_pedido_itens_produto ON pedido_itens(produto_id);
CREATE INDEX idx_pedido_status_historico_pedido ON pedido_status_historico(pedido_id);
CREATE INDEX idx_motoboys_ativo ON motoboys(ativo);
CREATE INDEX idx_motoboys_disponivel ON motoboys(disponivel);
CREATE INDEX idx_motoboy_rastreamento_motoboy ON motoboy_rastreamento(motoboy_id);
CREATE INDEX idx_motoboy_rastreamento_timestamp ON motoboy_rastreamento(timestamp);
CREATE INDEX idx_entregas_status ON entregas(status_entrega);
CREATE INDEX idx_entregas_motoboy ON entregas(motoboy_id);
CREATE INDEX idx_entregas_pedido ON entregas(pedido_id);
CREATE INDEX idx_aniversariantes_usuario ON aniversariantes(usuario_id);
CREATE INDEX idx_aniversariantes_verificado ON aniversariantes(verificado);
CREATE INDEX idx_aniversariantes_data_nascimento ON aniversariantes(data_nascimento);
CREATE INDEX idx_pedido_bebidas_pedido ON pedido_bebidas(pedido_id);
CREATE INDEX idx_pedido_bebidas_bebida ON pedido_bebidas(bebida_id);
CREATE INDEX idx_usuario_bebidas_preferencias_frequencia ON usuario_bebidas_preferencias(frequencia);
CREATE INDEX idx_bebidas_selecao_historico_timestamp ON bebidas_selecao_historico(timestamp);
CREATE INDEX idx_bebidas_selecao_historico_pedido ON bebidas_selecao_historico(pedido_id);
CREATE INDEX idx_bebidas_categoria ON bebidas(categoria_id);
CREATE INDEX idx_bebidas_ativo ON bebidas(ativo);
CREATE INDEX idx_bebidas_destaque ON bebidas(destaque);
CREATE INDEX idx_bebidas_ordem ON bebidas(ordem_exibicao);
