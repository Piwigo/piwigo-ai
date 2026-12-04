/*--------------
Variables
--------------*/

let p_uploader;
let file_upload = [];
let last_nb_files = 0;
let p_ai_upload_errors = {};
let p_ai_upload_unsent = 0;
let p_ai_upload_sent = 0;

const p_ai_infos = $('#p_ai_infos');
const p_ai_upload = $('#togglePwgAiMode');
const p_ai_upload_options = $('#p_ai_options_content');
const p_ai_upload_caption = p_ai_upload_options.find('[data-p-ai-option=caption]');
const p_ai_upload_tagging = p_ai_upload_options.find('[data-p-ai-option=tagging]');
const p_ai_upload_ocr = p_ai_upload_options.find('[data-p-ai-option=ocr]');
const p_ai_upload_embedding = p_ai_upload_options.find('[data-p-ai-option=embedding]');

/*--------------
On DOM load
--------------*/
$(function() {
  $('#p_ai_options')
    .appendTo('#uploadOptionsContent')
    .removeClass('hidden')
    .addClass('p-ai-options');

  p_ai_infos
    .insertAfter('#startUpload')
    .css('left', $('#startUpload').innerWidth() + 45);

  const update_tags_warning = function() {
    p_ai_upload_options.find('[data-p-ai-tags-warning]').toggle(p_ai_upload.is(':checked') && p_ai_upload_tagging.is(':checked'));
  };
  update_tags_warning();
  p_ai_upload.add(p_ai_upload_tagging).on('change', update_tags_warning);

  p_ai_upload_options.on('change', 'input', function() {
    reset_p_ai_infos(last_nb_files);
  });

  // the core rebuilds the whole list whenever it changes: the cost is put back on each file
  const file_list = document.querySelector('ul.plupload_filelist');
  if (file_list) {
    new MutationObserver(p_ai_show_files_cost).observe(file_list, { childList: true });
  }

  $('#togglePwgAiMode').on('change', function() {
    if ($(this).is(':checked')) {
      p_ai_upload_options.removeClass('hidden!');
      reset_p_ai_infos(last_nb_files);
    } else {
      p_ai_upload_options.addClass('hidden!');
      p_ai_infos.fadeOut();
      p_ai_show_files_cost();
    }
  });

  $("#uploadOptions").trigger('click');

  p_uploader = $('#uploader').pluploadQueue();
  if (p_uploader) {
    p_uploader.bind('PostInit', function(up) {
      // negative priority so we run AFTER photos_add_direct.js BeforeUpload
      up.bind('BeforeUpload', function(up, file) {
        const params = up.getOption('multipart_params') || {};
        params.ai = p_ai_upload.is(':checked');
        if (params.ai) {
          params.caption = p_ai_upload_caption.is(':checked');
          params.tagging = p_ai_upload_tagging.is(':checked');
          params.ocr = p_ai_upload_ocr.is(':checked');
          params.embedding = p_ai_upload_embedding.is(':checked');
        }
        up.setOption('multipart_params', params);
      }, -1);

      up.bind('FilesAdded', function(up, files) {
        last_nb_files = p_ai_nb_analysed_files();
        reset_p_ai_infos(last_nb_files);
      });

      up.bind('FilesRemoved', function(up, files) {
        last_nb_files = p_ai_nb_analysed_files();
        reset_p_ai_infos(last_nb_files);
      });

      up.bind('StateChanged', function(up) {
        if (up.state === plupload.STARTED) {
          p_ai_infos.hide();
          p_ai_upload_errors = {};
          p_ai_upload_unsent = 0;
          p_ai_upload_sent = 0;
        }
      });

      up.bind('FileUploaded', function(up, file, info) {
        const error = p_ai_response_header(info.responseHeaders, 'X-Piwigo-AI-Error');
        if (error !== null) {
          p_ai_upload_errors[error] = p_ai_upload_errors[error] || [];
          p_ai_upload_errors[error].push(file.name);
        }
        if (p_ai_response_header(info.responseHeaders, 'X-Piwigo-AI-Unsent') !== null) {
          p_ai_upload_unsent++;
        }
        if (p_ai_response_header(info.responseHeaders, 'X-Piwigo-AI-Sent') !== null) {
          p_ai_upload_sent++;
        }
      });

      up.bind('UploadComplete', function() {
        p_ai_show_upload_report();
      });
    });
  }
});

function reset_p_ai_infos(nb_files) {
  p_ai_show_files_cost();

  if (!is_ai_checked()) {
    return;
  }

  if (nb_files > 0) {
    p_ai_infos.fadeIn();
  } else {
    p_ai_infos.fadeOut();
  }

  const cost = p_ai_upload_cost();
  let text = sprintf(str_p_ai_infos_text, nb_files);
  if (cost > 0) {
    text = nb_files === 1
      ? sprintf(str_p_ai_cost_one, cost)
      : sprintf(str_p_ai_cost_many, cost * nb_files, nb_files);
  }
  $('#p_ai_infos_text').text(text);
}

// the credits one photo costs with the options checked: 0 when the analysis is off or the costs are not known
function p_ai_upload_cost() {
  if (!p_ai_costs || !p_ai_upload.is(':checked')) {
    return 0;
  }

  return p_ai_analysis_cost(p_ai_upload_options);
}

// before the upload only the name is known: a file is analysed when its extension is one Piwigo AI takes
function p_ai_is_analysed(name) {
  const ext = name.includes('.') ? name.split('.').pop().toLowerCase() : '';

  return p_ai_analysed_types.includes(ext);
}

function p_ai_nb_analysed_files() {
  return p_uploader.files.filter(function(file) {
    return p_ai_is_analysed(file.name);
  }).length;
}

function p_ai_show_files_cost() {
  const cost = p_ai_upload_cost();

  $('ul.plupload_filelist li[id]').each(function() {
    const file = $(this);
    file.find('.p-ai-file-cost').remove();
    if (cost > 0 && p_ai_is_analysed(p_uploader.getFile(this.id).name)) {
      file.find('.plupload_clearer').before(
        '<div class="p-ai-file-cost"><i class="icon-robot-head"></i>' + cost + ' <i class="icon-ai-token"></i></div>'
      );
    }
  });
}

function p_ai_response_header(headers, name) {
  const line = (headers || '').split(/\r?\n/).find(function(line) {
    return line.toLowerCase().indexOf(name.toLowerCase() + ':') === 0;
  });
  if (!line) {
    return null;
  }
  return decodeURIComponent(line.slice(name.length + 1).trim());
}

function p_ai_show_upload_report() {
  $.each(p_ai_upload_errors, function(message, files) {
    const text = files.length === 1
      ? sprintf(str_p_ai_error_one, files[0], message)
      : sprintf(str_p_ai_error_many, files.length, message);
    $('.errors ul').append($('<li>').text(text));
    $('.errors').show();
  });

  if (p_ai_upload_sent > 0) {
    p_ai_show_upload_info(
      sprintf(p_ai_upload_sent === 1 ? str_p_ai_sent_one : str_p_ai_sent_many, p_ai_upload_sent),
      'icon-ok-circled'
    );
  }

  if (p_ai_upload_unsent > 0) {
    p_ai_show_upload_info(
      sprintf(p_ai_upload_unsent === 1 ? str_p_ai_unsent_one : str_p_ai_unsent_many, p_ai_upload_unsent),
      'icon-clock'
    );
  }
}

function p_ai_show_upload_info(text, icon) {
  if (!$('.infos ul').length) {
    $('.infos').append('<ul></ul>');
  }
  $('.infos ul').last().append($('<li>').text(text).prepend('<i class="eiw-icon ' + icon + '"></i>'));
  $('.infos').show();
}

function is_ai_checked() {
  return p_ai_upload.is(':checked')
  && (p_ai_upload_caption.is(':checked') 
    || p_ai_upload_tagging.is(':checked')
    || p_ai_upload_ocr.is(':checked')
    || p_ai_upload_embedding.is(':checked'));
}