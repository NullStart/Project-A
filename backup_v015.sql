-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: localhost    Database: project_demo
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `adventure_state`
--

DROP TABLE IF EXISTS `adventure_state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `adventure_state` (
  `character_id` int NOT NULL,
  `zone_id` int NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'idle',
  `started_at` datetime(3) NOT NULL,
  `last_update_at` datetime(3) NOT NULL,
  `next_encounter_at` datetime(3) DEFAULT NULL,
  `total_kills` bigint NOT NULL DEFAULT '0',
  `total_battles` bigint NOT NULL DEFAULT '0',
  `state_data` json NOT NULL,
  PRIMARY KEY (`character_id`),
  KEY `zone_id` (`zone_id`),
  CONSTRAINT `adventure_state_ibfk_1` FOREIGN KEY (`character_id`) REFERENCES `characters` (`id`),
  CONSTRAINT `adventure_state_ibfk_2` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`),
  CONSTRAINT `adventure_state_chk_1` CHECK ((`status` in (_gbk'idle',_gbk'active',_gbk'dead'))),
  CONSTRAINT `adventure_state_chk_2` CHECK ((`total_kills` >= 0)),
  CONSTRAINT `adventure_state_chk_3` CHECK ((`total_battles` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `adventure_state`
--

LOCK TABLES `adventure_state` WRITE;
/*!40000 ALTER TABLE `adventure_state` DISABLE KEYS */;
INSERT INTO `adventure_state` VALUES (1,1,'active','2026-11-27 21:22:56.292','2026-11-27 21:22:56.292',NULL,0,0,'{\"battle\": {\"player\": {\"id\": 1, \"exp\": 214, \"gold\": 89, \"name\": \"123\", \"level\": 2, \"speed\": 20, \"attack\": 21, \"max_hp\": 165, \"max_mp\": 44, \"base_hp\": 150, \"base_mp\": 40, \"defense\": 15, \"user_id\": 10000, \"class_id\": 1, \"crit_rate\": 0.05, \"hp_growth\": 15, \"mp_growth\": 4, \"base_speed\": 20, \"class_name\": \"Warrior\", \"created_at\": \"2026-11-27 17:28:10\", \"current_hp\": 165, \"current_mp\": 44, \"base_attack\": 18, \"crit_damage\": 1.5, \"base_defense\": 12, \"speed_growth\": 0, \"attack_growth\": 3, \"base_crit_rate\": \"0.05000\", \"defense_growth\": 3, \"next_action_at\": 5, \"base_crit_damage\": \"1.50\"}, \"status\": \"fighting\", \"enemies\": [{\"id\": 2, \"name\": \"Wild Rat\", \"level\": 2, \"speed\": 18, \"attack\": 7, \"max_hp\": 30, \"max_mp\": 0, \"skills\": [], \"sprite\": null, \"casting\": null, \"defense\": 2, \"gold_max\": 4, \"gold_min\": 2, \"rewarded\": false, \"cooldowns\": [], \"crit_rate\": \"0.02000\", \"current_hp\": 30, \"current_mp\": 0, \"exp_reward\": 10, \"crit_damage\": \"1.50\", \"description\": \"A small and aggressive rat.\", \"instance_id\": 1, \"spawn_weight\": 30, \"next_action_at\": 5.556}, {\"id\": 3, \"name\": \"Wild Rabbit\", \"level\": 3, \"speed\": 22, \"attack\": 8, \"max_hp\": 35, \"max_mp\": 0, \"skills\": [], \"sprite\": null, \"casting\": null, \"defense\": 2, \"gold_max\": 5, \"gold_min\": 2, \"rewarded\": false, \"cooldowns\": [], \"crit_rate\": \"0.03000\", \"current_hp\": 35, \"current_mp\": 0, \"exp_reward\": 12, \"crit_damage\": \"1.50\", \"description\": \"A surprisingly aggressive rabbit.\", \"instance_id\": 2, \"spawn_weight\": 20, \"next_action_at\": 4.545}], \"current_time\": 0}, \"player\": {\"id\": 1, \"exp\": 214, \"gold\": 89, \"name\": \"123\", \"level\": 2, \"speed\": 20, \"attack\": 21, \"max_hp\": 165, \"max_mp\": 44, \"base_hp\": 150, \"base_mp\": 40, \"defense\": 15, \"user_id\": 10000, \"class_id\": 1, \"crit_rate\": 0.05, \"hp_growth\": 15, \"mp_growth\": 4, \"base_speed\": 20, \"class_name\": \"Warrior\", \"created_at\": \"2026-11-27 17:28:10\", \"current_hp\": 165, \"current_mp\": 44, \"base_attack\": 18, \"crit_damage\": 1.5, \"base_defense\": 12, \"speed_growth\": 0, \"attack_growth\": 3, \"base_crit_rate\": \"0.05000\", \"defense_growth\": 3, \"next_action_at\": null, \"base_crit_damage\": \"1.50\"}, \"status\": \"active\", \"total_kills\": 0, \"current_time\": 0, \"total_battles\": 0, \"next_encounter_at\": null}');
/*!40000 ALTER TABLE `adventure_state` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `characters`
--

DROP TABLE IF EXISTS `characters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `characters` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `class_id` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` int NOT NULL DEFAULT '1',
  `exp` bigint NOT NULL DEFAULT '0',
  `gold` bigint NOT NULL DEFAULT '0',
  `current_hp` int NOT NULL,
  `current_mp` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `user_id` (`user_id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `characters_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `characters_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  CONSTRAINT `characters_chk_1` CHECK ((`level` >= 1)),
  CONSTRAINT `characters_chk_2` CHECK ((`exp` >= 0)),
  CONSTRAINT `characters_chk_3` CHECK ((`gold` >= 0)),
  CONSTRAINT `characters_chk_4` CHECK ((`current_hp` >= 0)),
  CONSTRAINT `characters_chk_5` CHECK ((`current_mp` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `characters`
--

LOCK TABLES `characters` WRITE;
/*!40000 ALTER TABLE `characters` DISABLE KEYS */;
INSERT INTO `characters` VALUES (1,10000,1,'123',2,214,89,165,44,'2026-11-27 17:28:10');
/*!40000 ALTER TABLE `characters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `class_skills`
--

DROP TABLE IF EXISTS `class_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `class_skills` (
  `class_id` int NOT NULL,
  `skill_id` int NOT NULL,
  `required_level` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`class_id`,`skill_id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `class_skills_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  CONSTRAINT `class_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`),
  CONSTRAINT `class_skills_chk_1` CHECK ((`required_level` >= 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `class_skills`
--

LOCK TABLES `class_skills` WRITE;
/*!40000 ALTER TABLE `class_skills` DISABLE KEYS */;
INSERT INTO `class_skills` VALUES (1,1,1),(1,2,5),(1,3,10),(2,4,1),(2,5,5),(2,6,10),(3,7,1),(3,8,5),(3,9,10);
/*!40000 ALTER TABLE `class_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_hp` int NOT NULL,
  `base_mp` int NOT NULL,
  `base_attack` int NOT NULL,
  `base_defense` int NOT NULL,
  `base_speed` int NOT NULL DEFAULT '20',
  `base_crit_rate` decimal(6,5) NOT NULL DEFAULT '0.05000',
  `base_crit_damage` decimal(5,2) NOT NULL DEFAULT '1.50',
  `hp_growth` int NOT NULL,
  `mp_growth` int NOT NULL,
  `attack_growth` int NOT NULL,
  `defense_growth` int NOT NULL,
  `speed_growth` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  CONSTRAINT `classes_chk_1` CHECK ((`base_hp` > 0)),
  CONSTRAINT `classes_chk_10` CHECK ((`attack_growth` >= 0)),
  CONSTRAINT `classes_chk_11` CHECK ((`defense_growth` >= 0)),
  CONSTRAINT `classes_chk_12` CHECK ((`speed_growth` >= 0)),
  CONSTRAINT `classes_chk_2` CHECK ((`base_mp` >= 0)),
  CONSTRAINT `classes_chk_3` CHECK ((`base_attack` > 0)),
  CONSTRAINT `classes_chk_4` CHECK ((`base_defense` >= 0)),
  CONSTRAINT `classes_chk_5` CHECK ((`base_speed` > 0)),
  CONSTRAINT `classes_chk_6` CHECK ((`base_crit_rate` between 0 and 1)),
  CONSTRAINT `classes_chk_7` CHECK ((`base_crit_damage` >= 1)),
  CONSTRAINT `classes_chk_8` CHECK ((`hp_growth` >= 0)),
  CONSTRAINT `classes_chk_9` CHECK ((`mp_growth` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `classes`
--

LOCK TABLES `classes` WRITE;
/*!40000 ALTER TABLE `classes` DISABLE KEYS */;
INSERT INTO `classes` VALUES (1,'Warrior','A durable melee fighter.',150,40,18,12,20,0.05000,1.50,15,4,3,3,0),(2,'Mage','A powerful spellcaster.',80,120,25,5,15,0.05000,1.50,8,12,5,1,0),(3,'Rogue','A fast and precise attacker.',100,60,15,7,30,0.15000,1.75,10,6,3,2,0);
/*!40000 ALTER TABLE `classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `equipment_instances`
--

DROP TABLE IF EXISTS `equipment_instances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipment_instances` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `character_id` int NOT NULL,
  `item_id` int NOT NULL,
  `enhancement_level` int NOT NULL DEFAULT '0',
  `equipped_slot` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `character_id` (`character_id`,`equipped_slot`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `equipment_instances_ibfk_1` FOREIGN KEY (`character_id`) REFERENCES `characters` (`id`),
  CONSTRAINT `equipment_instances_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `equipment_instances_chk_1` CHECK ((`enhancement_level` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `equipment_instances`
--

LOCK TABLES `equipment_instances` WRITE;
/*!40000 ALTER TABLE `equipment_instances` DISABLE KEYS */;
/*!40000 ALTER TABLE `equipment_instances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_stacks`
--

DROP TABLE IF EXISTS `inventory_stacks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_stacks` (
  `character_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`character_id`,`item_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `inventory_stacks_ibfk_1` FOREIGN KEY (`character_id`) REFERENCES `characters` (`id`),
  CONSTRAINT `inventory_stacks_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `inventory_stacks_chk_1` CHECK ((`quantity` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_stacks`
--

LOCK TABLES `inventory_stacks` WRITE;
/*!40000 ALTER TABLE `inventory_stacks` DISABLE KEYS */;
INSERT INTO `inventory_stacks` VALUES (1,2001,5),(1,3001,31),(1,3002,8);
/*!40000 ALTER TABLE `inventory_stacks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type_id` tinyint NOT NULL,
  `required_level` int NOT NULL DEFAULT '1',
  `buy_price` int NOT NULL DEFAULT '0',
  `sell_price` int NOT NULL DEFAULT '0',
  `equip_slot` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bonus_hp` int NOT NULL DEFAULT '0',
  `bonus_mp` int NOT NULL DEFAULT '0',
  `bonus_attack` int NOT NULL DEFAULT '0',
  `bonus_defense` int NOT NULL DEFAULT '0',
  `bonus_speed` int NOT NULL DEFAULT '0',
  `bonus_crit_rate` decimal(6,5) NOT NULL DEFAULT '0.00000',
  `bonus_crit_damage` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  CONSTRAINT `items_chk_1` CHECK ((`type_id` in (1,2,3))),
  CONSTRAINT `items_chk_2` CHECK ((`required_level` >= 1)),
  CONSTRAINT `items_chk_3` CHECK ((`buy_price` >= 0)),
  CONSTRAINT `items_chk_4` CHECK ((`sell_price` >= 0)),
  CONSTRAINT `items_chk_5` CHECK ((((`type_id` = 1) and (`equip_slot` is not null)) or ((`type_id` <> 1) and (`equip_slot` is null))))
) ENGINE=InnoDB AUTO_INCREMENT=3009 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1001,'Wooden Sword','A basic training sword.',NULL,1,1,50,20,'weapon',0,0,5,0,0,0.00000,0.00),(1002,'Iron Sword','A reliable iron sword.',NULL,1,5,250,100,'weapon',0,0,12,0,0,0.00000,0.00),(1003,'Steel Sword','A well-crafted steel sword.',NULL,1,10,800,320,'weapon',0,0,25,0,0,0.00000,0.00),(1004,'Wooden Staff','A basic magical staff.',NULL,1,1,50,20,'weapon',0,10,5,0,0,0.00000,0.00),(1005,'Crystal Staff','A staff containing magical crystals.',NULL,1,10,800,320,'weapon',0,30,28,0,0,0.00000,0.00),(1006,'Iron Dagger','A lightweight dagger.',NULL,1,1,50,20,'weapon',0,0,4,0,3,0.02000,0.00),(1007,'Shadow Dagger','A dagger designed for critical attacks.',NULL,1,10,800,320,'weapon',0,0,20,0,5,0.05000,0.10),(1101,'Cloth Armor','Simple protective clothing.',NULL,1,1,60,24,'armor',10,0,0,3,0,0.00000,0.00),(1102,'Leather Armor','Lightweight leather protection.',NULL,1,5,200,80,'armor',20,0,0,8,2,0.00000,0.00),(1103,'Iron Armor','Heavy iron protection.',NULL,1,10,600,240,'armor',40,0,0,18,0,0.00000,0.00),(1201,'Leather Boots','Basic adventuring boots.',NULL,1,1,80,32,'boots',0,0,0,2,2,0.00000,0.00),(1202,'Swift Boots','Boots that improve movement speed.',NULL,1,10,500,200,'boots',0,0,0,4,6,0.00000,0.00),(1301,'Iron Ring','A ring that increases attack.',NULL,1,5,200,80,'ring',0,0,5,0,0,0.00000,0.00),(1302,'Ruby Ring','A ring containing a red gemstone.',NULL,1,10,600,240,'ring',20,0,8,0,0,0.03000,0.00),(1303,'Sapphire Ring','A ring containing a blue gemstone.',NULL,1,10,600,240,'ring',0,30,8,0,0,0.00000,0.00),(2001,'Red Potion','Restores 50 HP.','Red_Potion',2,1,20,8,NULL,0,0,0,0,0,0.00000,0.00),(2002,'Blue Potion','Restores 30 MP.','Blue_Potion',2,1,20,8,NULL,0,0,0,0,0,0.00000,0.00),(2003,'Greater Health Potion','Restores 200 HP.',NULL,2,10,80,32,NULL,0,0,0,0,0,0.00000,0.00),(2004,'Greater Mana Potion','Restores 100 MP.',NULL,2,10,80,32,NULL,0,0,0,0,0,0.00000,0.00),(3001,'Slime Gel','A sticky monster material.',NULL,3,1,0,2,NULL,0,0,0,0,0,0.00000,0.00),(3002,'Animal Fur','Fur collected from wild animals.',NULL,3,1,0,4,NULL,0,0,0,0,0,0.00000,0.00),(3003,'Wolf Fang','A sharp wolf fang.',NULL,3,1,0,10,NULL,0,0,0,0,0,0.00000,0.00),(3004,'Spider Silk','Silk collected from giant spiders.',NULL,3,1,0,12,NULL,0,0,0,0,0,0.00000,0.00),(3005,'Bone Fragment','A fragment of an undead creature.',NULL,3,1,0,15,NULL,0,0,0,0,0,0.00000,0.00),(3006,'Iron Ore','A piece of unprocessed iron.',NULL,3,1,0,20,NULL,0,0,0,0,0,0.00000,0.00),(3007,'Magic Crystal','A crystal containing magical energy.',NULL,3,1,0,50,NULL,0,0,0,0,0,0.00000,0.00),(3008,'Dragon Scale','A rare scale from an ancient dragon.',NULL,3,1,0,250,NULL,0,0,0,0,0,0.00000,0.00);
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monster_drops`
--

DROP TABLE IF EXISTS `monster_drops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `monster_drops` (
  `monster_id` int NOT NULL,
  `item_id` int NOT NULL,
  `drop_chance` decimal(10,8) NOT NULL,
  `min_quantity` int NOT NULL DEFAULT '1',
  `max_quantity` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`monster_id`,`item_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `monster_drops_ibfk_1` FOREIGN KEY (`monster_id`) REFERENCES `monsters` (`id`),
  CONSTRAINT `monster_drops_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `monster_drops_chk_1` CHECK ((`drop_chance` between 0 and 1)),
  CONSTRAINT `monster_drops_chk_2` CHECK ((`min_quantity` >= 1)),
  CONSTRAINT `monster_drops_chk_3` CHECK ((`max_quantity` >= `min_quantity`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monster_drops`
--

LOCK TABLES `monster_drops` WRITE;
/*!40000 ALTER TABLE `monster_drops` DISABLE KEYS */;
INSERT INTO `monster_drops` VALUES (1,1001,0.02000000,1,1),(1,2001,0.08000000,1,1),(1,3001,0.80000000,1,3),(2,1006,0.02000000,1,1),(2,2001,0.10000000,1,1),(2,3002,0.60000000,1,2),(3,1201,0.03000000,1,1),(3,2002,0.10000000,1,1),(3,3002,0.70000000,1,3),(4,1102,0.03000000,1,1),(4,3002,0.50000000,1,3),(4,3003,0.60000000,1,2),(5,1002,0.05000000,1,1),(5,1301,0.02000000,1,1),(5,3006,0.40000000,1,2),(6,2001,0.15000000,1,2),(6,2002,0.15000000,1,2),(6,3004,0.75000000,1,3),(7,1202,0.02000000,1,1),(7,3007,0.15000000,1,1),(8,1003,0.03000000,1,1),(8,1007,0.03000000,1,1),(8,3005,0.80000000,1,3),(9,1103,0.05000000,1,1),(9,3006,0.90000000,2,5),(9,3007,0.20000000,1,2),(10,1302,0.05000000,1,1),(10,3005,0.90000000,2,5),(10,3006,0.50000000,1,3),(11,1005,0.05000000,1,1),(11,1303,0.05000000,1,1),(11,3007,0.80000000,1,3),(12,2003,0.50000000,2,5),(12,2004,0.50000000,2,5),(12,3007,0.80000000,3,8),(12,3008,1.00000000,2,5);
/*!40000 ALTER TABLE `monster_drops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monster_skills`
--

DROP TABLE IF EXISTS `monster_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `monster_skills` (
  `monster_id` int NOT NULL,
  `skill_id` int NOT NULL,
  `use_weight` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`monster_id`,`skill_id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `monster_skills_ibfk_1` FOREIGN KEY (`monster_id`) REFERENCES `monsters` (`id`),
  CONSTRAINT `monster_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`),
  CONSTRAINT `monster_skills_chk_1` CHECK ((`use_weight` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monster_skills`
--

LOCK TABLES `monster_skills` WRITE;
/*!40000 ALTER TABLE `monster_skills` DISABLE KEYS */;
INSERT INTO `monster_skills` VALUES (5,101,30),(6,101,20),(10,101,40),(11,102,60),(12,101,30),(12,103,70);
/*!40000 ALTER TABLE `monster_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monsters`
--

DROP TABLE IF EXISTS `monsters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `monsters` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sprite` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level` int NOT NULL DEFAULT '1',
  `max_hp` int NOT NULL,
  `max_mp` int NOT NULL DEFAULT '0',
  `attack` int NOT NULL,
  `defense` int NOT NULL DEFAULT '0',
  `speed` int NOT NULL DEFAULT '10',
  `crit_rate` decimal(6,5) NOT NULL DEFAULT '0.00000',
  `crit_damage` decimal(5,2) NOT NULL DEFAULT '1.50',
  `exp_reward` int NOT NULL,
  `gold_min` int NOT NULL DEFAULT '0',
  `gold_max` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  CONSTRAINT `monsters_chk_1` CHECK ((`level` >= 1)),
  CONSTRAINT `monsters_chk_10` CHECK ((`gold_min` >= 0)),
  CONSTRAINT `monsters_chk_11` CHECK ((`gold_max` >= `gold_min`)),
  CONSTRAINT `monsters_chk_2` CHECK ((`max_hp` > 0)),
  CONSTRAINT `monsters_chk_3` CHECK ((`max_mp` >= 0)),
  CONSTRAINT `monsters_chk_4` CHECK ((`attack` >= 0)),
  CONSTRAINT `monsters_chk_5` CHECK ((`defense` >= 0)),
  CONSTRAINT `monsters_chk_6` CHECK ((`speed` > 0)),
  CONSTRAINT `monsters_chk_7` CHECK ((`crit_rate` between 0 and 1)),
  CONSTRAINT `monsters_chk_8` CHECK ((`crit_damage` >= 1)),
  CONSTRAINT `monsters_chk_9` CHECK ((`exp_reward` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monsters`
--

LOCK TABLES `monsters` WRITE;
/*!40000 ALTER TABLE `monsters` DISABLE KEYS */;
INSERT INTO `monsters` VALUES (1,'Slime','A weak gelatinous creature.','Snail',1,25,0,5,1,10,0.00000,1.50,8,1,3),(2,'Wild Rat','A small and aggressive rat.',NULL,2,30,0,7,2,18,0.02000,1.50,10,2,4),(3,'Wild Rabbit','A surprisingly aggressive rabbit.',NULL,3,35,0,8,2,22,0.03000,1.50,12,2,5),(4,'Wolf','A fast forest predator.',NULL,5,80,0,18,6,25,0.05000,1.50,30,8,15),(5,'Goblin','A small humanoid monster.',NULL,6,100,20,20,8,18,0.05000,1.50,35,10,18),(6,'Giant Spider','A dangerous forest spider.',NULL,8,120,20,24,8,20,0.05000,1.50,45,12,22),(7,'Cave Bat','A fast creature living underground.',NULL,10,150,0,32,10,30,0.08000,1.50,60,18,30),(8,'Skeleton','An undead skeletal warrior.',NULL,12,200,0,40,18,15,0.05000,1.50,80,25,40),(9,'Stone Golem','A heavily armored stone creature.',NULL,15,400,0,50,35,8,0.02000,1.50,120,35,60),(10,'Undead Knight','An ancient undead warrior.',NULL,20,650,50,75,45,20,0.08000,1.75,200,60,100),(11,'Dark Mage','A corrupted magical creature.',NULL,22,450,200,100,20,22,0.10000,1.75,230,70,120),(12,'Ancient Dragon','A legendary and powerful dragon.',NULL,30,5000,500,180,80,25,0.15000,2.00,2000,500,1000);
/*!40000 ALTER TABLE `monsters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `skills`
--

DROP TABLE IF EXISTS `skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skills` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effect_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `power` decimal(8,4) NOT NULL,
  `cooldown` decimal(6,2) NOT NULL DEFAULT '0.00',
  `cast_time` decimal(6,2) NOT NULL DEFAULT '0.00',
  `mp_cost` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  CONSTRAINT `skills_chk_1` CHECK ((`power` > 0)),
  CONSTRAINT `skills_chk_2` CHECK ((`cooldown` >= 0)),
  CONSTRAINT `skills_chk_3` CHECK ((`cast_time` >= 0)),
  CONSTRAINT `skills_chk_4` CHECK ((`mp_cost` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skills`
--

LOCK TABLES `skills` WRITE;
/*!40000 ALTER TABLE `skills` DISABLE KEYS */;
INSERT INTO `skills` VALUES (1,'Power Strike','Deals 150% attack damage.','Power_Strike','damage','enemy',1.5000,5.00,0.00,5),(2,'Whirlwind','Deals 100% attack damage to all enemies.',NULL,'damage','all_enemies',1.0000,10.00,0.00,10),(3,'Second Wind','Restores 25% of maximum HP.',NULL,'heal','self',0.2500,20.00,0.00,10),(4,'Fireball','Deals 200% attack damage.',NULL,'damage','enemy',2.0000,5.00,1.00,10),(5,'Arcane Explosion','Deals 150% attack damage to all enemies.',NULL,'damage','all_enemies',1.5000,12.00,1.50,25),(6,'Meditation','Restores 20% of maximum MP.',NULL,'restore_mp','self',0.2000,20.00,0.00,0),(7,'Quick Stab','Deals 130% attack damage.',NULL,'damage','enemy',1.3000,3.00,0.00,4),(8,'Assassinate','Deals 250% attack damage.',NULL,'damage','enemy',2.5000,10.00,0.00,12),(9,'Blade Storm','Deals 120% attack damage to all enemies.',NULL,'damage','all_enemies',1.2000,12.00,0.00,15),(101,'Heavy Strike','A powerful monster attack.',NULL,'damage','enemy',1.5000,8.00,0.00,5),(102,'Dark Bolt','A concentrated magical attack.',NULL,'damage','enemy',2.0000,6.00,1.00,15),(103,'Dragon Breath','A devastating dragon attack.',NULL,'damage','enemy',2.5000,12.00,2.00,30);
/*!40000 ALTER TABLE `skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login_token` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_admin` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=10001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (10000,'123','123@123.com','$2y$12$5x3JHgggNTcvY/0nqLCmN.Hnb3wwiqmMDNZXyDXHbC5ObJmGGw26q','01511aa7a4c9625f72b612b701b538edf9914513d7646d845c920229b24f002b',1,'2026-11-27 17:27:51');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zone_monsters`
--

DROP TABLE IF EXISTS `zone_monsters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `zone_monsters` (
  `zone_id` int NOT NULL,
  `monster_id` int NOT NULL,
  `spawn_weight` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`zone_id`,`monster_id`),
  KEY `monster_id` (`monster_id`),
  CONSTRAINT `zone_monsters_ibfk_1` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`),
  CONSTRAINT `zone_monsters_ibfk_2` FOREIGN KEY (`monster_id`) REFERENCES `monsters` (`id`),
  CONSTRAINT `zone_monsters_chk_1` CHECK ((`spawn_weight` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zone_monsters`
--

LOCK TABLES `zone_monsters` WRITE;
/*!40000 ALTER TABLE `zone_monsters` DISABLE KEYS */;
INSERT INTO `zone_monsters` VALUES (1,1,50),(1,2,30),(1,3,20),(2,4,40),(2,5,40),(2,6,20),(3,7,40),(3,8,40),(3,9,20),(4,10,60),(4,11,40),(5,12,100);
/*!40000 ALTER TABLE `zone_monsters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zones`
--

DROP TABLE IF EXISTS `zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `zones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sprite` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `required_level` int NOT NULL DEFAULT '1',
  `min_monsters` int NOT NULL DEFAULT '3',
  `max_monsters` int NOT NULL DEFAULT '5',
  `encounter_interval` decimal(6,2) NOT NULL DEFAULT '3.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  CONSTRAINT `zones_chk_1` CHECK ((`required_level` >= 1)),
  CONSTRAINT `zones_chk_2` CHECK ((`min_monsters` >= 1)),
  CONSTRAINT `zones_chk_3` CHECK ((`max_monsters` >= `min_monsters`)),
  CONSTRAINT `zones_chk_4` CHECK ((`encounter_interval` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zones`
--

LOCK TABLES `zones` WRITE;
/*!40000 ALTER TABLE `zones` DISABLE KEYS */;
INSERT INTO `zones` VALUES (1,'Beginner Plains','A peaceful grassland inhabited by weak monsters.',NULL,1,1,3,2.00),(2,'Dark Forest','A dangerous forest filled with wild creatures.',NULL,5,2,4,3.00),(3,'Abandoned Mine','An abandoned mine occupied by monsters.',NULL,10,3,5,3.00),(4,'Ancient Ruins','The remains of an ancient civilization.',NULL,20,3,5,4.00),(5,'Dragon\'s Lair','The home of a powerful ancient dragon.',NULL,30,1,1,5.00);
/*!40000 ALTER TABLE `zones` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 11:43:40
