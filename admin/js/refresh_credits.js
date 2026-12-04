$(function() {
  $.ajax({
    url: 'ws.php?format=json&method=pwg.ai.refresh_credits',
    type: 'POST',
    dataType: 'json',
    data: {
      pwg_token: p_ai_credits_token,
    },
  });
});
