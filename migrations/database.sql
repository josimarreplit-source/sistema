-- Banco de dados para Pizzaria São Paulo - Cardápio Real
-- Criar banco de dados (descomente se necessário)
-- CREATE DATABASE IF NOT EXISTS pizzaria_sp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE pizzaria_sp;

USE ps642713_PizzariaSaoPaulo;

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

-- Tabela de endereços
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

-- Tabela de produtos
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

-- Tabela de itens do pedido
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

-- Índice para busca rápida por token
CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_token ON password_reset_tokens(token);

-- Tabela de logs administrativos
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    acao VARCHAR(100) NOT NULL,
    detalhes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir status de pedido padrão
INSERT INTO status_pedido (nome, descricao, ordem, cor) VALUES
('Aguardando Confirmação', 'Pedido realizado, aguardando confirmação', 1, '#FFA500'),
('Em Preparação', 'Pedido está sendo preparado', 2, '#007BFF'),
('Saiu para Entrega', 'Pedido saiu para entrega', 3, '#28A745'),
('Entregue', 'Pedido foi entregue', 4, '#198754'),
('Cancelado', 'Pedido foi cancelado', 5, '#DC3545');

-- Inserir categorias
INSERT INTO categorias (nome, descricao, ordem) VALUES
('Pizzas Tradicionais', 'Pizzas com sabores tradicionais - 6, 8 e 12 pedaços', 1),
('Pizzas Premium', 'Pizzas especiais e gourmet - 8 e 12 pedaços', 2),
('Pizzas Doces', 'Pizzas com sabores doces - 6 e 8 pedaços', 3),
('Calzones', 'Pizzas fechadas - mesmo valor das pizzas', 4),
('Bebidas', 'Refrigerantes, sucos e cervejas', 5),
('Adicionais', 'Ingredientes extras para sua pizza', 6);

-- Inserir pizzas tradicionais (6, 8 e 12 pedaços)
INSERT INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, preco_g, imagem, disponivel, destaque) VALUES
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
INSERT INTO produtos (categoria_id, nome, descricao, preco_m, preco_g, imagem, disponivel, destaque) VALUES
(2, 'Peppe Cheese', 'Mussarela, pepperoni, cream cheese e bacon', 70.00, 85.00, 'pizza-peppe-cheese.jpg', true, false),
(2, 'Pepperoni', 'Mussarela, pepperoni, champignon e cebola', 65.00, 85.00, 'pizza-pepperoni.jpg', true, false),
(2, 'À Moda do Pizzaiolo II', 'Frango, champignon, palmito, lombo, bacon e mussarela', 68.00, 82.00, 'pizza-moda-pizzaiolo-2.jpg', true, false),
(2, 'Seis Queijos', 'Mussarela, catupiry, parmesão, gorgonzola, provolone e cheddar', 72.00, 85.00, 'pizza-seis-queijos.jpg', true, false),
(2, 'Maluca', 'Calabresa moída, bacon, mussarela, tomate, parmesão e manjericão', 70.00, 83.00, 'pizza-maluca.jpg', true, false),
(2, 'Frango com Cheddar', 'Frango, cheddar, mussarela e bacon', 70.00, 83.00, 'pizza-frango-cheddar.jpg', true, false),
(2, 'Do Cliente', 'Monte sua pizza com 5 itens à sua escolha', 72.00, 85.00, 'pizza-do-cliente.jpg', true, true);

-- Inserir pizzas doces (6 e 8 pedaços)
INSERT INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, imagem, disponivel, destaque) VALUES
(3, 'Brigadeiro', 'Chocolate granulado e cereja', 44.90, 62.00, 'pizza-brigadeiro.jpg', true, false),
(3, 'Romeu e Julieta', 'Leite condensado, mussarela e goiabada', 44.90, 62.00, 'pizza-romeu-julieta.jpg', true, false),
(3, 'Banana', 'Banana, mussarela, leite condensado e canela', 44.90, 60.00, 'pizza-banana.jpg', true, false),
(3, 'Prestígio', 'Chocolate, coco ralado e leite condensado', 44.90, 62.00, 'pizza-prestigio.jpg', true, false);

-- Inserir calzones (mesmo valor das pizzas)
INSERT INTO produtos (categoria_id, nome, descricao, preco_p, preco_m, preco_g, imagem, disponivel, destaque) VALUES
(4, 'Calzone Tradicional', 'Pizza fechada com sabores tradicionais', 44.90, 66.00, 83.00, 'calzone-tradicional.jpg', true, false);

-- Inserir bebidas
INSERT INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(5, 'Coca-Cola 2L', 'Refrigerante Coca-Cola 2 litros', 15.00, 'coca-cola-2l.jpg', true, false),
(5, 'Coca-Cola 1.5L', 'Refrigerante Coca-Cola 1.5 litros', 12.00, 'coca-cola-1-5l.jpg', true, false),
(5, 'Guaraná Coroa 2L', 'Refrigerante Guaraná Coroa 2 litros', 8.00, 'guarana-coroa-2l.jpg', true, false),
(5, 'Refri Lata', 'Refrigerante em lata 350ml', 6.00, 'refri-lata.jpg', true, false),
(5, 'Suco Caixinha 1L', 'Suco de caixinha 1 litro', 12.00, 'suco-caixinha.jpg', true, false),
(5, 'Latão Brahma', 'Cerveja Brahma latão 473ml', 8.00, 'latao-brahma.jpg', true, false),
(5, 'Latão Budweiser', 'Cerveja Budweiser latão 473ml', 8.00, 'latao-budweiser.jpg', true, false);

-- Inserir adicionais
INSERT INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(6, 'Catupiry Original', 'Catupiry original extra', 12.00, 'catupiry-extra.jpg', true, false),
(6, 'Bacon', 'Bacon extra', 10.00, 'bacon-extra.jpg', true, false),
(6, 'Mussarela', 'Mussarela extra', 12.00, 'mussarela-extra.jpg', true, false),
(6, 'Cheddar', 'Cheddar extra', 10.00, 'cheddar-extra.jpg', true, false);

-- Promoções especiais
INSERT INTO produtos (categoria_id, nome, descricao, preco_m, imagem, disponivel, destaque) VALUES
(1, 'Promoção Especial - 8 Fatias', 'Sabores: Americana, Mussarela, Calabresa, Milho, Calacatu, Lombo, Bauru, À Moda da Casa, Portuguesa, 2 Queijos', 54.99, 'promocao-especial.jpg', true, true);

-- Criar índices para melhor performance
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
