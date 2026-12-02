-- 002 — Lastro de confiança no cadastro: endereço validado + documentação em PDF.
-- Para bancos criados com a versão 001 (só usuarios/categorias/prestadores).
-- ATENÇÃO: remove usuarios.cidade e usuarios.uf (agora ficam em enderecos).
--          Rode só com a tabela usuarios vazia (ou migre os dados antes).
-- Rodar:  mysql -u root < database/migracoes/002_confianca_cadastro.sql

USE maos_a_obra;

ALTER TABLE usuarios
    DROP COLUMN cidade,
    DROP COLUMN uf,
    ADD UNIQUE KEY uq_usuarios_telefone (telefone);

CREATE TABLE IF NOT EXISTS enderecos (
    usuario_id   INT UNSIGNED  NOT NULL,
    cep          CHAR(8)       NOT NULL,
    logradouro   VARCHAR(160)  NOT NULL,
    numero       VARCHAR(10)   NOT NULL,
    complemento  VARCHAR(80)   NULL,
    bairro       VARCHAR(80)   NOT NULL,
    cidade       VARCHAR(80)   NOT NULL,
    uf           CHAR(2)       NOT NULL,
    latitude     DECIMAL(10,7) NOT NULL,
    longitude    DECIMAL(10,7) NOT NULL,
    origem       ENUM('digitado', 'navegador') NOT NULL DEFAULT 'digitado',
    atualizado_em TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id),
    KEY idx_enderecos_cidade (uf, cidade),
    KEY idx_enderecos_coord (latitude, longitude),
    CONSTRAINT fk_enderecos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documentos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    nome_original  VARCHAR(255) NOT NULL,
    arquivo        VARCHAR(60)  NOT NULL,
    tamanho        INT UNSIGNED NOT NULL,
    status         ENUM('pendente', 'aprovado', 'rejeitado') NOT NULL DEFAULT 'pendente',
    enviado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documentos_arquivo (arquivo),
    KEY idx_documentos_usuario (usuario_id),
    CONSTRAINT fk_documentos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;
