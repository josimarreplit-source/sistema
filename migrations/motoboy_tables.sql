-- Tabelas para gestão de motoboys e rastreamento de entregas
USE ps642713_PizzariaSaoPaulo;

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

-- Tabela de rastreamento de motoboys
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

-- Índices para melhor performance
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

-- Inserir status padrão de motoboys
INSERT INTO motoboy_status (nome, descricao, cor, ordem) VALUES
('Disponível', 'Motoboy disponível para entregas', '#28A745', 1),
('Em Rota', 'Motoboy em rota de entrega', '#FFC107', 2),
('Indisponível', 'Motoboy indisponível', '#DC3545', 3),
('Em Pausa', 'Motoboy em pausa', '#6C757D', 4);

-- Inserir motoboys de exemplo
INSERT INTO motoboys (nome, telefone, cnh, placa_moto, modelo_moto, cor_moto, ativo, disponivel) VALUES
('João Silva', '(11) 98765-4321', '12345678901', 'ABC-1234', 'Honda CG 160', 'Preta', true, true),
('Maria Santos', '(11) 99876-5432', '09876543210', 'XYZ-5678', 'Yamaha Factor 125', 'Vermelha', true, true),
('Carlos Oliveira', '(11) 91234-5678', '11223344556', 'DEF-9012', 'Honda Pop 100', 'Azul', true, true);