<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

// +-----------------------------------------------------------------------+
// | Check Access and exit when user status is not ok                      |
// +-----------------------------------------------------------------------+

check_status(ACCESS_ADMINISTRATOR);

// +-----------------------------------------------------------------------+
// | template init                                                         |
// +-----------------------------------------------------------------------+

global $template;

// until then the page shows that the message was sent, instead of the form
$next_at = (int) conf_get_param('piwigo_ai_feedback_sent_at', 0) + P_AI_FEEDBACK_WAIT;

$template->assign('P_AI_FEEDBACK_NEXT_AT', $next_at > time() ? $next_at : 0);

// the Credits page links here to ask for more credits
$template->assign('P_AI_FEEDBACK_CREDITS', 'credits' === ($_GET['subject'] ?? null));

$template->set_filename('p_ai_admin_content', P_AI_REALPATH . '/admin/template/feedback.tpl');
