<?php
if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

function p_ai_loc_begin_admin_page_load_tw()
{
  global $template;
  $themeconf = $template->get_template_vars('themeconf');
  if ('dark' == $themeconf['colorscheme'])
  {
    // put tailwind in darkmode
    add_event_handler('loc_begin_page_header', 'p_ai_setprefilter_admins');
    // add or remove dark / light for pwgToaster
    $template->block_footer_script(null, '
    $(".piwigoai").removeClass("light").addClass("dark");');
  }
  $template->func_combine_css(array('path' => P_AI_PATH.'/css/output.css'));
  $template->func_combine_css(array('path' => P_AI_PATH.'/vendor/fontello/css/fontello.css'));

  // for any template of the admin: {include file=$P_AI_REALTIME_TPL}
  $template->assign('P_AI_REALTIME_TPL', P_AI_REALPATH.'/admin/template/realtime.tpl');
}

// without an account, the add photos page says where to configure Piwigo AI, in the place of its options
function p_ai_loc_end_admin_setup()
{
  global $page, $template, $conf;

  if ('photos_add' !== ($page['page'] ?? null) || !is_webmaster()) return;

  if ($conf['enable_formats'] && isset($_GET['formats'])) return;

  load_language('plugin.lang', P_AI_PATH);

  $template->assign('P_AI_SETUP_URL', P_AI_ADMIN);
  $template->set_filename('p_ai_picture_setup', P_AI_PATH.'/admin/template/add_picture_setup.tpl');
  $template->parse('p_ai_picture_setup');
}

function p_ai_setprefilter_admins()
{
  global $template;
  $template->set_prefilter('header', 'p_ai_prefilter_admin');
}

function p_ai_prefilter_admin($content)
{
  $search = '<html lang="{$lang_info.code}" dir="{$lang_info.direction}">';
  $replace = '<html lang="{$lang_info.code}" dir="{$lang_info.direction}" data-theme="dark">';
  return str_replace($search, $replace, $content);
}

function p_ai_loc_end_admin()
{
  global $page;

  if (!isset($page['page'])) return;

  p_ai_display_menu();

  if (p_ai_credits_are_stale())
  {
    p_ai_display_credits_refresh();
  }

  switch ($page['page'])
  {
    case 'photo':
      p_ai_display_photo();
      break;
    
    case 'photos_add':
      p_ai_display_add_options();
      break;

    case 'tags':
      p_ai_display_tags();
      break;

    default:
      break;
  }
}

// the cost shown at the end of the analysis options, from the costs the AI server gave last
function p_ai_display_analysis_cost()
{
  global $template;

  $credits = p_ai_credits();

  $template->block_footer_script(null, 'const p_ai_costs = '.json_encode($credits['costs'] ?? null).';');
  $template->func_combine_script(array(
    'id' => 'p_ai_script_analysis_cost',
    'load' => 'footer',
    'path' => P_AI_PATH.'admin/js/analysis_cost.js',
  ));
}

// asked by the page once displayed, so no page waits for the AI server
function p_ai_display_credits_refresh()
{
  global $template;

  $template->block_footer_script(null, 'const p_ai_credits_token = "'.get_pwg_token().'";');
  $template->func_combine_script(array(
    'id' => 'p_ai_script_refresh_credits',
    'load' => 'footer',
    'path' => P_AI_PATH.'admin/js/refresh_credits.js',
  ));
}

function p_ai_display_photo()
{
  global $template, $page;

  $img = $page['image'];
  if (!empty($img['ocr']))
  {
    $img['ocr'] = json_decode($img['ocr'], true);
  }

  $data = array('image_id' => (int)$img['id']) + p_ai_get_image_analysis_state($img['id']);

  $template->block_footer_script(null, 'const p_ai_analysis = '.json_encode($data).';');
  $template->func_combine_script(array(
    'id' => 'p_ai_script_picture_modify',
    'load' => 'footer',
    'path' => P_AI_PATH.'admin/js/picture_modify.js',
  ));

  // the options of the analysis: the checkboxes of the batch manager, in the modal
  $template->assign(array(
    'P_AI_EMBEDDING_REQUIRED' => 'open' !== p_ai_tags_mode(),
    'P_AI_TAGS_NOT_INDEXED' => p_ai_tags_not_indexed(),
  ));
  $template->set_filename('p_ai_analyze_options', P_AI_PATH.'/admin/template/batch_manager_global_options.tpl');

  p_ai_display_analysis_cost();

  $template->set_filename('p_ai_picture_modify', P_AI_PATH.'/admin/template/picture_modify.tpl');
  $template->assign(array(
    'P_AI_IMG' => $img,
    'P_AI_ANALYZE_OPTIONS' => $template->parse('p_ai_analyze_options', true),
  ));
  $template->parse('p_ai_picture_modify');
}

function p_ai_display_tags()
{
  global $template;

  $ai_tag_ids = query2array('
SELECT id
  FROM '.TAGS_TABLE.'
  WHERE ai = \'true\'
;', null, 'id');

  $data = array(
    'ai' => $ai_tag_ids,
    'indexation' => p_ai_get_tags_indexation_state(),
  );

  $template->block_footer_script(null, 'const p_ai_tags = '.json_encode($data).';');
  $template->set_filename('p_ai_tags', P_AI_REALPATH.'/admin/template/tags.tpl');
  $template->parse('p_ai_tags');
}

function p_ai_display_menu()
{
  global $template;

  $content = '<dl><dt><a href="./admin.php?page=plugin-piwigo_ai" class="admin-main"><i class="icon-robot-head"> </i><span>Piwigo AI&nbsp;</span></a></dt></dl>';

  $template->block_footer_script(null, '$("#menubar").append(\''.$content.'\');');
}

function p_ai_display_add_options()
{
  global $template, $conf;

  $display_formats = $conf['enable_formats'] && isset($_GET['formats']);
  if ($display_formats) return;

  $template->assign('P_AI_EMBEDDING_REQUIRED', 'open' !== p_ai_tags_mode());
  $template->assign('P_AI_TAGS_NOT_INDEXED', p_ai_tags_not_indexed());
  p_ai_display_analysis_cost();
  $template->block_footer_script(null, 'const p_ai_analysed_types = '.json_encode(array_merge(P_AI_IMAGE_TYPES, P_AI_REPRESENTATIVE_TYPES)).';');
  $template->set_filename('p_ai_analyze_options', P_AI_PATH.'/admin/template/batch_manager_global_options.tpl');
  $template->assign('P_AI_ANALYZE_OPTIONS', $template->parse('p_ai_analyze_options', true));
  $template->set_filename('p_ai_picture_options', P_AI_PATH.'/admin/template/add_picture_options.tpl');
  $template->parse('p_ai_picture_options');
}

function p_ai_element_set_global_action($action, $collection)
{
  global $conf, $page;

  if ('p_ai_analyze' != $action or count($collection) == 0)
  {
    return;
  }

  if (empty($conf['piwigo_ai']['api_key']))
  {
    $page['errors'][] = l10n('Piwigo AI API key is not configured');
    return;
  }

  $options = [
    'caption' => !empty($_POST['p_ai_caption']),
    'tagging' => !empty($_POST['p_ai_tagging']),
    'ocr'     => !empty($_POST['p_ai_ocr']),
    'embedding' => !empty($_POST['p_ai_embedding']) || 'open' !== p_ai_tags_mode(),
  ];

  if (!$options['caption'] && !$options['tagging'] && !$options['ocr'] && !$options['embedding'])
  {
    $page['errors'][] = l10n('Please select at least one Piwigo AI option');
    return;
  }

  $success = 0;
  $unsent = 0;
  $skipped = 0;

  foreach ($collection as $image_id)
  {
    $image_info = get_image_infos($image_id);
    if (empty($image_info))
    {
      continue;
    }

    $response = p_ai_submit_image($image_info, $options);

    if (isset($response['skipped']))
    {
      $skipped++;
      continue;
    }

    if (isset($response['unsent']))
    {
      $unsent++;
      continue;
    }

    if (isset($response['errors']))
    {
      $page['errors'][] = $response['errors'];
      break;
    }

    $success++;
  }

  if ($success > 0)
  {
    $page['infos'][] = l10n_dec('%d photo sent to Piwigo AI', '%d photos sent to Piwigo AI', $success);
  }

  if ($unsent > 0)
  {
    $page['infos'][] = l10n_dec('%d photo will be sent to Piwigo AI later', '%d photos will be sent to Piwigo AI later', $unsent);
  }

  if ($skipped > 0)
  {
    $page['infos'][] = l10n_dec('%d file was not sent: Piwigo AI only analyses images', '%d files were not sent: Piwigo AI only analyses images', $skipped);
  }
}

function p_ai_element_set_global_add_action()
{
  global $template, $page;
  
  $template->assign('P_AI_EMBEDDING_REQUIRED', 'open' !== p_ai_tags_mode());
  $template->assign('P_AI_TAGS_NOT_INDEXED', p_ai_tags_not_indexed());
  $template->set_filename('p_ai_analyze_options', P_AI_PATH.'/admin/template/batch_manager_global_options.tpl');
  p_ai_display_analysis_cost();

  $template->append(
    'element_set_global_plugins_actions',
    array(
      'ID' => 'p_ai_analyze',
      'NAME' => l10n('Piwigo AI'),
      'CONTENT' => $template->parse('p_ai_analyze_options', true),
      )
    );
}