-- Cria o banco de dados se ele não existir e o seleciona para uso.
CREATE DATABASE IF NOT EXISTS `escola_tecnica`;
USE `escola_tecnica`;

-- CASO DÊ ERRO NA CRIAÇÃO REMOVER ESSAS TRÊS PRIMEIRAS LINHAS (ALGUMAS HOSTS NÃO ACEITAM).

-- Limpa as tabelas existentes na ordem correta para evitar erros de chave estrangeira.
DROP TABLE IF EXISTS `escala_provas`;
DROP TABLE IF EXISTS `provas`;
DROP TABLE IF EXISTS `professor_disciplina`;
DROP TABLE IF EXISTS `disciplinas`;
DROP TABLE IF EXISTS `professores`;

-- --------------------------------------------------------

--
-- Estrutura da tabela `professores`
--
CREATE TABLE `professores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(255) NOT NULL,
  `vezes_fiscalizou` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Estrutura da tabela `disciplinas` (simplificada, sem professor)
--
CREATE TABLE `disciplinas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Estrutura da tabela `professor_disciplina` (tabela ponte)
--
CREATE TABLE `professor_disciplina` (
  `id_professor` INT NOT NULL,
  `id_disciplina` INT NOT NULL,
  PRIMARY KEY (`id_professor`, `id_disciplina`),
  FOREIGN KEY (`id_professor`) REFERENCES `professores`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`id_disciplina`) REFERENCES `disciplinas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Estrutura da tabela `provas`
--
CREATE TABLE `provas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_disciplina` INT NOT NULL,
  `id_professor` INT NOT NULL,
  `id_turma` VARCHAR(10) NOT NULL,
  `data_prova` DATE NOT NULL,
  FOREIGN KEY (`id_disciplina`) REFERENCES `disciplinas`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`id_professor`) REFERENCES `professores`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Estrutura da tabela `escala_provas`
--
CREATE TABLE `escala_provas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_turma` VARCHAR(10) NOT NULL,
  `data_prova` DATE NOT NULL,
  `id_professor_fiscal` INT NOT NULL,
  FOREIGN KEY (`id_professor_fiscal`) REFERENCES `professores`(`id`) ON DELETE CASCADE,
  INDEX `idx_data_prova` (`data_prova`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;