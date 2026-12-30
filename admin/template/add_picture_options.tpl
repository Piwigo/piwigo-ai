{combine_script id='jquery.jgrowl' load='footer' require='jquery' path='themes/default/js/plugins/jquery.jgrowl_minimized.js'}
{combine_css path="themes/default/js/plugins/jquery.jgrowl.css"}

{combine_script id='p_ai_script_add_picture_options' load='footer' path="{$P_AI_PATH}admin/js/add_picture_options.js"}
{footer_script}
const str_p_ai_infos_text = "{'%s photos will be analyzed by Piwigo AI'|translate|escape:javascript}";
const str_p_ai_cost_one = "{'%d credits will be required to analyse the selected photo.'|translate|escape:javascript}";
const str_p_ai_cost_many = "{'%d credits will be required to analyse the %d selected photos.'|translate|escape:javascript}";
const str_p_ai_sent_one = "{'%d photo sent to Piwigo AI'|translate|escape:javascript}";
const str_p_ai_sent_many = "{'%d photos sent to Piwigo AI'|translate|escape:javascript}";
const str_p_ai_unsent_one = "{'%d photo will be sent to Piwigo AI later'|translate|escape:javascript}";
const str_p_ai_unsent_many = "{'%d photos will be sent to Piwigo AI later'|translate|escape:javascript}";
const str_p_ai_error_one = "{'Piwigo AI: %s was not analyzed: %s'|translate|escape:javascript}";
const str_p_ai_error_many = "{'Piwigo AI: %d photos were not analyzed: %s'|translate|escape:javascript}";
{/footer_script}
{html_style}
/* invisible file input of plupload, useless since the "Add Photos" button opens the file dialog by itself. The upload options
   being opened on page load, it would sit on top of them and catch the clicks */
.moxie-shim-html5 { display: none; }
{/html_style}
<div class="hidden" id="p_ai_options">
  <div>
    <label class="switch">
      <input type="checkbox" id="togglePwgAiMode" checked>
      <span class="slider round mr-0!"></span>
    </label>
    <div class="ml-1.5 align-top">
      <p>{"Analyse photos with Piwigo AI"|@translate}</p>
      <div id="p_ai_options_content" class="block!">
        {$P_AI_ANALYZE_OPTIONS}
      </div>
    </div>
  </div>
</div>
<div class="absolute bottom-0 mb-3.75 text-sm" id="p_ai_infos" style="display: none;">
  <div class="global-succes-badge">
		<div class="badge-succes bg-[#D3EAFD]! border-[#4182BE]! text-[#274159]! flex items-center gap-1">
			<i class="icon-info-circled-1 text-[#4182BE]!"></i>
			<p id="p_ai_infos_text"></p>
		</div>
	</div>
</div>