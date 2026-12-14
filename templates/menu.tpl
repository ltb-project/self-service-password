    <div class="container">
        <div class="navbar navbar-expand-lg bg-body-tertiary shadow" role="navigation">
          <div class="container-fluid">
            {if $logo_menu}
            <img src="{$logo_menu}" alt="{$msg_img_alt_logo_menu}" class="menu-logo me-2 img-fluid" />
            {/if}
            <span class="navbar-brand">
            {$msg_title}
            </span>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
              <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
              <ul class="nav navbar-nav me-auto mb-2 mb-lg-0">
                {if $use_change}
                <li class="nav-item">
                  <a href="?action=change"
                     data-toggle="menu-popover"
                     data-content="{$msg_changehelp|strip_tags:false}"
                     class="nav-link {if !isset($action) or $action == 'change'}active{/if}"
                     aria-current="page"
                  ><i class="fa fa-fw fa-key"></i> {$msg_menupassword}</a>
                </li>
                {/if}
                {if $use_questions}
                <li class="nav-item">
                  <a href="?action=resetbyquestions"
                     data-toggle="menu-popover"
                     data-content="{$msg_changehelpquestions|strip_tags:false}"
                     class="nav-link {if $action == 'resetbyquestions' or $action == 'setquestions'}active{/if}"
                     aria-current="page"
                  ><i class="fa fa-fw fa-question-circle"></i> {$msg_menuquestions}</a>
                </li>
                {/if}
                {if $use_tokens}
                <li class="nav-item">
                  <a href="?action=sendtoken"
                     data-toggle="menu-popover"
                     data-content="{$msg_changehelptoken|strip_tags:false}"
                     class="nav-link {if ($action == 'resetbytoken' and $source != 'sms') or $action == 'sendtoken'}active{/if}"
                     aria-current="page"
                  ><i class="fa fa-fw fa-envelope"></i> {$msg_menutoken}</a>
                </li>
                {/if}
                {if $use_sms}
                <li class="nav-item">
                  <a href="?action=sendsms"
                     data-toggle="menu-popover"
                     data-content="{$msg_changehelpsms|strip_tags:false}"
                     class="nav-link {if ($action == 'resetbytoken' and $source == 'sms') or $action == 'sendsms'}active{/if}"
                     aria-current="page"
                  ><i class="fa fa-fw fa-mobile"></i> {$msg_menusms}</a>
                </li>
                {/if}
                {if $change_sshkey}
                <li class="nav-item">
                  <a href="?action=changesshkey"
                     data-toggle="menu-popover"
                     data-content="{$msg_changehelpsshkey|strip_tags:false}"
                     class="nav-link {if $action == 'changesshkey'}active{/if}"
                     aria-current="page"
                  ><i class="fa fa-fw fa-terminal"></i> {$msg_menusshkey}</a>
                </li>
                {/if}
		{if $change_custompwdfield}
                    {foreach from=$change_custompwdfield item=custompwdfield key=key}
                        <li class="nav-item">
                            <a href="?action=changecustompwdfield&custompwdindex={$key}"
                               data-toggle="menu-popover"
                               data-content="{$msg_changehelpcustompwdfield|strip_tags:false|cat:$custompwdfield.label}"
                               class="nav-link {if $action == 'changecustompwdfield' and $key == $custompwdindex and $result !== "unknowncustompwdfield" }active{/if}"
                            ><i class="fa fa-fw fa-terminal"></i> {$msg_menucustompwdfield|cat:$custompwdfield.label} </a>
                        </li>
                    {/foreach}
                {/if}
              </ul>
              <div class="my-2 my-lg-0">
                <a href="" class="nav-link">
                  <i class="fa fa-fw fa-house"></i> {$msg_home}</a>
                </a>
              </div>
            </div>
          </div>
        </div>
    </div>
