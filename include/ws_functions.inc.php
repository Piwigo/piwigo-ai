<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

include_once(PHPWG_ROOT_PATH.'admin/include/functions.php');

/**
 * `Piwigo AI` : add new pwg method
 */
function p_ai_add_methods($arr)
{
  $service = &$arr[0];

  $service->addMethod(
    'pwg.ai.callback',
    'p_ws_ai_callback',
    array(
      'account_id' => array(),
      'ticket' => array(),
    ),
    'Save a ticket pushed by the AI server: an analysis, a batch of tag embeddings or the end of an indexation',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => false,
    )
  );

  $service->addMethod(
    'pwg.ai.config',
    'p_ws_ai_config',
    array(
      'is_accessible' => array(
        'type' => WS_TYPE_BOOL
      ),
      'description_prefix' => array(
        'flags'=>WS_PARAM_OPTIONAL,
      ),
      'display_ai_description' => array(
        'flags' => WS_PARAM_OPTIONAL,
        'type' => WS_TYPE_BOOL,
      ),
      'search_ai_texts' => array(
        'flags' => WS_PARAM_OPTIONAL,
        'type' => WS_TYPE_BOOL,
      ),
      'tags_mode' => array(
        'flags' => WS_PARAM_OPTIONAL,
      ),
      'pwg_token' => array(),
    ),
    'Change Piwigo AI configuration',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.check_tickets',
    'p_ws_ai_check_tickets',
    array(
      'pwg_token' => array(
        'flags' => WS_PARAM_OPTIONAL,
      ),
      'force' => array(
        'default' => false,
        'flags'   => WS_PARAM_OPTIONAL,
        'type' => WS_TYPE_BOOL,
      ),
      'exec_id' => array(
        'default' => null,
        'flags'   => WS_PARAM_OPTIONAL,
      ),
      'iteration' => array(
        'default' => 0,
        'flags'   => WS_PARAM_OPTIONAL,
        'type'    => WS_TYPE_INT,
      ),
    ),
    'Check Piwigo AI tickets available for callback',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => false,
    )
  );

  $service->addMethod(
    'pwg.ai.index_tags',
    'p_ws_ai_index_tags',
    array(
      'pwg_token' => array(),
    ),
    'Send the tags without embedding to the AI server, as one indexation.',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.tags_indexation',
    'p_ws_ai_tags_indexation',
    array(),
    'Returns how many tags are indexed and whether an indexation is in progress.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.similar_tags',
    'p_ws_ai_similar_tags',
    array(
      'tag_id' => array('type' => WS_TYPE_ID),
    ),
    'Returns the indexed tags closest to a tag, with their similarity.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.search',
    'p_ws_ai_search',
    array(
      'query' => array(),
      'pwg_token' => array(),
    ),
    'Returns the photos closest to a description, with their similarity. Only the photos that have an embedding are searched.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.duplicate_tags',
    'p_ws_ai_duplicate_tags',
    array(),
    'Returns the pairs of indexed tags close enough to be duplicates, each from the tag to remove to the tag to keep.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.dismiss_tag_pair',
    'p_ws_ai_dismiss_tag_pair',
    array(
      'tag_id' => array('type' => WS_TYPE_ID),
      'other_tag_id' => array('type' => WS_TYPE_ID),
      'pwg_token' => array(),
    ),
    'Marks two tags as not being duplicates: the pair leaves the duplicate tags.',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.tickets.getList',
    'p_ws_ai_tickets_getList',
    array(
      'status' => array(
        'default' => null,
        'flags'   => WS_PARAM_OPTIONAL,
      ),
      'image_id' => array(
        'default' => null,
        'type'    => WS_TYPE_ID,
        'flags'   => WS_PARAM_OPTIONAL,
      ),
      'per_page' => array(
        'default' => 5,
        'maxValue' => 100,
        'type'    => WS_TYPE_INT|WS_TYPE_POSITIVE,
      ),
      'page' => array(
        'default' => 0,
        'type'    => WS_TYPE_INT|WS_TYPE_POSITIVE,
      ),
      'order' => array(
        'default' => 'created_at',
        'flags'   => WS_PARAM_OPTIONAL,
      ),
      'order_direction' => array(
        'default' => 'DESC',
        'flags'   => WS_PARAM_OPTIONAL,
      ),
    ),
    'Returns the list of Piwigo AI tickets with optional filtering and sorting.',
    null,
    array(
      'hidden'    => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.retry_failed',
    'p_ws_ai_retry_failed',
    array(
      'pwg_token' => array(),
    ),
    'Re-submit all failed tickets to the AI server.',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.purge_tickets',
    'p_ws_ai_purge_tickets',
    array(
      'pwg_token' => array(),
      'status' => array(),
    ),
    'Delete tickets by status.',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.analysis_state',
    'p_ws_ai_analysis_state',
    array(
      'image_id' => array('type' => WS_TYPE_ID),
    ),
    'Returns where the analysis of a photo stands: pending, completed with its date, or none.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.status',
    'p_ws_ai_status',
    array(
      'calls' => array(),
    ),
    'Returns the answers of several read methods at once, for a page that follows what changes on the server. calls: a JSON list of {"method": "pwg.ai.analysis_state", "params": {"image_id": 1}}, '.P_AI_STATUS_MAX_CALLS.' at most. GET only.',
    null,
    array(
      'hidden' => false,
      'post_only' => false,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.analyze_image',
    'p_ws_ai_analyze_image',
    array(
      'image_id' => array('type' => WS_TYPE_ID),
      'caption' => array('default' => false, 'type' => WS_TYPE_BOOL),
      'tagging' => array('default' => false, 'type' => WS_TYPE_BOOL),
      'ocr' => array('default' => false, 'type' => WS_TYPE_BOOL),
      'embedding' => array('default' => false, 'type' => WS_TYPE_BOOL),
      'pwg_token' => array(),
    ),
    'Send a photo to the AI server for analysis.',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.refresh_credits',
    'p_ws_ai_refresh_credits',
    array(
      'pwg_token' => array(),
    ),
    'Ask the AI server for the credits, the usage and the costs, when what the plugin keeps of them is too old.',
    null,
    array(
      'hidden' => true,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.feedback',
    'p_ws_ai_feedback',
    array(
      'subject' => array(),
      'message' => array(),
      'pwg_token' => array(),
    ),
    'Send a bug report, a feedback or a request for credits to the Piwigo AI team.',
    null,
    array(
      'hidden' => true,
      'post_only' => true,
      'admin_only' => true,
    )
  );

}

/**
 * `Piwigo AI` : the only methods available while the plugin has no account
 */
function p_ai_add_setup_methods($arr)
{
  $service = &$arr[0];

  $service->addMethod(
    'pwg.ai.setup_request',
    'p_ws_ai_setup_request',
    array(
      'email' => array(),
      'mode' => array(),
      'pwg_token' => array(),
    ),
    'Ask the AI server to send the activation code of a new Piwigo AI account by email',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );

  $service->addMethod(
    'pwg.ai.setup_verify',
    'p_ws_ai_setup_verify',
    array(
      'code' => array(),
      'pwg_token' => array(),
    ),
    'Activate the Piwigo AI account with the code received by email',
    null,
    array(
      'hidden' => false,
      'post_only' => true,
      'admin_only' => true,
    )
  );
}

/**
 * `WS Piwigo AI` : Ask the activation code of a new account
 */
function p_ws_ai_setup_request($params)
{
  global $user;

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui() || !is_webmaster())
  {
    return new PwgError(401, 'Access Denied');
  }

  load_language('plugin.lang', P_AI_PATH);

  $email = trim($params['email']);
  if (!email_check_format($email))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, l10n('This email address is not valid.'));
  }

  if (!in_array($params['mode'], array('public', 'private'), true))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid mode');
  }

  $response = p_ai_post('/signups', array(
    'email' => $email,
    'language' => $user['language'],
  ));

  if (429 === ($response['status'] ?? null))
  {
    return new PwgError(429, l10n('Too many codes were requested. Try again later.'));
  }

  if (!empty($response['errors']))
  {
    return new PwgError(400, p_ai_error_message($response));
  }

  if (empty($response['signup_id']))
  {
    return new PwgError(500, l10n('Invalid response from the Piwigo AI server'));
  }

  conf_update_param('piwigo_ai_signup', array(
    'signup_id' => $response['signup_id'],
    'email' => $email,
    'mode' => $params['mode'],
    'expires_at' => time() + (int) ($response['expires_in'] ?? 0),
  ), true);

  return array('email' => $email);
}

/**
 * `WS Piwigo AI` : Activate the account with the code received by email
 */
function p_ws_ai_setup_verify($params)
{
  global $conf;

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui() || !is_webmaster())
  {
    return new PwgError(401, 'Access Denied');
  }

  load_language('plugin.lang', P_AI_PATH);

  if (!preg_match('/^\d{6}$/', $params['code']))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, l10n('This code is not correct.'));
  }

  $signup = p_ai_pending_signup();
  if (null === $signup)
  {
    return new PwgError(410, l10n('This code is no longer valid. Ask for a new one.'));
  }

  $response = p_ai_post('/signups/'.rawurlencode($signup['signup_id']).'/verify', array(
    'code' => $params['code'],
    'origin_hash' => p_ai_origin_hash(),
  ));
  $status = $response['status'] ?? null;

  if (410 === $status)
  {
    conf_delete_param('piwigo_ai_signup');
    return new PwgError(410, l10n('This code is no longer valid. Ask for a new one.'));
  }

  if (422 === $status)
  {
    return new PwgError(422, l10n('This code is not correct.'));
  }

  if (!empty($response['errors']))
  {
    return new PwgError(400, p_ai_error_message($response));
  }

  if (empty($response['account_id']) || empty($response['api_key']))
  {
    return new PwgError(500, l10n('Invalid response from the Piwigo AI server'));
  }

  // set before the ping, which needs the key
  $conf['piwigo_ai']['account_id'] = $response['account_id'];
  $conf['piwigo_ai']['api_key'] = $response['api_key'];

  $wants_public = 'public' === $signup['mode'];
  $conf['piwigo_ai']['is_accessible'] = $wants_public && p_ai_ping();

  conf_update_param('piwigo_ai', $conf['piwigo_ai'], true);
  conf_delete_param('piwigo_ai_signup');

  // shown by the core on the page opened after the activation
  $_SESSION['page_infos'][] = l10n('Piwigo AI is activated.');
  if ($wants_public && !$conf['piwigo_ai']['is_accessible'])
  {
    $_SESSION['page_warnings'][] = l10n('The Piwigo AI server cannot reach this Piwigo, it has to stay private.');
  }

  return true;
}

/**
 * `WS Piwigo AI` : Endpoint for server ai to callback the result
 */
function p_ws_ai_callback($params)
{
  global $conf;

  if (empty($params['account_id']) || empty($conf['piwigo_ai']['account_id']))
  {
    return new PwgError(401, 'Missing account_id');
  }

  if (!hash_equals($conf['piwigo_ai']['account_id'], $params['account_id']))
  {
    return new PwgError(401, 'Invalid account_id');
  }

  // piwigo applies addslashes() to every param: stripslashes gives back the JSON sent by the backend
  $ticket = json_decode(stripslashes($params['ticket']), true);

  if (!is_array($ticket) || empty($ticket['id']) || empty($ticket['status']))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid ticket');
  }

  if (!empty($ticket['parent_uuid']))
  {
    if (!p_ai_is_tags_indexation($ticket['parent_uuid']))
    {
      return new PwgError(404, 'Indexation not found');
    }

    p_ai_save_tags_batch($ticket);
    return 'Batch saved';
  }

  if ('embed_tags' === ($ticket['type'] ?? null))
  {
    if (!p_ai_is_tags_indexation($ticket['id']))
    {
      return new PwgError(404, 'Indexation not found');
    }

    // the backend acknowledges it on success: an error makes it push again later, to deliver the rest
    p_ai_drain_tags_indexation($ticket['id'], 10);
    if (p_ai_is_tags_indexation($ticket['id'], 'pending'))
    {
      return new PwgError(503, 'Batches not delivered yet');
    }

    return 'Indexation completed';
  }

  $save_ticket = p_ai_save_ticket($ticket);

  if (isset($save_ticket['errors']))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, $save_ticket['errors']);
  }

  return $save_ticket;
}

/**
 * `WS Piwigo AI` : Update PiwigoAI configuration
 */
function p_ws_ai_config($params)
{
  global $conf;
  
  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  $prefix_desc = !empty($params['description_prefix'])
    ? strip_tags(stripslashes(trim($params['description_prefix'])))
    : null;

  $is_accessible = pwg_db_real_escape_string($params['is_accessible']) == 1 ? true : false;
  if ($is_accessible && empty($conf['piwigo_ai']['is_accessible']) && !p_ai_ping())
  {
    return new PwgError(400, l10n('The Piwigo AI server cannot reach this Piwigo, it has to stay private.'));
  }

  $new_conf = array(
    'is_accessible' => $is_accessible,
    'description_prefix' => $prefix_desc,
  );
  if (isset($params['display_ai_description']))
  {
    $new_conf['display_ai_description'] = filter_var($params['display_ai_description'], FILTER_VALIDATE_BOOLEAN);
  }
  if (isset($params['search_ai_texts']))
  {
    $new_conf['search_ai_texts'] = filter_var($params['search_ai_texts'], FILTER_VALIDATE_BOOLEAN);
  }
  if (isset($params['tags_mode']))
  {
    if (!in_array($params['tags_mode'], array('smart', 'closed'), true))
    {
      return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid tags mode');
    }
    $tags_state = p_ai_get_tags_indexation_state();
    if ('closed' === $params['tags_mode'] && 0 === $tags_state['indexed'])
    {
      return new PwgError(400, l10n('Index your tags first, from the overview: the closed mode only chooses among the indexed tags.'));
    }
    $new_conf['tags_mode'] = $params['tags_mode'];
  }
  conf_update_param('piwigo_ai', array_merge($conf['piwigo_ai'], $new_conf), true);
  return 'Configuration saved';
}

/**
 * `WS Piwigo AI` : Check Piwigo AI tickets available for callback
 */
function p_ws_ai_check_tickets($params)
{
  global $logger;

  // to prevent fire and forget
  @ignore_user_abort(true);

  if (connected_with_pwg_ui())
  {
    if (isset($params['pwg_token']))
    {
      if (get_pwg_token() != $params['pwg_token'])
      {
        $logger->error('[PIWIGO_AI][CHECK TICKETS] Invalid pwg_token authentication');
        return new PwgError(401, l10n('Invalid authentication'));
      }

      if (!is_admin())
      {
        $logger->error('[PIWIGO_AI][CHECK TICKETS] Invalid admin authentication');
        return new PwgError(403, l10n('Forbidden'));
      }
    }
    else
    {
      $logger->error('[PIWIGO_AI][CHECK TICKETS] Missing pwg_token');
      return new PwgError(401, l10n('Missing pwg_token'));
    }
  }

  if ($params['force'])
  {
    // an administrator takes the lock from the automatic check, which stops at its next turn:
    // only another manual check makes this one wait
    $lock = (string)conf_get_param('ai_check_tickets_running', '');
    if (0 === strpos($lock, 'manual-') && p_ai_check_tickets_running())
    {
      return new PwgError(409, l10n('Automatic ticket verification is already in progress.'));
    }

    p_ai_refresh_check_lock('manual');
  }
  else
  {
    $stored = conf_get_param('ai_check_tickets_running', null);
    if (!$stored)
    {
      return new PwgError(403, l10n('No exec running'));
    }

    list($stored_exec_id, $time_exec) = explode('-', $stored);
    if (!hash_equals($stored_exec_id, $params['exec_id']))
    {
      $logger->error('[PIWIGO_AI][CHECK TICKETS] Invalid exec_id');
      return new PwgError(403, l10n('Invalid exec_id'));
    }
  }

  // asked by an administrator, the photos kept for later are tried now, not 10 minutes after their last attempt
  $count = $params['force']
    ? p_ai_send_unsent_tickets(null, 10, 1)
    : p_ai_send_unsent_tickets($params['exec_id']);

  foreach (p_ai_get_pending_tags_indexations() as $indexation_id)
  {
    $count += p_ai_drain_tags_indexation($indexation_id, 20, $params['force'] ? 'manual' : $params['exec_id']);
  }

  $pending_tickets = p_ai_get_pending_tickets();
  if (empty($pending_tickets))
  {
    return p_ai_check_tickets_next($params, $count);
  }

  $polled = p_ai_post('/tickets/poll', array('ticket_ids' => array_keys($pending_tickets)));

  if (isset($polled['errors']) || !isset($polled['data']))
  {
    $logger->error('[PIWIGO_AI][CHECK TICKETS] Unable to retrieves result from AI Server');
    pwg_unique_exec_ends('ai_check_tickets', $params['force'] ? 'manual' : null);
    return new PwgError(500, l10n('Error with AI Server'));
  }

  $sorted = p_ai_sort_polled_tickets(array_keys($pending_tickets), $polled['data']);

  $to_ack = array();
  $saved = p_ai_save_tickets($sorted['to_save'], $pending_tickets);
  foreach ($saved as $ticket_id => $res)
  {
    if (!isset($res['errors']))
    {
      $count++;
      $to_ack[] = $ticket_id;
    }
  }

  // tell the AI server it can purge the results we durably saved
  if (!empty($to_ack))
  {
    p_ai_post('/tickets/ack', array('ticket_ids' => $to_ack));
  }

  // not found / acknowledged / expired will never resolve, fail them so they leave the queue
  $failed_by_message = array();
  foreach ($sorted['failed'] as $ticket_id => $message)
  {
    $failed_by_message[$message][] = '"'.pwg_db_real_escape_string($ticket_id).'"';
  }
  foreach ($failed_by_message as $message => $ids)
  {
    pwg_query('
UPDATE '.P_AI_TICKETS_TABLE.'
  SET status = \'failed\'
    , failed_message = \''.pwg_db_real_escape_string($message).'\'
  WHERE ticket_id IN ('.implode(',', $ids).')
;');
    $count += count($ids);
  }

  return p_ai_check_tickets_next($params, $count);
}

function p_ai_check_tickets_next($params, $count)
{
  // continue only while a round actually resolves something; the cap is a safety bound
  $iteration = (int)$params['iteration'];
  $has_more = !$params['force']
    && $count > 0
    && $iteration < 20
    && (count(p_ai_get_pending_tickets()) > 0
      || count(p_ai_get_pending_tags_indexations()) > 0
      || p_ai_has_ticket_to_send());

  if ($has_more)
  {
    // hold the same lock across the whole chain so no parallel seed can start
    p_ai_refresh_check_lock($params['exec_id']);
    sleep(5);
    p_ai_fire_check_worker($params['exec_id'], $iteration + 1);
  }
  else
  {
    pwg_unique_exec_ends('ai_check_tickets', $params['force'] ? 'manual' : null);
  }

  return array(
    'processed' => $count,
    'usage_wait_until' => p_ai_usage_wait_until() ?: null,
  );
}

/**
 * `WS Piwigo AI` : Send the tags without embedding to the AI server
 */
function p_ws_ai_index_tags($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  $result = p_ai_index_tags();

  if (isset($result['errors']))
  {
    return new PwgError($result['code'] ?? 500, $result['errors']);
  }

  return $result;
}

/**
 * `WS Piwigo AI` : State of the tags indexation
 */
function p_ws_ai_tags_indexation($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  return p_ai_get_tags_indexation_state();
}

/**
 * `WS Piwigo AI` : Search the photos by a description, with the vectors of the photos
 */
function p_ws_ai_search($params)
{
  // it costs usage: not to be triggered from another site
  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  // piwigo applies addslashes() to every param
  $result = p_ai_search_images(stripslashes($params['query']));
  if (isset($result['error']))
  {
    return new PwgError(400, $result['error']);
  }

  list($total) = pwg_db_fetch_row(pwg_query('
SELECT COUNT(*)
  FROM '.IMAGES_TABLE.'
;'));

  $images = array();
  foreach ($result['images'] as $image_id => $score)
  {
    $images[] = array('id' => (int)$image_id, 'score' => round((float)$score, 4));
  }

  return array(
    'images' => $images,
    'searchable' => $result['searchable'],
    'total' => (int)$total,
  );
}

/**
 * `WS Piwigo AI` : the 10 indexed tags closest to a tag
 */
function p_ws_ai_similar_tags($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  $tags = p_ai_similar_tags($params['tag_id'], p_ai_conf_score('piwigo_ai_tags_similar_score', 0.85), 10);

  return array(
    'indexed' => null !== $tags,
    'tags' => null !== $tags ? $tags : array(),
  );
}

/**
 * `WS Piwigo AI` : the pairs of indexed tags close enough to be duplicates
 */
function p_ws_ai_duplicate_tags($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  // one pair more than shown tells whether there are others
  $pairs = p_ai_duplicate_tags(p_ai_conf_score('piwigo_ai_tags_duplicate_score', 0.95), P_AI_DUPLICATE_PAIRS + 1);

  return array(
    'pairs' => array_slice($pairs, 0, P_AI_DUPLICATE_PAIRS),
    'more' => count($pairs) > P_AI_DUPLICATE_PAIRS,
  );
}

/**
 * `WS Piwigo AI` : two tags that are not duplicates
 */
function p_ws_ai_dismiss_tag_pair($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  $tag_ids = array_unique(array((int)$params['tag_id'], (int)$params['other_tag_id']));
  if (2 !== count($tag_ids))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'A pair needs two tags');
  }

  list($count) = pwg_db_fetch_row(pwg_query('
SELECT COUNT(*)
  FROM '.TAGS_TABLE.'
  WHERE id IN ('.implode(',', $tag_ids).')
;'));
  if (2 != $count)
  {
    return new PwgError(404, 'Tag not found');
  }

  p_ai_dismiss_tag_pair($params['tag_id'], $params['other_tag_id']);

  return array('dismissed' => true);
}

/**
 * `WS Piwigo AI` : Return paginated, filtered and sorted ticket list
 */
function p_ws_ai_tickets_getList($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  $allowed_order_fields = array('created_at', 'status', 'cost', 'process_time', 'image_id', 'ticket_id');
  $allowed_status = array('pending', 'completed', 'failed');

  $order_field = in_array($params['order'], $allowed_order_fields)
    ? $params['order']
    : 'created_at';

  $order_direction = strtoupper($params['order_direction']) === 'ASC' ? 'ASC' : 'DESC';

  $where_clauses = array();

  if (!empty($params['status']))
  {
    $status = pwg_db_real_escape_string($params['status']);
    if (!in_array($status, $allowed_status))
    {
      return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid status value. Allowed: ' . implode(', ', $allowed_status));
    }
    $where_clauses[] = 'pending' === $status
      ? 't.status IN ("unsent", "pending")'
      : 't.status = "' . $status . '"';
  }

  if (!empty($params['image_id']))
  {
    $where_clauses[] = 't.image_id = ' . intval($params['image_id']);
  }

  $where_sql = count($where_clauses) > 0
    ? 'WHERE ' . implode(' AND ', $where_clauses)
    : '';

  $per_page = intval($params['per_page']);
  $page = intval($params['page']);
  $offset = $page * $per_page;

  $query = '
SELECT COUNT(*) AS nb
  FROM ' . P_AI_TICKETS_TABLE . ' AS t
  ' . $where_sql . '
;';
  $count_result = pwg_db_fetch_assoc(pwg_query($query));
  $total_count = intval($count_result['nb']);

  $query = '
SELECT t.*, i.file, i.name
  FROM ' . P_AI_TICKETS_TABLE . ' AS t
  LEFT JOIN ' . IMAGES_TABLE . ' AS i ON i.id = t.image_id
  ' . $where_sql . '
  ORDER BY t.' . $order_field . ' ' . $order_direction . '
  LIMIT ' . $per_page . '
  OFFSET ' . $offset . '
;';

  $tickets = query2array($query);

  foreach ($tickets as $i => $ticket)
  {
    $ticket['created_at_format'] = format_date($ticket['created_at'], array('day', 'month', 'year', 'hour'));
    $tickets[$i] = $ticket;
  }

  return array(
    'paging' => array(
      'page' => $page,
      'per_page' => $per_page,
      'total' => $total_count,
      'total_pages' => ceil($total_count / $per_page),
    ),
    'tickets' => $tickets,
  );
}

/**
 * `WS Piwigo AI` : Re-submit all failed tickets to the AI server
 */
function p_ws_ai_retry_failed($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  $query = '
SELECT id, image_id, options
  FROM ' . P_AI_TICKETS_TABLE . '
  WHERE status = \'failed\'
    AND type = \'analysis\'
;';

  $failed_tickets = query2array($query);

  if (empty($failed_tickets))
  {
    return array('retried' => 0);
  }

  $count = 0;
  foreach ($failed_tickets as $ticket)
  {
    $image = get_image_infos($ticket['image_id']);
    if (empty($image))
    {
      continue;
    }

    $options = json_decode($ticket['options'], true) ?: array();

    pwg_query('
DELETE FROM ' . P_AI_TICKETS_TABLE . '
  WHERE id = ' . (int)$ticket['id'] . '
');

    $response = p_ai_submit_image($image, $options);
    if (empty($response['errors']) && empty($response['skipped']))
    {
      $count++;
    }
  }

  return array('retried' => $count);
}

/**
 * `WS Piwigo AI` : Delete tickets by status
 */
function p_ws_ai_purge_tickets($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  $allowed = array('failed');
  $status = pwg_db_real_escape_string($params['status']);

  if (!in_array($status, $allowed))
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid status. Allowed: failed');
  }

  $count_query = pwg_query('SELECT COUNT(*) FROM ' . P_AI_TICKETS_TABLE . ' WHERE status = "' . $status . '"');
  list($count) = pwg_db_fetch_row($count_query);

  pwg_query('DELETE FROM ' . P_AI_TICKETS_TABLE . ' WHERE status = "' . $status . '"');

  return array('deleted' => intval($count));
}

/**
 * `WS Piwigo AI` : Send a photo to the AI server for analysis
 */
function p_ws_ai_analyze_image($params)
{
  global $conf;

  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (empty($conf['piwigo_ai']['api_key']))
  {
    return new PwgError(400, l10n('Piwigo AI API key is not configured'));
  }

  $options = array(
    'caption' => $params['caption'],
    'tagging' => $params['tagging'],
    'ocr' => $params['ocr'],
    'embedding' => $params['embedding'] || 'open' !== p_ai_tags_mode(),
  );

  if (!$options['caption'] && !$options['tagging'] && !$options['ocr'] && !$options['embedding'])
  {
    return new PwgError(400, l10n('Please select at least one Piwigo AI option'));
  }

  $image_info = get_image_infos($params['image_id']);
  if (empty($image_info))
  {
    return new PwgError(404, 'image_id not found');
  }

  // one analysis at a time per photo: a second one would cost a credit again
  if (p_ai_has_waiting_analysis($params['image_id']))
  {
    return new PwgError(409, l10n('An analysis of this photo is already pending. You can ask for a new one once it is finished.'));
  }

  $response = p_ai_submit_image($image_info, $options);

  if (isset($response['skipped']))
  {
    return new PwgError(400, l10n('Piwigo AI only analyses images'));
  }

  if (isset($response['errors']))
  {
    return new PwgError(500, $response['errors']);
  }

  // unsent: the AI server is unreachable, the ticket is kept and sent later
  return array(
    'status' => isset($response['unsent']) ? 'unsent' : 'pending',
    'message' => $response['unsent'] ?? null,
  );
}

/**
 * `WS Piwigo AI` : Where the analysis of a photo stands
 */
function p_ws_ai_analysis_state($params)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  include_once(P_AI_PATH.'include/admin_functions.inc.php');

  return p_ai_get_image_analysis_state($params['image_id']);
}

/**
 * `WS Piwigo AI` : Refresh the credits kept by the plugin, called by the administration pages
 */
function p_ws_ai_refresh_credits($params)
{
  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  if (p_ai_credits_are_stale())
  {
    p_ai_refresh_credits();
  }

  return 'Credits checked';
}

/**
 * `WS Piwigo AI` : Send a message to the Piwigo AI team, from the Bug and feedback page
 */
function p_ws_ai_feedback($params)
{
  if (get_pwg_token() != $params['pwg_token'])
  {
    return new PwgError(403, l10n('Invalid security token'));
  }

  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  // piwigo applies addslashes() to every param
  $message = trim(stripslashes($params['message']));
  if ('' === $message)
  {
    return new PwgError(400, 'Empty message');
  }

  $response = p_ai_post('/feedback', array(
    'subject' => stripslashes($params['subject']),
    'message' => $message,
  ));

  if (isset($response['errors']))
  {
    if (429 === ($response['status'] ?? null))
    {
      return new PwgError(429, l10n('You have already sent a message recently. Please try again later.'));
    }

    return new PwgError(400, p_ai_error_message($response));
  }

  conf_update_param('piwigo_ai_feedback_sent_at', time(), true);

  return array('next_at' => time() + P_AI_FEEDBACK_WAIT);
}

/**
 * `WS Piwigo AI` : The answers of several read methods at once. Each method is invoked as if
 * it were called alone: same checks, same answer, under stat ok or fail
 */
function p_ws_ai_status($params, &$service)
{
  if (!connected_with_pwg_ui())
  {
    return new PwgError(401, 'Access Denied');
  }

  // read methods only: the core refuses a post_only method outside a POST request
  if (PwgServer::isPost())
  {
    return new PwgError(405, 'This method requires HTTP GET');
  }

  // piwigo applies addslashes() to every param: stripslashes gives back the JSON sent by the page
  $calls = json_decode(stripslashes($params['calls']), true);

  if (!is_array($calls) || count($calls) > P_AI_STATUS_MAX_CALLS)
  {
    return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid calls');
  }

  $answers = array();
  foreach ($calls as $call)
  {
    $method = $call['method'] ?? null;
    $call_params = $call['params'] ?? array();

    if (!is_string($method) || !is_array($call_params) || 'pwg.ai.status' === $method)
    {
      $answers[] = array('stat' => 'fail', 'err' => WS_ERR_INVALID_METHOD, 'message' => 'Method name is not valid');
      continue;
    }

    // the methods expect their params escaped, as piwigo does for every request
    array_walk_recursive($call_params, function (&$value) {
      if (is_string($value))
      {
        $value = addslashes($value);
      }
    });

    $result = $service->invoke($method, $call_params);

    $answers[] = $result instanceof PwgError
      ? array('stat' => 'fail', 'err' => $result->code(), 'message' => $result->message())
      : array('stat' => 'ok', 'result' => $result);
  }

  // a PwgError sets the HTTP status of the whole answer: here each call carries its own
  set_status_header(200);

  return $answers;
}
