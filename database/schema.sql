-- Yummy - schema de produção MySQL/MariaDB
-- Baseado no dump u112555686_yummydb enviado em 13/08/2026.
-- Charset/collation padronizados para utf8mb4.

SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS usuarios (
  userid INT NOT NULL AUTO_INCREMENT,
  usernome VARCHAR(100) NOT NULL,
  usertel VARCHAR(20) NOT NULL,
  senha VARCHAR(255) NOT NULL,
  email VARCHAR(255) NULL,
  tipo_user ENUM('cliente','administrador','funcionario','dev') NOT NULL DEFAULT 'cliente',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  deletado_em TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (userid),
  UNIQUE KEY uq_usuarios_usertel (usertel),
  UNIQUE KEY uq_usuarios_email (email),
  KEY idx_usuarios_tipo_ativo (tipo_user, ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categoria_produto (
  categoriaid INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  descricao VARCHAR(255) DEFAULT NULL,
  ativa TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (categoriaid),
  UNIQUE KEY uq_categoria_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produto (
  produtoid INT NOT NULL AUTO_INCREMENT,
  produtonome VARCHAR(100) NOT NULL,
  produtoqtd INT NOT NULL DEFAULT 0,
  produtovalidade DATE DEFAULT NULL,
  produtolote VARCHAR(50) DEFAULT NULL,
  produtodescricao TEXT DEFAULT NULL,
  produtocodbarras VARCHAR(50) DEFAULT NULL,
  produtostatus ENUM('ativo','inativo','descontinuado','sem_estoque') NOT NULL DEFAULT 'ativo',
  produtoprecovenda DECIMAL(10,2) NOT NULL,
  categoriaid INT DEFAULT NULL,
  produtoimagem VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (produtoid),
  UNIQUE KEY uq_produto_codbarras (produtocodbarras),
  KEY idx_produto_categoria (categoriaid),
  KEY idx_produto_status_qtd (produtostatus, produtoqtd),
  CONSTRAINT fk_produto_categoria FOREIGN KEY (categoriaid) REFERENCES categoria_produto (categoriaid)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estoque_lote (
  loteid BIGINT NOT NULL AUTO_INCREMENT,
  produtoid INT NOT NULL,
  quantidade INT NOT NULL DEFAULT 0,
  data_validade DATE DEFAULT NULL,
  lote VARCHAR(80) DEFAULT NULL,
  data_entrada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (loteid),
  KEY idx_estoque_produto_fifo (produtoid, data_entrada, loteid),
  KEY idx_estoque_validade (data_validade),
  CONSTRAINT fk_estoque_produto FOREIGN KEY (produtoid) REFERENCES produto (produtoid)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS endereco (
  enderecoid INT NOT NULL AUTO_INCREMENT,
  userid INT NOT NULL,
  logradouro VARCHAR(200) NOT NULL,
  numero VARCHAR(20) NOT NULL,
  complemento VARCHAR(100) DEFAULT NULL,
  bairro VARCHAR(100) NOT NULL,
  cidade VARCHAR(100) NOT NULL,
  estado CHAR(2) NOT NULL,
  cep CHAR(8) NOT NULL,
  principal TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (enderecoid),
  KEY idx_endereco_usuario (userid),
  CONSTRAINT fk_endereco_usuario FOREIGN KEY (userid) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedido (
  pedidoid INT NOT NULL AUTO_INCREMENT,
  pedidovalor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  pedidodata TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pedidostatus ENUM(
    'recebido','aceito','em_preparo','pronto','retirado',
    'pendente','confirmado','enviado','entregue','finalizado',
    'cancelado','devolvido'
  ) NOT NULL DEFAULT 'recebido',
  observacao TEXT DEFAULT NULL,
  motivo_cancelamento VARCHAR(255) DEFAULT NULL,
  userid INT NOT NULL,
  enderecoid INT DEFAULT NULL,
  data_retirada DATE DEFAULT NULL,
  horario_retirada TIME DEFAULT NULL,
  tipo_recebimento ENUM('retirada') NOT NULL DEFAULT 'retirada',
  aceite_termos_em TIMESTAMP NULL DEFAULT NULL,
  versao_termos VARCHAR(40) DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (pedidoid),
  KEY idx_pedido_usuario_data (userid, pedidodata),
  KEY idx_pedido_status_data (pedidostatus, pedidodata),
  KEY idx_pedido_endereco (enderecoid),
  CONSTRAINT fk_pedido_usuario FOREIGN KEY (userid) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pedido_endereco FOREIGN KEY (enderecoid) REFERENCES endereco (enderecoid)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedido_produto (
  pedidoid INT NOT NULL,
  produtoid INT NOT NULL,
  quantidade INT NOT NULL DEFAULT 1,
  valor_unitario DECIMAL(10,2) NOT NULL,
  valor_total DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (pedidoid, produtoid),
  KEY idx_pedido_produto_produto (produtoid),
  CONSTRAINT fk_pedido_produto_pedido FOREIGN KEY (pedidoid) REFERENCES pedido (pedidoid)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pedido_produto_produto FOREIGN KEY (produtoid) REFERENCES produto (produtoid)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedido_status_historico (
  historicoid BIGINT NOT NULL AUTO_INCREMENT,
  pedidoid INT NOT NULL,
  status_anterior VARCHAR(30) DEFAULT NULL,
  status_novo VARCHAR(30) NOT NULL,
  userid_acao INT DEFAULT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (historicoid),
  KEY idx_historico_pedido_data (pedidoid, criado_em),
  KEY idx_historico_usuario (userid_acao),
  CONSTRAINT fk_historico_pedido FOREIGN KEY (pedidoid) REFERENCES pedido (pedidoid)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_historico_usuario FOREIGN KEY (userid_acao) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  logid BIGINT NOT NULL AUTO_INCREMENT,
  tabela VARCHAR(50) NOT NULL,
  operacao ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  registro_id INT NOT NULL,
  campo_alterado VARCHAR(100) DEFAULT NULL,
  valor_antigo TEXT DEFAULT NULL,
  valor_novo TEXT DEFAULT NULL,
  userid_acao INT DEFAULT NULL,
  ip_origem VARCHAR(45) DEFAULT NULL,
  executado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (logid),
  KEY idx_audit_tabela_registro (tabela, registro_id),
  KEY idx_audit_usuario_data (userid_acao, executado_em),
  CONSTRAINT fk_audit_usuario FOREIGN KEY (userid_acao) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
