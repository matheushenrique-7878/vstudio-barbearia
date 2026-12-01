

CREATE DATABASE IF NOT EXISTS agendamento_db


CHARACTER SET utf8mb4

COLLATE utf8mb4_unicode_ci;
 
USE agendamento_db;
 
CREATE TABLE IF NOT EXISTS usuarios (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,

    email VARCHAR(100) NOT NULL UNIQUE,

    senha VARCHAR(255) NOT NULL,

    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);
 
CREATE TABLE IF NOT EXISTS clientes (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,

    telefone VARCHAR(20) NOT NULL,

    email VARCHAR(100),

    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);
 
CREATE TABLE IF NOT EXISTS servicos (

    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,

    descricao VARCHAR(255),

    preco DECIMAL(10,2) NOT NULL,

    duracao INT NOT NULL DEFAULT 30

);
 
CREATE TABLE IF NOT EXISTS agendamentos (

    id INT AUTO_INCREMENT PRIMARY KEY,

    cliente_id INT NOT NULL,

    servico_id INT NOT NULL,

    data_agendamento DATE NOT NULL,

    hora_agendamento TIME NOT NULL,

    status ENUM('Agendado','Cancelado') DEFAULT 'Agendado',

    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (cliente_id) REFERENCES clientes(id),

    FOREIGN KEY (servico_id) REFERENCES servicos(id)

);
 
INSERT INTO servicos (nome, descricao, preco, duracao) VALUES

('Corte masculino', 'Corte tradicional', 30.00, 30),

('Corte degradê', 'Corte com acabamento degradê', 40.00, 40),

('Barba', 'Aparar e desenhar a barba', 20.00, 20),

('Corte + barba', 'Corte masculino e barba', 50.00, 60),

('Sobrancelha', 'Design de sobrancelha', 10.00, 15);

 