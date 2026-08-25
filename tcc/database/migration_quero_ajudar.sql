-- =====================================================================
-- Migração: modelo "Quero Ajudar" (conexão doador <-> ONG)
-- Execute este arquivo depois do conectando_solidariedade.sql original.
-- Não apaga dados existentes.
-- =====================================================================

USE conectando;

-- ---------------------------------------------------------------------
-- Canais de contato e informações de doação da ONG
-- ---------------------------------------------------------------------
ALTER TABLE tb_perfil_ong
    ADD COLUMN whatsapp          CHAR(11)     DEFAULT NULL AFTER nr_telefone,
    ADD COLUMN email_contato     VARCHAR(100) DEFAULT NULL AFTER whatsapp,
    ADD COLUMN instagram         VARCHAR(60)  DEFAULT NULL AFTER email_contato,
    ADD COLUMN facebook          VARCHAR(60)  DEFAULT NULL AFTER instagram,
    ADD COLUMN site              VARCHAR(150) DEFAULT NULL AFTER facebook,
    ADD COLUMN cidade            VARCHAR(60)  DEFAULT NULL AFTER site,
    ADD COLUMN horario_atendimento VARCHAR(100) DEFAULT NULL AFTER cidade,
    ADD COLUMN sobre_ong         TEXT         DEFAULT NULL AFTER horario_atendimento,
    ADD COLUMN instrucoes_doacao TEXT         DEFAULT NULL AFTER sobre_ong,
    ADD COLUMN aceita_dinheiro   TINYINT(1)   NOT NULL DEFAULT 1 AFTER instrucoes_doacao,
    ADD COLUMN aceita_alimentos  TINYINT(1)   NOT NULL DEFAULT 0 AFTER aceita_dinheiro,
    ADD COLUMN aceita_roupas     TINYINT(1)   NOT NULL DEFAULT 0 AFTER aceita_alimentos,
    ADD COLUMN aceita_materiais  TINYINT(1)   NOT NULL DEFAULT 0 AFTER aceita_roupas,
    ADD COLUMN aceita_voluntario TINYINT(1)   NOT NULL DEFAULT 0 AFTER aceita_materiais;

-- ---------------------------------------------------------------------
-- tb_interesse -> registra que um doador quer ajudar (NÃO é pagamento)
-- Guarda uma cópia (snapshot) do contato do doador para que a ONG
-- consiga falar com ele mesmo que o perfil mude depois.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_interesse;
CREATE TABLE tb_interesse (
    cd_interesse        INT AUTO_INCREMENT PRIMARY KEY,
    fk_usuario_doador    INT NOT NULL,
    fk_cd_ong            INT NOT NULL,
    cd_campanha          INT DEFAULT NULL,
    tipo_ajuda           ENUM('dinheiro','alimentos','roupas','materiais','voluntariado','outros') NOT NULL DEFAULT 'outros',
    mensagem             VARCHAR(500) DEFAULT NULL,
    canal_escolhido      ENUM('whatsapp','instagram','facebook','email','telefone','site') DEFAULT NULL,
    nome_doador          VARCHAR(100) NOT NULL,
    telefone_doador      CHAR(11)     DEFAULT NULL,
    email_doador         VARCHAR(100) NOT NULL,
    status               ENUM('novo','em_contato','concluido','sem_retorno') NOT NULL DEFAULT 'novo',
    dt_criacao            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_interesse_usuario FOREIGN KEY (fk_usuario_doador)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_interesse_ong FOREIGN KEY (fk_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE,
    CONSTRAINT fk_interesse_campanha FOREIGN KEY (cd_campanha)
        REFERENCES tb_campanha(cd_campanha) ON DELETE SET NULL
) ENGINE=InnoDB;

-- dados de exemplo para os canais de contato das ONGs já cadastradas
UPDATE tb_perfil_ong SET
    whatsapp = nr_telefone,
    email_contato = 'contato@maossolidarias.org',
    instagram = 'maossolidarias',
    cidade = 'São Paulo',
    aceita_dinheiro = 1, aceita_alimentos = 1, aceita_voluntario = 1
WHERE cd_ong = 1;

UPDATE tb_perfil_ong SET
    whatsapp = nr_telefone,
    email_contato = 'contato@casadobem.org',
    instagram = 'casadobem',
    cidade = 'São Paulo',
    aceita_dinheiro = 1, aceita_roupas = 1, aceita_materiais = 1
WHERE cd_ong = 2;
