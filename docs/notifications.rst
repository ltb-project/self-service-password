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

change secret question and answer notification
----------------------------------------------

Enable the feature with:

.. code-block:: php

   $notify_register_question_answer = true;

User will be sent a mail each time the notification script runs.

You can also configure if the mail is sent as full html (check ``templates/mails/register-question-answer.tpl``), or as a simple raw text:

.. code-block:: php

    $notify_register_question_answer_html_body = true;

Don't forget to enable and configure the question and answer module (see :ref:`config_questions`), and especially:

.. code-block:: php

   $use_questions = true;

Then, you can run the script:

.. prompt:: bash $

   /usr/share/self-service-password/script/notify_register_question_answer.php -h -n -v

Command line options:

* -h: help message
* -n: dry-run (do not send mails)
* -v: verbose mode

Once you have verified that the script runs correctly, you can configure your cron, systemd timer or any other schedular. Be careful: the mails are sent every time, as long as the user doesn't have registered any question.

.. warning:: Take care to run the script with a user who has sufficient permissions for writing to ``templates_c`` directory (smarty compilation of templates)

