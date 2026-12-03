{* moved into the upload options of the core, which stay closed until the user opens them *}
{footer_script}
$(function() {
  $('#p_ai_options').appendTo('#uploadOptionsContent').removeClass('hidden').addClass('p-ai-options');
});
{/footer_script}
<div class="hidden" id="p_ai_options">
  <div>
    <label class="switch opacity-50 pointer-events-none">
      <input type="checkbox" id="togglePwgAiMode" disabled>
      <span class="slider round mr-0!"></span>
    </label>
    <div class="ml-1.5 align-top">
      <p class="pb-1.5">{"Analyse photos with Piwigo AI"|@translate}</p>
      <div class="badge-unsaved inline-block text-xs"><i class="icon-attention"></i>{'Piwigo AI needs to be configured before it can be used. <a href="%s">Configure Piwigo AI</a>'|translate:$P_AI_SETUP_URL}</div>
    </div>
  </div>
</div>
