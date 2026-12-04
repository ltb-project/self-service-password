<?php

#==============================================================================
# Script options
#==============================================================================
$options = getopt("hnv");

$help = isset($options["h"]);
$dryrun = isset($options["n"]);
$verbose = isset($options["v"]);

#==============================================================================
# Help
#==============================================================================
if ($help) {
    fwrite(STDOUT, "Usage: ".basename(__FILE__)." -h -n -v\n");
    fwrite(STDOUT, "-h: this help message\n");
    fwrite(STDOUT, "-n: dry-run (do not send mails)\n");
    fwrite(STDOUT, "-v: verbose mode\n");
    exit(0);
}

#==============================================================================
# Includes
#==============================================================================
require_once(__DIR__."/../conf/config.inc.php");
require_once(__DIR__."/../lib/functions.inc.php");
require_once(__DIR__."/../vendor/autoload.php");

#==============================================================================
# Variables
#==============================================================================

if ($verbose) {
    fwrite(STDOUT, "Launching notify registering job\n");
}

# List of attribute labels to consider
$attributes = array_keys($notify_register);
# List of all ldap attributes to consider
$ldap_attributes = [];
foreach ($notify_register as $attribute => $options) {
    array_push($ldap_attributes, $options["attribute"]);
}

# Associative array of mandatory attributes
$mandatory_attributes = [];
foreach ($notify_register as $attribute => $options) {
    if( isset( $options["mandatory"]) && $options["mandatory"]) {
        $mandatory_attributes[$attribute] = $options;
    }
}

# Associative array of optional attributes
$optional_attributes = [];
foreach ($notify_register as $attribute => $options) {
    if( !isset( $options["mandatory"]) || !$options["mandatory"]) {
        $optional_attributes[$attribute] = $options;
    }
}

if ($verbose) {
    fwrite(STDOUT, "Notify users to fill " . count($attributes) .
                   " of their attributes: " .
                   implode(", ", $attributes) . "\n");

    fwrite(STDOUT, "Mandatory attributes: " . 
                   implode(", ", array_keys($mandatory_attributes)) . "\n");

    fwrite(STDOUT, "Optional attributes " .
                   "(used to reach $notify_register_minimum_optional optional attributes minimum): " . 
                   implode(", ", array_keys($optional_attributes)) . "\n");
}

#==============================================================================
# Prerequisites
#==============================================================================

if( isset($notify_register["question"]) && 
    (!isset($use_questions) || !$use_questions )) {
    fwrite(STDERR, "Script should notify question/answer registering, but \$use_questions feature is disabled, aborting job\n");
    exit(1);
}

if( isset($notify_register["mobile"]) &&
    (!isset($use_attributes) || !$use_attributes )) {
    fwrite(STDERR, "Script should notify mobile registering, but \$use_attributes feature is disabled, aborting job\n");
    exit(1);
}

if( isset($notify_register_quorum) &&
    count($attributes) < $notify_register_quorum ) {
    fwrite(STDERR, "Insufficient attributes configured in \$notify_register to reach quorum $notify_register_quorum, aborting job\n");
    exit(1);
}


#==============================================================================
# Language
#==============================================================================
# Available languages
$files = glob(__DIR__."/../lang/*.php");
$languages = str_replace(".inc.php", "", $files);
$languages = str_replace(__DIR__."/../lang/", "", $languages);
$lang = \Ltb\Language::detect_language($lang,
                                       ($allowed_lang ?
                                          array_intersect($languages,$allowed_lang) :
                                          $languages
                                       ));
require_once(__DIR__."/../lang/en.inc.php");
require_once(__DIR__."/../lang/$lang.inc.php");

if (file_exists(__DIR__."/../conf/$lang.inc.php")) {
    require_once(__DIR__."/../conf/$lang.inc.php");
}

#==============================================================================
# Email Config
#==============================================================================
$mailer = new \Ltb\Mail(
                           $mail_priority,
                           $mail_charset,
                           $mail_contenttype,
                           $mail_wordwrap,
                           $mail_sendmailpath,
                           $mail_protocol,
                           $mail_smtp_debug,
                           $mail_debug_format,
                           $mail_smtp_host,
                           $mail_smtp_port,
                           $mail_smtp_secure,
                           $mail_smtp_autotls,
                           $mail_smtp_auth,
                           $mail_smtp_user,
                           $mail_smtp_pass,
                           $mail_smtp_keepalive,
                           $mail_smtp_options,
                           $mail_smtp_timeout
                       );

# Embedded images
foreach ($mail_embedded_images as $img_key => $img_path) {
    $mailer->AddEmbeddedImage(__DIR__."/../htdocs/".$img_path, $img_key);
}

#==============================================================================
# LDAP Config
#==============================================================================
$ldapInstance = new \Ltb\Ldap(
                                 $ldap_url,
                                 $ldap_starttls,
                                 isset($ldap_binddn) ? $ldap_binddn : null,
                                 isset($ldap_bindpw) ? $ldap_bindpw : null,
                                 isset($ldap_network_timeout) ? $ldap_network_timeout : null,
                                 $ldap_base,
                                 null,
                                 isset($ldap_krb5ccname) ? $ldap_krb5ccname : null,
                                 isset($ldap_page_size) ? $ldap_page_size : 0
                             );

#==============================================================================
# Directory instance
#==============================================================================
$directory;

# Load specific directory settings
switch($ldap_type) {
  case "openldap":
    $directory = new \Ltb\Directory\OpenLDAP();
  break;
  case "activedirectory":
    $directory = new \Ltb\Directory\ActiveDirectory();
  break;
}

#==============================================================================
# Smarty
#==============================================================================
require_once(SMARTY);

$compile_dir = isset($smarty_compile_dir) ?
               $smarty_compile_dir :
               __DIR__."/../templates_c/";
$cache_dir = isset($smarty_cache_dir) ?
             $smarty_cache_dir :
             __DIR__."/../cache/";
$tpl_dir = isset($custom_tpl_dir) ?
           array(__DIR__.'/../'.$custom_tpl_dir, __DIR__.'/../templates/') :
           __DIR__.'/../templates/';

$smarty = new Smarty();
$smarty->escape_html = true;
$smarty->setTemplateDir($tpl_dir);
$smarty->setCompileDir($compile_dir);
$smarty->setCacheDir($cache_dir);
$smarty->debugging = $smarty_debug;
if(isset($smarty_debug) && $smarty_debug == true )
{
    $smarty->error_reporting = E_ALL;
}
else
{
    # Do not report smarty stuff unless $smarty_debug == true
    $smarty->error_reporting = E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED & ~E_WARNING;
}

# Assign custom template variables
foreach (get_defined_vars() as $key => $value) {
    if (preg_match('/^tpl_(.+)/', $key, $matches)) {
        $smarty->assign($matches[1], $value);
    }
}

# Assign messages
$smarty->assign('lang',$lang);
foreach ($messages as $key => $message) {
    $smarty->assign('msg_'.$key,$message);
}

#==============================================================================
# Statistics
#==============================================================================
$stats = array(
    'total_entries' => 0,
    'entries_with_complete_profile' => 0,
    'entries_with_incomplete_profile' => 0,
    'entries_with_incomplete_profile_missing_mobile' => 0,
    'entries_with_incomplete_profile_missing_question' => 0,
    'entries_with_incomplete_profile_with_mail' => 0,
    'entries_with_incomplete_profile_without_mail' => 0,
    'mail_sent' => 0,
    'mail_in_error' => 0
);

#==============================================================================
# Search accounts
#==============================================================================
$ldap_connection = $ldapInstance->connect();

$ldap = $ldap_connection[0];
$result = $ldap_connection[1];

if ($result != "") {
    fwrite(STDERR, "LDAP - Unable to connect ($result)\n");
    exit(1);
}

[$ldap,$result,$nb_entries,$entries,$size_limit_reached] = $ldapInstance->search(
    $ldap_user_filter,
    $ldap_attributes,
    array("fullname" => array( "attribute" => $ldap_fullname_attribute),
                               "login" => array(
                                            "attribute" => $ldap_login_attribute
                                          )
    ),
    "fullname",
    "login",
    array(),
    $ldap_scope
);

if ($result != "") {
    fwrite(STDERR, "LDAP - Search failed ($result)\n");
    exit(1);
}

foreach($entries as $entry_key => $entry) {

    $stats['total_entries']++;

    $filled_attributes = [];    # associative array of already filled attributes
    $to_notify_mandatory_attributes = []; # associative array of mandatory attributes to notify
    $to_notify_optional_attributes = []; # associative array of optional attributes to notify

    # First pass: check mandatory attributes
    foreach ($mandatory_attributes as $attribute => $options) {

        if( !isset($entry[$options["attribute"]]) ||
            empty($entry[$options["attribute"]])) {
            $to_notify_mandatory_attributes[$attribute] = $options;
            $stats["entries_with_incomplete_profile_missing_$attribute"]++;
        }
        else {
            $filled_attributes[$attribute] = $options;
        }
    }

    # Second pass: check optional attributes
    $filled_optional_attributes_count = 0;
    foreach ($optional_attributes as $attribute => $options) {

        if( !isset($entry[$options["attribute"]]) ||
            empty($entry[$options["attribute"]])) {
            $to_notify_optional_attributes[$attribute] = $options;
            $stats["entries_with_incomplete_profile_missing_$attribute"]++;
        }
        else {
            $filled_attributes[$attribute] = $options;
            $filled_optional_attributes_count++;
        }
    }
    $number_of_optional_attributes_to_register = 0;
    if( $filled_optional_attributes_count < $notify_register_minimum_optional) {
        # Propose to register all optional attributes that are not filled yet
        $number_of_optional_attributes_to_register = $notify_register_minimum_optional - $filled_optional_attributes_count;
    }
    else {
        # a sufficient number of optional attributes are filled, don't propose to register any attribute
        $to_notify_optional_attributes = [];
        $number_of_optional_attributes_to_register = 0;
    }

    # If there is at least one mandatory or optional attribute to fill, send mail
    if( count($to_notify_mandatory_attributes) > 0 || count($to_notify_optional_attributes) > 0 ) {

        $stats['entries_with_incomplete_profile']++;

        $search = $ldapInstance->search_with_scope("base",
                                                   $entry['dn'],
                                                   "(objectClass=*)",
                                                   $mail_attributes);
        $ldap_entry = ldap_first_entry($ldap, $search);
        $mail = \Ltb\AttributeValue::ldap_get_mail_for_notification($ldap,
                                                                    $ldap_entry,
                                                                    $mail_attributes);

        if( !isset($mail) || empty($mail) ) {
            $stats['entries_with_incomplete_profile_without_mail']++;
            if ($verbose) {
                fwrite(STDOUT,
                       $entry['dn'].
                       " has incomplete profile (missing mandatory attributes: " .
                       implode(", ", array_keys($to_notify_mandatory_attributes)) .
                       " ; missing $number_of_optional_attributes_to_register optional attributes among: " .
                       implode(", ", array_keys($to_notify_optional_attributes)) .
                       "), but has no mail\n");
            }
        } else {
            $stats['entries_with_incomplete_profile_with_mail']++;
            if ($verbose) {
                fwrite(STDOUT,
                       $entry['dn'].
                       " has incomplete profile (missing mandatory attributes: " .
                       implode(", ", array_keys($to_notify_mandatory_attributes)) .
                       " ; missing $number_of_optional_attributes_to_register optional attributes among: " .
                       implode(", ", array_keys($to_notify_optional_attributes)) .
                       ")\n");
            }
            $data = array( "name" =>  $entry["$ldap_fullname_attribute"][0],
                           "number_of_optional_attributes_to_register" => $number_of_optional_attributes_to_register );
            $mail_data = $data;

            $text_body = $messages["hello"] . " " . $entry["$ldap_fullname_attribute"][0] . "\n\n";
            if(count($to_notify_mandatory_attributes) > 0) {
                $text_body .= $messages["notifyregistermandatoryattributes"] . "\n";
            }

            // prepare mandatory_attributes mail_data structure to pass to smarty template
            foreach ($to_notify_mandatory_attributes as $attribute => $options) {

                $mail_data["mandatory_attributes"]["$attribute"] = [
                    "url" => $options["url"],
                    "msg" => $messages["notifyregistermessage${attribute}"],
                ];
                $text_body .= $messages["notifyregistermessage${attribute}"] . "\n";
                $text_body .= $options["url"] . "\n";
            }

            if(count($to_notify_optional_attributes) > 0) {
                $text_body .= "\n" .
                              $messages["notifyregisteroptionalattributesstart"] . " " .
                              $number_of_optional_attributes_to_register . " " .
                              $messages["notifyregisteroptionalattributesend"] .
                              "\n";
            }
            // prepare optional_attributes mail_data structure to pass to smarty template
            foreach ($to_notify_optional_attributes as $attribute => $options) {

                $mail_data["optional_attributes"]["$attribute"] = [
                    "url" => $options["url"],
                    "msg" => $messages["notifyregistermessage${attribute}"]
                ];
                $text_body .= $messages["notifyregistermessage${attribute}"] . "\n";
                $text_body .= $options["url"] . "\n";
            }

            $smarty->assign("mail_data", $mail_data);
            $smarty->assign("mail_signature", $mail_signature);
            $html_body = $smarty->fetch("mails/register-attributes.tpl");
            if ($dryrun) {
                if ($verbose) {
                    fwrite(STDOUT,
                           $entry['dn'].
                           " -> Dry-run mode; mail should have been sent to $mail\n");
                }
            } else {
                if ($mailer->send_mail($mail,
                                       $mail_from,
                                       $mail_from_name,
                                       $messages["notifyregistersubject"],
                                       $text_body,
                                       $data,
                                       $html_body)) {
                    $stats['mail_sent']++;
                    if ($verbose) {
                        fwrite(STDOUT, $entry['dn']." -> Mail sent to $mail\n");
                    }
                } else {
                    $stats['mail_in_error']++;
                    if ($verbose) {
                        fwrite(STDOUT, $entry['dn']." -> Error, mail not sent to $mail\n");
                    }
                }
            }
        }
    }
    else {
        $stats['entries_with_complete_profile']++;
        if ($verbose) {
            fwrite(STDOUT, $entry['dn']." has a complete profile\n");
        }
    }
}

# Display statistics
fwrite(STDOUT, "[LTB Self Service Password] Notify register statistics\n");
fwrite(STDOUT, "- Total entries read: ".$stats['total_entries']."\n");
fwrite(STDOUT, "- Accounts with attributes: ".$stats['entries_with_complete_profile']."\n");
fwrite(STDOUT, "- Accounts with missing attributes: ".$stats['entries_with_incomplete_profile'].
               " (".$stats['entries_with_incomplete_profile_with_mail']." with mail, ".
               $stats['entries_with_incomplete_profile_without_mail']." without mail)\n");
foreach ($notify_register as $attribute => $options) {
    fwrite(STDOUT, "- Accounts with missing $attribute: " .
                   $stats["entries_with_incomplete_profile_missing_$attribute"] . "\n");
}
fwrite(STDOUT, "- Mails successfully sent: ".$stats['mail_sent']."\n");
fwrite(STDOUT, "- Mails in error: ".$stats['mail_in_error']."\n");

exit(0);
