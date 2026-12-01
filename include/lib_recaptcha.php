<?php
	#
	# Google reCAPTCHA v2, the "I'm not a robot" checkbox. Its keys are files in secrets/ (see
	# config.php), and recaptcha_enabled() is false until both are there. A form shows the
	# checkbox (see page_weblog_report.txt) and checks its answer with recaptcha_check().
	#

	function recaptcha_enabled(){

		return strlen($GLOBALS['cfg']['recaptcha_site_key']) && strlen($GLOBALS['cfg']['recaptcha_secret_key']);
	}

	#########################################################################################

	#
	# Whether the form's answer (its g-recaptcha-response field) is a ticked checkbox on this
	# site, by asking Google. An answer that can't be checked counts as wrong.
	#

	function recaptcha_check($response){

		if (!is_string($response) || !strlen($response)) return false;

		$ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
			'secret'	=> $GLOBALS['cfg']['recaptcha_secret_key'],
			'response'	=> $response,
			'remoteip'	=> $_SERVER['REMOTE_ADDR'] ?? '',
		)));

		$body = curl_exec($ch);
		$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$data = ($body !== false && $code == 200) ? json_decode($body, true) : null;

		if (!is_array($data)){
			error_log("recaptcha_check: no answer from Google (HTTP $code, ".curl_error($ch).")");
			return false;
		}

		# a wrong or reused answer is the visitor's; these mean the keys are wrong
		$errors = array_intersect($data['error-codes'] ?? array(), array('missing-input-secret', 'invalid-input-secret', 'bad-request'));
		if (count($errors)){
			error_log("recaptcha_check: Google says ".implode(', ', $errors));
		}

		# Google checks the hostname too, unless that's turned off in the key's settings
		return ($data['success'] ?? false) === true
			&& ($data['hostname'] ?? '') === parse_url($GLOBALS['cfg']['abs_root_url'], PHP_URL_HOST);
	}
