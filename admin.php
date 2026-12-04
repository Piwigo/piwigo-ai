<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

if (!p_ai_check_db_compatibility())
{
  return;
}

if (!p_ai_check_account())
{
  include_once(P_AI_PATH . 'admin/setup.php');
  return;
}

if (conf_get_param('piwigo_ai_outdated', false))
{
  return;
}

global $page, $conf, $template;

$page['tab'] = isset($_GET['tab']) ? $_GET['tab'] : $page['tab'] = 'overview';

// Create tabsheet
include_once(PHPWG_ROOT_PATH . 'admin/include/tabsheet.class.php');
$tabsheet = new tabsheet();
$tabsheet->set_id('piwigoai_tab');
$tabsheet->add('overview', '<span class="icon-television"></span>'.l10n('Overview'), P_AI_ADMIN . '-overview');
$tabsheet->add('tickets', '<span class="icon-tasks"></span>'.l10n('Tickets'), P_AI_ADMIN . '-tickets');
$tabsheet->add('credits', '<span class="icon-ai-token"></span>'.l10n('Credits'), P_AI_ADMIN . '-credits');
$tabsheet->add('config', '<span class="icon-cog"></span>'.l10n('Configuration'), P_AI_ADMIN . '-config');
$tabsheet->add('feedback', '<span class="icon-chat"></span>'.l10n('Bug and feedback'), P_AI_ADMIN . '-feedback');
$tabsheet->select($page['tab']);
$tabsheet->assign();

include_once(P_AI_PATH . 'admin/' . $page['tab'] . '.php');

$template->assign(array(
  'P_AI_PATH'=> P_AI_PATH,
  'P_AI_CONFIG' => $conf['piwigo_ai'],
  'PWG_TOKEN' => get_pwg_token(),
  'ADMIN_PAGE_TITLE' => 'Piwigo AI',
));
$template->assign_var_from_handle('ADMIN_CONTENT', 'p_ai_admin_content');
