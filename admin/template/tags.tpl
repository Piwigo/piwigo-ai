{include file=$P_AI_REALTIME_TPL}
{combine_script id='p_ai_script_tags' load='footer' path="{$P_AI_PATH}admin/js/tags.js"}
{footer_script}
const p_ai_pwg_token = "{$PWG_TOKEN}";
const p_ai_str_ai = "{'Created by the AI'|translate|escape:javascript}";
const p_ai_str_index_tags = "{'Index %d tags'|translate|escape:javascript}";
const p_ai_str_index_one_tag = "{'Index 1 tag'|translate|escape:javascript}";
const p_ai_str_all_tags_indexed = "{'All tags are indexed'|translate|escape:javascript}";
const p_ai_str_indexation_in_progress = "{'Indexation in progress…'|translate|escape:javascript}";
const p_ai_str_indexation_started = "{'The tags indexation has started.'|translate|escape:javascript}";
const p_ai_str_similar = "{'Similar tags'|translate|escape:javascript}";
const p_ai_str_similar_title = "{'Tags similar to “%s”'|translate|escape:javascript}";
const p_ai_str_similar_not_indexed = "{'This tag is not indexed yet. Index your tags first.'|translate|escape:javascript}";
const p_ai_str_similar_none = "{'No similar tag found.'|translate|escape:javascript}";
const p_ai_str_similar_error = "{'The similar tags could not be loaded.'|translate|escape:javascript}";
const p_ai_str_similar_merge_into = "{'The selected tags will be merged into “%s”.'|translate|escape:javascript}";
const p_ai_str_duplicates_none = "{'No duplicate tag found.'|translate|escape:javascript}";
const p_ai_str_duplicates_error = "{'The duplicate tags could not be loaded.'|translate|escape:javascript}";
const p_ai_str_duplicates_not_indexed = "{'Index your tags first to find the duplicates.'|translate|escape:javascript}";
const p_ai_str_duplicates_merged = "{'The tag “%s1” has been merged into “%s2”.'|translate|escape:javascript}";
{/footer_script}

<label class="p-ai-tag-action head-button-2 icon-clone not-in-selection-mode" id="p_ai_duplicate_tags" style="display: none;"><p>{'Duplicate tags'|translate}</p></label>

{* the button that indexes the tags: moved after "Add a tag" by the script. Built as that button
   of the core, and hidden with it in selection mode *}
<label class="p-ai-tag-action head-button-2 icon-robot-head not-in-selection-mode" id="p_ai_index_tags" style="display: none;"><p></p></label>

{* ends the line of the buttons in the header of the core: moved before its messages by the script *}
<div class="p-ai-tag-break not-in-selection-mode" id="p_ai_tag_break"></div>

{* the pairs of duplicate tags: the script shows the loader, the message or the rows *}
<template id="p_ai_duplicate_row">
  <div class="p-ai-duplicate-row">
    <span class="p-ai-duplicate-from flex min-w-0"><span class="p-ai-tag inline-flex items-center gap-1 min-w-0"><span class="p-ai-duplicate-name truncate"></span><span class="p-ai-duplicate-counter p-ai-muted shrink-0"></span></span></span>
    <span class="p-ai-muted icon-ai-merge"></span>
    <span class="p-ai-duplicate-to flex min-w-0"><span class="p-ai-tag inline-flex items-center gap-1 min-w-0"><span class="p-ai-duplicate-name truncate"></span><span class="p-ai-duplicate-counter p-ai-muted shrink-0"></span></span></span>
    <span class="p-ai-duplicate-score text-right"></span>
    <span class="p-ai-duplicate-swap p-ai-line-actions cursor-pointer icon-exchange" title="{'Swap the tag to keep and the tag to remove'|translate}"></span>
    <span class="p-ai-duplicate-merge p-ai-line-actions cursor-pointer icon-ai-merge" title="{'The photos of the first tag get the second tag, then the first tag is deleted'|translate}">{'Merge'|translate}</span>
    <span class="p-ai-duplicate-dismiss p-ai-line-actions cursor-pointer icon-cancel" title="{'Not a duplicate: remove this pair from the list'|translate}">{'Dismiss'|translate}</span>
  </div>
</template>

<template id="p_ai_duplicate_merged">
  <div class="p-ai-duplicate-merged p-ai-success"><i class="icon-ok"></i><span class="truncate"></span></div>
</template>

<div class="bg-modal" id="p_ai_duplicates_modal">
  <div class="modal-content" style="width: 700px; max-width: 90vw; padding-left: 44px; padding-right: 44px;">
    <a class="close-modal icon-cancel" id="p_ai_duplicates_close"></a>

    <div class="modal-icon-container">
      <span class="modal-icon-header icon-blue icon-clone"></span>
    </div>
    <div class="modal-title-header">
      <p>{'Duplicate tags'|translate}</p>
    </div>
    <div class="p-ai-muted text-xs text-center mb-3" id="p_ai_duplicates_description">{'Each pair goes from the tag to remove to the tag to keep.'|translate}</div>

    <div class="modal-body">
      <p id="p_ai_duplicates_loading" style="text-align: center; padding: 16px 0;"><i class="icon-spin6 animate-spin"></i> {'Searching for duplicate tags…'|translate}</p>
      <p id="p_ai_duplicates_message" style="text-align: center; padding: 16px 0;"></p>

      <div id="p_ai_duplicates_list" class="flex flex-col gap-1.5 text-[13px] text-start">
        <div id="p_ai_duplicates_table" class="p-ai-duplicate-table">
          <div class="p-ai-duplicate-row p-ai-duplicate-head p-ai-muted">
            <span>{'Duplicate'|translate}</span>
            <span></span>
            <span>{'Main tag'|translate}</span>
            <span class="text-right">{'Similarity'|translate}</span>
            <span class="col-span-3">{'Action'|translate}</span>
          </div>
          <div id="p_ai_duplicates_rows" class="contents"></div>
        </div>
        <p id="p_ai_duplicates_more" class="p-ai-muted text-xs" style="display: none;">{'Only the %d closest pairs are shown. Close and reopen this window to see the next ones.'|translate:$smarty.const.P_AI_DUPLICATE_PAIRS}</p>
      </div>
    </div>

    <div class="modal-footer h-12">
      <p class="modal-footer-close ml-auto" id="p_ai_duplicates_cancel">{'Close'|translate}</p>
    </div>
  </div>
</div>

{* the tags closest to a tag: the script fills the title, the message or the rows *}
<div class="bg-modal" id="p_ai_similar_modal">
  <div class="modal-content" style="width: 500px; padding-left: 44px; padding-right: 44px;">
    <a class="close-modal icon-cancel" id="p_ai_similar_close"></a>

    <div class="modal-icon-container">
      <span class="modal-icon-header icon-green icon-search"></span>
    </div>
    <div class="modal-title-header">
      <p id="p_ai_similar_title"></p>
    </div>

    <div class="modal-body">
      <p id="p_ai_similar_message"></p>

      <div id="p_ai_similar_list" class="flex flex-col gap-1.5 text-[13px] text-start">
        <div class="p-ai-similar-row p-ai-muted font-bold text-xs">
          <span>{'Tag'|translate}</span>
          <span>{'Similarity'|translate}</span>
          <span>{'Photos'|translate}</span>
        </div>
        <div id="p_ai_similar_rows" class="flex flex-col gap-1.5"></div>
        {* hidden but in place out of the selection mode: its line is kept *}
        <p id="p_ai_similar_merge_into" class="p-ai-muted text-xs" style="visibility: hidden;"></p>
      </div>
    </div>

    {* the selection mode turns the rows into choices, and Close into the merge button *}
    <div class="modal-footer h-12">
      <div id="p_ai_similar_select_block" class="flex items-center gap-2">
        <label class="switch">
          <input type="checkbox" id="p_ai_similar_select">
          <span class="slider round"></span>
        </label>
        <label for="p_ai_similar_select">{'Selection mode'|translate}</label>
      </div>
      <p class="modal-footer-close ml-auto" id="p_ai_similar_cancel">{'Close'|translate}</p>
      <label class="p-ai-similar-merge head-button-2 icon-object-group ml-auto" id="p_ai_similar_merge" style="display: none;"><p>{'Merge selected tags'|translate}</p></label>
    </div>
  </div>
</div>
