// the credits one photo costs with the options checked in a block of analysis options
function p_ai_analysis_cost(options) {
  const is_checked = function(option) {
    return options.find('[data-p-ai-option=' + option + ']').is(':checked');
  };

  if (is_checked('caption') || is_checked('tagging') || is_checked('ocr')) {
    return p_ai_costs.analysis;
  }

  return is_checked('embedding') ? p_ai_costs.embedding : 0;
}

$(function() {
  if (!p_ai_costs) return;

  $('[data-p-ai-options]').each(function() {
    const options = $(this);
    const show_cost = function() {
      options.find('[data-p-ai-cost-value]').text(p_ai_analysis_cost(options));
      options.find('[data-p-ai-cost]').removeClass('hidden');
    };

    options.on('change', 'input', show_cost);
    show_cost();
  });
});
