<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');


$migration_description = 'pairs of tags dismissed as duplicates';

pwg_query('
CREATE TABLE IF NOT EXISTS `'.P_AI_TAG_DISMISSED_TABLE.'` (
  `tag_id_a` smallint(5) unsigned NOT NULL,
  `tag_id_b` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`tag_id_a`, `tag_id_b`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;');
