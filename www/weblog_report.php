<?php
	include("../include/init.php");

	loadlib('blogs');
	loadlib('recaptcha');


	#
	# grab blog
	#

	$weblog = db_single(db_fetch("SELECT * FROM tube_weblogs WHERE id=".intval($_GET['id'] ?? 0)));

	if (!($weblog['id'] ?? null)) error_404();

	$smarty->assign('weblog', $weblog);


	#
	# crumb
	#

	$report_slug = blog_ip_crumb($weblog['id']);
	$smarty->assign('report_slug', $report_slug);


	#
	# the "I'm not a robot" checkbox, or until its keys are set up (config.php), a sum
	#

	$smarty->assign('recaptcha', recaptcha_enabled());


	#
	# submitted?
	#

	if (($_POST['done'] ?? null) === $report_slug){

		$ok = 1;

		if (recaptcha_enabled()){

			if (!recaptcha_check($_POST['g-recaptcha-response'] ?? '')){

				$ok = 0;
				$smarty->assign('error_recaptcha', 1);
			}

		}else if (trim($_POST['prove'] ?? '') != '7'){

			$ok = 0;
			$smarty->assign('error_prove', 1);
		}

		if ($ok){

			#
			# keep it for the admin reports page (admin/reports.php), and email it
			#

			$notes = $_POST['extra'] ?? '';
			$notes = is_string($notes) ? mb_substr(trim($notes), 0, 5000) : '';

			db_insert('tube_weblog_reports', array(
				'weblog_id'	=> $weblog['id'],
				'date_create'	=> time(),
				'notes'		=> $notes,
				'ip'		=> $_SERVER['REMOTE_ADDR'] ?? '',
				'user_agent'	=> mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
			));

			list($open_reports) = db_list(db_fetch("SELECT COUNT(*) FROM tube_weblog_reports WHERE weblog_id=".intval($weblog['id'])." AND status='open'"));

			$smarty->assign('notes', $notes);
			$smarty->assign('open_reports', $open_reports);

			email_send(array(
				'to_email'	=> $cfg['admin_email'],
				'template'	=> 'email_report.txt',
			));

			$smarty->assign('done', 1);
		}
	}


	#
	# output
	#

	$smarty->display('page_weblog_report.txt');
