CREATE DATABASE distribuidora;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL
);


CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE doces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL,
    descricao TEXT,
    categoria_id INT,
    imagem VARCHAR(255),
    estoque INT NOT NULL,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);


-- Usuário 1
INSERT INTO usuarios (nome, email, senha) VALUES (
    'João da Silva',
    'joao@exemplo.com',
    SHA2('senha123', 256)
);

-- Usuário 2
INSERT INTO usuarios (nome, email, senha) VALUES (
    'Maria Souza',
    'maria@exemplo.com',
    SHA2('outra_senha', 256)
);

-- Usuário 3
INSERT INTO usuarios (nome, email, senha) VALUES (
    'Carlos Ferreira',
    'carlos@exemplo.com',
    SHA2('senha_secreta', 256)
);
