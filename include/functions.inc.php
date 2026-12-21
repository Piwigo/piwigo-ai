<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

function p_ai_init()
{
  global $conf, $template;

  load_language('plugin.lang', P_AI_PATH);
  $conf['piwigo_ai'] = safe_unserialize($conf['piwigo_ai']);
  $config_updated = false;
  if (!isset($conf['piwigo_ai']['display_ai_description']))
  {
    $conf['piwigo_ai']['display_ai_description'] = false;
    $config_updated = true;
  }
  if (!isset($conf['piwigo_ai']['search_ai_texts']))
  {
    $conf['piwigo_ai']['search_ai_texts'] = true;
    $config_updated = true;
  }
  if ($config_updated)
  {
    conf_update_param('piwigo_ai', $conf['piwigo_ai'], true);
  }

  // don't re-seed from the check_tickets worker request itself
  $is_check_tickets_request = ($_REQUEST['method'] ?? '') == 'pwg.ai.check_tickets';

  if (!$is_check_tickets_request)
  {
    p_ai_check_tickets();
  }

  $template->assign(array(
    'P_AI_PATH' => P_AI_PATH,
  ));
}

function p_ai_decode_response($res, $status)
{
  if (426 === $status)
  {
    conf_update_param('piwigo_ai_outdated', true, true);
  }

  $decoded = json_decode($res, true);

  if ($status >= 400)
  {
    $first_error = is_array($decoded['errors'] ?? null) ? reset($decoded['errors']) : null;

    return array(
      'errors' => $first_error[0] ?? $decoded['message'] ?? l10n('An error occurred with the Piwigo AI server'),
      'status' => $status,
      'body' => $decoded,
    );
  }

  if (!is_array($decoded))
  {
    return array(
      'errors' => l10n('Invalid response from the Piwigo AI server'),
      'status' => $status,
    );
  }

  return $decoded;
}

// no status: the server did not answer at all
function p_ai_error_message(array $response)
{
  if (empty($response['status']))
  {
    return l10n('Piwigo AI server unreachable');
  }

  if (401 === $response['status'])
  {
    return l10n('No API key configured or the key is invalid. Please check your settings.');
  }

  return $response['errors'] ?? l10n('An error occurred with the Piwigo AI server');
}

function p_ai_request($method, $path, $data = null, $multipart = false, $timeout = 10)
{
  global $conf;

  $headers = p_ai_default_headers();
  $curl_options = array(
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => $timeout,
    CURLOPT_USERAGENT => 'PiwigoAI Plugin',
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
  );

  if (null !== $data)
  {
    if ($multipart)
    {
      $curl_options[CURLOPT_POSTFIELDS] = $data;
    }
    else
    {
      $headers[] = 'Content-Type: application/json';
      $curl_options[CURLOPT_POSTFIELDS] = json_encode($data);
    }
  }

  $curl_options[CURLOPT_HTTPHEADER] = $headers;

  $req = curl_init(rtrim($conf['piwigo_ai']['url_server_ai'], '/') . '/api/v1' . $path);
  curl_setopt_array($req, $curl_options);
  $res = curl_exec($req);
  $error = false === $res ? curl_error($req) : null;
  $status = (int) curl_getinfo($req, CURLINFO_HTTP_CODE);

  if (version_compare(PHP_VERSION, '8', '<'))
  {
    // https://php.net/manual/en/function.curl-close.php
    curl_close($req);
  }

  if (false === $res)
  {
    return array('errors' => $error);
  }

  return p_ai_decode_response($res, $status);
}

function p_ai_check_account()
{
  global $conf;
  $conf['piwigo_ai'] = safe_unserialize($conf['piwigo_ai']);

  // TODO: remove after closing beta access
  $conf['piwigo_ai']['account_id'] = $conf['piwigo_ai_beta_account_id'] ?? $conf['piwigo_ai']['account_id'] ?? null;
  $conf['piwigo_ai']['api_key'] = $conf['piwigo_ai_beta_api_key'] ?? $conf['piwigo_ai']['api_key'] ?? null;
  $conf['piwigo_ai']['url_server_ai'] = $conf['piwigo_ai_beta_url'] ?? $conf['piwigo_ai']['url_server_ai'] ?? null;

  return !empty($conf['piwigo_ai']['account_id']) || !empty($conf['piwigo_ai']['api_key']);
}

// the signup waiting for its activation code, null when there is none or when it has expired
function p_ai_pending_signup()
{
  $signup = safe_unserialize(conf_get_param('piwigo_ai_signup', null));
  if (!is_array($signup) || empty($signup['signup_id']))
  {
    return null;
  }

  if (($signup['expires_at'] ?? 0) <= time())
  {
    conf_delete_param('piwigo_ai_signup');
    return null;
  }

  return $signup;
}

// tells this Piwigo from another one to the AI server, without telling its address
function p_ai_origin_hash()
{
  global $conf;

  return sha1('piwigo_ai'.$conf['secret_key']);
}

// the last answer of GET /credits: credits, usage, costs, and checked_at, the time of the last attempt
function p_ai_credits()
{
  $credits = safe_unserialize(conf_get_param('piwigo_ai_credits', null));

  return is_array($credits) ? $credits : null;
}

// a failed attempt counts too: a server that is down is not called again on every page
function p_ai_credits_are_stale()
{
  $credits = p_ai_credits();

  return (time() - (int) ($credits['checked_at'] ?? 0)) >= P_AI_CREDITS_MAX_AGE;
}

function p_ai_refresh_credits()
{
  $response = p_ai_get('/credits');

  $credits = p_ai_credits() ?? array();
  if (isset($response['credits']))
  {
    $credits = array(
      'credits' => $response['credits'],
      'usage' => $response['usage'] ?? null,
      'costs' => $response['costs'] ?? null,
    );
  }
  $credits['checked_at'] = time();
  conf_update_param('piwigo_ai_credits', $credits, true);

  return $response;
}

function p_ai_analyze($image, $callback, $options = [])
{
  $post_data = array(
    'caption' => ($options['caption'] ?? true) ? '1' : '0',
    'tagging' => ($options['tagging'] ?? true) ? '1' : '0',
    'ocr' => ($options['ocr'] ?? true) ? '1' : '0',
    'embedding' => ($options['embedding'] ?? true) ? '1' : '0',
    'tag_embeddings' => (($options['tagging'] ?? true) && ($options['embedding'] ?? true)) ? '1' : '0',
    'language' => get_default_language(),
  );

  if (null === $callback)
  {
    $mime_content_type = mime_content_type($image) ? mime_content_type($image) : 'application/octet-stream';
    $post_data['image'] = new CURLFile($image, $mime_content_type, basename($image));
  }
  else
  {
    $post_data['image_url'] = $image;
    $post_data['callback_url'] = $callback;
  }

  return p_ai_request('POST', '/tickets', $post_data, true, 300);
}

// the text a visitor reads: multilingual markup rendered, no html, what the AI embeds
function p_ai_tag_text(array $tag)
{
  $text = trigger_change('render_tag_name', $tag['name'], $tag);
  $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8');
  $text = trim((string)preg_replace('/\s+/u', ' ', $text));

  return mb_substr($text, 0, 255, 'UTF-8');
}

function p_ai_index_tags()
{
  global $conf, $logger;

  $query = '
SELECT t.id, t.name, t.url_name
  FROM '.TAGS_TABLE.' AS t
    LEFT JOIN '.P_AI_TAG_VECTORS_TABLE.' AS v ON v.tag_id = t.id
  WHERE v.tag_id IS NULL
  ORDER BY t.id
;';
  $tags = array();
  foreach (query2array($query) as $row)
  {
    $text = p_ai_tag_text($row);
    if ('' !== $text)
    {
      $tags[] = array('id' => (int)$row['id'], 'name' => $text);
    }
  }

  $total = count($tags);
  if (0 === $total)
  {
    return array('ticket_id' => null, 'sent' => 0, 'total' => 0);
  }

  $callback = empty($conf['piwigo_ai']['is_accessible'])
    ? null
    : get_absolute_root_url().'ws.php?format=json&method=pwg.ai.callback';

  $ticket = null;
  $sent = 0;
  foreach (array_chunk($tags, P_AI_TAGS_PER_REQUEST) as $chunk)
  {
    $data = array('tags' => $chunk);
    if (null === $ticket)
    {
      $data['total'] = $total;
      if (null !== $callback)
      {
        $data['callback_url'] = $callback;
      }
    }
    else
    {
      $data['ticket_uuid'] = $ticket['id'];
    }

    $response = p_ai_post('/tickets/embed/tags', $data, 60);

    if (null === $ticket && 409 === ($response['status'] ?? null) && !empty($response['body']['ticket_uuid']))
    {
      return p_ai_follow_tags_indexation($response['body']['ticket_uuid'], $callback);
    }

    if (!empty($response['errors']))
    {
      $logger->error('[PIWIGO_AI][INDEX TAGS] '.$sent.' of '.$total.' tags sent: '.$response['errors']);
      $message = p_ai_error_message($response);

      return null === $ticket
        ? array('errors' => $message, 'code' => 502)
        : array('errors' => l10n('%d of %d tags were sent: %s', $sent, $total, $message), 'code' => 502);
    }

    if (empty($response['data']['id']))
    {
      return array('errors' => l10n('No ticket ID in Piwigo AI response'), 'code' => 502);
    }

    if (null === $ticket)
    {
      p_ai_insert_tags_indexation($response['data']['id'], $callback, $response['data']);
    }

    $ticket = $response['data'];
    $sent += count($chunk);
  }

  single_update(
    P_AI_TICKETS_TABLE,
    array('options' => pwg_db_real_escape_string(json_encode($ticket['input'] ?? null))),
    array('ticket_id' => pwg_db_real_escape_string($ticket['id']))
  );

  return array('ticket_id' => $ticket['id'], 'sent' => $sent, 'total' => $total);
}

function p_ai_insert_tags_indexation($ticket_id, $callback, array $ticket = array())
{
  single_insert(
    P_AI_TICKETS_TABLE,
    array(
      'ticket_id'    => pwg_db_real_escape_string($ticket_id),
      'type'         => 'embed_tags',
      'status'       => 'pending',
      'use_callback' => null !== $callback ? 'true' : 'false',
      'cost'         => (int)($ticket['cost'] ?? 0),
      'options'      => pwg_db_real_escape_string(json_encode($ticket['input'] ?? null)),
    )
  );
}

// the backend already embeds tags of this gallery: follow that indexation if this Piwigo lost it
function p_ai_follow_tags_indexation($ticket_id, $callback)
{
  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE ticket_id = \''.pwg_db_real_escape_string($ticket_id).'\'
;';
  if (pwg_db_num_rows(pwg_query($query)))
  {
    return array('errors' => l10n('A tags indexation is already in progress.'), 'code' => 409);
  }

  p_ai_insert_tags_indexation($ticket_id, $callback);

  return array(
    'ticket_id' => $ticket_id,
    'sent' => 0,
    'total' => null,
    'message' => l10n('A tags indexation was already in progress, it is followed now.'),
  );
}

function p_ai_get_tags_indexation_state()
{
  list($total, $indexed) = pwg_db_fetch_row(pwg_query('
SELECT COUNT(*), COUNT(v.tag_id)
  FROM '.TAGS_TABLE.' AS t
    LEFT JOIN '.P_AI_TAG_VECTORS_TABLE.' AS v ON v.tag_id = t.id
;'));

  $last = pwg_db_fetch_assoc(pwg_query('
SELECT status, failed_message
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE type = \'embed_tags\'
  ORDER BY id DESC
  LIMIT 1
;'));
  $in_progress = 'pending' === ($last['status'] ?? null);

  return array(
    'total' => (int)$total,
    'indexed' => (int)$indexed,
    'to_index' => (int)$total - (int)$indexed,
    'in_progress' => $in_progress,
    'last_message' => $last && !$in_progress ? $last['failed_message'] : null,
  );
}

function p_ai_get_pending_tags_indexations()
{
  $query = '
SELECT ticket_id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'pending\'
    AND type = \'embed_tags\'
;';

  return query2array($query, null, 'ticket_id');
}

// replayable: the same batch may come from the callback and from the poll
function p_ai_save_tags_batch(array $batch)
{
  global $logger;

  if ('completed' !== ($batch['status'] ?? null))
  {
    return 0;
  }

  $result = $batch['result'] ?? array();
  $model = is_string($result['embedding_model'] ?? null) ? $result['embedding_model'] : null;

  $saved = 0;
  foreach ($result['tags'] ?? array() as $tag)
  {
    $vector = p_ai_valid_embedding($tag['embedding'] ?? null);
    if (empty($tag['id']) || null === $vector)
    {
      $logger->warn('[p_ai_save_tags_batch] Invalid embedding ignored for tag '.(int)($tag['id'] ?? 0));
      continue;
    }

    p_ai_save_tag_vector((int)$tag['id'], $vector, $model);
    $saved++;
  }

  return $saved;
}

function p_ai_save_tag_vector($tag_id, array $vector, $model)
{
  $model_sql = null !== $model ? '\''.pwg_db_real_escape_string(substr($model, 0, 255)).'\'' : 'NULL';

  // the id is read from the tags table: a tag deleted in the meantime gets no row
  pwg_query('
REPLACE INTO `'.P_AI_TAG_VECTORS_TABLE.'` (`tag_id`, `embedding`, `embedding_model`)
  SELECT id, VEC_FromText(\''.pwg_db_real_escape_string(json_encode($vector)).'\'), '.$model_sql.'
    FROM `'.TAGS_TABLE.'`
    WHERE id = '.(int)$tag_id.'
;');
}

// the lookup of tag_id_from_tag_name() in the core, without creating the tag: same name,
// same url name, or a name of a multilingual tag. $name is escaped, like the core expects it
function p_ai_find_tag_id($name)
{
  $ids = query2array('
SELECT id
  FROM '.TAGS_TABLE.'
  WHERE name = \''.$name.'\'
;', null, 'id');

  if (empty($ids))
  {
    $ids = query2array('
SELECT id
  FROM '.TAGS_TABLE.'
  WHERE url_name = \''.trigger_change('render_tag_url', $name).'\'
;', null, 'id');
  }

  if (empty($ids))
  {
    $sub_name_where = trigger_change('get_tag_name_like_where', array(), $name);
    if (count($sub_name_where))
    {
      $ids = query2array('
SELECT id
  FROM '.TAGS_TABLE.'
  WHERE '.implode(' OR ', $sub_name_where).'
;', null, 'id');
    }
  }

  return empty($ids) ? null : (int)$ids[0];
}

function p_ai_cosine(array $a, array $b)
{
  $dot = 0.0;
  $norm_a = 0.0;
  $norm_b = 0.0;
  foreach ($a as $i => $x)
  {
    $y = $b[$i] ?? 0.0;
    $dot += $x * $y;
    $norm_a += $x * $x;
    $norm_b += $y * $y;
  }

  return $norm_a > 0 && $norm_b > 0 ? $dot / sqrt($norm_a * $norm_b) : 0.0;
}

// a similarity set in the local config ($conf[$key]), or $default when it is not a number
// between 0 and 1
function p_ai_conf_score($key, $default)
{
  global $conf;

  $score = $conf[$key] ?? null;

  return is_numeric($score) && $score >= 0 && $score <= 1 ? (float)$score : $default;
}

// the indexed tags of the same model closest to a vector: tag id => similarity (1 - cosine distance)
function p_ai_nearest_tags(array $vector, $model, $limit)
{
  return query2array('
SELECT tag_id, 1 - VEC_DISTANCE_COSINE(embedding, VEC_FromText(\''.pwg_db_real_escape_string(json_encode($vector)).'\')) AS score
  FROM '.P_AI_TAG_VECTORS_TABLE.'
  WHERE embedding_model = \''.pwg_db_real_escape_string($model).'\'
  ORDER BY score DESC
  LIMIT '.(int)$limit.'
;', 'tag_id', 'score');
}

// the photos closest to a sentence, among those that have a vector of the model the AI server answers with:
// array('images' => array(image_id => score), 'searchable' => how many photos were compared), or array('error' => message)
function p_ai_search_images($text)
{
  $text = mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)$text)), 0, 255, 'UTF-8');
  if ('' === $text)
  {
    return array('error' => l10n('Describe the photos you are looking for'));
  }

  $response = p_ai_post('/embed/text', array('text' => $text));
  if (isset($response['errors']))
  {
    if (p_ai_is_usage_refusal($response))
    {
      return array('error' => l10n('Usage limit reached, try again when the next session starts'));
    }

    return array('error' => p_ai_error_message($response));
  }

  $vector = p_ai_valid_embedding($response['embedding'] ?? null);
  $model = $response['embedding_model'] ?? null;
  if (null === $vector || !is_string($model))
  {
    return array('error' => l10n('Invalid response from the Piwigo AI server'));
  }

  $same_model = 'embedding_model = \''.pwg_db_real_escape_string($model).'\'';

  list($searchable) = pwg_db_fetch_row(pwg_query('
SELECT COUNT(*)
  FROM '.P_AI_IMAGE_VECTORS_TABLE.'
  WHERE '.$same_model.'
;'));

  $images = query2array('
SELECT image_id, 1 - VEC_DISTANCE_COSINE(embedding, VEC_FromText(\''.pwg_db_real_escape_string(json_encode($vector)).'\')) AS score
  FROM '.P_AI_IMAGE_VECTORS_TABLE.'
  WHERE '.$same_model.'
  HAVING score >= '.number_format(p_ai_conf_score('piwigo_ai_search_min_score', 0.05), 3, '.', '').'
  ORDER BY score DESC
  LIMIT '.P_AI_SEARCH_LIMIT.'
;', 'image_id', 'score');

  return array('images' => $images, 'searchable' => (int)$searchable);
}

// the indexed tags closest to a tag, the closest first: id, name as it is displayed, similarity
// (1 - cosine distance) and number of photos. null when the tag has no vector.
// The two vectors are compared in the database, they never come to PHP
function p_ai_similar_tags($tag_id, $min_score, $limit)
{
  list($is_indexed) = pwg_db_fetch_row(pwg_query('
SELECT COUNT(*)
  FROM '.P_AI_TAG_VECTORS_TABLE.'
  WHERE tag_id = '.(int)$tag_id.'
;'));
  if (!$is_indexed)
  {
    return null;
  }

  // o: the vector of the tag, v: the vectors of the other tags of the same model
  $rows = query2array('
SELECT t.id, t.name, t.url_name, 1 - VEC_DISTANCE_COSINE(v.embedding, o.embedding) AS score
  FROM '.P_AI_TAG_VECTORS_TABLE.' AS o
    JOIN '.P_AI_TAG_VECTORS_TABLE.' AS v ON v.embedding_model = o.embedding_model AND v.tag_id != o.tag_id
    JOIN '.TAGS_TABLE.' AS t ON t.id = v.tag_id
  WHERE o.tag_id = '.(int)$tag_id.'
  HAVING score >= '.number_format((float)$min_score, 3, '.', '').'
  ORDER BY score DESC
  LIMIT '.(int)$limit.'
;');
  if (empty($rows))
  {
    return array();
  }

  $counters = query2array('
SELECT tag_id, COUNT(*) AS counter
  FROM '.IMAGE_TAG_TABLE.'
  WHERE tag_id IN ('.implode(',', array_map('intval', array_column($rows, 'id'))).')
  GROUP BY tag_id
;', 'tag_id', 'counter');

  $tags = array();
  foreach ($rows as $row)
  {
    $tags[] = array(
      'id' => (int)$row['id'],
      'name' => trigger_change('render_tag_name', $row['name'], $row),
      'score' => round((float)$row['score'], 3),
      'counter' => (int)($counters[$row['id']] ?? 0),
    );
  }

  return $tags;
}

// a pair of tags that is not a pair of duplicates, whatever their similarity. The smallest id
// first: a pair is stored once
function p_ai_dismiss_tag_pair($tag_id, $other_tag_id)
{
  $ids = array((int)$tag_id, (int)$other_tag_id);
  sort($ids);

  mass_inserts(
    P_AI_TAG_DISMISSED_TABLE,
    array('tag_id_a', 'tag_id_b'),
    array(array('tag_id_a' => $ids[0], 'tag_id_b' => $ids[1])),
    array('ignore' => true)
  );
}

// the pairs of indexed tags close enough to be duplicates, the closest first, without the
// dismissed ones. Each pair goes from the tag to remove to the tag to keep: the one with the most
// photos, then the one not created by the AI, then the oldest
function p_ai_duplicate_tags($threshold, $limit)
{
  $rows = query2array('
SELECT a.tag_id AS a_id, ta.name AS a_name, ta.url_name AS a_url_name, ta.ai AS a_ai,
    b.tag_id AS b_id, tb.name AS b_name, tb.url_name AS b_url_name, tb.ai AS b_ai,
    1 - VEC_DISTANCE_COSINE(a.embedding, b.embedding) AS score
  FROM '.P_AI_TAG_VECTORS_TABLE.' AS a
    JOIN '.P_AI_TAG_VECTORS_TABLE.' AS b ON b.embedding_model = a.embedding_model AND b.tag_id > a.tag_id
    JOIN '.TAGS_TABLE.' AS ta ON ta.id = a.tag_id
    JOIN '.TAGS_TABLE.' AS tb ON tb.id = b.tag_id
    LEFT JOIN '.P_AI_TAG_DISMISSED_TABLE.' AS d ON d.tag_id_a = a.tag_id AND d.tag_id_b = b.tag_id
  WHERE d.tag_id_a IS NULL
  HAVING score >='.number_format((float)$threshold, 3, '.', '').'
  ORDER BY score DESC
  LIMIT '.(int)$limit.'
;');
  if (empty($rows))
  {
    return array();
  }

  $tag_ids = array_unique(array_merge(array_column($rows, 'a_id'), array_column($rows, 'b_id')));
  $counters = query2array('
SELECT tag_id, COUNT(*) AS counter
  FROM '.IMAGE_TAG_TABLE.'
  WHERE tag_id IN ('.implode(',', array_map('intval', $tag_ids)).')
  GROUP BY tag_id
;', 'tag_id', 'counter');

  $pairs = array();
  foreach ($rows as $row)
  {
    $tags = array();
    foreach (array('a', 'b') as $side)
    {
      $tag = array(
        'id' => $row[$side.'_id'],
        'name' => $row[$side.'_name'],
        'url_name' => $row[$side.'_url_name'],
      );
      $tags[$side] = array(
        'id' => (int)$tag['id'],
        'name' => trigger_change('render_tag_name', $tag['name'], $tag),
        'counter' => (int)($counters[$tag['id']] ?? 0),
        'ai' => 'true' === $row[$side.'_ai'],
      );
    }

    // a is the oldest of the two
    $a = $tags['a'];
    $b = $tags['b'];
    $keep_b = $b['counter'] > $a['counter']
      || ($b['counter'] === $a['counter'] && $a['ai'] && !$b['ai']);

    $pairs[] = array(
      'from' => $keep_b ? $a : $b,
      'to' => $keep_b ? $b : $a,
      'score' => round((float)$row['score'], 3),
    );
  }

  return $pairs;
}

// smart and closed modes: the tags of a photo chosen by their similarity with it, among the
// indexed tags and the candidates of the AI, a candidate becoming the existing tag it names.
// A candidate too close to a kept tag is not created: it would only repeat it ("formule un"
// next to "formule 1"). $candidates: list of {name (escaped), vector|null}. Returns the existing
// tag ids to associate and the candidates to create (smart mode only)
function p_ai_choose_tags($mode, array $image_vector, $model, array $candidates)
{
  global $conf;

  $min_score = p_ai_conf_score('piwigo_ai_tags_min_score', 0.08);
  $same_score = p_ai_conf_score('piwigo_ai_tags_same_score', 0.95);
  $redundant_score = p_ai_conf_score('piwigo_ai_tags_redundant_score', 0.88);

  $pool = array();
  foreach (p_ai_nearest_tags($image_vector, $model, P_AI_MAX_TAGS) as $tag_id => $score)
  {
    $pool['id'.$tag_id] = array('tag_id' => (int)$tag_id, 'score' => (float)$score);
  }

  foreach ($candidates as $candidate)
  {
    $tag_id = p_ai_find_tag_id($candidate['name']);

    if (null === $tag_id && null !== $candidate['vector'])
    {
      $nearest = p_ai_nearest_tags($candidate['vector'], $model, 1);
      if (!empty($nearest) && (float)reset($nearest) >= $same_score)
      {
        $tag_id = (int)key($nearest);
      }
    }

    $score = null !== $candidate['vector'] ? p_ai_cosine($candidate['vector'], $image_vector) : $min_score;

    if (null !== $tag_id)
    {
      $key = 'id'.$tag_id;
      $pool[$key] = array('tag_id' => $tag_id, 'score' => max($score, $pool[$key]['score'] ?? $score));
    }
    else if ('smart' === $mode && null !== $candidate['vector'])
    {
      $pool['new'.$candidate['name']] = array('candidate' => $candidate, 'score' => $score);
    }
  }

  $pool = array_filter($pool, function ($entry) use ($min_score) {
    return $entry['score'] >= $min_score;
  });
  uasort($pool, function ($a, $b) {
    return $b['score'] <=> $a['score'];
  });

  $existing_ids = array();
  foreach ($pool as $entry)
  {
    if (isset($entry['tag_id']))
    {
      $existing_ids[] = $entry['tag_id'];
    }
  }

  $chosen = array('tag_ids' => array(), 'new_tags' => array());
  foreach ($pool as $entry)
  {
    if (count($chosen['tag_ids']) + count($chosen['new_tags']) >= P_AI_MAX_TAGS)
    {
      break;
    }

    if (isset($entry['tag_id']))
    {
      $chosen['tag_ids'][] = $entry['tag_id'];
      continue;
    }

    $vector = $entry['candidate']['vector'];
    $is_redundant = p_ai_max_similarity($vector, $existing_ids, $model) >= $redundant_score;
    foreach ($chosen['new_tags'] as $new_tag)
    {
      $is_redundant = $is_redundant || p_ai_cosine($vector, $new_tag['vector']) >= $redundant_score;
    }

    if (!$is_redundant)
    {
      $chosen['new_tags'][] = $entry['candidate'];
    }
  }

  return $chosen;
}

// the highest similarity between a vector and the given indexed tags, 0 without any
function p_ai_max_similarity(array $vector, array $tag_ids, $model)
{
  if (empty($tag_ids))
  {
    return 0.0;
  }

  list($max) = pwg_db_fetch_row(pwg_query('
SELECT MAX(1 - VEC_DISTANCE_COSINE(embedding, VEC_FromText(\''.pwg_db_real_escape_string(json_encode($vector)).'\')))
  FROM '.P_AI_TAG_VECTORS_TABLE.'
  WHERE tag_id IN ('.implode(',', array_map('intval', $tag_ids)).')
    AND embedding_model = \''.pwg_db_real_escape_string($model).'\'
;'));

  return (float)$max;
}

function p_ai_close_tags_indexation($ticket_id, $status, $message = null, $cost = null)
{
  single_update(
    P_AI_TICKETS_TABLE,
    array(
      'status'         => 'completed' === $status ? 'completed' : 'failed',
      'failed_message' => null !== $message ? pwg_db_real_escape_string($message) : null,
      'cost'           => null !== $cost ? (int)$cost : null,
    ),
    array('ticket_id' => pwg_db_real_escape_string($ticket_id))
  );
}

// polls the indexation until nothing is ready or the time is up: saves and acknowledges each
// batch, then closes the indexation once it is finished and every batch is delivered
function p_ai_drain_tags_indexation($ticket_id, $seconds, $exec_id = null)
{
  global $logger;

  $count = 0;
  $started_at = time();

  do
  {
    $polled = p_ai_post('/tickets/poll', array('ticket_ids' => array($ticket_id)), 60);
    if (isset($polled['errors']) || !isset($polled['data']))
    {
      $logger->error('[PIWIGO_AI][TAGS INDEXATION] Unable to poll '.$ticket_id);
      break;
    }

    $parent = $polled['data'][0] ?? null;
    if (null === $parent)
    {
      p_ai_close_tags_indexation($ticket_id, 'failed', 'not found on AI server');
      return $count + 1;
    }

    if (!empty($parent['expired_at']))
    {
      p_ai_close_tags_indexation($ticket_id, 'failed', 'result expired, never acknowledged');
      return $count + 1;
    }

    $batches = $parent['batches'] ?? array();
    if (empty($batches))
    {
      if (in_array($parent['status'], array('completed', 'failed'), true))
      {
        p_ai_close_tags_indexation($ticket_id, $parent['status'], $parent['error'] ?? null, $parent['cost'] ?? null);
        p_ai_post('/tickets/ack', array('ticket_ids' => array($ticket_id)));
        return $count + 1;
      }
      break;
    }

    $batch_ids = array();
    foreach ($batches as $batch)
    {
      p_ai_save_tags_batch($batch);
      $batch_ids[] = $batch['id'];
    }
    p_ai_post('/tickets/ack', array('ticket_ids' => $batch_ids));
    $count += count($batch_ids);

    if ($exec_id)
    {
      p_ai_refresh_check_lock($exec_id);
    }
  }
  while (time() - $started_at < $seconds);

  return $count;
}

function p_ai_is_tags_indexation($ticket_id, $status = null)
{
  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE ticket_id = \''.pwg_db_real_escape_string($ticket_id).'\'
    AND type = \'embed_tags\'
    '.(null !== $status ? 'AND status = \''.$status.'\'' : '').'
;';

  return pwg_db_num_rows(pwg_query($query)) > 0;
}

function p_ai_get(string $url, int $timeout = 10)
{
  return p_ai_request('GET', $url, null, false, $timeout);
}

function p_ai_post(string $url, array $data, int $timeout = 10)
{
  return p_ai_request('POST', $url, $data, false, $timeout);
}

function p_ai_default_headers()
{
  global $conf;
  $headers = array('Accept: application/json');

  if (!empty($conf['piwigo_ai']['api_key']))
  {
    $headers[] = 'Authorization: Bearer '.$conf['piwigo_ai']['api_key'];
  }

  $headers[] = 'X-Plugin-Version: '.P_AI_VERSION;

  return $headers;
}

// the file the AI server analyses for a photo, from the gallery root: the photo itself for an image type,
// its representative for a representative type. null for any other type: nothing is analysed
function p_ai_analysis_file(array $image_info)
{
  $ext = strtolower(get_extension($image_info['path']));

  if (in_array($ext, P_AI_IMAGE_TYPES))
  {
    return $image_info['path'];
  }

  if (in_array($ext, P_AI_REPRESENTATIVE_TYPES) && !empty($image_info['representative_ext']))
  {
    return original_to_representative($image_info['path'], $image_info['representative_ext']);
  }

  return null;
}

// the derivative sent in place of a file too heavy for the AI server, a photo or a representative: the
// largest size enabled in the gallery. null when the file itself is sent: light enough, nothing to
// analyse, already smaller than that size, or a size with the watermark, which the AI would describe and read.
// Only the heavy files: made smaller, a photo loses the small text the AI can still read
function p_ai_analysis_derivative(array $image_info)
{
  $file = p_ai_analysis_file($image_info);
  if (null === $file)
  {
    return null;
  }

  // filesize is the one of the original: a representative is weighed on the disk, as a photo just uploaded
  $kb = $file === $image_info['path'] ? ($image_info['filesize'] ?? null) : null;
  if (null === $kb)
  {
    $kb = floor((int)@filesize(PHPWG_ROOT_PATH.$file) / 1024);
  }

  if ($kb < P_AI_MAX_IMAGE_KB)
  {
    return null;
  }

  $types = array_keys(ImageStdParams::get_defined_type_map());
  $type = end($types);
  if (false === $type || ImageStdParams::get_by_type($type)->use_watermark)
  {
    return null;
  }

  $derivative = new DerivativeImage($type, new SrcImage($image_info));

  return $derivative->same_as_source() ? null : $derivative;
}

function p_ai_derivative_url(DerivativeImage $derivative)
{
  set_make_full_url();
  $url = $derivative->get_url();
  unset_make_full_url();

  return $url;
}

// the file of a derivative. Piwigo only makes it when its url is asked: it is asked here when the file
// is missing or outdated, as Piwigo does for a new photo (add_uploaded_file). null when it was not made
function p_ai_derivative_file(DerivativeImage $derivative)
{
  $path = $derivative->get_path();

  if (!$derivative->is_cached() || !is_file($path))
  {
    include_once(PHPWG_ROOT_PATH.'admin/include/functions.php');

    $made = '';
    fetchRemote(p_ai_derivative_url($derivative), $made);
    clearstatcache(true, $path);
  }

  return is_file($path) ? realpath($path) : null;
}

// skipped: nothing is analysed for this file, so no ticket and no credit
function p_ai_submit_image(array $image_info, array $options)
{
  if (null === p_ai_analysis_file($image_info))
  {
    return array('skipped' => true);
  }

  single_insert(
    P_AI_TICKETS_TABLE,
    array(
      'image_id'        => $image_info['id'],
      'status'          => 'unsent',
      'options'         => pwg_db_real_escape_string(json_encode($options)),
      'use_callback'    => 'false',
    )
  );

  return p_ai_send_ticket(pwg_db_insert_id(), $image_info, $options);
}

// an unsent ticket belongs to the request that claimed it for $retry_minutes, so it is never sent twice
function p_ai_claim_unsent_ticket($id, $retry_minutes = 10)
{
  pwg_query('
UPDATE '.P_AI_TICKETS_TABLE.'
  SET send_attempt_at = NOW()
  WHERE id = '.(int)$id.'
    AND status = \'unsent\'
    AND COALESCE(send_attempt_at, created_at) < NOW() - INTERVAL '.(int)$retry_minutes.' MINUTE
;');

  return pwg_db_changes() > 0;
}

// when the usage session ends, while the AI server has refused an analysis for lack of usage: 0 otherwise
function p_ai_usage_wait_until()
{
  $until = (int) conf_get_param('ai_usage_wait_until', 0);

  return $until > time() ? $until : 0;
}

// the AI server answers 429 with the usage when the usage session is full
function p_ai_is_usage_refusal(array $response)
{
  return 429 === ($response['status'] ?? 0) && isset($response['body']['usage']);
}

// nothing is sent before the end of the usage session, in 10 minutes when the server does not tell it
function p_ai_wait_for_usage(array $usage)
{
  $resets_at = strtotime($usage['resets_at'] ?? '');

  conf_update_param('ai_usage_wait_until', $resets_at ?: time() + 600, true);
  conf_update_param('ai_usage_refused_at', time(), true);
}

function p_ai_send_ticket($id, array $image_info, array $options)
{
  global $conf;

  $file = p_ai_analysis_file($image_info);
  if (null === $file)
  {
    return p_ai_fail_unsent_ticket($id, l10n('Piwigo AI only analyses images'));
  }

  if (p_ai_check_seeded_recently(60, 'ai_backend_down_at'))
  {
    return array('unsent' => l10n('Piwigo AI server unreachable'));
  }

  if (p_ai_usage_wait_until())
  {
    return array('unsent' => l10n('Usage limit reached, the analysis will be sent when the next session starts'));
  }

  $abs_root = get_absolute_root_url();
  $derivative = p_ai_analysis_derivative($image_info);

  $is_accessible = $conf['piwigo_ai']['is_accessible'];
  $callback = null;
  if ($is_accessible)
  {
    $callback = $abs_root . 'ws.php?format=json&method=pwg.ai.callback';
    $img = $abs_root . $file; // https://my-piwigo.com/./upload/2026/05/06/202605xxxxxxxx-xxxxxxx.jpg
    if (null !== $derivative)
    {
      // the gallery makes the file when the AI server asks for it
      $img = p_ai_derivative_url($derivative);
    }
  }
  else
  {
    $img = realpath(PHPWG_ROOT_PATH . $file); // /var/www/html/piwigo/upload/2026/05/06/202605xxxxxxxx-xxxxxxx.jpg
    if (null !== $derivative)
    {
      // not made: the original is sent, and refused as too heavy
      $img = p_ai_derivative_file($derivative) ?? $img;
    }
    if (!$img || !is_file($img))
    {
      return p_ai_fail_unsent_ticket($id, l10n('Image file not found').' => '.$file);
    }
  }

  $response = p_ai_analyze($img, $callback, $options);

  if (p_ai_is_usage_refusal($response))
  {
    p_ai_wait_for_usage($response['body']['usage']);
    return array('unsent' => l10n('Usage limit reached, the analysis will be sent when the next session starts'));
  }

  if (p_ai_is_temporary_error($response))
  {
    conf_update_param('ai_backend_down_at', time(), true);
    return array('unsent' => $response['errors']);
  }

  if (!empty($response['errors']))
  {
    return p_ai_fail_unsent_ticket($id, $response['errors']);
  }

  $ticket = $response['data'] ?? array();

  if (empty($ticket['id']))
  {
    return p_ai_fail_unsent_ticket($id, l10n('No ticket ID in Piwigo AI response'));
  }

  single_update(
    P_AI_TICKETS_TABLE,
    array(
      'ticket_id'    => pwg_db_real_escape_string($ticket['id']),
      'status'       => pwg_db_real_escape_string($ticket['status']),
      'options'      => pwg_db_real_escape_string(json_encode($ticket['input'] ?? $ticket['options'] ?? null)),
      'cost'         => (int)$ticket['cost'],
      'use_callback' => $callback ? 'true' : 'false',
    ),
    array('id' => (int)$id)
  );

  return $response;
}

function p_ai_is_temporary_error(array $response)
{
  if (empty($response['errors']))
  {
    return false;
  }

  $status = $response['status'] ?? 0;
  return 0 === $status || 429 === $status || $status >= 500;
}

function p_ai_fail_unsent_ticket($id, $message)
{
  single_update(
    P_AI_TICKETS_TABLE,
    array(
      'status'         => 'failed',
      'failed_message' => pwg_db_real_escape_string($message),
    ),
    array('id' => (int)$id)
  );

  return array('errors' => $message);
}

// a ticket is tried again $retry_minutes after its last attempt: 10 on its own, less when an administrator asks
function p_ai_send_unsent_tickets($exec_id = null, $limit = 10, $retry_minutes = 10)
{
  // while the usage limit is being reached, an old unsent ticket waits for its turn, not for the server
  if (!p_ai_check_seeded_recently(86400, 'ai_usage_refused_at'))
  {
    pwg_query('
UPDATE '.P_AI_TICKETS_TABLE.'
  SET status = \'failed\'
    , failed_message = \'Piwigo AI server unreachable\'
  WHERE status = \'unsent\'
    AND created_at < NOW() - INTERVAL 24 HOUR
;');
  }

  if (p_ai_usage_wait_until())
  {
    return 0;
  }

  $query = '
SELECT id, image_id, options
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'unsent\'
    AND type = \'analysis\'
    AND COALESCE(send_attempt_at, created_at) < NOW() - INTERVAL '.(int)$retry_minutes.' MINUTE
  ORDER BY id
  LIMIT '.(int)$limit.'
;';
  $tickets = query2array($query);

  $count = 0;
  foreach ($tickets as $ticket)
  {
    if (!p_ai_claim_unsent_ticket($ticket['id'], $retry_minutes))
    {
      continue;
    }

    $image_info = get_image_infos($ticket['image_id']);
    if (empty($image_info))
    {
      p_ai_fail_unsent_ticket($ticket['id'], 'Image not found');
      $count++;
      continue;
    }

    $response = p_ai_send_ticket($ticket['id'], $image_info, json_decode($ticket['options'], true) ?: array());
    if (isset($response['unsent']))
    {
      break;
    }

    $count++;
    if ($exec_id)
    {
      p_ai_refresh_check_lock($exec_id);
    }
  }

  return $count;
}

function p_ai_get_tickets()
{
  $query = '
SELECT t.*, i.file, i.name
  FROM '.P_AI_TICKETS_TABLE.' AS t
  LEFT JOIN '.IMAGES_TABLE.' AS i ON i.id = t.image_id
  ORDER BY t.created_at DESC
;';
  return query2array($query);
}

function p_ai_get_pending_tickets()
{
  $query = '
SELECT *
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'pending\'
    AND type = \'analysis\'
  LIMIT '.P_AI_POLL_LIMIT.'
;';

  return query2array($query, 'ticket_id');
}

function p_ai_sort_polled_tickets(array $pending_ids, array $polled)
{
  $by_id = array();
  foreach ($polled as $ticket)
  {
    $by_id[$ticket['id']] = $ticket;
  }

  $sorted = array('to_save' => array(), 'failed' => array());
  foreach ($pending_ids as $ticket_id)
  {
    $ticket = $by_id[$ticket_id] ?? null;
    if (null === $ticket)
    {
      $sorted['failed'][$ticket_id] = 'not found on AI server';
    }
    else if (!empty($ticket['expired_at']))
    {
      $sorted['failed'][$ticket_id] = 'result expired, never acknowledged';
    }
    else if (!empty($ticket['acked_at']))
    {
      $sorted['failed'][$ticket_id] = 'result already acknowledged';
    }
    else if (in_array($ticket['status'], array('completed', 'failed'), true))
    {
      $sorted['to_save'][] = $ticket;
    }
  }

  return $sorted;
}

function p_ai_save_ticket($data)
{
  $results = p_ai_save_tickets(array($data));
  $result = $results[$data['id']] ?? array('errors' => 'Ticket not found');

  return isset($result['errors']) ? $result : 'Ticket updated';
}

function p_ai_valid_embedding($embedding)
{
  if (!is_array($embedding) || count($embedding) !== P_AI_EMBEDDING_DIMENSION)
  {
    return null;
  }

  $vector = array();
  foreach ($embedding as $value)
  {
    if (!is_numeric($value))
    {
      return null;
    }
    $vector[] = (float)$value;
  }

  return $vector;
}

// batch-save tickets in a few bulk queries. $known reuses already-fetched rows.
function p_ai_save_tickets(array $tickets, array $known = array())
{
  global $logger;

  if (empty($tickets))
  {
    return array();
  }

  // resolve the rows we don't already know, in a single query
  $needed = array();
  foreach ($tickets as $t)
  {
    if (!isset($known[$t['id']]))
    {
      $needed[] = '"'.pwg_db_real_escape_string($t['id']).'"';
    }
  }
  if (!empty($needed))
  {
    $known += query2array('
SELECT *
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE ticket_id IN ('.implode(',', array_unique($needed)).')
;', 'ticket_id');
  }

  // which target images still exist? (one query, for the completed tickets)
  $image_ids = array();
  foreach ($tickets as $data)
  {
    if ('failed' === $data['status']) continue;
    $row = $known[$data['id']] ?? null;
    if ($row) $image_ids[(int)$row['image_id']] = true;
  }
  $existing_images = array();
  if (!empty($image_ids))
  {
    $existing_images = query2array('
SELECT id
  FROM '.IMAGES_TABLE.'
  WHERE id IN ('.implode(',', array_keys($image_ids)).')
;', 'id');
  }

  $results = array();
  $captions_update = array();
  $ocr_update = array();
  $tickets_completed = array();
  $tickets_failed = array();
  $embeddings = array();
  $tags_by_image = array();
  $image_vectors = array();
  $embedding_models = array();

  foreach ($tickets as $data)
  {
    $tid = $data['id'];
    $row = $known[$tid] ?? null;
    if (!$row)
    {
      $results[$tid] = array('errors' => 'Ticket not found');
      continue;
    }

    if ('pending' !== $row['status'])
    {
      $results[$tid] = true;
      continue;
    }

    $options = json_decode($row['options'], true) ?: array();
    $result = $data['result'] ?? array();
    $is_asked = !empty($options['caption']) || !empty($options['tagging']);
    $is_caption_missing = empty($options['caption']) || empty($result['caption']);
    $is_tags_missing = empty($options['tagging']) || empty($result['tags']);

    if ('completed' === $data['status'] && $is_asked && $is_caption_missing && $is_tags_missing)
    {
      $data['status'] = 'failed';
      $data['error'] = 'detected failed by piwigo';
    }
    $logger->info('[p_ai_save_tickets] Saving '.pwg_db_real_escape_string($tid));

    // failed reported by the server (or detected upstream)
    if ('failed' === $data['status'])
    {
      $tickets_failed[] = array(
        'ticket_id' => pwg_db_real_escape_string($tid),
        'cost' => $data['cost'] ?? null,
        'failed_message' => pwg_db_real_escape_string($data['error'] ?? 'failed'),
        'status' => 'failed',
      );
      $results[$tid] = true;
      continue;
    }

    $image_id = (int)$row['image_id'];
    // the photo was deleted in the meantime: the ticket is closed and its result acknowledged
    if (!isset($existing_images[$image_id]))
    {
      $tickets_failed[] = array(
        'ticket_id' => pwg_db_real_escape_string($tid),
        'cost' => $data['cost'] ?? null,
        'failed_message' => 'Image not found',
        'status' => 'failed',
      );
      $results[$tid] = true;
      continue;
    }

    // image columns (mass_updates expects pre-escaped values). Only what this ticket asked for is
    // written: an analysis of the tags alone keeps the description and the text already there.
    // Asked and not found, the column is emptied. Same defaults as p_ai_analyze
    if ($options['caption'] ?? true)
    {
      $captions_update[] = array(
        'id' => $image_id,
        'ai_description' => !empty($result['caption'])
          ? pwg_db_real_escape_string($result['caption'])
          : null,
      );
    }
    if ($options['ocr'] ?? true)
    {
      $ocr_update[] = array(
        'id' => $image_id,
        'ocr' => !empty($result['ocr'])
          ? pwg_db_real_escape_string(json_encode($result['ocr'], JSON_UNESCAPED_UNICODE))
          : null,
      );
    }

    // embedding (written apart: needs a SQL function, unfit for mass_updates)
    if (!empty($result['embedding']))
    {
      $vector = p_ai_valid_embedding($result['embedding']);
      if (null === $vector)
      {
        $logger->warn('[p_ai_save_tickets] Invalid embedding ignored for image '.$image_id
          .' ('.(is_array($result['embedding']) ? count($result['embedding']) : 0).' values, expected '.P_AI_EMBEDDING_DIMENSION.')');
      }
      else
      {
        $image_vectors[$image_id] = $vector;
        $embeddings[$image_id] = array(
          'vector' => pwg_db_real_escape_string(json_encode($vector)),
          'model' => !empty($result['embedding_model']) && is_string($result['embedding_model'])
            ? '\''.pwg_db_real_escape_string(substr($result['embedding_model'], 0, 255)).'\''
            : 'NULL',
        );
      }
    }

    $embedding_models[$image_id] = is_string($result['embedding_model'] ?? null) ? $result['embedding_model'] : null;

    // tags (names pre-escaped: tag_id_from_tag_name expects escaped input), each with its vector when sent
    if (!empty($result['tags']) && is_array($result['tags']))
    {
      $tags = array_values($result['tags']);
      $tag_vectors = is_array($result['tag_embeddings'] ?? null) && count($result['tag_embeddings']) === count($tags)
        ? array_values($result['tag_embeddings'])
        : array();

      $candidates = array();
      foreach ($tags as $i => $tag_candidate)
      {
        $name = pwg_db_real_escape_string(strip_tags(trim((string)$tag_candidate)));
        if ($name !== '')
        {
          $candidates[] = array(
            'name' => $name,
            'vector' => isset($tag_vectors[$i]) ?p_ai_valid_embedding($tag_vectors[$i]) : null,
          );
        }
      }
      if (!empty($candidates))
      {
        $tags_by_image[$image_id] = $candidates;
      }
    }

    $tickets_completed[] = array(
      'ticket_id' => pwg_db_real_escape_string($tid),
      'cost' => $data['cost'] ?? null,
      'process_time' => pwg_db_real_escape_string($data['process_time'] ?? ''),
      'status' => 'completed',
    );
    $results[$tid] = true;
  }

  // --- bulk writes ---

  if (!empty($captions_update))
  {
    mass_updates(
      IMAGES_TABLE,
      array('primary' => array('id'), 'update' => array('ai_description')),
      $captions_update
    );
  }

  if (!empty($ocr_update))
  {
    mass_updates(
      IMAGES_TABLE,
      array('primary' => array('id'), 'update' => array('ocr')),
      $ocr_update
    );
  }

  // one query for 50 vectors, a vector is about 10 KB of text: 2 queries for a full poll.
  // The id is read from the images table: a photo deleted in the meantime gets no row
  foreach (array_chunk($embeddings, 50, true) as $chunk)
  {
    $rows = array();
    foreach ($chunk as $image_id => $embedding)
    {
      $rows[] = 'SELECT '.(int)$image_id.' AS image_id, VEC_FromText(\''.$embedding['vector'].'\') AS embedding, '
        .$embedding['model'].' AS embedding_model';
    }

    pwg_query('
REPLACE INTO `'.P_AI_IMAGE_VECTORS_TABLE.'` (`image_id`, `embedding`, `embedding_model`)
  SELECT i.id, v.embedding, v.embedding_model
    FROM (
      '.implode("\n      UNION ALL ", $rows).'
    ) AS v
    JOIN `'.IMAGES_TABLE.'` AS i ON i.id = v.image_id
;');
  }

  // tags: chosen by the tags mode; only the tags created here are flagged as created by the AI,
  // and saved with their vector so they are indexed at once
  if (!empty($tags_by_image))
  {
    $mode = p_ai_tags_mode();
    $created = array();

    foreach ($tags_by_image as $image_id => $candidates)
    {
      $image_vector = $image_vectors[$image_id] ?? null;
      $model = $embedding_models[$image_id] ?? null;

      if ('open' !== $mode && null !== $image_vector && null !== $model)
      {
        $chosen = p_ai_choose_tags($mode, $image_vector, $model, $candidates);
      }
      else if ('closed' === $mode)
      {
        continue;
      }
      else
      {
        $chosen = array('tag_ids' => array(), 'new_tags' => $candidates);
      }

      $img_tag_ids = $chosen['tag_ids'];
      foreach ($chosen['new_tags'] as $candidate)
      {
        $tag_id = p_ai_find_tag_id($candidate['name']);
        if (null === $tag_id)
        {
          $tag_id = (int)tag_id_from_tag_name($candidate['name']);
          $created[$tag_id] = array('vector' => $candidate['vector'], 'model' => $model);
        }
        $img_tag_ids[] = $tag_id;
      }

      $img_tag_ids = array_values(array_unique(array_filter($img_tag_ids)));
      if (!empty($img_tag_ids))
      {
        add_tags($img_tag_ids, array($image_id));
      }
    }

    foreach ($created as $tag_id => $tag)
    {
      if (null !== $tag['vector'] && null !== $tag['model'])
      {
        p_ai_save_tag_vector($tag_id, $tag['vector'], $tag['model']);
      }
    }

    if (!empty($created))
    {
      pwg_query('
UPDATE `'.TAGS_TABLE.'`
  SET `ai` = \'true\'
  WHERE id IN ('.implode(',', array_keys($created)).')
;');
    }
  }

  if (!empty($tickets_completed))
  {
    mass_updates(
      P_AI_TICKETS_TABLE,
      array('primary' => array('ticket_id'), 'update' => array('cost', 'process_time', 'status')),
      $tickets_completed
    );
  }
  if (!empty($tickets_failed))
  {
    mass_updates(
      P_AI_TICKETS_TABLE,
      array('primary' => array('ticket_id'), 'update' => array('cost', 'failed_message', 'status')),
      $tickets_failed
    );
  }

  return $results;
}

// the plugin only runs on a database that compares vectors (MariaDB 11.7+): one query tells,
// and its answer is kept in the conf
function p_ai_check_db_compatibility($force = false)
{
  global $mysqli;

  $is_compatible = conf_get_param('piwigo_ai_db_compatibility', null);
  if (!is_null($is_compatible) && !$force)
  {
    return $is_compatible;
  }

  // tested on $mysqli directly: on the expected failure, pwg_query would stop the script (PHP < 8.1)
  try
  {
    $result = $mysqli->query('SELECT VEC_DISTANCE_COSINE(VEC_FromText(\'[1]\'), VEC_FromText(\'[1]\'));');
  }
  catch (Throwable $e)
  {
    $result = false;
  }

  $is_compatible = false !== $result;
  conf_update_param('piwigo_ai_db_compatibility', $is_compatible, true);

  return $is_compatible;
}

// what the admin reads when the database is refused
function p_ai_db_refused_message()
{
  load_language('plugin.lang', P_AI_PATH);

  return l10n(
    'Piwigo AI needs a database that can compare vectors: MariaDB 11.8 or newer. Yours is %s. Update your database, then deactivate and reactivate the plugin.',
    htmlspecialchars(pwg_get_db_version())
  );
}

// the mode in use: smart unless the conf says closed. The open mode is no longer offered:
// a conf that still says open is read as smart
function p_ai_tags_mode()
{
  global $conf;

  return 'closed' === ($conf['piwigo_ai']['tags_mode'] ?? null) ? 'closed' : 'smart';
}

// the tags the smart and closed modes cannot choose yet
function p_ai_tags_not_indexed()
{
  if ('open' === p_ai_tags_mode())
  {
    return 0;
  }
  $state = p_ai_get_tags_indexation_state();

  return $state['to_index'];
}

function p_ai_check_connection($default_conf)
{
  global $conf;

  // conf fallback because we use this function in
  // maintain.class.php
  if (!isset($conf['piwigo_ai']))
  {
    $conf['piwigo_ai'] = $default_conf;
  }
  p_ai_check_account();

  $result = p_ai_get('/credits');
  return !isset($result['errors']) || isset($result['status']);
}

function p_ai_ping()
{
  // check url localhost / 127.0.0.1
  $piwigo_url = get_absolute_root_url();
  if (!p_ai_is_public_url($piwigo_url))
  {
    return false;
  }

  $result = p_ai_post('/ping', array('url' => $piwigo_url));
  return !empty($result['pong']);
}

function p_ai_is_public_url($url)
{
  $host = parse_url($url, PHP_URL_HOST);

  // no host = no public
  if (!$host) return false;

  // simple test: localhost, ipv4 localhost, ipv6 localhost = no public
  if (in_array($host, ['localhost', '127.0.0.1', '::1'])) return false;

  // ip: check if this ip is public
  if (filter_var($host, FILTER_VALIDATE_IP))
  {
    return p_ai_is_public_ip($host);
  }

  // domain name = we assume public
  return true;
}

function p_ai_is_public_ip($ip)
{
  return false !== filter_var(
      $ip,
      FILTER_VALIDATE_IP,
      FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
  );
}

function p_ai_check_tickets()
{
  global $conf;

  if (p_ai_check_tickets_running()) return;

  // debounce the burst of requests a single page view fires (page + its ajax)
  if (p_ai_check_seeded_recently()) return;

  // where Piwigo cannot call itself, only an administration page starts the worker, with its script:
  // the other requests leave it the turn
  if (!defined('IN_ADMIN') && p_ai_check_seeded_recently(3600, 'ai_check_worker_failed_at')) return;

  $has_tickets = false;
  if (empty($conf['piwigo_ai']['is_accessible']))
  {
    $has_tickets = p_ai_has_ticket_to_poll();
  }

  if (!$has_tickets && !p_ai_check_seeded_recently(300, 'ai_check_tickets_last_unsent'))
  {
    conf_update_param('ai_check_tickets_last_unsent', time());
    $has_tickets = p_ai_has_ticket_to_send();
  }

  if (!$has_tickets && !p_ai_check_seeded_recently(600, 'ai_check_tickets_last_fallback'))
  {
    conf_update_param('ai_check_tickets_last_fallback', time());
    $has_tickets = p_ai_has_overdue_ticket();
  }

  if (!$has_tickets) return;

  $exec_id = pwg_unique_exec_begins('ai_check_tickets');
  if (!$exec_id) return; // another one won the race

  conf_update_param('ai_check_tickets_last_seed', time());
  p_ai_fire_check_worker($exec_id, 0);
}

// a photo waits for an analysis while one of its tickets is not sent yet or not finished
function p_ai_has_waiting_analysis($image_id)
{
  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE image_id = '.(int)$image_id.'
    AND type = \'analysis\'
    AND status IN (\'unsent\', \'pending\')
  LIMIT 1
;';

  return pwg_db_num_rows(pwg_query($query)) > 0;
}

// a pending ticket the AI server will not push: its result has to be polled
function p_ai_has_ticket_to_poll()
{
  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'pending\'
    AND use_callback = \'false\'
  LIMIT 1
;';

  return pwg_db_num_rows(pwg_query($query)) > 0;
}

// a ticket not sent yet, whose last attempt is older than 10 minutes: time to try again
function p_ai_has_ticket_to_send()
{
  if (p_ai_usage_wait_until())
  {
    return false;
  }

  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'unsent\'
    AND COALESCE(send_attempt_at, created_at) < NOW() - INTERVAL 10 MINUTE
  LIMIT 1
;';

  return pwg_db_num_rows(pwg_query($query)) > 0;
}

// a ticket pending for more than 30 minutes: its push may be lost, the poll is the fallback
function p_ai_has_overdue_ticket()
{
  $query = '
SELECT id
  FROM '.P_AI_TICKETS_TABLE.'
  WHERE status = \'pending\'
    AND created_at < NOW() - INTERVAL 30 MINUTE
  LIMIT 1
;';

  return pwg_db_num_rows(pwg_query($query)) > 0;
}

function p_ai_check_seeded_recently($window = 10, $param = 'ai_check_tickets_last_seed')
{
  $last_seed = conf_get_param($param, 0);
  return (time() - (int)$last_seed) < $window;
}

// like pwg_unique_exec_is_running() but a timed-out lock counts as not running
function p_ai_check_tickets_running($timeout = 60)
{
  $stored = conf_get_param('ai_check_tickets_running', null);
  if (!$stored) return false;

  list(, $started_at) = explode('-', $stored);
  return (time() - (int)$started_at) < $timeout;
}

function p_ai_refresh_check_lock($exec_id)
{
  conf_update_param('ai_check_tickets_running', $exec_id.'-'.time());
}

function p_ai_fire_check_worker($exec_id, $iteration)
{
  $url = get_absolute_root_url().'ws.php?format=json&method=pwg.ai.check_tickets';
  $data = [
    'exec_id' => $exec_id,
    'iteration' => $iteration,
  ];
  $is_send = p_ai_fire_and_forget($url, $data);

  if (!$is_send)
  {
    conf_update_param('ai_check_worker_failed_at', time(), true);
  }

  if (!$is_send && defined('IN_ADMIN'))
  {
    // fallback if p_ai_fire_and_forget failed
    global $template;
    $template->block_footer_script(null,
      'const p_ai_ct_token = "'.get_pwg_token().'";
       const p_ai_exec = "'.$exec_id.'";'
    );
    $template->func_combine_script(array(
	    "id" => "p_ai_check_tickets",
	    "load" => "footer",
	    "path" => P_AI_PATH.'/admin/js/check_tickets.js'
	  ));
  }
  else if (!$is_send)
  {
    // can't continue the chain: release the lock, and give the turn back to the next administration page
    pwg_unique_exec_ends('ai_check_tickets');
    conf_update_param('ai_check_tickets_last_seed', 0, true);
    conf_update_param('ai_check_tickets_last_unsent', 0, true);
    conf_update_param('ai_check_tickets_last_fallback', 0, true);
  }

  return $is_send;
}

function p_ai_fire_and_forget($url, $data)
{
  $parsed_url = parse_url($url);
  if (!$parsed_url || empty($parsed_url['host']))
  {
    return false;
  }

  $is_https = $parsed_url['scheme'] === 'https';
  $fallback_port = $is_https ? 443 : 80;
  $host_prefix = $is_https ? 'ssl://' : '';

  $path = $parsed_url['path'] ?? '/';
  if (!empty($parsed_url['query']))
  {
    $path .= '?' . $parsed_url['query'];
  }

  $socket = @fsockopen(
    $host_prefix . $parsed_url['host'],
    $parsed_url['port'] ?? $fallback_port,
    $error_code,
    $error_message,
    0.5 // 
  );

  if (!$socket) return false;

  // body like "key=value&pwg_token=123abc"
  $body = http_build_query($data);

  $req = 'POST ' . $path . ' HTTP/1.1' . "\r\n";
  $req .= 'Host: ' . $parsed_url['host'] . "\r\n";
  $req .= 'Content-Type: application/x-www-form-urlencoded' . "\r\n";
  $req .= "Content-Length: " . strlen($body) . "\r\n";
  $req .= 'Connection: Close' . "\r\n\r\n";
  $req .= $body;

  fwrite($socket, $req);
  fclose($socket);

  return true;
}
