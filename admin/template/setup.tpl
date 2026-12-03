{combine_script id='p_ai_script_setup' load='footer' path="{$P_AI_PATH}admin/js/setup.js"}
{footer_script}
const p_ai_pwg_token = "{$PWG_TOKEN}";
{/footer_script}
<div class="titlePage">
  <h2>{'PiwigoAI'|translate}</h2>
</div>

<div class="piwigoai light m-5 dark:text-[#a1a1a1]!">
  <div class="p-ai-card w-1/2 text-start" id="p_ai_setup_form_screen"{if $P_AI_SETUP_PENDING} style="display: none;"{/if}>
    <p class="font-bold text-base">{'Activate Piwigo AI'|translate}</p>
    <div class="mt-2 flex flex-col gap-2">
      <p>{'Piwigo AI analyses your photos: description, tags and the text found in the picture.'|translate}</p>
      <p>{'The service is built and run by the Piwigo team, on servers hosted in France. The AI models run on our own infrastructure: your photos are never sent to a third party.'|translate}</p>
      <p>{'The photos you choose to analyse are sent to the Piwigo AI server (%s).'|translate:$P_AI_SERVER_DOMAIN}</p>
      <p>{'Your photos are only used for your analysis: nothing is used to train a model. No photo and no result is stored permanently, they are deleted as soon as the analysis is finished*.'|translate}</p>
    </div>

    <div class="mt-8">
      <p class="font-bold">{'Connection mode'|translate}</p>
      <p class="text-xs italic">{'You can change the mode later, in the configuration.'|translate}</p>
    </div>

    <div class="mt-4">
      <div class="user-list-checkbox p-ai-setup-mode flex items-center gap-2 cursor-pointer{if !$P_AI_CAN_BE_PUBLIC} opacity-50 pointer-events-none{/if}" data-value="public"{if $P_AI_CAN_BE_PUBLIC && 'public' == $P_AI_SETUP_MODE} data-selected="1"{/if}>
        <span class="select-checkbox"><i class="icon-ok"></i></span>
        <span class="user-list-checkbox-label"><span class="font-bold">{'Public'|translate}</span> {if $P_AI_CAN_BE_PUBLIC}<span class="p-ai-success px-2 rounded-full text-xs font-bold">{'Recommended'|translate}</span> {/if}<span class="text-xs italic">{'Piwigo AI knows the address of your gallery and of each analysed photo.'|translate}</span></span>
      </div>
      <div class="ml-6 mt-1 flex flex-col gap-1 text-xs">
        <p>* {'The server downloads each photo from its URL to analyse it. The file is not stored.'|translate}</p>
        <p>* {'The result is sent back to your gallery, and deleted as soon as it confirms it received it.'|translate}</p>
        <p>{'Faster, and uses less of your usage than the private mode.'|translate}</p>
      </div>
      {if !$P_AI_CAN_BE_PUBLIC}
      <div class="badge-unsaved inline-block mt-3 ml-6 text-xs"><i class="icon-attention"></i>{'This gallery is on a local address, it stays in private mode.'|translate}</div>
      {/if}
    </div>

    <div class="mt-4">
      <div class="user-list-checkbox p-ai-setup-mode flex items-center gap-2 cursor-pointer" data-value="private"{if !$P_AI_CAN_BE_PUBLIC || 'private' == $P_AI_SETUP_MODE} data-selected="1"{/if}>
        <span class="select-checkbox"><i class="icon-ok"></i></span>
        <span class="user-list-checkbox-label"><span class="font-bold">{'Private'|translate}</span> <span class="text-xs italic">{'Piwigo AI does not know the address of your gallery.'|translate}</span></span>
      </div>
      <div class="ml-6 mt-1 flex flex-col gap-1 text-xs">
        <p>* {'Your Piwigo sends the file of each photo. It is kept while it waits and is analysed, then deleted.'|translate}</p>
        <p>* {'The result is kept until your Piwigo fetches it, then deleted. A result never fetched is deleted after 30 days.'|translate}</p>
        <p>{'Uses more of your usage than the public mode.'|translate}</p>
      </div>
    </div>

    <div class="mt-8">
      <label for="p_ai_setup_email" class="font-bold">{'Your email address'|translate}</label>
      <p class="text-xs italic">{'You will receive a code there to activate your account. It also lets you find your account again.'|translate}</p>
      <div class="mt-2">
        <input class="p-ai-input" type="email" id="p_ai_setup_email" name="email" autocomplete="email" value="{$P_AI_USER_EMAIL|escape:html}">
      </div>
    </div>

    <div class="mt-8">
      <div class="flex justify-end!">
        <div class="badge-error hidden p-ai-setup-error mb-3" id="p_ai_setup_error">
          <i class="icon-cancel"></i>
          <span class="p-ai-setup-error-message" data-default="{'an error happened'|translate|escape:html}"></span>
        </div>
      </div>
      <div class="flex items-center justify-end! gap-3">
        <button class="buttonLike" id="p_ai_setup_continue">{'Continue'|translate}</button>
      </div>
    </div>
  </div>

  <div class="p-ai-card w-1/2 text-start" id="p_ai_setup_code_screen"{if !$P_AI_SETUP_PENDING} style="display: none;"{/if}>
    <p class="font-bold text-base">{'Enter your activation code'|translate}</p>
    <div class="mt-2 flex flex-col gap-2">
      <p>{'We sent a 6-digit code to:'|translate} <span class="font-bold" id="p_ai_setup_code_email">{$P_AI_USER_EMAIL|escape:html}</span></p>
      <p class="text-xs italic">{'If you do not see it, check your spam folder.'|translate}</p>
    </div>

    <div class="mt-8">
      <label for="p_ai_setup_code" class="font-bold">{'Activation code'|translate}</label>
      <div class="mt-2">
        <input class="p-ai-input w-32! text-center text-base tracking-widest" type="text" id="p_ai_setup_code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6">
      </div>
    </div>

    <div class="mt-8">
      <div class="flex justify-end!">
        <div class="badge-error hidden p-ai-setup-error mb-3" id="p_ai_setup_code_error">
          <i class="icon-cancel"></i>
          <span class="p-ai-setup-error-message" data-default="{'an error happened'|translate|escape:html}"></span>
        </div>
        <span class="p-ai-success px-2 rounded-full text-xs font-bold mb-3" id="p_ai_setup_resent" style="display: none;">{'A new code has been sent.'|translate}</span>
      </div>
      <div class="flex flex-wrap items-center justify-end! gap-3">
        <a href="#" class="buttonSecond whitespace-nowrap hover:no-underline!" id="p_ai_setup_change"><i class="icon-pencil"></i>{'Change the address'|translate}</a>
        <a href="#" class="buttonSecond whitespace-nowrap hover:no-underline!" id="p_ai_setup_resend"><i class="icon-mail-alt"></i>{'Resend the code'|translate}</a>
        <button class="buttonLike" id="p_ai_setup_activate">{'Activate'|translate}</button>
      </div>
    </div>
  </div>
</div>
