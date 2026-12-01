USE project_demo;

-- Generated from data/*.csv. Do not edit manually.

SET NAMES utf8mb4;

START TRANSACTION;

-- 01 classes

INSERT INTO `classes` (`id`, `name`, `description`, `base_hp`, `base_mp`, `base_attack`, `base_defense`, `base_speed`, `base_crit_rate`, `base_crit_damage`, `hp_growth`, `mp_growth`, `attack_growth`, `defense_growth`, `speed_growth`)
VALUES
(1, 'Warrior', 'A durable melee fighter.', 150, 40, 18, 12, 20, 0.05000, 1.50, 15, 4, 3, 3, 0),
(2, 'Magician', 'A powerful spellcaster.', 80, 120, 25, 5, 15, 0.05000, 1.50, 8, 12, 5, 1, 0),
(3, 'Thief', 'A fast and precise attacker.', 100, 60, 15, 7, 30, 0.15000, 1.75, 10, 6, 3, 2, 0),
(4, 'Bowman', 'A skilled ranged attacker.', 110, 70, 20, 6, 25, 0.10000, 1.75, 11, 7, 4, 1, 0),
(5, 'Beginner', 'A new adventurer without a class.', 100, 50, 10, 5, 20, 0.05000, 1.50, 10, 5, 2, 1, 0);

-- 02 items

INSERT INTO `items` (`id`, `name`, `description`, `icon`, `type_id`, `required_level`, `buy_price`, `sell_price`, `equip_slot`, `bonus_hp`, `bonus_mp`, `bonus_attack`, `bonus_defense`, `bonus_speed`, `bonus_crit_rate`, `bonus_crit_damage`, `restore_hp`, `restore_mp`)
VALUES
(1001, 'Wooden Sword', 'A basic training sword.', NULL, 1, 1, 50, 20, 'weapon', 0, 0, 5, 0, 0, 0.00000, 0.00, 0, 0),
(1002, 'Iron Sword', 'A reliable iron sword.', NULL, 1, 5, 250, 100, 'weapon', 0, 0, 12, 0, 0, 0.00000, 0.00, 0, 0),
(1003, 'Steel Sword', 'A well-crafted steel sword.', NULL, 1, 10, 800, 320, 'weapon', 0, 0, 25, 0, 0, 0.00000, 0.00, 0, 0),
(1004, 'Wooden Staff', 'A basic magical staff.', NULL, 1, 1, 50, 20, 'weapon', 0, 10, 5, 0, 0, 0.00000, 0.00, 0, 0),
(1005, 'Crystal Staff', 'A staff containing magical crystals.', NULL, 1, 10, 800, 320, 'weapon', 0, 30, 28, 0, 0, 0.00000, 0.00, 0, 0),
(1006, 'Iron Dagger', 'A lightweight dagger.', NULL, 1, 1, 50, 20, 'weapon', 0, 0, 4, 0, 3, 0.02000, 0.00, 0, 0),
(1007, 'Shadow Dagger', 'A dagger designed for critical attacks.', NULL, 1, 10, 800, 320, 'weapon', 0, 0, 20, 0, 5, 0.05000, 0.10, 0, 0),
(1101, 'Cloth Armor', 'Simple protective clothing.', NULL, 1, 1, 60, 24, 'armor', 10, 0, 0, 3, 0, 0.00000, 0.00, 0, 0),
(1102, 'Leather Armor', 'Lightweight leather protection.', NULL, 1, 5, 200, 80, 'armor', 20, 0, 0, 8, 2, 0.00000, 0.00, 0, 0),
(1103, 'Iron Armor', 'Heavy iron protection.', NULL, 1, 10, 600, 240, 'armor', 40, 0, 0, 18, 0, 0.00000, 0.00, 0, 0),
(1201, 'Leather Boots', 'Basic adventuring boots.', NULL, 1, 1, 80, 32, 'boots', 0, 0, 0, 2, 2, 0.00000, 0.00, 0, 0),
(1202, 'Swift Boots', 'Boots that improve movement speed.', NULL, 1, 10, 500, 200, 'boots', 0, 0, 0, 4, 6, 0.00000, 0.00, 0, 0),
(1301, 'Iron Ring', 'A ring that increases attack.', NULL, 1, 5, 200, 80, 'ring', 0, 0, 5, 0, 0, 0.00000, 0.00, 0, 0),
(1302, 'Ruby Ring', 'A ring containing a red gemstone.', NULL, 1, 10, 600, 240, 'ring', 20, 0, 8, 0, 0, 0.03000, 0.00, 0, 0),
(1303, 'Sapphire Ring', 'A ring containing a blue gemstone.', NULL, 1, 10, 600, 240, 'ring', 0, 30, 8, 0, 0, 0.00000, 0.00, 0, 0),
(2001, 'Red Potion', 'Restores 50 HP.', 'Red_Potion', 2, 1, 20, 8, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 50, 0),
(2002, 'Blue Potion', 'Restores 50 MP.', 'Blue_Potion', 2, 1, 20, 8, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 50),
(2003, 'Greater Health Potion', 'Restores 200 HP.', NULL, 2, 10, 80, 32, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 200, 0),
(2004, 'Greater Mana Potion', 'Restores 100 MP.', NULL, 2, 10, 80, 32, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 100),
(3001, 'Slime Gel', 'A sticky monster material.', NULL, 3, 1, 0, 2, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3002, 'Animal Fur', 'Fur collected from wild animals.', NULL, 3, 1, 0, 4, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3003, 'Wolf Fang', 'A sharp wolf fang.', NULL, 3, 1, 0, 10, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3004, 'Spider Silk', 'Silk collected from giant spiders.', NULL, 3, 1, 0, 12, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3005, 'Bone Fragment', 'A fragment of an undead creature.', NULL, 3, 1, 0, 15, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3006, 'Iron Ore', 'A piece of unprocessed iron.', NULL, 3, 1, 0, 20, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3007, 'Magic Crystal', 'A crystal containing magical energy.', NULL, 3, 1, 0, 50, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0),
(3008, 'Dragon Scale', 'A rare scale from an ancient dragon.', NULL, 3, 1, 0, 250, NULL, 0, 0, 0, 0, 0, 0.00000, 0.00, 0, 0);

-- 03 zones

INSERT INTO `zones` (`id`, `name`, `description`, `sprite`, `required_level`, `min_monsters`, `max_monsters`, `encounter_interval`)
VALUES
(1, 'Mushroom Garden', 'A peaceful garden inhabited by snails.', NULL, 1, 1, 2, 2.00),
(2, 'Forest Trail', 'A forest trail inhabited by snails and spores.', NULL, 3, 1, 3, 2.00),
(3, 'Rocky Path', 'A rocky path with stronger monsters.', NULL, 5, 1, 3, 2.00),
(4, 'South Coast', 'A coastal field inhabited by mushrooms and slimes.', NULL, 7, 2, 3, 2.00),
(5, 'Dragon''s Lair', 'The home of a powerful ancient dragon.', NULL, 30, 1, 1, 5.00);

-- 04 monsters

INSERT INTO `monsters` (`id`, `name`, `description`, `sprite`, `level`, `max_hp`, `max_mp`, `attack`, `defense`, `speed`, `crit_rate`, `crit_damage`, `exp_reward`, `gold_min`, `gold_max`)
VALUES
(1, 'Legacy Slime', 'A weak gelatinous creature.', 'Snail', 1, 25, 0, 5, 1, 10, 0.00000, 1.50, 8, 1, 3),
(2, 'Wild Rat', 'A small and aggressive rat.', NULL, 2, 30, 0, 7, 2, 18, 0.02000, 1.50, 10, 2, 4),
(3, 'Wild Rabbit', 'A surprisingly aggressive rabbit.', NULL, 3, 35, 0, 8, 2, 22, 0.03000, 1.50, 12, 2, 5),
(4, 'Wolf', 'A fast forest predator.', NULL, 5, 80, 0, 18, 6, 25, 0.05000, 1.50, 30, 8, 15),
(5, 'Goblin', 'A small humanoid monster.', NULL, 6, 100, 20, 20, 8, 18, 0.05000, 1.50, 35, 10, 18),
(6, 'Giant Spider', 'A dangerous forest spider.', NULL, 8, 120, 20, 24, 8, 20, 0.05000, 1.50, 45, 12, 22),
(7, 'Cave Bat', 'A fast creature living underground.', NULL, 10, 150, 0, 32, 10, 30, 0.08000, 1.50, 60, 18, 30),
(8, 'Skeleton', 'An undead skeletal warrior.', NULL, 12, 200, 0, 40, 18, 15, 0.05000, 1.50, 80, 25, 40),
(9, 'Stone Golem', 'A heavily armored stone creature.', NULL, 15, 400, 0, 50, 35, 8, 0.02000, 1.50, 120, 35, 60),
(10, 'Undead Knight', 'An ancient undead warrior.', NULL, 20, 650, 50, 75, 45, 20, 0.08000, 1.75, 200, 60, 100),
(11, 'Dark Mage', 'A corrupted magical creature.', NULL, 22, 450, 200, 100, 20, 22, 0.10000, 1.75, 230, 70, 120),
(12, 'Ancient Dragon', 'A legendary and powerful dragon.', NULL, 30, 5000, 500, 180, 80, 25, 0.15000, 2.00, 2000, 500, 1000),
(100000, 'Snail', 'A small snail.', 'Snail', 1, 15, 0, 3, 0, 8, 0.00000, 1.50, 3, 1, 2),
(100001, 'Blue Snail', 'A blue-shelled snail.', 'Blue_Snail', 2, 20, 0, 5, 1, 10, 0.00000, 1.50, 4, 1, 3),
(100002, 'Red Snail', 'A red-shelled snail.', 'Red_Snail', 4, 35, 0, 9, 2, 12, 0.02000, 1.50, 6, 2, 4),
(100003, 'Spore', 'A small mushroom.', 'Spore', 2, 20, 0, 5, 1, 12, 0.00000, 1.50, 4, 1, 3),
(100004, 'Orange Mushroom', 'A large orange mushroom.', 'Orange_Mushroom', 6, 65, 0, 15, 4, 16, 0.03000, 1.50, 10, 3, 6),
(100006, 'Slime', 'A green gelatinous creature.', 'Slime', 7, 80, 0, 18, 5, 18, 0.04000, 1.50, 12, 4, 8);

-- 05 zone_monsters

INSERT INTO `zone_monsters` (`zone_id`, `monster_id`, `spawn_weight`)
VALUES
(1, 100000, 80),
(1, 100001, 20),
(2, 100001, 40),
(2, 100002, 20),
(2, 100003, 40),
(3, 100002, 60),
(3, 100004, 40),
(4, 100004, 40),
(4, 100006, 60);

-- 06 monster_drops

INSERT INTO `monster_drops` (`monster_id`, `item_id`, `drop_chance`, `min_quantity`, `max_quantity`)
VALUES
(1, 1001, 0.02000000, 1, 1),
(1, 2001, 0.08000000, 1, 1),
(1, 3001, 0.80000000, 1, 3),
(2, 1006, 0.02000000, 1, 1),
(2, 2001, 0.10000000, 1, 1),
(2, 3002, 0.60000000, 1, 2),
(3, 1201, 0.03000000, 1, 1),
(3, 2002, 0.10000000, 1, 1),
(3, 3002, 0.70000000, 1, 3),
(4, 1102, 0.03000000, 1, 1),
(4, 3002, 0.50000000, 1, 3),
(4, 3003, 0.60000000, 1, 2),
(5, 1002, 0.05000000, 1, 1),
(5, 1301, 0.02000000, 1, 1),
(5, 3006, 0.40000000, 1, 2),
(6, 2001, 0.15000000, 1, 2),
(6, 2002, 0.15000000, 1, 2),
(6, 3004, 0.75000000, 1, 3),
(7, 1202, 0.02000000, 1, 1),
(7, 3007, 0.15000000, 1, 1),
(8, 1003, 0.03000000, 1, 1),
(8, 1007, 0.03000000, 1, 1),
(8, 3005, 0.80000000, 1, 3),
(9, 1103, 0.05000000, 1, 1),
(9, 3006, 0.90000000, 2, 5),
(9, 3007, 0.20000000, 1, 2),
(10, 1302, 0.05000000, 1, 1),
(10, 3005, 0.90000000, 2, 5),
(10, 3006, 0.50000000, 1, 3),
(11, 1005, 0.05000000, 1, 1),
(11, 1303, 0.05000000, 1, 1),
(11, 3007, 0.80000000, 1, 3),
(12, 2003, 0.50000000, 2, 5),
(12, 2004, 0.50000000, 2, 5),
(12, 3007, 0.80000000, 3, 8),
(12, 3008, 1.00000000, 2, 5);

-- 07 skills

INSERT INTO `skills` (`id`, `name`, `description`, `icon`, `effect_type`, `target_type`, `power`, `power_growth`, `max_level`, `cooldown`, `cast_time`, `mp_cost`, `hit_count`)
VALUES
(1, 'Power Strike', 'Delivers a powerful melee attack.', 'Power_Strike', 'damage', 'enemy', 1.5000, 0.0600, 20, 4.00, 0.00, 5, 1),
(2, 'Whirlwind', 'Deals 100% attack damage to all enemies.', NULL, 'damage', 'all_enemies', 1.0000, 0.0000, 20, 10.00, 0.00, 10, 1),
(3, 'Second Wind', 'Restores 25% of maximum HP.', NULL, 'heal', 'self', 0.2500, 0.0000, 20, 20.00, 0.00, 10, 1),
(4, 'Fireball', 'Deals 200% attack damage.', NULL, 'damage', 'enemy', 2.0000, 0.0000, 20, 5.00, 1.00, 10, 1),
(5, 'Arcane Explosion', 'Deals 150% attack damage to all enemies.', NULL, 'damage', 'all_enemies', 1.5000, 0.0000, 20, 12.00, 1.50, 25, 1),
(6, 'Meditation', 'Restores 20% of maximum MP.', NULL, 'restore_mp', 'self', 0.2000, 0.0000, 20, 20.00, 0.00, 0, 1),
(7, 'Quick Stab', 'Deals 130% attack damage.', NULL, 'damage', 'enemy', 1.3000, 0.0000, 20, 3.00, 0.00, 4, 1),
(8, 'Assassinate', 'Deals 250% attack damage.', NULL, 'damage', 'enemy', 2.5000, 0.0000, 20, 10.00, 0.00, 12, 1),
(9, 'Blade Storm', 'Deals 120% attack damage to all enemies.', NULL, 'damage', 'all_enemies', 1.2000, 0.0000, 20, 12.00, 0.00, 15, 1),
(10, 'Three Snails', 'Throws a snail shell at an enemy.', 'Three_Snails', 'damage', 'enemy', 1.2000, 0.2000, 3, 3.00, 0.00, 3, 1),
(11, 'Arrow Blow', 'Fires a powerful arrow at an enemy.', 'Arrow_Blow', 'damage', 'enemy', 1.6000, 0.0600, 20, 4.00, 0.00, 6, 1),
(12, 'Magic Claw', 'Attacks an enemy twice with magic.', 'Magic_Claw', 'damage', 'enemy', 0.9000, 0.0300, 20, 4.00, 0.50, 10, 2),
(13, 'Lucky Seven', 'Throws two throwing stars at an enemy.', 'Lucky_Seven', 'damage', 'enemy', 0.8000, 0.0300, 20, 3.00, 0.00, 8, 2),
(101, 'Heavy Strike', 'A powerful monster attack.', NULL, 'damage', 'enemy', 1.5000, 0.0000, 20, 8.00, 0.00, 5, 1),
(102, 'Dark Bolt', 'A concentrated magical attack.', NULL, 'damage', 'enemy', 2.0000, 0.0000, 20, 6.00, 1.00, 15, 1),
(103, 'Dragon Breath', 'A devastating dragon attack.', NULL, 'damage', 'enemy', 2.5000, 0.0000, 20, 12.00, 2.00, 30, 1);

-- 08 class_skills

INSERT INTO `class_skills` (`class_id`, `skill_id`, `required_level`)
VALUES
(1, 1, 10),
(2, 12, 10),
(3, 13, 10),
(4, 11, 10),
(5, 10, 1);

-- 09 monster_skills

INSERT INTO `monster_skills` (`monster_id`, `skill_id`, `use_weight`)
VALUES
(5, 101, 30),
(6, 101, 20),
(10, 101, 40),
(11, 102, 60),
(12, 101, 30),
(12, 103, 70);

-- 10 world_maps

INSERT INTO `world_maps` (`id`, `name`, `image`, `description`)
VALUES
(1, 'Maple Island', 'WorldMap_Maple_Island', 'The starting island for new adventurers.');

-- 11 map_nodes

INSERT INTO `map_nodes` (`id`, `world_map_id`, `name`, `node_type`, `zone_id`, `pos_x`, `pos_y`, `description`)
VALUES
(1, 1, 'Amherst', 1, NULL, 46.80, 49.40, 'A small town on Maple Island.'),
(2, 1, 'Southperry', 1, NULL, 61.90, 66.70, 'A harbor town on Maple Island.'),
(3, 1, 'Mushroom Garden', 2, 1, 30.40, 30.50, 'Recommended level: 1.'),
(4, 1, 'Forest Trail', 2, 2, 32.10, 43.70, 'Recommended level: 3.'),
(5, 1, 'Rocky Path', 2, 3, 53.10, 54.30, 'Recommended level: 5.'),
(6, 1, 'South Coast', 2, 4, 58.30, 59.60, 'Recommended level: 7.'),
(7, 1, 'Port', 1, NULL, 69.90, 68.60, 'The port of Southperry.');

-- 12 npcs

INSERT INTO `npcs` (`id`, `name`, `description`, `dialogue_id`)
VALUES
(1001, 'Village Chief', 'The chief of Amherst.', 1001),
(1002, 'Merchant', 'A general goods merchant.', 1002),
(1003, 'Captain', 'The captain of Southperry.', 1003);

-- 13 town_npcs

INSERT INTO `town_npcs` (`node_id`, `npc_id`)
VALUES
(1, 1001),
(1, 1002),
(2, 1003);

COMMIT;
