$(function() {
  const form = $('#p_ai_feedback_form');
  const subject = $('#p_ai_feedback_subject');
  const message = $('#p_ai_feedback_message');
  const send = $('#p_ai_feedback_send');
  const error = $('#p_ai_feedback_error');
  const error_message = $('#p_ai_feedback_error_message');
  const sent = $('#p_ai_feedback_sent');

  const update_send = function() {
    send.prop('disabled', message.val().trim() === '');
  };

  const show_form = function() {
    sent.addClass('hidden');
    form.removeClass('hidden');
  };

  // the form comes back by itself once another message may be sent
  const show_sent = function(next_at) {
    const time = new Date(next_at * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    $('#p_ai_feedback_next').text(str_p_ai_feedback_next.replace('%s', time));
    form.addClass('hidden');
    sent.removeClass('hidden');
    setTimeout(show_form, Math.max(0, next_at * 1000 - Date.now()));
  };

  const show_error = function(text) {
    error_message.text(text || error_message.data('default'));
    error.removeClass('hidden');
    update_send();
  };

  if (p_ai_feedback_next_at > 0) {
    show_sent(p_ai_feedback_next_at);
  }

  message.on('input', update_send);

  // a message started for the user: the cursor waits at its end
  if (message.val() !== '') {
    update_send();
    message.trigger('focus');
    message[0].setSelectionRange(message.val().length, message.val().length);
  }

  send.on('click', function() {
    send.prop('disabled', true);
    error.addClass('hidden');

    $.ajax({
      url: 'ws.php?format=json&method=pwg.ai.feedback',
      type: 'POST',
      dataType: 'json',
      data: {
        pwg_token: p_ai_feedback_token,
        subject: subject.val(),
        message: message.val(),
      },
      success: function(res) {
        if (res.stat !== 'ok') {
          show_error(res.message);
          return;
        }
        message.val('');
        show_sent(res.result.next_at);
      },
      error: function(e) {
        show_error(e.responseJSON?.message);
      },
    });
  });
});
