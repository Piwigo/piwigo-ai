<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// +-----------------------------------------------------------------------+
// | Check Access and exit when user status is not ok                      |
// +-----------------------------------------------------------------------+

check_status(ACCESS_ADMINISTRATOR);

// +-----------------------------------------------------------------------+
// |Actions                                                                |
// +-----------------------------------------------------------------------

global $template, $page;

$result = p_ai_refresh_credits();

// +-----------------------------------------------------------------------+
// | template init                                                         |
// +-----------------------------------------------------------------------+

$template->assign(array(
  'P_AI_CREDITS'=> $result['credits'] ?? null,
  'P_AI_BETA_DAILY_CREDITS' => P_AI_BETA_DAILY_CREDITS,
  'P_AI_CREDITS_REQUEST_URL' => P_AI_ADMIN . '-feedback&subject=credits',
));

if (!isset($result['credits']))
{
  $page['errors'][] = p_ai_error_message($result);
}

$template->set_filename('p_ai_admin_content', P_AI_REALPATH . '/admin/template/credits.tpl');
