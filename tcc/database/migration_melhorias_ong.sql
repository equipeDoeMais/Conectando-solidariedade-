-- =====================================================================
-- Migração: reprovação de ONG suspende campanhas, foto de perfil,
-- galeria de fotos da ONG, e remoção da funcionalidade de denúncia.
-- Execute depois de conectando_solidariedade.sql e migration_quero_ajudar.sql.
-- Não apaga dados de ONGs, usuários, campanhas, interesses, etc.
-- =====================================================================

USE conectando;

-- ---------------------------------------------------------------------
-- 1) Novo status "suspensa": usado quando o admin reprova a ONG.
--    É diferente de "cancelada" (a própria ONG encerrou a campanha).
-- ---------------------------------------------------------------------
ALTER TABLE tb_campanha
    MODIFY COLUMN status ENUM('ativa','concluida','cancelada','suspensa') NOT NULL DEFAULT 'ativa';

-- ---------------------------------------------------------------------
-- 2) Foto/logo de perfil da ONG
-- ---------------------------------------------------------------------
ALTER TABLE tb_perfil_ong
    ADD COLUMN foto_perfil VARCHAR(255) DEFAULT NULL AFTER nm_ong;

-- ---------------------------------------------------------------------
-- 3) Galeria de fotos das atividades/ações da ONG
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_galeria_ong;
CREATE TABLE tb_galeria_ong (
    cd_foto               INT AUTO_INCREMENT PRIMARY KEY,
    tb_perfil_ong_cd_ong  INT NOT NULL,
    arquivo               VARCHAR(255) NOT NULL,
    descricao             VARCHAR(255) DEFAULT NULL,
    ordem                 INT NOT NULL DEFAULT 0,
    dt_upload             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_galeria_ong FOREIGN KEY (tb_perfil_ong_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) Remoção completa da funcionalidade de denúncia (não usada por
--    mais nada no sistema).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_denuncia;
