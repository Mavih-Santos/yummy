-- Execute SOMENTE se o dump original enviado já tiver sido importado.
-- O dump fornecido não continha INSERTs, portanto para banco vazio prefira database/schema.sql.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE usuarios
  MODIFY email VARCHAR(255) NULL,
  MODIFY tipo_user ENUM('cliente','administrador','funcionario','dev') NOT NULL DEFAULT 'cliente',
  MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD UNIQUE KEY uq_usuarios_usertel (usertel),
  ADD KEY idx_usuarios_tipo_ativo (tipo_user, ativo);

ALTER TABLE produto
  MODIFY produtovalidade DATE NULL,
  MODIFY produtocodbarras VARCHAR(50) NULL,
  MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD COLUMN produtoimagem VARCHAR(255) NULL AFTER categoriaid,
  ADD KEY idx_produto_categoria (categoriaid),
  ADD KEY idx_produto_status_qtd (produtostatus, produtoqtd);

-- Normaliza valores vazios de código de barras para NULL antes de aplicar a
-- restrição de unicidade (o MySQL/MariaDB permite múltiplos NULLs em uma
-- chave UNIQUE, mas não permite múltiplas strings vazias iguais).
UPDATE produto SET produtocodbarras = NULL WHERE produtocodbarras = '';

-- Se esta ALTER falhar por causa de códigos de barras duplicados já
-- cadastrados, resolva manualmente as duplicidades (ex.: zere ou corrija os
-- valores repetidos) e execute a instrução novamente antes de prosseguir.
ALTER TABLE produto
  ADD UNIQUE KEY uq_produto_codbarras (produtocodbarras);

ALTER TABLE pedido
  MODIFY pedidovalor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  MODIFY pedidostatus ENUM(
    'recebido','aceito','em_preparo','pronto','retirado',
    'pendente','confirmado','enviado','entregue','finalizado',
    'cancelado','devolvido'
  ) NOT NULL DEFAULT 'recebido',
  MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD COLUMN data_retirada DATE NULL AFTER enderecoid,
  ADD COLUMN horario_retirada TIME NULL AFTER data_retirada,
  ADD COLUMN tipo_recebimento ENUM('retirada') NOT NULL DEFAULT 'retirada' AFTER horario_retirada,
  ADD COLUMN aceite_termos_em TIMESTAMP NULL DEFAULT NULL AFTER tipo_recebimento,
  ADD COLUMN versao_termos VARCHAR(40) NULL AFTER aceite_termos_em,
  ADD KEY idx_pedido_usuario_data (userid, pedidodata),
  ADD KEY idx_pedido_status_data (pedidostatus, pedidodata),
  ADD KEY idx_pedido_endereco (enderecoid);

UPDATE pedido_produto SET valor_total = quantidade * valor_unitario WHERE valor_total IS NULL;

ALTER TABLE pedido_produto
  MODIFY valor_total DECIMAL(10,2) NOT NULL,
  ADD KEY idx_pedido_produto_produto (produtoid);

ALTER TABLE endereco ADD KEY idx_endereco_usuario (userid);
ALTER TABLE audit_log
  ADD KEY idx_audit_tabela_registro (tabela, registro_id),
  ADD KEY idx_audit_usuario_data (userid_acao, executado_em);

CREATE TABLE estoque_lote (
  loteid BIGINT NOT NULL AUTO_INCREMENT,
  produtoid INT NOT NULL,
  quantidade INT NOT NULL DEFAULT 0,
  data_validade DATE DEFAULT NULL,
  lote VARCHAR(80) DEFAULT NULL,
  data_entrada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (loteid),
  KEY idx_estoque_produto_fifo (produtoid, data_entrada, loteid),
  KEY idx_estoque_validade (data_validade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserva o estoque/validade/lote já existente na tabela produto como lote inicial.
INSERT INTO estoque_lote (produtoid, quantidade, data_validade, lote, data_entrada)
SELECT p.produtoid, p.produtoqtd, p.produtovalidade, p.produtolote, p.created_at
FROM produto p
WHERE p.produtoqtd > 0
  AND NOT EXISTS (
    SELECT 1 FROM estoque_lote e WHERE e.produtoid = p.produtoid
  );

CREATE TABLE pedido_status_historico (
  historicoid BIGINT NOT NULL AUTO_INCREMENT,
  pedidoid INT NOT NULL,
  status_anterior VARCHAR(30) DEFAULT NULL,
  status_novo VARCHAR(30) NOT NULL,
  userid_acao INT DEFAULT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (historicoid),
  KEY idx_historico_pedido_data (pedidoid, criado_em),
  KEY idx_historico_usuario (userid_acao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reative a validação antes de criar as FKs: se houver dados órfãos, a migração deve falhar
-- em vez de publicar relações inconsistentes.
SET FOREIGN_KEY_CHECKS = 1;

UPDATE produto
SET produtostatus = 'sem_estoque'
WHERE produtoqtd = 0 AND produtostatus = 'ativo';

ALTER TABLE produto
  ADD CONSTRAINT fk_produto_categoria FOREIGN KEY (categoriaid) REFERENCES categoria_produto (categoriaid)
    ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE estoque_lote
  ADD CONSTRAINT fk_estoque_produto FOREIGN KEY (produtoid) REFERENCES produto (produtoid)
    ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE endereco
  ADD CONSTRAINT fk_endereco_usuario FOREIGN KEY (userid) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pedido
  ADD CONSTRAINT fk_pedido_usuario FOREIGN KEY (userid) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_pedido_endereco FOREIGN KEY (enderecoid) REFERENCES endereco (enderecoid)
    ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE pedido_produto
  ADD CONSTRAINT fk_pedido_produto_pedido FOREIGN KEY (pedidoid) REFERENCES pedido (pedidoid)
    ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_pedido_produto_produto FOREIGN KEY (produtoid) REFERENCES produto (produtoid)
    ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE pedido_status_historico
  ADD CONSTRAINT fk_historico_pedido FOREIGN KEY (pedidoid) REFERENCES pedido (pedidoid)
    ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_historico_usuario FOREIGN KEY (userid_acao) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE audit_log
  ADD CONSTRAINT fk_audit_usuario FOREIGN KEY (userid_acao) REFERENCES usuarios (userid)
    ON UPDATE CASCADE ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
