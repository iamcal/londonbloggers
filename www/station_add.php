<?php
	include("../include/init.php");

	loadlib('blogs');
	loadlib('recaptcha');


	#
	# the "I'm not a robot" checkbox, or until its keys are set up (config.php), a sum
	#

	$smarty->assign('recaptcha', recaptcha_enabled());


	#
	# grab station
	#

	$id = intval($_GET['id'] ?? 0);

	$station = db_single(db_fetch("SELECT * FROM tube_stations WHERE id=$id"));
	if (!($station['id'] ?? null)) error_404();

	$station['tag'] = preg_replace("![^a-z]!", "", StrToLower($station['name']));

	$smarty->assign('station', $station);


	#
	# submit!
	#

	if ($_POST['done'] ?? null){


		#
		# check we got the required fields
		#

		# not escaped: db_insert() binds them (escaping them stored the backslashes)
		$hash = array(
			'blog_name'	=> trim($_POST['blog_name'] ?? ''),
			'blog_url'	=> trim($_POST['blog_url'] ?? ''),
			'name'		=> trim($_POST['name'] ?? ''),
			'email'		=> trim(StrToLower($_POST['email'] ?? '')),
			'about'		=> trim($_POST['about'] ?? ''),
			'password'	=> trim($_POST['password'] ?? ''),
		);

		$ok = 1;
		foreach ($hash as $val){
			if (!strlen($val)){
				$ok = 0;
				$smarty->assign('error_fields', 1);
			}
		}


		#
		# we hash the password after checking for missing fields, since
		# the hash always has length, even if the password is empty
		#

		$hash['password_hash'] = blog_hash_password($hash['password']);
		unset($hash['password']);


		#
		# url validation
		#

		if (!preg_match('!^https?://.!i', $hash['blog_url'])){
			$ok = 0;
			$smarty->assign('error_url_http', 1);
		}


		#
		# set up the other fields
		#

		$hash['email_public']	= ($_POST['email_public'] ?? null) ? 1 : 0;
		$hash['email_spam']	= ($_POST['email_spam'] ?? null) ? 1 : 0;
		$hash['date_create']	= time();
		$hash['month_create']	= date('Y-m-01');


		#
		# check email address isn't taken
		#

		if ($ok){

			$temp = db_single(db_fetch("SELECT * FROM tube_weblogs WHERE email=:email", array('email' => $hash['email'])));
			if ($temp['id'] ?? null){

				$ok = 0;
				$smarty->assign('error_email_taken', 1);
			}
		}


		#
		# human proof
		#

		if ($ok){

			if (recaptcha_enabled()){

				if (!recaptcha_check($_POST['g-recaptcha-response'] ?? '')){

					$ok = 0;
					$smarty->assign('error_recaptcha', 1);
				}

			}else if (trim($_POST['prove'] ?? '') != '7'){

				$ok = 0;
				$smarty->assign('error_prove', 1);
			}
		}


		#
		# ok! add it!
		#

		if ($ok){

			$ret = db_insert('tube_weblogs', $hash);
			$id = $ret['insert_id'];

			db_insert('tube_weblog_stations', array(
				'weblog_id'	=> $id,
				'station_id'	=> $station['id'],
			));


			$sig = blog_signature($id);

			header("location: /weblogs/{$id}/?added=".$sig);
			exit;
		}
	}


	#
	# output
	#

	$smarty->display('page_station_add.txt');
