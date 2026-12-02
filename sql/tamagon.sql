SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0;

DROP TABLE IF EXISTS `criatura_habilidades`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `criatura_habilidades` (
  `id_criatura` int unsigned NOT NULL,
  `id_habilidade` int unsigned NOT NULL,
  `desbloqueada_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_criatura`,`id_habilidade`),
  KEY `ix_ch_habilidade` (`id_habilidade`),
  CONSTRAINT `fk_ch_criatura` FOREIGN KEY (`id_criatura`) REFERENCES `criaturas` (`id_criatura`) ON DELETE CASCADE,
  CONSTRAINT `fk_ch_habilidade` FOREIGN KEY (`id_habilidade`) REFERENCES `habilidades` (`id_habilidade`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `criatura_habilidades` WRITE;
ALTER TABLE `criatura_habilidades` DISABLE KEYS;
ALTER TABLE `criatura_habilidades` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `criaturas`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `criaturas` (
  `id_criatura` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int unsigned NOT NULL,
  `id_especie` int unsigned NOT NULL,
  `apelido` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nivel` tinyint unsigned NOT NULL DEFAULT '1',
  `xp` int unsigned NOT NULL DEFAULT '0',
  `pontos` tinyint unsigned NOT NULL DEFAULT '0',
  `fome` tinyint unsigned NOT NULL DEFAULT '100',
  `energia` tinyint unsigned NOT NULL DEFAULT '100',
  `buff_ataque` decimal(3,2) NOT NULL DEFAULT '0.00',
  `no_time` tinyint(1) NOT NULL DEFAULT '0',
  `ordem_time` tinyint unsigned NOT NULL DEFAULT '0',
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_criatura`),
  KEY `ix_criaturas_usuario` (`id_usuario`,`no_time`,`ordem_time`),
  KEY `ix_criaturas_especie` (`id_especie`),
  CONSTRAINT `fk_criaturas_especie` FOREIGN KEY (`id_especie`) REFERENCES `especies` (`id_especie`),
  CONSTRAINT `fk_criaturas_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `criaturas` WRITE;
ALTER TABLE `criaturas` DISABLE KEYS;
ALTER TABLE `criaturas` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `especies`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `especies` (
  `id_especie` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(400) COLLATE utf8mb4_unicode_ci NOT NULL,
  `papel` enum('burst','tank','suporte','assassino','controle') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cor` char(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagem` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vida_base` smallint unsigned NOT NULL,
  `ataque_base` smallint unsigned NOT NULL,
  `velocidade_base` smallint unsigned NOT NULL,
  `preco_adocao` int unsigned NOT NULL DEFAULT '60',
  `combo_nome` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `combo_descricao` varchar(240) COLLATE utf8mb4_unicode_ci NOT NULL,
  `combo_gatilho` enum('aliado_agiu','alvo_ferido') COLLATE utf8mb4_unicode_ci NOT NULL,
  `combo_parceiro` int unsigned DEFAULT NULL,
  `combo_tipo` enum('area','amplifica') COLLATE utf8mb4_unicode_ci NOT NULL,
  `combo_mult` decimal(4,2) NOT NULL,
  `forma1_nome` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `forma1_slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `forma2_nome` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `forma2_slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_especie`),
  UNIQUE KEY `uq_especies_slug` (`slug`),
  KEY `ix_especies_parceiro` (`combo_parceiro`),
  CONSTRAINT `fk_especies_parceiro` FOREIGN KEY (`combo_parceiro`) REFERENCES `especies` (`id_especie`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `especies` WRITE;
ALTER TABLE `especies` DISABLE KEYS;
INSERT INTO `especies` VALUES (1,'Voltuga','voltuga','Tartaruguinha com um raio na cabeça. Lenta, carregada de estática e muito difícil de derrubar.','tank','#3FB8AF','assets/img/criaturas/voltuga.png',80,9,4,60,'Casco Carregado','Se o Macaquito agiu antes neste turno, o escudo do Casco Elétrico fica bem maior.','aliado_agiu',2,'amplifica',1.60,'Tartaruga do Tempo','tempo','Tartaruga Trovão','trovao'),(2,'Macaquito','macaquito','Macaquinho comum, rápido e brincalhão. Arremessa o que estiver na mão.','burst','#C98A4B','assets/img/criaturas/macaquito.png',58,12,9,60,'Bananada Geral','Se a Topeta agiu antes neste turno, a Banana Arremessada acerta todos os inimigos.','aliado_agiu',3,'area',0.60,'Macaco de Grama','grama','Macaco de Pedra','pedra'),(3,'Topeta','topeta','Foca de topete caprichado. Espera o momento certo e termina o serviço.','assassino','#8FB3D9','assets/img/criaturas/topeta.png',62,11,7,60,'Maré Alta','Se o alvo já foi ferido neste turno, o Jato d\'Água causa muito mais dano.','alvo_ferido',NULL,'amplifica',1.70,'Mini Baleia','baleia','Foca Voadora','voadora'),(4,'Patocó','patoco','Pato gordinho com uma espiral na testa. Deixa qualquer um tonto.','controle','#F2C94C','assets/img/criaturas/patoco.png',55,13,6,60,'Espiral Dupla','Se a Topeta agiu antes neste turno, a Espiral Hipnótica atinge todos os inimigos.','aliado_agiu',3,'area',0.60,'Pato Psíquico','psiquico','Pato Coral','coral');
ALTER TABLE `especies` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `habilidades`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `habilidades` (
  `id_habilidade` int unsigned NOT NULL AUTO_INCREMENT,
  `id_especie` int unsigned NOT NULL,
  `nome` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(240) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ramo` tinyint unsigned NOT NULL,
  `tier` tinyint unsigned NOT NULL,
  `custo_pontos` tinyint unsigned NOT NULL DEFAULT '1',
  `id_requisito` int unsigned DEFAULT NULL,
  `tipo` enum('ativa','passiva','combo') COLLATE utf8mb4_unicode_ci NOT NULL,
  `efeito` enum('dano','cura','escudo','provocar','veneno') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alvo` enum('inimigo','todos_inimigos','aliado','todos_aliados','si') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor` decimal(5,2) NOT NULL DEFAULT '0.00',
  `recarga` tinyint unsigned NOT NULL DEFAULT '0',
  `stat` enum('vida','ataque','velocidade') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_habilidade`),
  KEY `ix_habilidades_especie` (`id_especie`),
  KEY `fk_habilidades_req` (`id_requisito`),
  CONSTRAINT `fk_habilidades_especie` FOREIGN KEY (`id_especie`) REFERENCES `especies` (`id_especie`) ON DELETE CASCADE,
  CONSTRAINT `fk_habilidades_req` FOREIGN KEY (`id_requisito`) REFERENCES `habilidades` (`id_habilidade`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `habilidades` WRITE;
ALTER TABLE `habilidades` DISABLE KEYS;
INSERT INTO `habilidades` VALUES (1,1,'Casco Elétrico','Atrai os ataques por 2 turnos e ganha escudo.',0,0,0,NULL,'ativa','provocar','si',3.00,1,NULL),(2,1,'Relógio Interno','Evolui para Tartaruga do Tempo. Velocidade +60%.',1,1,1,1,'passiva',NULL,NULL,0.60,0,'velocidade'),(3,1,'Rebobinar','Volta o tempo de um aliado e cura a vida dele.',1,2,1,2,'ativa','cura','aliado',1.80,2,NULL),(4,1,'Ampulheta','Combo da espécie fica mais forte.',1,3,2,3,'combo',NULL,NULL,0.30,0,NULL),(5,1,'Alta Voltagem','Evolui para Tartaruga Trovão. Ataque +40%.',2,1,1,1,'passiva',NULL,NULL,0.40,0,'ataque'),(6,1,'Tempestade','Raios em todos os inimigos.',2,2,1,5,'ativa','dano','todos_inimigos',0.90,2,NULL),(7,1,'Para-raios','Combo da espécie fica mais forte.',2,3,2,6,'combo',NULL,NULL,0.30,0,NULL),(8,2,'Banana Arremessada','Dano forte em um inimigo.',0,0,0,NULL,'ativa','dano','inimigo',1.50,1,NULL),(9,2,'Fotossíntese','Evolui para Macaco de Grama. Vida +20%.',1,1,1,8,'passiva',NULL,NULL,0.20,0,'vida'),(10,2,'Brotar','Cura um aliado.',1,2,1,9,'ativa','cura','aliado',1.50,2,NULL),(11,2,'Cipó','Combo da espécie fica mais forte.',1,3,2,10,'combo',NULL,NULL,0.25,0,NULL),(12,2,'Pele de Pedra','Evolui para Macaco de Pedra. Vida +35%.',2,1,1,8,'passiva',NULL,NULL,0.35,0,'vida'),(13,2,'Muralha de Pedra','Dá escudo a um aliado.',2,2,1,12,'ativa','escudo','aliado',2.20,2,NULL),(14,2,'Avalanche','Combo da espécie fica mais forte.',2,3,2,13,'combo',NULL,NULL,0.25,0,NULL),(15,3,'Jato d\'Água','Dano forte em um inimigo.',0,0,0,NULL,'ativa','dano','inimigo',1.40,1,NULL),(16,3,'Barriga Cheia','Evolui para Mini Baleia. Vida +40%.',1,1,1,15,'passiva',NULL,NULL,0.40,0,'vida'),(17,3,'Onda','Dano em todos os inimigos.',1,2,1,16,'ativa','dano','todos_inimigos',0.80,2,NULL),(18,3,'Correnteza','Combo da espécie fica mais forte.',1,3,2,17,'combo',NULL,NULL,0.30,0,NULL),(19,3,'Asas de Espuma','Evolui para Foca Voadora. Velocidade +45%.',2,1,1,15,'passiva',NULL,NULL,0.45,0,'velocidade'),(20,3,'Mergulho','Dano muito forte em um inimigo.',2,2,1,19,'ativa','dano','inimigo',2.10,2,NULL),(21,3,'Rasante','Combo da espécie fica mais forte.',2,3,2,20,'combo',NULL,NULL,0.30,0,NULL),(22,4,'Espiral Hipnótica','Deixa um inimigo tonto (dano por 3 turnos).',0,0,0,NULL,'ativa','veneno','inimigo',0.60,1,NULL),(23,4,'Mente Aberta','Evolui para Pato Psíquico. Ataque +30%.',1,1,1,22,'passiva',NULL,NULL,0.30,0,'ataque'),(24,4,'Onda Mental','Dano muito forte em um inimigo.',1,2,1,23,'ativa','dano','inimigo',2.00,2,NULL),(25,4,'Terceiro Olho','Combo da espécie fica mais forte.',1,3,2,24,'combo',NULL,NULL,0.25,0,NULL),(26,4,'Recife','Evolui para Pato Coral. Vida +25%.',2,1,1,22,'passiva',NULL,NULL,0.25,0,'vida'),(27,4,'Barreira de Coral','Dá escudo a um aliado.',2,2,1,26,'ativa','escudo','aliado',2.40,2,NULL),(28,4,'Maré de Coral','Combo da espécie fica mais forte.',2,3,2,27,'combo',NULL,NULL,0.25,0,NULL);
ALTER TABLE `habilidades` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `itens`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `itens` (
  `id_item` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(240) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('comida','descanso') COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `efeito_fome` tinyint unsigned NOT NULL DEFAULT '0',
  `efeito_energia` tinyint unsigned NOT NULL DEFAULT '0',
  `buff_ataque` decimal(3,2) NOT NULL DEFAULT '0.00',
  `preco` int unsigned NOT NULL,
  PRIMARY KEY (`id_item`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `itens` WRITE;
ALTER TABLE `itens` DISABLE KEYS;
INSERT INTO `itens` VALUES (1,'Biscoito','Lanche simples. Mata a fome sem frescura.','comida','🍪',25,0,0.00,8),(2,'Fruta Brilhante','Doce e leve. Dá um gás de ataque na próxima arena.','comida','🍎',35,10,0.05,14),(3,'Banquete','Refeição completa. Fome lá em cima e ataque reforçado na próxima arena.','comida','🍲',60,0,0.10,22),(4,'Soneca','Cochilo rápido que devolve um pouco de energia.','descanso','💤',0,30,0.00,10),(5,'Chá Calmante','Relaxa e alimenta um pouquinho.','descanso','🍵',10,45,0.00,15),(6,'Cama Macia','Noite inteira de sono. Energia quase cheia.','descanso','🛏️',0,70,0.00,24);
ALTER TABLE `itens` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `logs`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `logs` (
  `id_log` int unsigned NOT NULL AUTO_INCREMENT,
  `linha` varchar(600) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `logs` WRITE;
ALTER TABLE `logs` DISABLE KEYS;
ALTER TABLE `logs` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `mensagens`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `mensagens` (
  `id_mensagem` int unsigned NOT NULL AUTO_INCREMENT,
  `id_criatura` int unsigned NOT NULL,
  `autor` enum('dono','criatura') COLLATE utf8mb4_unicode_ci NOT NULL,
  `texto` varchar(600) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fonte` enum('gemini','local') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mensagem`),
  KEY `ix_mensagens_criatura` (`id_criatura`,`id_mensagem`),
  CONSTRAINT `fk_mensagens_criatura` FOREIGN KEY (`id_criatura`) REFERENCES `criaturas` (`id_criatura`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `mensagens` WRITE;
ALTER TABLE `mensagens` DISABLE KEYS;
ALTER TABLE `mensagens` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `pedido_itens`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `pedido_itens` (
  `id_pedido` int unsigned NOT NULL,
  `id_item` int unsigned NOT NULL,
  `quantidade` smallint unsigned NOT NULL,
  `usada` smallint unsigned NOT NULL DEFAULT '0',
  `preco_unit` int unsigned NOT NULL,
  PRIMARY KEY (`id_pedido`,`id_item`),
  KEY `ix_pi_item` (`id_item`),
  CONSTRAINT `fk_pi_item` FOREIGN KEY (`id_item`) REFERENCES `itens` (`id_item`),
  CONSTRAINT `fk_pi_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `pedido_itens` WRITE;
ALTER TABLE `pedido_itens` DISABLE KEYS;
ALTER TABLE `pedido_itens` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `pedidos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `pedidos` (
  `id_pedido` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int unsigned NOT NULL,
  `status` enum('aberto','pago') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberto',
  `total` int unsigned NOT NULL DEFAULT '0',
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pago_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pedido`),
  KEY `ix_pedidos_usuario` (`id_usuario`,`status`),
  CONSTRAINT `fk_pedidos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `pedidos` WRITE;
ALTER TABLE `pedidos` DISABLE KEYS;
ALTER TABLE `pedidos` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `sessoes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `sessoes` (
  `id_sessao` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dados` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `atualizada_em` int unsigned NOT NULL,
  PRIMARY KEY (`id_sessao`),
  KEY `ix_sessoes_atualizada` (`atualizada_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `sessoes` WRITE;
ALTER TABLE `sessoes` DISABLE KEYS;
ALTER TABLE `sessoes` ENABLE KEYS;
UNLOCK TABLES;

DROP TABLE IF EXISTS `usuarios`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `usuarios` (
  `id_usuario` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `senha_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_dados` mediumblob,
  `foto_tipo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `papel` enum('jogador','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jogador',
  `moedas` int unsigned NOT NULL DEFAULT '0',
  `arena_max` tinyint unsigned NOT NULL DEFAULT '0',
  `codigo_time` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reset_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_expira` datetime DEFAULT NULL,
  `tentativas` tinyint unsigned NOT NULL DEFAULT '0',
  `bloqueado_ate` datetime DEFAULT NULL,
  `aceitou_termos_em` datetime NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  UNIQUE KEY `uq_usuarios_codigo` (`codigo_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

LOCK TABLES `usuarios` WRITE;
ALTER TABLE `usuarios` DISABLE KEYS;
ALTER TABLE `usuarios` ENABLE KEYS;
UNLOCK TABLES;
SET TIME_ZONE=@OLD_TIME_ZONE;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
SET SQL_NOTES=@OLD_SQL_NOTES;

