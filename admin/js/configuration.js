let p_ai_saving = false;

$(function() {
  const $display_ai_description = $('#display_ai_description');
  const toggle_description_prefix = function() {
    $('#description_prefix_container').toggle($display_ai_description.prop('checked'));
  };

  toggle_description_prefix();
  $display_ai_description.on('change', toggle_description_prefix);

  $('.p-ai-tags-mode').on('click', function() {
    $('.p-ai-tags-mode').removeAttr('data-selected');
    $(this).attr('data-selected', '1');
  });

  $('#p_ai_save_settings').on('click', function() {
    if (p_ai_saving) return;
    p_ai_save();
  });
});

function p_show_success() {
  p_ai_saving = false;
  $('#p_ai_error_changes, #p_ai_saving_changes').hide();
  $('#p_ai_saving_changes').show();
}
function p_show_error(message) {
  p_ai_saving = false;
  const $message = $('#p_ai_error_message');
  $message.text(message || $message.data('default'));
  $('#p_ai_error_changes, #p_ai_saving_changes').hide();
  $('#p_ai_error_changes').show();
}

function p_ai_save() {
  p_ai_saving = true;
  const is_accessible = $('#is_accessible').prop('checked');
  const display_ai_description = $('#display_ai_description').prop('checked');
  const description_prefix = $('#description_prefix').val();
  const $search_ai_texts = $('#search_ai_texts');
  const tags_mode = $('.p-ai-tags-mode[data-selected="1"]').data('value');

  $.ajax({
    url: 'ws.php?format=json&method=pwg.ai.config',
    type: "POST",
    dataType: 'json',
    data: {
      pwg_token: PWG_TOKEN,
      description_prefix,
      is_accessible,
      display_ai_description,
      tags_mode,
      ...($search_ai_texts.length ? { search_ai_texts: $search_ai_texts.prop('checked') } : {}),
    },
    success: function(res) {
      if (res.stat === 'ok')
      {
        // the AI Server card shows the mode that was just saved
        $('#p_ai_server_mode').text(is_accessible ? p_ai_str_mode_public : p_ai_str_mode_private);
        p_show_success();
        return;
      }
      p_show_error(res.message);
    },
    error: function(e) {
      p_show_error(e.responseJSON?.message);
    },
  });
}
