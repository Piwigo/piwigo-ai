<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

global $prefixeTable;

define('P_AI_VERSION', '0.0.10beta');
define('P_AI_ID', basename(dirname(__DIR__)));
define('P_AI_PATH', PHPWG_PLUGINS_PATH . P_AI_ID . '/');
define('P_AI_REALPATH', realpath(P_AI_PATH));
define('P_AI_ADMIN', get_root_url() . 'admin.php?page=plugin-' . P_AI_ID);
define('P_AI_TICKETS_TABLE',   $prefixeTable . 'ai_tickets');
define('P_AI_IMAGE_VECTORS_TABLE', $prefixeTable . 'ai_image_vectors');
define('P_AI_TAG_VECTORS_TABLE', $prefixeTable . 'ai_tag_vectors');
define('P_AI_TAG_DISMISSED_TABLE', $prefixeTable . 'ai_tag_dismissed');
define('P_AI_EMBEDDING_DIMENSION', 1152);
define('P_AI_TAGS_PER_REQUEST', 20000);
define('P_AI_MAX_TAGS', 5);
define('P_AI_POLL_LIMIT', 100);
define('P_AI_STATUS_MAX_CALLS', 20);
define('P_AI_DUPLICATE_PAIRS', 50);
define('P_AI_SEARCH_LIMIT', 100);
define('P_AI_CREDITS_MAX_AGE', 900);
define('P_AI_FEEDBACK_WAIT', 900);
define('P_AI_BETA_DAILY_CREDITS', 1000);
// in KB, as images.filesize: what the AI server accepts (analysis.max_image_size of the backend)
define('P_AI_MAX_IMAGE_KB', 15 * 1024);
define('P_AI_IMAGE_TYPES', array('jpg', 'jpeg', 'png', 'webp'));
define('P_AI_REPRESENTATIVE_TYPES', array('tif', 'tiff', 'heic', 'psd', 'eps'));
