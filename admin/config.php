<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// +-----------------------------------------------------------------------+
// | Check Access and exit when user status is not ok                      |
// +-----------------------------------------------------------------------+

check_status(ACCESS_ADMINISTRATOR);

// +-----------------------------------------------------------------------+
// |Actions                                                                |
// +-----------------------------------------------------------------------

global $template, $conf;

$health = p_ai_get('/health');

// null when the server did not answer: the line is not shown
$traffic = in_array($health['traffic'] ?? null, array('low', 'medium', 'high'), true) ? $health['traffic'] : null;
$analysis_seconds = is_numeric($health['analysis_seconds'] ?? null) ? number_format($health['analysis_seconds'], 1) : null;

$template->assign(array(
  'P_AI_TAGS_STATE' => p_ai_get_tags_indexation_state(),
  'P_AI_SERVER_ONLINE' => $health['up'] ?? false,
  'P_AI_ANALYSIS_UP' => $health['ai_server_up'] ?? null,
  'P_AI_TRAFFIC' => $traffic,
  // the search by words takes fields from plugins since Piwigo 17
  'P_AI_SEARCH_EXTENSIBLE' => version_compare(PHPWG_VERSION, '17', '>='),
  'P_AI_ANALYSIS_SECONDS' => $analysis_seconds,
  'P_AI_SERVER_DOMAIN' => preg_replace("(^https?://)", "", $conf['piwigo_ai']['url_server_ai']),
));

// +-----------------------------------------------------------------------+
// | template init                                                         |
// +-----------------------------------------------------------------------+

$template->set_filename('p_ai_admin_content', P_AI_REALPATH . '/admin/template/configuration.tpl');