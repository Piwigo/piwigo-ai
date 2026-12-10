<?php
/*
Version: auto
Plugin Name: Piwigo AI
Plugin URI: auto
Author: Piwigo team
Author URI: https://github.com/Piwigo
Description: Transform your Piwigo gallery into an AI-powered smart platform!
Has Settings: webmaster
*/

if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// check root directory
if (basename(dirname(__FILE__)) != 'piwigo_ai')
{
  add_event_handler('init', 'p_ai_error');
  function p_ai_error()
  {
    global $page;
    $page['errors'][] = 'Piwigo AI plugin folder name is incorrect, uninstall the plugin and rename it to "piwigo_ai"';
  }
  return;
}

// +-----------------------------------------------------------------------+
// | Define plugin constants                                               |
// +-----------------------------------------------------------------------+
include_once(dirname(__FILE__) . '/include/constants.inc.php');

// +-----------------------------------------------------------------------+
// | Init Piwigo AI Plugin                                                 |
// +-----------------------------------------------------------------------+

include_once(P_AI_PATH . 'include/functions.inc.php');

if (!p_ai_check_db_compatibility())
{
  if (defined('IN_ADMIN'))
  {
    add_event_handler('init', 'p_ai_db_refused');
    function p_ai_db_refused()
    {
      global $page;
      $page['errors'][] = p_ai_db_refused_message();
    }
  }
  return;
}

// before the stops below: a tag or a photo deleted while the account is invalid or the plugin
// outdated must not leave its vector behind
$events_functions = P_AI_PATH.'include/events.inc.php';
add_event_handler('delete_tags', 'p_ai_delete_tags', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);
add_event_handler('delete_elements', 'p_ai_delete_elements', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);

$is_valid_account = p_ai_check_account();
if (!$is_valid_account)
{
  add_event_handler('ws_add_methods', 'p_ai_add_setup_methods', EVENT_HANDLER_PRIORITY_NEUTRAL, P_AI_PATH.'include/ws_functions.inc.php');

  if (defined('IN_ADMIN'))
  {
    // the setup screen of admin.php needs the plugin css
    add_event_handler('loc_begin_admin_page', 'p_ai_loc_begin_admin_page_load_tw', EVENT_HANDLER_PRIORITY_NEUTRAL, P_AI_PATH.'include/events_admin.inc.php');
    add_event_handler('loc_end_admin', 'p_ai_loc_end_admin_setup', EVENT_HANDLER_PRIORITY_NEUTRAL, P_AI_PATH.'include/events_admin.inc.php');
    add_event_handler('init', 'p_ai_invalid_account');
    function p_ai_invalid_account()
    {
      global $page;
      // the add photos page tells it in its upload options instead
      $admin_page = $_GET['page'] ?? '';
      if (!is_webmaster() || 0 === strpos($admin_page, 'plugin-'.P_AI_ID) || 'photos_add' === $admin_page)
      {
        return;
      }
      load_language('plugin.lang', P_AI_PATH);
      $page['warnings'][] = l10n('Piwigo AI needs to be configured before it can be used. <a href="%s">Configure Piwigo AI</a>', P_AI_ADMIN);
    }
  }
  return;
}

$is_plugin_outdated = conf_get_param('piwigo_ai_outdated', false);
if ($is_plugin_outdated)
{
  if (defined('IN_ADMIN'))
  {
    add_event_handler('init', 'p_ai_outdated_error');
    function p_ai_outdated_error()
    {
      global $page;
      load_language('plugin.lang', P_AI_PATH);
      $page['errors'][] = l10n('Piwigo AI is outdated, please update the plugin. (If you have updated the plugin but the message persists, deactivate and reactivate the plugin.)');
    }
  }
  return;
}

add_event_handler('init', 'p_ai_init');

$ws_functions = P_AI_PATH.'include/ws_functions.inc.php';

add_event_handler('ws_add_methods', 'p_ai_add_methods', EVENT_HANDLER_PRIORITY_NEUTRAL, $ws_functions);
add_event_handler('loc_end_add_uploaded_file', 'p_ai_loc_end_add_uploaded_file', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);
add_event_handler('loc_end_picture', 'p_ai_loc_end_picture', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);
add_event_handler('get_search_allwords_fields', 'p_ai_get_search_allwords_fields', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);
add_event_handler('ws_invoke_allowed', 'p_ai_ws_invoke_allowed_tags', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);
add_event_handler('sendResponse', 'p_ai_ws_send_response_tags', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_functions);

if (defined('IN_ADMIN'))
{
  include_once(P_AI_PATH . 'include/admin_functions.inc.php');
  $events_admin = P_AI_PATH.'include/events_admin.inc.php';
  add_event_handler('loc_begin_admin_page', 'p_ai_loc_begin_admin_page_load_tw', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_admin);
  add_event_handler('loc_end_admin', 'p_ai_loc_end_admin', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_admin);

  // batch manager apply action
  add_event_handler('element_set_global_action', 'p_ai_element_set_global_action', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_admin);
  // batch manager display action
  add_event_handler('loc_begin_element_set_global', 'p_ai_element_set_global_add_action', EVENT_HANDLER_PRIORITY_NEUTRAL, $events_admin); 
}