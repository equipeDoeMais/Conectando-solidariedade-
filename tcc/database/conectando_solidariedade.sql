-- =====================================================================
-- Conectando Solidariedade - Banco de Dados
-- Baseado no Diagrama Entidade-Relacionamento (DER) fornecido no TCC
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS conectando
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE conectando;

-- ---------------------------------------------------------------------
-- tb_usuario  -> conta de acesso (doador, ong ou admin)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_usuario;
CREATE TABLE tb_usuario (
    cd_usuario      INT AUTO_INCREMENT PRIMARY KEY,
    nm_usuario      VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    senha           VARCHAR(100) NOT NULL,
    tipo_usuario    ENUM('doador','ong','admin') NOT NULL DEFAULT 'doador',
    status_conta    ENUM('ativo','inativo','bloqueado') NOT NULL DEFAULT 'ativo',
    dt_cadastro     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    telefone        CHAR(11)  DEFAULT NULL,
    nr_residencia   INT       DEFAULT NULL,
    cep_residencia  CHAR(8)   DEFAULT NULL,
    cpf_usuario     CHAR(11)  DEFAULT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_perfil_ong -> dados institucionais da ONG (1:1 com um tb_usuario)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_perfil_ong;
CREATE TABLE tb_perfil_ong (
    cd_ong                  INT AUTO_INCREMENT PRIMARY KEY,
    nm_ong                  VARCHAR(45)  NOT NULL,
    nr_telefone             CHAR(11)     DEFAULT NULL,
    nr_endereco             INT          DEFAULT NULL,
    cep_endereco            CHAR(8)      DEFAULT NULL,
    categoria_atuacao       VARCHAR(45)  DEFAULT NULL,
    cnpj_ong                CHAR(18)     NOT NULL UNIQUE,
    st_validacao            ENUM('pendente','aprovado','reprovado') NOT NULL DEFAULT 'pendente',
    tb_usuario_cd_usuario   INT NOT NULL,
    CONSTRAINT fk_ong_usuario FOREIGN KEY (tb_usuario_cd_usuario)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_campanha -> campanhas de arrecadação criadas pela ONG
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_campanha;
CREATE TABLE tb_campanha (
    cd_campanha             INT AUTO_INCREMENT PRIMARY KEY,
    titulo                  VARCHAR(100) NOT NULL,
    descricao                TEXT,
    meta                     DECIMAL(10,2) NOT NULL,
    arrecadado               DECIMAL(10,2) NOT NULL DEFAULT 0,
    status                   ENUM('ativa','concluida','cancelada') NOT NULL DEFAULT 'ativa',
    dt_criacao                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tb_perfil_ong_cd_ong      INT NOT NULL,
    CONSTRAINT fk_campanha_ong FOREIGN KEY (tb_perfil_ong_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_estoque -> itens em estoque doados em espécie para a ONG
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_estoque;
CREATE TABLE tb_estoque (
    cd_item                  INT AUTO_INCREMENT PRIMARY KEY,
    nome_item                VARCHAR(100) NOT NULL,
    quantidade                INT NOT NULL DEFAULT 0,
    validade                  DATE DEFAULT NULL,
    tb_perfil_ong_cd_ong       INT NOT NULL,
    CONSTRAINT fk_estoque_ong FOREIGN KEY (tb_perfil_ong_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_doacao -> doações feitas por um usuário (doador) para uma ONG
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_doacao;
CREATE TABLE tb_doacao (
    cd_doacao                        INT AUTO_INCREMENT PRIMARY KEY,
    fk_usuario_doador                INT NOT NULL,
    tipo_doacao                      ENUM('dinheiro','item') NOT NULL DEFAULT 'dinheiro',
    quantidade                       INT DEFAULT NULL,
    valor                            DECIMAL(10,2) DEFAULT NULL,
    data_doacao                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status                           ENUM('pendente','confirmada','cancelada') NOT NULL DEFAULT 'pendente',
    cd_campanha                      INT DEFAULT NULL,
    tb_estoque_cd_item               INT DEFAULT NULL,
    tb_estoque_tb_perfil_ong_cd_ong  INT NOT NULL,
    CONSTRAINT fk_doacao_usuario FOREIGN KEY (fk_usuario_doador)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_doacao_item FOREIGN KEY (tb_estoque_cd_item)
        REFERENCES tb_estoque(cd_item) ON DELETE SET NULL,
    CONSTRAINT fk_doacao_ong FOREIGN KEY (tb_estoque_tb_perfil_ong_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE,
    CONSTRAINT fk_doacao_campanha FOREIGN KEY (cd_campanha)
        REFERENCES tb_campanha(cd_campanha) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_assistido -> pessoas/famílias assistidas pela ONG
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_assistido;
CREATE TABLE tb_assistido (
    cd_assistido              INT AUTO_INCREMENT PRIMARY KEY,
    nm_usuario                VARCHAR(100) NOT NULL,
    dt_cadastro                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    telefone                   CHAR(11) DEFAULT NULL,
    nr_residencia              INT DEFAULT NULL,
    cep_residencia             CHAR(8) DEFAULT NULL,
    cpf_usuario                CHAR(11) DEFAULT NULL,
    referencia                 VARCHAR(150) DEFAULT NULL,
    rend_familiar               DECIMAL(7,2) DEFAULT NULL,
    qt_moradores                 INT DEFAULT NULL,
    ds_necessidade                TEXT,
    id_prioridade                 ENUM('baixa','media','alta') NOT NULL DEFAULT 'media',
    tb_perfil_ong_cd_ong           INT NOT NULL,
    st_assistido                   BIT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_assistido_ong FOREIGN KEY (tb_perfil_ong_cd_ong)
        REFERENCES tb_perfil_ong(cd_ong) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_entrega -> entrega de um item de estoque a um assistido
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_entrega;
CREATE TABLE tb_entrega (
    cd_entrega                   INT AUTO_INCREMENT PRIMARY KEY,
    data_entrega                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmado                    TINYINT(1) NOT NULL DEFAULT 0,
    observacao                    TEXT,
    tb_estoque_cd_item             INT NOT NULL,
    tb_assistido_cd_assistido       INT NOT NULL,
    CONSTRAINT fk_entrega_item FOREIGN KEY (tb_estoque_cd_item)
        REFERENCES tb_estoque(cd_item) ON DELETE CASCADE,
    CONSTRAINT fk_entrega_assistido FOREIGN KEY (tb_assistido_cd_assistido)
        REFERENCES tb_assistido(cd_assistido) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_documento -> documentos enviados referentes a um assistido
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_documento;
CREATE TABLE tb_documento (
    cd_documento                INT AUTO_INCREMENT PRIMARY KEY,
    tipo_documento               ENUM('rg','cpf','comprovante_residencia','comprovante_renda','outro') NOT NULL DEFAULT 'outro',
    arquivo                       VARCHAR(255) DEFAULT NULL,
    status                        ENUM('pendente','aprovado','reprovado') NOT NULL DEFAULT 'pendente',
    dt_envio                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tb_assistido_cd_assistido      INT NOT NULL,
    CONSTRAINT fk_documento_assistido FOREIGN KEY (tb_assistido_cd_assistido)
        REFERENCES tb_assistido(cd_assistido) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tb_denuncia -> denúncias entre usuários da plataforma
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tb_denuncia;
CREATE TABLE tb_denuncia (
    cd_denuncia                    INT AUTO_INCREMENT PRIMARY KEY,
    descricao                       TEXT NOT NULL,
    status                          ENUM('aberta','em_analise','resolvida') NOT NULL DEFAULT 'aberta',
    dt_denuncia                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fk_cd_usuario_denunciante        INT NOT NULL,
    fk_cd_usuario_denunciado         INT NOT NULL,
    CONSTRAINT fk_denuncia_denunciante FOREIGN KEY (fk_cd_usuario_denunciante)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_denuncia_denunciado FOREIGN KEY (fk_cd_usuario_denunciado)
        REFERENCES tb_usuario(cd_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- DADOS DE EXEMPLO (opcional, ajuda a visualizar o site já funcionando)
-- Senha de todos os usuários de exemplo: "123456"
-- =====================================================================

INSERT INTO tb_usuario (nm_usuario, email, senha, tipo_usuario, telefone, nr_residencia, cep_residencia, cpf_usuario) VALUES
('Administrador', 'admin@conectandosolidariedade.com', '$2y$10$nOx8mfBiYS4lNEywEuzR0umkrFMCIappZxCPIBj4631lfkuQxmVC6', 'admin', '11900000000', 1, '00000000', NULL),
('Instituto Mãos Solidárias', 'contato@maossolidarias.org', '$2y$10$nOx8mfBiYS4lNEywEuzR0umkrFMCIappZxCPIBj4631lfkuQxmVC6', 'ong', '11988887777', 120, '01001000', NULL),
('Casa do Bem', 'contato@casadobem.org', '$2y$10$nOx8mfBiYS4lNEywEuzR0umkrFMCIappZxCPIBj4631lfkuQxmVC6', 'ong', '11977776666', 45, '02002000', NULL),
('Carlos Silva', 'carlos.silva@email.com', '$2y$10$nOx8mfBiYS4lNEywEuzR0umkrFMCIappZxCPIBj4631lfkuQxmVC6', 'doador', '11966665555', 200, '03003000', '11122233344'),
('Ana Maria', 'ana.maria@email.com', '$2y$10$nOx8mfBiYS4lNEywEuzR0umkrFMCIappZxCPIBj4631lfkuQxmVC6', 'doador', '11955554444', 12, '04004000', '55566677788');

INSERT INTO tb_perfil_ong (nm_ong, nr_telefone, nr_endereco, cep_endereco, categoria_atuacao, cnpj_ong, st_validacao, tb_usuario_cd_usuario) VALUES
('Instituto Mãos Solidárias', '11988887777', 120, '01001000', 'Combate à fome', '11.111.111/0001-11', 'aprovado', 2),
('Casa do Bem', '11977776666', 45, '02002000', 'Assistência social', '22.222.222/0001-22', 'aprovado', 3);

INSERT INTO tb_campanha (titulo, descricao, meta, arrecadado, status, tb_perfil_ong_cd_ong) VALUES
('Arrecadação de Alimentos de Inverno', 'Ajude famílias em situação de vulnerabilidade a passar o inverno com cestas básicas completas.', 5000.00, 1200.00, 'ativa', 1),
('Cobertores para Todos', 'Campanha para arrecadar cobertores e agasalhos para pessoas em situação de rua.', 3000.00, 450.00, 'ativa', 1),
('Reforma do Abrigo Casa do Bem', 'Recursos para reformar o telhado e a estrutura elétrica do abrigo.', 8000.00, 2600.00, 'ativa', 2);

INSERT INTO tb_estoque (nome_item, quantidade, validade, tb_perfil_ong_cd_ong) VALUES
('Cestas Básicas', 45, NULL, 1),
('Leite Integral (litros)', 120, '2026-12-01', 1),
('Cobertores', 30, NULL, 1),
('Roupas de Inverno', 80, NULL, 2);

INSERT INTO tb_assistido (nm_usuario, telefone, nr_residencia, cep_residencia, cpf_usuario, referencia, rend_familiar, qt_moradores, ds_necessidade, id_prioridade, tb_perfil_ong_cd_ong) VALUES
('Família Souza Ramos', '11933332222', 88, '01050000', '99988877766', 'Próximo à padaria Pão Dourado', 1200.00, 4, 'Necessita de alimentos e agasalhos.', 'alta', 1),
('Maria das Dores', '11922221111', 15, '01060000', '88877766655', 'Casa amarela ao lado do mercado', 800.00, 1, 'Necessita de cesta básica mensal.', 'media', 1);

INSERT INTO tb_doacao (fk_usuario_doador, tipo_doacao, quantidade, valor, status, cd_campanha, tb_estoque_tb_perfil_ong_cd_ong) VALUES
(4, 'dinheiro', NULL, 150.00, 'confirmada', 1, 1),
(5, 'item', 10, NULL, 'pendente', 2, 1);
