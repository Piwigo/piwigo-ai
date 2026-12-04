{combine_script id='jquery.jgrowl' load='footer' require='jquery' path='themes/default/js/plugins/jquery.jgrowl_minimized.js'}
{combine_css path="themes/default/js/plugins/jquery.jgrowl.css"}

{combine_script id='p_ai_script_add_picture_options' load='footer' path="{$P_AI_PATH}admin/js/add_picture_options.js"}
{footer_script}
const str_p_ai_infos_text = "{'%s photos will be analyzed by Piwigo AI'|translate|escape:javascript}";
const str_p_ai_cost_one = "{'%d credits will be required to analyse the selected photo.'|translate|escape:javascript}";
const str_p_ai_cost_many = "{'%d credits will be required to analyse the %d selected photos.'|translate|escape:javascript}";
const str_p_ai_unsent_one = "{'%d photo will be sent to Piwigo AI later'|translate|escape:javascript}";
const str_p_ai_unsent_many = "{'%d photos will be sent to Piwigo AI later'|translate|escape:javascript}";
const str_p_ai_error_one = "{'Piwigo AI: %s was not analyzed: %s'|translate|escape:javascript}";
const str_p_ai_error_many = "{'Piwigo AI: %d photos were not analyzed: %s'|translate|escape:javascript}";
{/footer_script}
<div class="hidden" id="p_ai_options">
  <div>
    <label class="switch">
      <input type="checkbox" id="togglePwgAiMode" checked>
      <span class="slider round mr-0!"></span>
    </label>
    <div class="ml-1.5 align-top">
      <p class="pb-1.5">{"Analyse photos with Piwigo AI"|@translate}</p>
      <div id="p_ai_options_content" class="flex! items-center gap-2.5 text-xs" data-p-ai-options>
        <label class="font-checkbox flex! items-center tiptip" title="{'Automatically generate a description for each uploaded photo using AI'|translate}">
          <span class="icon-check" style="margin: 0; padding: 0; border-radius: 0; font-size: 12px;"></span>
          <input type="checkbox" name="caption" data-p-ai-option="caption" id="pAiUploadCaption" checked>
          {'Description'|translate}
        </label>

        <label class="font-checkbox flex! items-center tiptip" title="{'Automatically assign tags to each uploaded photo using AI'|translate}">
          <span class="icon-check" style="margin: 0; padding: 0; border-radius: 0; font-size: 12px;"></span>
          <input type="checkbox" name="tags" data-p-ai-option="tagging" id="pAiUploadTagging" checked>
          {'Tags'|translate}
        </label>

        <label class="font-checkbox flex! items-center tiptip" title="{'Extract and index text found in each uploaded photo using AI'|translate}">
          <span class="icon-check" style="margin: 0; padding: 0; border-radius: 0; font-size: 12px;"></span>
          <input type="checkbox" name="ocr" data-p-ai-option="ocr" id="pAiUploadOCR" checked>
          {'OCR'|translate}
        </label>

        <label class="font-checkbox flex! items-center tiptip{if $P_AI_EMBEDDING_REQUIRED} opacity-50{/if}" title="{if $P_AI_EMBEDDING_REQUIRED}{'Required by the smart and closed tags modes, which choose tags with the photo embedding'|translate}{else}{'Compute the embedding of each photo and of its tags, used to choose the tags among the indexed ones, to find similar photos and to search in natural language'|translate}{/if}">
          <span class="icon-check" style="margin: 0; padding: 0; border-radius: 0; font-size: 12px;"></span>
          <input type="checkbox" name="embedding" data-p-ai-option="embedding" id="pAiUploadEmbedding" checked{if $P_AI_EMBEDDING_REQUIRED} disabled{/if}>
          {'Embedding'|translate}
        </label>

        <p class="hidden shrink-0 whitespace-nowrap m-0! tiptip" title="{'Credits per photo'|translate}" data-p-ai-cost><output data-p-ai-cost-value></output> <i class="icon-ai-token"></i></p>
      </div>
      {if $P_AI_TAGS_NOT_INDEXED}
      <p id="p_ai_tags_warning" class="text-xs italic mt-1"><i class="icon-attention"></i> {'%d tags of the gallery are not indexed: they cannot be chosen until they are indexed, from the Piwigo AI overview.'|translate:$P_AI_TAGS_NOT_INDEXED}</p>
      {/if}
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