{include file="mails/header.tpl"}
<p style="text-align:center"><img src="cid:logo" alt="logo" style="max-width:400px; margin:auto"/></p>
<p>{$msg_hello} {$mail_data.name},</p>
<p>{$msg_questionnotdefinedyet}</p>
<p>{$msg_questionpleasedefine}</p>
<p><a href="{$mail_data.url}">{$msg_clickhere}</a></p>
{include file="mails/footer.tpl"}
