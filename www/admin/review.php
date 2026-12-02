<?php
	include("../../include/init.php");

	loadlib('admin');


	#
	# Weblogs not yet marked OK, the newest first, as an endless feed: the page fetches the next
	# batch (?after=) as you near the bottom, and saves each OK or Spam as soon as it's clicked,
	# with a POST that answers in JSON. Spam deletes the weblog (the page waits a few seconds
	# first, so it can be undone), and "unreview" undoes an OK.
	#

	if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST'){

		admin_check_origin();

		header('Content-type: application/json');

		$id = intval($_POST['id'] ?? 0);
		$verdict = $_POST['verdict'] ?? '';

		if (!$id || !in_array($verdict, array('ok', 'spam', 'unreview'), true)){

			http_response_code(400);
			echo json_encode(array('ok' => 0, 'error' => 'bad request'));
			exit;
		}

		if ($verdict == 'ok')		db_write("UPDATE tube_weblogs SET approved=1 WHERE id=$id");
		if ($verdict == 'unreview')	db_write("UPDATE tube_weblogs SET approved=0 WHERE id=$id");
		if ($verdict == 'spam')		admin_delete_weblog($id);

		echo json_encode(array('ok' => 1));
		exit;
	}


	#
	# a batch: the first, or the one after a given weblog (date_create_id), so that weblogs
	# reviewed in the meantime don't shift the next batch
	#

	$where = 'approved=0';

	if (preg_match('!^(\d+)_(\d+)$!', $_GET['after'] ?? '', $m)){

		$date = intval($m[1]);
		$id = intval($m[2]);

		$where .= " AND (date_create<$date OR (date_create=$date AND id<$id))";
	}

	$ret = db_fetch("SELECT * FROM tube_weblogs WHERE $where ORDER BY date_create DESC, id DESC LIMIT 20");
	$rows = $ret['rows'];

	if ($rows){

		$ids = implode(',', array_map(function($row){ return intval($row['id']); }, $rows));

		$stations = array();

		$ret = db_fetch("SELECT ws.weblog_id, s.id, s.name FROM tube_weblog_stations AS ws JOIN tube_stations AS s ON s.id=ws.station_id WHERE ws.weblog_id IN ($ids) ORDER BY s.name");
		foreach ($ret['rows'] as $row){
			$stations[$row['weblog_id']][] = $row;
		}

		foreach ($rows as $k => $row){
			$rows[$k]['stations'] = $stations[$row['id']] ?? array();
		}
	}

	$smarty->assign('rows', $rows);


	#
	# output: the batch alone, for the page's script, or the page
	#

	if (isset($_GET['after'])){

		header('Content-type: text/html; charset=UTF-8');
		$smarty->display('inc_admin_review_rows.txt');
		exit;
	}

	list($count) = db_list(db_fetch("SELECT COUNT(*) FROM tube_weblogs WHERE approved=0"));
	$smarty->assign('count', intval($count));

	admin_page('review');

	$smarty->display('page_admin_review.txt');
