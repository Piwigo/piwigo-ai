let p_ai_setup_sending = false;

$(function() {
  const $form_screen = $('#p_ai_setup_form_screen');
  const $code_screen = $('#p_ai_setup_code_screen');
  const $continue = $('#p_ai_setup_continue');
  const $email = $('#p_ai_setup_email');
  const $code = $('#p_ai_setup_code');
  const $activate = $('#p_ai_setup_activate');
  const $resend = $('#p_ai_setup_resend');
  const $resent = $('#p_ai_setup_resent');

  const set_ready = function($button, ready) {
    $button.prop('disabled', !ready).toggleClass('opacity-50 pointer-events-none', !ready);
  };
  const refresh = function() {
    const has_mode = $('.p-ai-setup-mode[data-selected="1"]').length > 0;
    const has_email = '' !== $email.val().trim() && $email[0].checkValidity();
    set_ready($continue, has_mode && has_email && !p_ai_setup_sending);
    set_ready($activate, /^\d{6}$/.test($code.val()) && !p_ai_setup_sending);
    $resend.toggleClass('opacity-50 pointer-events-none', p_ai_setup_sending);
  };
  const hide_messages = function() {
    $('.p-ai-setup-error').hide();
    $resent.hide();
  };
  const show_error = function($error, message) {
    const $message = $error.find('.p-ai-setup-error-message');
    $message.text(message || $message.data('default'));
    $error.show();
  };

  const call = function(method, data, $error, on_success) {
    if (p_ai_setup_sending) return;
    p_ai_setup_sending = true;
    refresh();
    hide_messages();

    const failed = function(message) {
      p_ai_setup_sending = false;
      refresh();
      show_error($error, message);
    };

    $.ajax({
      url: 'ws.php?format=json&method=' + method,
      type: 'POST',
      dataType: 'json',
      data: Object.assign({pwg_token: p_ai_pwg_token}, data),
      success: function(res) {
        if (res.stat !== 'ok')
        {
          failed(res.message);
          return;
        }
        on_success(res.result);
      },
      error: function(e) {
        failed(e.responseJSON?.message);
      },
    });
  };

  const request_code = function($error, on_sent) {
    call('pwg.ai.setup_request', {
      email: $email.val().trim(),
      mode: $('.p-ai-setup-mode[data-selected="1"]').data('value'),
    }, $error, function(result) {
      p_ai_setup_sending = false;
      $code.val('');
      refresh();
      on_sent(result);
    });
  };

  const activate = function() {
    if (!/^\d{6}$/.test($code.val())) return;

    // the account exists once the code is accepted: the same address then opens the plugin pages
    call('pwg.ai.setup_verify', {code: $code.val()}, $('#p_ai_setup_code_error'), function() {
      window.location.reload();
    });
  };

  $('.p-ai-setup-mode').on('click', function() {
    $('.p-ai-setup-mode').removeAttr('data-selected');
    $(this).attr('data-selected', '1');
    refresh();
  });
  $email.on('input', refresh);

  $continue.on('click', function() {
    request_code($('#p_ai_setup_error'), function(result) {
      $('#p_ai_setup_code_email').text(result.email);
      $form_screen.hide();
      $code_screen.show();
      $code.trigger('focus');
    });
  });

  $resend.on('click', function(e) {
    e.preventDefault();
    request_code($('#p_ai_setup_code_error'), function() {
      $resent.show();
      $code.trigger('focus');
    });
  });

  $('#p_ai_setup_change').on('click', function(e) {
    e.preventDefault();
    hide_messages();
    $code_screen.hide();
    $form_screen.show();
    $email.trigger('focus');
  });

  $code.on('input', function() {
    $code.val($code.val().replace(/\D/g, '').slice(0, 6));
    refresh();
  });
  $code.on('keydown', function(e) {
    if ('Enter' === e.key) activate();
  });
  $activate.on('click', activate);

  refresh();
});
