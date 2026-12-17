<?php

	return array(
		'transport'           => 'php_mail', // php_mail or smtp.
		'recipient'           => '',
		'from_email'          => '',
		'from_name'           => 'Website signup',
		'rate_limit_seconds'  => 30,
		'smtp'                => array(
			'host'       => '',
			'port'       => 587,
			'encryption' => 'tls', // tls (STARTTLS), ssl, or none.
			'username'   => '', // set SMTP credentials on the server, not in the ZIP.
			'password'   => '', // set SMTP credentials on the server, not in the ZIP.
			'timeout'    => 15,
		),
	);
?>
