{combine_script id='p_ai_script_feedback' load='footer' path="{$P_AI_PATH}admin/js/feedback.js"}
{footer_script}
const p_ai_feedback_token = "{$PWG_TOKEN}";
const p_ai_feedback_next_at = {$P_AI_FEEDBACK_NEXT_AT};
const str_p_ai_feedback_next = "{'You can send another message from %s.'|translate|escape:javascript}";
{/footer_script}
<div class="titlePage">
  <h2>{'PiwigoAI'|translate}</h2>
</div>

<div class="piwigoai m-5 pb-16 dark:text-[#a1a1a1]! flex flex-col items-start text-start">
  <p>
    <span class="p-1.25 rounded-full icon-chat icon-blue"></span>
    <span class="font-bold text-sm p-1.25 dark:text-[#c1c1c1]">{'Bug and feedback'|translate}</span>
  </p>

  <div class="flex flex-col items-start{if $P_AI_FEEDBACK_NEXT_AT} hidden{/if}" id="p_ai_feedback_form">
    <div class="mt-4 flex flex-col gap-1">
      <label for="p_ai_feedback_subject" class="font-bold">{'Subject'|translate}</label>
      <select class="p-ai-input" id="p_ai_feedback_subject">
        <option value="bug">{'Report a bug'|translate}</option>
        <option value="feedback">{'Give feedback'|translate}</option>
        <option value="credits"{if $P_AI_FEEDBACK_CREDITS} selected{/if}>{'Request credits'|translate}</option>
        <option value="other">{'Other'|translate}</option>
      </select>
    </div>

    <div class="mt-4 flex flex-col gap-1">
      <label for="p_ai_feedback_message" class="font-bold">{'Message'|translate}</label>
      <textarea class="p-ai-input w-160! max-w-full" id="p_ai_feedback_message" rows="8" maxlength="5000">{if $P_AI_FEEDBACK_CREDITS}{'Hello, I would like more credits to keep testing Piwigo AI, please.'|translate|escape:html}{/if}</textarea>
    </div>

    <div class="mt-4 flex items-center gap-3">
      <button class="buttonLike ml-0! shrink-0" id="p_ai_feedback_send" disabled><i class="icon-mail"></i> {'Send'|translate}</button>

      <div class="badge-container hidden mr-0!" id="p_ai_feedback_error">
        <div class="badge-error whitespace-nowrap">
          <i class="icon-cancel"></i>
          <span id="p_ai_feedback_error_message" data-default="{"an error happened"|translate|escape:html}"></span>
        </div>
      </div>
    </div>
  </div>

  <div class="p-ai-card mt-4 flex items-center gap-3{if !$P_AI_FEEDBACK_NEXT_AT} hidden{/if}" id="p_ai_feedback_sent">
    <span class="p-ai-card-icon icon-ok icon-green"></span>
    <div>
      <p class="font-bold">{'Your message has been sent. Thank you!'|translate}</p>
      <p class="p-ai-muted text-xs" id="p_ai_feedback_next"></p>
    </div>
  </div>
</div>
