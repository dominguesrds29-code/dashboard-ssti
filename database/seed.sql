USE `dashboard_ssti`;

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `assignee`, `due_date`) VALUES
('Substituição de Switch Core - Sala Técnica', 'Migrar portas críticas da VLAN de operação para o novo switch gerenciável e validar redundância.', 'em_andamento', 'urgente', '2S Oliveira', DATE_ADD(CURDATE(), INTERVAL 2 DAY));
SET @task1 = LAST_INSERT_ID();

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `assignee`, `due_date`) VALUES
('Atualização de Antivírus nas Estações ADM', 'Verificar estações que não reportaram ao console nos últimos 7 dias e forçar atualização de assinaturas.', 'pendente', 'alta', '3S Santos', DATE_ADD(CURDATE(), INTERVAL 4 DAY));
SET @task2 = LAST_INSERT_ID();

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `assignee`, `due_date`) VALUES
('Manutenção Preventiva Impressora Multifuncional', 'Limpeza de roletes e verificação de cilindro na impressora do protocolo/secretaria.', 'aguardando', 'media', 'CB Ferreira', DATE_ADD(CURDATE(), INTERVAL 5 DAY));
SET @task3 = LAST_INSERT_ID();

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `assignee`, `due_date`) VALUES
('Revisão de Backup Semanal NAS', 'Conferir logs de integridade do backup incremental e testar restauração de amostra.', 'concluida', 'baixa', '3S Almeida', CURDATE());
SET @task4 = LAST_INSERT_ID();

INSERT INTO `task_events` (`task_id`, `author`, `event_text`, `created_at`) VALUES
(@task1, '2S Oliveira', 'Switch novo configurado em bancada com as VLANs 10, 20 e 99.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(@task1, '3S Santos', 'Cabos patch cord Cat6A etiquetados e separados para a janela de manutenção.', DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(@task1, '2S Oliveira', 'Janela de corte alinhada com a Chefia para amanhã às 13h30.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(@task2, '3S Santos', 'Levantadas 6 estações offline no console central.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(@task3, 'CB Ferreira', 'Aguardando chegada do kit de manutenção solicitado ao almoxarifado.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(@task4, '3S Almeida', 'Backup verificado sem erros. Hash de integridade validado.', DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT INTO `contacts` (`name`, `sector`, `extension`, `phone`, `notes`, `is_favorite`) VALUES
-- COMANDO
('CMT DO DTCEA-SJ', 'COMANDO', '6350', NULL, 'Cap Godoy', 1),
('ASSIPACEA', 'COMANDO', '3452', NULL, "1S Erica / 1S Carlos\n1S Kelly Batalha", 0),

-- SEÇÃO ADMINISTRATIVA
('CHEFIA', 'SEÇÃO ADMINISTRATIVA', '4021', NULL, 'Ten Gláudio', 0),
('SEC-SA', 'SEÇÃO ADMINISTRATIVA', '3412', NULL, "SO R/1 Milton\n2S João Paulo\nCB P. Corrêa\nS1 Borbonha\nS2 M. Vieira", 0),
('PERMANÊNCIA', 'SEÇÃO ADMINISTRATIVA', '3415', NULL, '', 0),
('SSIS', 'SEÇÃO ADMINISTRATIVA', '6377', NULL, "CB M Lima\nS2 Luiz Lopes\nS2 Esdras", 0),

-- SEÇÃO OPERACIONAL
('CHEFIA', 'SEÇÃO OPERACIONAL', '3038', NULL, 'Ten Luciano', 0),
('SEC-SO', 'SEÇÃO OPERACIONAL', '3499', NULL, "SO Ingrid / 1S Taís\n2S Marcele Diléo\n2S Ana Pompeo\nS2 Thomaz", 0),
('SIATO', 'SEÇÃO OPERACIONAL', '3413', NULL, "1S Munique\n1S Beatriz\n2S Alessandra", 0),
('EMS-1/CMA-2', 'SEÇÃO OPERACIONAL', '3414', NULL, 'SO Fonteneles', 0),
('PLANO DE VOO DA SALA AIS', 'SEÇÃO OPERACIONAL', '3399', NULL, '', 0),
('SALA AIS', 'SEÇÃO OPERACIONAL', '4017', NULL, 'SO Leite', 0),
('TORRE DE CONTROLE (TWR)', 'SEÇÃO OPERACIONAL', '3411 / 3496 / 4016', NULL, '', 1),

-- SEÇÃO TÉCNICA
('CHEFIA', 'SEÇÃO TÉCNICA', '4021', NULL, 'Ten Gláudio', 0),
('ELETRÔNICA', 'SEÇÃO TÉCNICA', '4019', NULL, "SO Alex / SO Michely\n1S Bianca\n1S Bruno Silva\nS2 Azuma", 0),
('ELETRÔNICA', 'SEÇÃO TÉCNICA', '4018', NULL, "SO Beckmman\n1S Ramos", 0),
('ELÉTRICA', 'SEÇÃO TÉCNICA', '4020', NULL, "1S Nogueira\n2S Alex Ramos\n2S Marrani\n3S Ana Flávia\nS1 Luan", 0),
('SUPRIMENTO', 'SEÇÃO TÉCNICA', '3416', NULL, "2S Mayse\nS1 G.Miranda", 0),
('SSTI', 'SEÇÃO TÉCNICA', "3079\n6378", NULL, "SO Pereira\nSO Domingues\nSO R/1 Claudionor\nS2 G. Cândido", 1),

-- RAMAIS ÚTEIS
('APOIO AO RANCHO', 'RAMAIS ÚTEIS', '3397 / 6098', NULL, '', 0),
('CHEFIA ELÉTRICA DCTA', 'RAMAIS ÚTEIS', '3304', NULL, '', 0),
('CHEFIA GARAGEM GAP-SJ', 'RAMAIS ÚTEIS', '3158 / 3154', NULL, '', 0),
('COMISSARIA RANCHO', 'RAMAIS ÚTEIS', '3107', NULL, '', 0),
('COMISSARIA', 'RAMAIS ÚTEIS', '3107', NULL, '', 0),
('GABINETE DG', 'RAMAIS ÚTEIS', '6685', NULL, '', 0),
('GSD CMT', 'RAMAIS ÚTEIS', '6092', NULL, '', 0),
('GUARDA', 'RAMAIS ÚTEIS', '3030 / 6090', NULL, '', 0),
('HTO', 'RAMAIS ÚTEIS', '4082', NULL, '', 0),
('ODONTO', 'RAMAIS ÚTEIS', '3386', NULL, '', 0),
('OPERAÇÕES', 'RAMAIS ÚTEIS', '3069 / 3040', NULL, '', 0);

INSERT INTO `vacations` (`military_name`, `leave_type`, `start_date`, `end_date`, `notes`) VALUES
('1S Mendes', 'ferias', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), '1º Período (15 dias) - Contato apenas emergência'),
('3S Costa', 'curso', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Curso de Segurança de Redes - CINDACTA II'),
('2S Oliveira', 'ferias', DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 26 DAY), '2º Período (15 dias)'),
('CB Ferreira', 'dispensa', DATE_ADD(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 22 DAY), 'Dispensa como recompensa');

INSERT INTO `notices` (`title`, `content`, `author`, `level`, `pinned`) VALUES
('Janela de Manutenção Rede ADM', 'Amanhã entre 13h30 e 14h15 haverá breve interrupção nos pontos de rede do bloco administrativo para troca do switch.', '2S Oliveira', 'urgente', 1),
('Novo padrão de nomenclatura de chamados', 'Ao registrar eventos nas tarefas, informar sempre o número do patrimônio do equipamento atendido.', 'Chefe SSTI', 'info', 0),
('Auditoria de Contas Inativas', 'Revisar usuários sem logon há mais de 45 dias no Active Directory até sexta-feira.', '3S Santos', 'atencao', 0);

INSERT INTO `quick_links` (`title`, `url`, `category`) VALUES
('Sistema de Chamados (GLPI)', 'http://localhost/glpi', 'Chamados'),
('Webmail Corporativo', 'https://webmail.fab.mil.br', 'Comunicação'),
('Monitoramento Zabbix', 'http://localhost/zabbix', 'Monitoramento'),
('Intranet DTCEA-SJ', 'http://localhost/intranet', 'Institucional'),
('SIGADAER / Documentos', 'https://sigadaer.intraer', 'Administrativo'),
('phpMyAdmin (Local)', 'http://localhost/phpmyadmin', 'Infraestrutura');

INSERT INTO `infra_services` (`name`, `category`, `status`, `details`, `updated_by`) VALUES
('Link Fibra Principal', 'Rede', 'operacional', 'Latência média 6ms - Sem perdas', '2S Oliveira'),
('Link Backup / Redundância', 'Rede', 'operacional', 'Standby ativo e testado', '2S Oliveira'),
('Servidor AD / Arquivos', 'Servidor', 'operacional', 'Uso de disco 64% - Backup em dia', '3S Almeida'),
('Switch Core Bloco ADM', 'Rede', 'atencao', 'Programada substituição para amanhã 13h30', '2S Oliveira'),
('Impressora Secretaria', 'Impressora', 'atencao', 'Aguardando kit de manutenção (funcionando com restrição)', 'CB Ferreira'),
('Wi-Fi Visitantes / Corporativo', 'Rede', 'operacional', 'Todos os APs online', '3S Santos');
