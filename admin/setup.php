<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// +-----------------------------------------------------------------------+
// | Check Access and exit when user status is not ok                      |
// +-----------------------------------------------------------------------+

check_status(ACCESS_WEBMASTER);

// +-----------------------------------------------------------------------+
// | template init                                                         |
// +-----------------------------------------------------------------------+

global $template, $conf, $user;

load_language('plugin.lang', P_AI_PATH);

$pending_signup = p_ai_pending_signup();

$template->assign(array(
  'P_AI_PATH' => P_AI_PATH,
  'PWG_TOKEN' => get_pwg_token(),
  'P_AI_CAN_BE_PUBLIC' => p_ai_is_public_url(get_absolute_root_url()),
  'P_AI_SERVER_DOMAIN' => preg_replace("(^https?://)", "", $conf['piwigo_ai']['url_server_ai']),
  'P_AI_SETUP_PENDING' => null !== $pending_signup,
  'P_AI_SETUP_MODE' => $pending_signup['mode'] ?? '',
  'P_AI_USER_EMAIL' => $pending_signup['email'] ?? $user['email'] ?? '',
  'ADMIN_PAGE_TITLE' => 'Piwigo AI',
));
$template->set_filename('p_ai_admin_content', P_AI_REALPATH . '/admin/template/setup.tpl');
$template->assign_var_from_handle('ADMIN_CONTENT', 'p_ai_admin_content');
