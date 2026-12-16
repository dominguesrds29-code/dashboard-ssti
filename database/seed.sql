USE `dashboard_ssti`;

INSERT INTO `tasks` (`title`, `description`, `status`, `priority`, `assignee`, `due_date`) VALUES
('Substituição de Switch Core - Sala Técnica', 'Migrar portas críticas da VLAN de operação para o novo switch gerenciável e validar redundância.', 'em_andamento', 'urgente', '2S Oliveira', DATE_ADD(CURDATE(), INTERVAL 2 DAY)),
('Atualização de Antivírus nas Estações ADM', 'Verificar estações que não reportaram ao console nos últimos 7 dias e forçar atualização de assinaturas.', 'pendente', 'alta', '3S Santos', DATE_ADD(CURDATE(), INTERVAL 4 DAY)),
('Manutenção Preventiva Impressora Multifuncional', 'Limpeza de roletes e verificação de cilindro na impressora do protocolo/secretaria.', 'aguardando', 'media', 'CB Ferreira', DATE_ADD(CURDATE(), INTERVAL 5 DAY)),
('Revisão de Backup Semanal NAS', 'Conferir logs de integridade do backup incremental e testar restauração de amostra.', 'concluida', 'baixa', '3S Almeida', CURDATE());

INSERT INTO `task_events` (`task_id`, `author`, `event_text`, `created_at`) VALUES
(1, '2S Oliveira', 'Switch novo configurado em bancada com as VLANs 10, 20 e 99.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, '3S Santos', 'Cabos patch cord Cat6A etiquetados e separados para a janela de manutenção.', DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(1, '2S Oliveira', 'Janela de corte alinhada com a Chefia para amanhã às 13h30.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, '3S Santos', 'Levantadas 6 estações offline no console central.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'CB Ferreira', 'Aguardando chegada do kit de manutenção solicitado ao almoxarifado.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, '3S Almeida', 'Backup verificado sem erros. Hash de integridade validado.', DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT INTO `contacts` (`name`, `sector`, `extension`, `phone`, `notes`, `is_favorite`) VALUES
('Sala Técnica SSTI (Balcão)', 'SSTI', '4100', '(48) 3229-4100', 'Atendimento interno e chamados urgentes', 1),
('Chefe da SSTI', 'SSTI', '4101', '(48) 99100-0101', 'Sobreaviso e aprovações', 1),
('Sala de Equipamentos / Rack', 'Infraestrutura', '4105', '', 'Telefone interno do rack principal', 0),
('Secretaria / Protocolo DTCEA-SJ', 'Administração', '4010', '(48) 3229-4010', 'Documentos e despachos', 0),
('Sala de Operações (TORRE / APP)', 'Operações', '4200', '(48) 3229-4200', 'Prioridade máxima em falhas de link/rede', 1),
('Suporte Regional TI (CINDACTA II)', 'Externo', '0800-41', '(41) 3251-5000', 'Abertura de chamado nível 2/3', 1),
('Operadora Link Principal', 'Externo', '', '0800-770-1234', 'Contrato #DTCEA-SJ-01 - Informar circuito 99482', 0);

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
