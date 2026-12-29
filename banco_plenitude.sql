CREATE DATABASE IF NOT EXISTS plenitude_louvor
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE plenitude_louvor;

CREATE TABLE IF NOT EXISTS cifras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    artista VARCHAR(150) NOT NULL DEFAULT '',
    tom_original VARCHAR(10) NOT NULL DEFAULT 'C',
    cifra MEDIUMTEXT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_musica_autor (titulo, artista),
    INDEX idx_busca (titulo, artista)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
