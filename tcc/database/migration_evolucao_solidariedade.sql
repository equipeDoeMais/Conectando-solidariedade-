-- =====================================================================
-- Migração: evolução do sistema Conectando Solidariedade
--   1) Metas múltiplas por campanha (dinheiro, itens, kg, litros...)
--   2) Contatos adicionais do doador (Instagram, Facebook, Telegram...)
--   3) Foto de perfil do doador
--   4) Comentários nos perfis públicos das ONGs
--
-- Execute depois de: conectando_solidariedade.sql, migration_quero_ajudar.sql
-- e migration_melhorias_ong.sql. Não apaga dados existentes.
--
-- Observação sobre o nome do banco: os arquivos de migração anteriores
-- usam nomes diferentes (`USE conectando_solidariedade;` e
-- `USE conectando;`), mas `config/database.php` sempre conectou em
-- `conectando`. Este arquivo usa `conectando` para bater com a conexão
-- real da aplicação. Ajuste a linha abaixo se o seu banco tiver outro nome.
-- =====================================================================

USE conectando;

-- ---------------------------------------------------------------------
-- 1) METAS DE CAMPANHA (1:N com tb_campanha)
--    Permite que uma campanha tenha várias metas simultâneas: dinheiro,
--    cestas básicas, cobertores, kg de alimentos, litros de leite, etc.
--    tb_campanha.meta/arrecadado continuam existindo (usados nas telas
--    de listagem já existentes) e ficam sincronizados com a meta do
--    tipo "dinheiro" sempre que ela é criada/atualizada.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_meta_campanha (
    cd_meta                 INT AUTO_INCREMENT PRIMARY KEY,
    cd_campanha              INT NOT NULL,
    nome_meta                VARCHAR(100) NOT NULL,
    tipo_meta                ENUM('dinheiro','quantidade') NOT NULL DEFAULT 'quantidade',
    unidade_meta              VARCHAR(30) DEFAULT NULL COMMENT 'Ex: cestas básicas, cobertores, kg, litros, unidades (vazio quando tipo_meta=dinheiro)',
    valor_necessario           DECIMAL(10,2) DEFAULT NULL COMMENT 'Usado quando tipo_meta=dinheiro',
    valor_atual                 DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantidade_necessaria         INT DEFAULT NULL COMMENT 'Usado quando tipo_meta=quantidade',
    quantidade_atual               INT NOT NULL DEFAULT 0,
    dt_criacao                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dt_atualizacao                   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_meta_campanha FOREIGN KEY (cd_campanha)
        REFERENCES tb_campanha(cd_campanha) ON DELETE CASCADE,
    INDEX idx_meta_campanha (cd_campanha)
) ENGINE=InnoDB;

-- migra a meta financeira que já existia diretamente em tb_campanha
-- para uma linha em tb_meta_campanha (só roda se ainda não existir)
INSERT INTO tb_meta_campanha (cd_campanha, nome_meta, tipo_meta, valor_necessario, valor_atual)
SELECT c.cd_campanha, 'Dinheiro', 'dinheiro', c.meta, c.arrecadado
FROM tb_campanha c
WHERE NOT EXISTS (
    SELECT 1 FROM tb_meta_campanha m WHERE m.cd_campanha = c.cd_campanha AND m.tipo_meta = 'dinheiro'
);

-- ---------------------------------------------------------------------
-- 2) CONTATOS DO DOADOR (1:N com tb_usuario)
--    O WhatsApp/telefone principal continua em tb_usuario.telefone.
--    Aqui ficam os contatos adicionais e opcionais.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_contato_doador (
    cd_contato              INT AUTO_INCREMENT PRIMARY KEY,
    cd_usuario                INT NOT NULL,
    tipo_contato               ENUM('whatsapp','instagram','facebook','email','telegram','site','linkedin','outro') NOT NULL,
    valor_contato                VARCHAR(150) NOT NULL,
    dt_criacao                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dt_atualizacao                   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_contato_usuario FOREIGN KEY (cd_usuario)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE,
    UNIQUE KEY uq_contato_usuario_tipo (cd_usuario, tipo_contato)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) FOTO DE PERFIL DO DOADOR
--    (a ONG já possui `foto_perfil` em tb_perfil_ong desde a migração
--    migration_melhorias_ong.sql; aqui adicionamos o equivalente para
--    o doador, guardado em tb_usuario)
-- ---------------------------------------------------------------------
SET @coluna_existe := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_usuario' AND COLUMN_NAME = 'caminho_foto_perfil'
);
SET @sql_add_foto := IF(@coluna_existe = 0,
    'ALTER TABLE tb_usuario ADD COLUMN caminho_foto_perfil VARCHAR(255) DEFAULT NULL AFTER cpf_usuario',
    'SELECT 1'
);
PREPARE stmt_add_foto FROM @sql_add_foto;
EXECUTE stmt_add_foto;
DEALLOCATE PREPARE stmt_add_foto;

-- ---------------------------------------------------------------------
-- 4) BIO/DESCRIÇÃO CURTA DO DOADOR (exibida no perfil público)
-- ---------------------------------------------------------------------
SET @coluna_existe := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_usuario' AND COLUMN_NAME = 'bio_doador'
);
SET @sql_add_bio := IF(@coluna_existe = 0,
    'ALTER TABLE tb_usuario ADD COLUMN bio_doador VARCHAR(280) DEFAULT NULL AFTER caminho_foto_perfil',
    'SELECT 1'
);
PREPARE stmt_add_bio FROM @sql_add_bio;
EXECUTE stmt_add_bio;
DEALLOCATE PREPARE stmt_add_bio;

-- ---------------------------------------------------------------------
-- 5) COMENTÁRIOS NOS PERFIS DAS ONGs (1:N com tb_perfil_ong e tb_usuario)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_comentario_ong (
    cd_comentario            INT AUTO_INCREMENT PRIMARY KEY,
    cd_ong                     INT NOT NULL,
    cd_usuario                   INT NOT NULL,
    comentario                     VARCHAR(1000) NOT NULL,
    dt_criacao                       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dt_atualizacao                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_comentario_ong FOREIGN KEY (cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE,
    CONSTRAINT fk_comentario_usuario FOREIGN KEY (cd_usuario)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE,
    UNIQUE KEY uq_comentario_ong_usuario (cd_ong, cd_usuario) COMMENT 'um comentário por doador por ONG',
    INDEX idx_comentario_ong (cd_ong, dt_criacao)
) ENGINE=InnoDB;

-- garante a restrição acima mesmo se a tabela já existia (de uma execução
-- anterior desta migração) sem essa chave única
SET @indice_existe := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_comentario_ong' AND INDEX_NAME = 'uq_comentario_ong_usuario'
);
SET @sql_add_uq := IF(@indice_existe = 0,
    'ALTER TABLE tb_comentario_ong ADD UNIQUE KEY uq_comentario_ong_usuario (cd_ong, cd_usuario)',
    'SELECT 1'
);
PREPARE stmt_add_uq FROM @sql_add_uq;
EXECUTE stmt_add_uq;
DEALLOCATE PREPARE stmt_add_uq;
