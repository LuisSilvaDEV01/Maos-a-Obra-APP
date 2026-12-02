-- Mãos à Obra — esquema do banco (MySQL 8 / MariaDB)
-- Rodar:  mysql -u root < database/schema.sql
-- Banco já existente? Veja database/migracoes/.

CREATE DATABASE IF NOT EXISTS maos_a_obra
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE maos_a_obra;

-- Todo mundo que se cadastra (cliente ou prestador).
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,
    telefone    VARCHAR(11)  NOT NULL,          -- celular com DDD, só dígitos
    tipo        ENUM('cliente', 'prestador') NOT NULL,
    criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    UNIQUE KEY uq_usuarios_telefone (telefone)
) ENGINE=InnoDB;

-- Ofícios (pedreiro, eletricista...).
CREATE TABLE IF NOT EXISTS categorias (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(60)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB;

-- Dados extras de quem é prestador (1 usuário = 1 perfil).
CREATE TABLE IF NOT EXISTS prestadores (
    usuario_id    INT UNSIGNED NOT NULL,
    categoria_id  INT UNSIGNED NOT NULL,
    sobre         VARCHAR(300) NULL,            -- "sobre mim", editável no perfil
    PRIMARY KEY (usuario_id),
    CONSTRAINT fk_prestadores_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_prestadores_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
) ENGINE=InnoDB;

-- Localização validada (CEP conferido + endereço achado no mapa).
-- latitude/longitude alimentam a busca por proximidade (Google Maps).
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

-- Documentação pessoal (PDF). O arquivo fica em storage/documentos, fora da pasta pública.
-- status: o conteúdo ainda não é conferido por ninguém ('pendente').
CREATE TABLE IF NOT EXISTS documentos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    nome_original  VARCHAR(255) NOT NULL,
    arquivo        VARCHAR(60)  NOT NULL,       -- nome gerado no servidor
    tamanho        INT UNSIGNED NOT NULL,       -- bytes
    status         ENUM('pendente', 'aprovado', 'rejeitado') NOT NULL DEFAULT 'pendente',
    enviado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documentos_arquivo (arquivo),
    KEY idx_documentos_usuario (usuario_id),
    CONSTRAINT fk_documentos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Serviços contratados/prestados: liga um contratante (cliente) a um prestador.
CREATE TABLE IF NOT EXISTS servicos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id    INT UNSIGNED NOT NULL,
    prestador_id  INT UNSIGNED NOT NULL,
    categoria_id  INT UNSIGNED NOT NULL,
    descricao     VARCHAR(255) NOT NULL,
    valor         DECIMAL(10,2) NULL,
    status        ENUM('solicitado', 'aceito', 'em_andamento', 'concluido', 'cancelado') NOT NULL DEFAULT 'solicitado',
    criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    concluido_em  TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY idx_servicos_cliente (cliente_id, criado_em),
    KEY idx_servicos_prestador (prestador_id, criado_em),
    CONSTRAINT fk_servicos_cliente   FOREIGN KEY (cliente_id)   REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_servicos_prestador FOREIGN KEY (prestador_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_servicos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id)
) ENGINE=InnoDB;

-- Cartões para pagamento online. NUNCA guardamos o número completo nem o CVV:
-- só bandeira, 4 últimos dígitos, titular e validade. token_gateway receberá o token do
-- gateway de pagamento quando ele for integrado.
CREATE TABLE IF NOT EXISTS cartoes (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    tipo           ENUM('credito', 'debito') NOT NULL,
    bandeira       VARCHAR(20)  NOT NULL,
    ultimos4       CHAR(4)      NOT NULL,
    titular        VARCHAR(80)  NOT NULL,
    validade_mes   TINYINT UNSIGNED  NOT NULL,
    validade_ano   SMALLINT UNSIGNED NOT NULL,
    apelido        VARCHAR(40)  NULL,
    padrao         TINYINT(1)   NOT NULL DEFAULT 0,
    token_gateway  VARCHAR(120) NULL,
    criado_em      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cartoes_usuario_cartao (usuario_id, bandeira, ultimos4, validade_mes, validade_ano),
    CONSTRAINT fk_cartoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO categorias (nome) VALUES
    ('Pedreiro'),
    ('Eletricista'),
    ('Encanador'),
    ('Pintor'),
    ('Marceneiro'),
    ('Gesseiro'),
    ('Serralheiro'),
    ('Azulejista'),
    ('Telhadista'),
    ('Jardineiro'),
    ('Diarista'),
    ('Montador de móveis');
