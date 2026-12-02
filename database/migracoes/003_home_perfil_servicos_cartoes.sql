-- 003 — Home, perfil, histórico de serviços e cartões.
-- Rodar:  mysql -u root < database/migracoes/003_home_perfil_servicos_cartoes.sql

USE maos_a_obra;

-- Texto "sobre mim" do prestador (editável no perfil).
ALTER TABLE prestadores
    ADD COLUMN sobre VARCHAR(300) NULL AFTER categoria_id;

-- Serviços contratados/prestados. Um registro liga um contratante (cliente) a um prestador.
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
