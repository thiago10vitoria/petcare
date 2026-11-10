-- PetCare (modelo do professor): perfis -> usuarios -> pets / tokens
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS petcare;
CREATE DATABASE petcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE petcare;

CREATE TABLE perfis (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(30)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_perfis_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    perfil_id  INT UNSIGNED NOT NULL,
    nome       VARCHAR(100) NOT NULL,
    telefone   VARCHAR(20)  NULL,
    email      VARCHAR(100) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    CONSTRAINT fk_usuarios_perfil FOREIGN KEY (perfil_id)
        REFERENCES perfis (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ON DELETE RESTRICT: usuário com pets não pode ser excluído
CREATE TABLE pets (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id      INT UNSIGNED NOT NULL,
    nome            VARCHAR(60)  NOT NULL,
    especie         ENUM('cachorro','gato','ave','roedor','outro') NOT NULL,
    raca            VARCHAR(60)  NULL,
    data_nascimento DATE         NOT NULL,
    peso_kg         DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_pets_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tokens (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    token      CHAR(64)     NOT NULL,
    expira_em  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tokens_token (token),
    CONSTRAINT fk_tokens_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Dados de exemplo
INSERT INTO perfis (nome) VALUES ('admin'), ('tutor'), ('estagiario'), ('veterinario');

-- Senha de todos os usuários de exemplo: Prof@2026 (gravada como hash)
INSERT INTO usuarios (perfil_id, nome, telefone, email, senha_hash) VALUES
(1, 'Professor',        NULL,              'professor@petcare.com', '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(4, 'Camila Rocha',     '(61) 98000-0001', 'camila@petcare.com',    '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(3, 'Lucas Martins',    '(61) 98000-0002', 'lucas@petcare.com',     '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Mariana Souza',    '(61) 99111-1111', 'mariana@email.com',     '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Carlos Pereira',   '(61) 99222-2222', 'carlos@email.com',      '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Fernanda Lima',    '(61) 99333-3333', 'fernanda@email.com',    '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Roberto Alves',    '(61) 99444-4444', 'roberto@email.com',     '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Juliana Costa',    '(61) 99555-5555', 'juliana@email.com',     '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u'),
(2, 'Paulo Mendes',     '(61) 99666-6666', 'paulo@email.com',       '$2y$10$M34rqzOdzV10nqagvTVj8OPIuHQFnoFgASQabn0l/4a7cHmnX6i2u');

INSERT INTO pets (usuario_id, nome, especie, raca, data_nascimento, peso_kg) VALUES
(4, 'Thor',      'cachorro', 'Labrador',      '2019-03-15', 32.50),
(4, 'Mel',       'gato',     'Siamês',        '2020-07-02',  4.20),
(5, 'Bob',       'cachorro', 'Poodle',        '2018-11-20',  7.80),
(6, 'Luna',      'gato',     NULL,            '2021-01-10',  3.90),
(6, 'Pipoca',    'roedor',   'Hamster Sírio', '2023-05-05',  0.12),
(7, 'Zeus',      'cachorro', 'Pastor Alemão', '2017-09-30', 38.00),
(7, 'Mimi',      'gato',     'Persa',         '2022-02-14',  4.50),
(8, 'Tico',      'ave',      'Calopsita',     '2022-08-08',  0.09),
(8, 'Nina',      'cachorro', 'Shih Tzu',      '2020-12-25',  6.10),
(8, 'Rex',       'cachorro', 'Vira-lata',     '2016-06-01', 18.30),
(9, 'Frederico', 'outro',    'Coelho',        '2023-10-10',  2.40),
(5, 'Amora',     'gato',     NULL,            '2024-04-04',  3.00);
