{include file="mails/header.tpl"}
<p style="text-align:center"><img src="cid:logo" alt="{$msg_img_alt_mails_register_attributes_logo}" style="max-width:400px; margin:auto"/></p>
<p>{$msg_hello} {$mail_data.name},</p>
{if !empty($mail_data.mandatory_attributes)}
<p>{$msg_notifyregistermandatoryattributes}</p>
{foreach $mail_data.mandatory_attributes as $attribute=>$options}
<p>{$options.msg}</p>
<p><a href="{$options.url}">{$msg_clickhere}</a></p>
{/foreach}
{/if}
{if !empty($mail_data.optional_attributes)}
<p>{$msg_notifyregisteroptionalattributesstart} {$mail_data.number_of_optional_attributes_to_register} {$msg_notifyregisteroptionalattributesend}</p>
{foreach $mail_data.optional_attributes as $attribute=>$options}
<p>{$options.msg}</p>
<p><a href="{$options.url}">{$msg_clickhere}</a></p>
{/foreach}
{/if}
{include file="mails/footer.tpl"}
