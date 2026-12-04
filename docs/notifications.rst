Notifications
=============

Self Service Password can send notifications to user:

* When password is changed
* When password is about to expire

See :ref:`config_mail` to configure mail settings.

Change password notification
----------------------------

Use this option to send a confirmation mail to the user, just after a
successful mail change: 
   
.. code-block:: php

   $notify_on_change = true;

Password expiration notification
--------------------------------

Allow this feature:

.. code-block:: php

   $notify_password_expiration = true;

User will be warned a couple of days before the password expiration, you can configure these intervals:

.. code-block:: php

   $notify_password_expiration_days = array(1, 5, 10, 30);

The script is now able to run:

.. prompt:: bash $

   /usr/share/self-service-password/script/notify_password_expiration.php -h -n -v

Command line options:

* -h: help message
* -n: dry-run (do not send mails)
* -v: verbose mode

You then need to run this script with cron, systemd timer or any other schedular, one time per day.

.. warning:: Take care to run the script with a user who has sufficient permissions for writing to ``templates_c`` directory (smarty compilation of templates)

Update your profile notification
--------------------------------

The registration notification allows to inform people that they have to update their user profile.

For now, only 2 types of notifications are available:

* question: register the secret question and answer
* mobile: register the mobile phone number

You can configure this feature with:

.. code-block:: php

   $notify_register = [ 
       "mobile" => [ "mandatory" => false,
                     "attribute" => "mobile",
                     "url" => $reset_url . "?action=setattributes"],
       "question" => [ "mandatory" => false,
                       "attribute" => "info",
                       "url" => $reset_url . "?action=setquestions"]
   ];
   $notify_register_minimum_optional = 0;

* ``mandatory``: the attribute must be filled by the user
* ``attribute``: name of the corresponding LDAP attribute
* ``url``: URL for filling in the attribute on SSP web interface
* ``$notify_register_minimum_optional``: minimum number of optional attributes (not mandatory ones) to be filled in the ``$notify_register`` list.


Don't forget to enable and configure the question and answer module (see :ref:`config_questions`) and the set attributes module (see :ref:`set_attributes`), and especially:

.. code-block:: php

   $use_questions = true;
   $use_attributes = true;

Then, you can run the script:

.. prompt:: bash $

   /usr/share/self-service-password/script/notify_register.php -h -n -v

Command line options:

* -h: help message
* -n: dry-run (do not send mails)
* -v: verbose mode

Once you have verified that the script runs correctly, you can configure your cron, systemd timer or any other schedular. Be careful: the mails are sent every time, as long as the user doesn't have registered his profile.

.. warning:: Take care to run the script with a user who has sufficient permissions for writing to ``templates_c`` directory (smarty compilation of templates)

