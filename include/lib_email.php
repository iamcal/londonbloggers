<?php
	#########################################################################################

	function email_send($args){

		$headers = array();

		if (is_array($args['headers'] ?? null)){

			$headers = $args['headers'];
		}


		#
		# set up the from address
		#

		if (($args['from_name'] ?? null) && ($args['from_email'] ?? null)){

			$from_email = $args['from_email'];
			$from_name = $args['from_name'];

		}else if ($args['from_email'] ?? null){

			$from_email = $args['from_email'];
			$from_name = $args['from_email'];

		}else if ($args['from_name'] ?? null){

			$from_email = $GLOBALS['cfg']['email_from_email'];
			$from_name = $args['from_name'];
		}else{

			$from_email = $GLOBALS['cfg']['email_from_email'];
			$from_name = $GLOBALS['cfg']['email_from_name'];
		}

		$headers['From'] = "\"".email_quoted_printable($from_name)."\" <$from_email>";


		#
		# other headers
		#

		if (!isset($headers['To'])){
			$headers['To'] = $args['to_email'];
		}

		if (!isset($headers['Reply-To'])){
			$headers['Reply-To'] = $from_email;
		}

		if (!isset($headers['Content-Type'])){

			$headers['Content-Type'] = 'text/plain; charset=utf-8';
		}


		#
		# subject and message come from a smarty template, which sets the subject with
		# {email_subject} (below)
		#

		$GLOBALS['email_subject'] = null;

		$message = trim($GLOBALS['smarty']->fetch($args['template']));
		$subject = $GLOBALS['email_subject'] ?? $GLOBALS['cfg']['email_from_name'];

		$message = email_format_body($message);
		$subject = email_quoted_printable($subject);


		#
		# send via local MTA
		#

		unset($headers['To']);

		mail($args['to_email'], $subject, $message, email_format_headers($headers), $GLOBALS['cfg']['auto_email_args']);
	}

	#########################################################################################

	#
	# {email_subject}[London Bloggers] Spam report: {$weblog.blog_name}{/email_subject} in an
	# email template sets the email's subject to what's between the tags (on one line), and
	# outputs nothing. It sets a global for email_send() to read, since Smarty 3 and later
	# keep a template's {assign} to that template: the email_subject variable the templates
	# used to {assign} never reached email_send(), so every subject was blank.
	#

	function email_subject_block($params, $content, $template, &$repeat){

		# called for the opening tag too, with no content
		if (isset($content)){

			$GLOBALS['email_subject'] = trim(preg_replace('/\s+/u', ' ', $content));
		}

		return '';
	}

	$GLOBALS['smarty']->registerPlugin('block', 'email_subject', 'email_subject_block');

	#########################################################################################

	function email_format_body($message){

		$message = str_replace("\r", "", $message);
		$message = wordwrap($message, 72);

		return $message;
	}

	#########################################################################################

	function email_quoted_printable($subject){

		if (preg_match('/[^a-z: ]/i', $subject)){
			$subject = preg_replace_callback('/([^a-z ])/i', 'email_quoted_printable_encode', $subject);
			$subject = str_replace(' ', '_', $subject);
			return "=?utf-8?Q?$subject?=";
		}

		return $subject;
	}

	function email_quoted_printable_encode($m){

		return sprintf('=%02x', StripSlashes(ord($m[1])));
	}

	#########################################################################################

	function email_format_headers(&$headers){

		$h2 = array();

		foreach ($headers as $h => $v){
			$h2[] = "$h: $v";
		}

		return implode("\r\n", $h2);
	}

	#########################################################################################

?>
