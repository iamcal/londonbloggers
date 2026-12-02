<?php
	include("../../include/init.php");

	loadlib('admin');


	#
	# Reports from the "Report this entry" form (weblog_report.php), grouped by weblog. A
	# weblog's open reports can be dismissed, or the weblog removed (deleted, as the review
	# page's "Spam" does), which closes them.
	#

	if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST'){

		admin_check_origin();

		$weblog_id = intval($_POST['weblog_id'] ?? 0);
		$action = $_POST['action'] ?? '';

		# the newest report on the page, so that one which arrived since isn't dismissed unseen
		$max_id = intval($_POST['max_id'] ?? 0);

		if ($weblog_id && $action === 'remove'){

			admin_delete_weblog($weblog_id);
		}

		if ($weblog_id && $action === 'dismiss'){

			db_update('tube_weblog_reports', array(
				'status'	=> 'dismissed',
				'date_closed'	=> time(),
			), "weblog_id=$weblog_id AND status='open' AND id<=$max_id");
		}

		header("Location: reports.php?done=$weblog_id");
		exit;
	}


	admin_page('reports');


	#
	# open reports by weblog, the most recently reported first, with the first few reports of each
	#

	$groups = array();

	$ret = db_fetch("SELECT * FROM tube_weblog_reports WHERE status='open' ORDER BY id DESC");
	foreach ($ret['rows'] as $row){

		$id = $row['weblog_id'];

		if (!isset($groups[$id])){

			$groups[$id] = array(
				'weblog_id'	=> $id,
				'weblog'	=> db_single(db_fetch("SELECT * FROM tube_weblogs WHERE id=".intval($id))),
				'max_id'	=> $row['id'],
				'count'		=> 0,
				'reports'	=> array(),
			);
		}

		$groups[$id]['count']++;

		if (count($groups[$id]['reports']) < 10){
			$groups[$id]['reports'][] = $row;
		}
	}

	foreach ($groups as $id => $g){
		$groups[$id]['older'] = $g['count'] - count($g['reports']);
	}

	$smarty->assign('groups', $groups);


	#
	# recently closed
	#

	$ret = db_fetch("SELECT r.*, w.blog_name FROM tube_weblog_reports AS r LEFT JOIN tube_weblogs AS w ON w.id=r.weblog_id WHERE r.status!='open' ORDER BY r.date_closed DESC, r.id DESC LIMIT 50");
	$smarty->assign('closed', $ret['rows']);

	$smarty->assign('done', intval($_GET['done'] ?? 0));


	#
	# output
	#

	$smarty->display('page_admin_reports.txt');
