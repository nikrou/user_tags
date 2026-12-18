{combine_css id='user_tags_admin' path="{$USER_TAGS_PATH}css/admin.css"}
{combine_script id='user_tags_admin_pending' load='footer' path="{$USER_TAGS_PATH}js/admin-pending.js"}
<script type="application/json" id="user-tags-data">{$USER_TAGS_DATA}</script>

<div id="user-tags-pending">
{if empty($USER_TAGS_PROPOSALS)}
  <p class="user-tags-empty">{'No proposal waiting for validation'|translate}</p>
{else}
  <table class="table2 user-tags-proposals">
    <thead>
      <tr class="throw">
        <th><input type="checkbox" id="user-tags-select-all" aria-label="{'Select all'|translate|escape:html}"></th>
        <th>{'Photo'|translate}</th>
        <th>{'Change'|translate}</th>
        <th>{'User'|translate}</th>
        <th>{'Date'|translate}</th>
      </tr>
    </thead>
    <tbody>
    {foreach from=$USER_TAGS_PROPOSALS item=proposal}
      <tr data-id="{$proposal.ID}">
        <td><input type="checkbox" name="ids[]" value="{$proposal.ID}" aria-label="{'Select'|translate|escape:html}"></td>
        <td>
          <a href="{$proposal.U_EDIT}" class="user-tags-photo">
            <img src="{$proposal.THUMB}" alt="">
            <span>{$proposal.IMAGE_NAME|escape:html}</span>
          </a>
        </td>
        <td>
          <span class="user-tags-change user-tags-change--{$proposal.ACTION}">
            {if $proposal.ACTION == 'add'}<i class="icon-plus"></i>{'Add'|translate}{else}<i class="icon-trash"></i>{'Delete'|translate}{/if}
            <b>{$proposal.TAG|escape:html}</b>
            {if $proposal.IS_NEW}<em>({'New tag'|translate})</em>{/if}
          </span>
        </td>
        <td>{$proposal.USER|escape:html}</td>
        <td>{$proposal.DATE}</td>
      </tr>
    {/foreach}
    </tbody>
  </table>

  <div class="savebar-footer">
    <div class="savebar-footer-start"></div>
    <div class="savebar-footer-end">
      <div class="savebar-footer-block">
        <div class="badge info-message" id="user-tags-saved" style="display:none"><i class="icon-ok"></i><span></span></div>
        <div class="badge info-error" id="user-tags-error" style="display:none"><i class="icon-cancel"></i><span></span></div>
      </div>
      <div class="savebar-footer-block">
        <button class="buttonLike" type="button" id="user-tags-reject" disabled>
          <i class="icon-cancel"></i> {'Reject'|translate}
        </button>
      </div>
      <div class="savebar-footer-block">
        <button class="buttonLike" type="button" id="user-tags-validate" disabled>
          <i class="icon-ok"></i> {'Validate'|translate}
        </button>
      </div>
    </div>
  </div>
{/if}
</div>
