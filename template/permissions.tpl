{combine_css id='user_tags_admin' path="{$USER_TAGS_PATH}css/admin.css"}
{combine_script id='user_tags_admin_permissions' load='footer' path="{$USER_TAGS_PATH}js/admin-permissions.js"}
{combine_script id='common' load='footer' path='admin/themes/default/js/common.js'}
<script type="application/json" id="user-tags-data">{$USER_TAGS_DATA}</script>

{function name=user_tags_audience}
<div class="user-tags-audience" data-audience="{$audience}">
  <label class="no-bold">
    {'Status'|translate}
    <select name="status">
      <option value="">{'Nobody'|translate}</option>
      {html_options options=$USER_TAGS_STATUSES selected=$value.status}
    </select>
    <span class="user-tags-hint">{'and above'|translate}</span>
  </label>
  <div class="user-tags-picker" data-kind="groups"></div>
  <div class="user-tags-picker" data-kind="users"></div>
</div>
{/function}

<div class="properties">
<div id="configContent">
  <p>{'Visitors can add tags to photos and delete them. Choose who can do it, and whether an administrator validates the changes first.'|translate}</p>

  <fieldset>
    <legend><span class="icon-plus icon-green"></span>{'Add tags'|translate}</legend>
    <ul>
      <li>
        <strong>{'Who can add tags?'|translate}</strong>
        {user_tags_audience audience='add.allowed' value=$USER_TAGS_CONFIG.add.allowed}
      </li>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" id="user-tags-existing-only"{if $USER_TAGS_CONFIG.existing_tags_only} checked{/if}>
          {'Only add existing tags'|translate}
        </label>
      </li>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" class="user-tags-moderated" data-rule="add"{if $USER_TAGS_CONFIG.add.moderated} checked{/if}>
          {'Added tags wait for validation by an administrator'|translate}
        </label>
        <div class="sub-setting" data-trusted="add">
          <strong>{'Who can add tags without validation?'|translate}</strong>
          {user_tags_audience audience='add.trusted' value=$USER_TAGS_CONFIG.add.trusted}
        </div>
      </li>
    </ul>
  </fieldset>

  <fieldset>
    <legend><span class="icon-trash icon-purple"></span>{'Delete tags'|translate}</legend>
    <ul>
      <li>
        <strong>{'Who can delete tags?'|translate}</strong>
        {user_tags_audience audience='delete.allowed' value=$USER_TAGS_CONFIG.delete.allowed}
      </li>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" class="user-tags-moderated" data-rule="delete"{if $USER_TAGS_CONFIG.delete.moderated} checked{/if}>
          {'Deleted tags wait for validation by an administrator'|translate}
        </label>
        <div class="sub-setting" data-trusted="delete">
          <strong>{'Who can delete tags without validation?'|translate}</strong>
          {user_tags_audience audience='delete.trusted' value=$USER_TAGS_CONFIG.delete.trusted}
        </div>
      </li>
    </ul>
  </fieldset>

  <fieldset>
    <legend><span class="icon-clock icon-blue"></span>{'Changes waiting for validation'|translate}</legend>
    <p>{'Other visitors see the tags without the changes until they are validated.'|translate}</p>
    <ul>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" id="user-tags-show-pending-added"{if $USER_TAGS_CONFIG.show_pending_added} checked{/if}>
          {'Show pending additions to their author (tag in italics)'|translate}
        </label>
      </li>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" id="user-tags-show-pending-deleted"{if $USER_TAGS_CONFIG.show_pending_deleted} checked{/if}>
          {'Show pending deletions to their author (tag struck through)'|translate}
        </label>
      </li>
      <li>
        <label class="font-checkbox">
          <span class="icon-check"></span>
          <input type="checkbox" id="user-tags-notify-admins"{if $USER_TAGS_CONFIG.notify_admins} checked{/if}>
          {'Send an email to administrators for each proposal'|translate}
        </label>
      </li>
    </ul>
  </fieldset>
</div>

<div class="savebar-footer">
  <div class="savebar-footer-start"></div>
  <div class="savebar-footer-end">
    <div class="savebar-footer-block">
      <div class="badge info-message" id="user-tags-saved" style="display:none"><i class="icon-ok"></i><span></span></div>
      <div class="badge info-error" id="user-tags-error" style="display:none"><i class="icon-cancel"></i><span></span></div>
    </div>
    <div class="savebar-footer-block">
      <button class="buttonLike" type="button" id="user-tags-save"{if !$isWebmaster} disabled{/if}>
        <i class="icon-floppy"></i> {'Save Settings'|translate}
      </button>
    </div>
  </div>
</div>
</div>
