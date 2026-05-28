CREATE DATABASE IF NOT EXISTS catalogo_jogos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE catalogo_jogos;

CREATE TABLE IF NOT EXISTS usuarios (
    id           INT          AUTO_INCREMENT PRIMARY KEY,
    nome_usuario VARCHAR(50)  NOT NULL UNIQUE,
    email        VARCHAR(150) NOT NULL UNIQUE,
    senha        VARCHAR(255) NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS guias_comunidade (
    id                  INT          AUTO_INCREMENT PRIMARY KEY,
    jogo_titulo         VARCHAR(100) NOT NULL,
    trofeu_nome         VARCHAR(100) NOT NULL,
    plataforma          VARCHAR(30)  NOT NULL,
    estrategia_texto    TEXT         NOT NULL,
    caminho_printscreen VARCHAR(300) NOT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_jogo_titulo (jogo_titulo),
    INDEX idx_trofeu_nome (trofeu_nome),
    INDEX idx_plataforma  (plataforma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;