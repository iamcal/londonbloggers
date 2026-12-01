<?php
	include("../include/init.php");

	loadlib('blogs');


	#
	# grab blog
	#

	$weblog = db_single(db_fetch("SELECT * FROM tube_weblogs WHERE id=".intval($_GET['id'] ?? 0)));

	if (!($weblog['id'] ?? null)) error_404();

	$smarty->assign('weblog', $weblog);


	#
	# check auth
	#

	if (($_GET['sig'] ?? null) != blog_signature($weblog['id'])){

		error_404();
	}



	#
	# the '$edit' row lets us carry over entered values
	#

	$edit = $weblog;
	$smarty->assign('edit', $edit);

	if ($_POST['done'] ?? null){

		$ok = 1;


		#
		# update the edit hash first, in case we need to show the
		# edit form again.
		#

		$edit['blog_name']	= $_POST['blog_name'] ?? '';
		$edit['blog_url']	= $_POST['blog_url'] ?? '';
		$edit['name']		= $_POST['name'] ?? '';
		$edit['email']		= $_POST['email'] ?? '';
		$edit['about']		= $_POST['about'] ?? '';
		$edit['email_public']	= ($_POST['email_public'] ?? null) ? 1 : 0;
		$edit['email_spam']	= ($_POST['email_spam'] ?? null) ? 1 : 0;


		#
		# start to build the update hash
		#

		# not escaped: db_update() binds them (escaping them stored the backslashes, a
		# layer more each time a weblog was edited)
		$hash = array(
			'blog_name'	=> trim($_POST['blog_name'] ?? ''),
			'blog_url'	=> trim($_POST['blog_url'] ?? ''),
			'name'		=> trim($_POST['name'] ?? ''),
			'email'		=> trim(StrToLower($_POST['email'] ?? '')),
			'about'		=> trim($_POST['about'] ?? ''),
		);

		$ok = 1;
		foreach ($hash as $val){
			if (!strlen($val)){
				$ok = 0;
				$smarty->assign('error_fields', 1);
			}
		}


		#
		# url validation
		#

		if (!preg_match('!^https?://.!i', $edit['blog_url'])){
			$ok = 0;
			$smarty->assign('error_url_http', 1);
		}


		#
		# set up the other fields
		#

		$hash['email_public']	= ($_POST['email_public'] ?? null) ? 1 : 0;
		$hash['email_spam']	= ($_POST['email_spam'] ?? null) ? 1 : 0;
		$hash['date_update']	= time();


		#
		# check email address isn't taken
		#

		if ($ok){

			$temp = db_single(db_fetch("SELECT * FROM tube_weblogs WHERE email=:email AND id!=".intval($weblog['id']), array('email' => $hash['email'])));
			if ($temp['id'] ?? null){

				$ok = 0;
				$smarty->assign('error_email_taken', 1);
			}
		}


		#
		# save changes
		#

		if ($ok){

			$hash['approved'] = 0;
			db_update('tube_weblogs', $hash, "id=$weblog[id]");

			$sig = blog_signature($weblog['id']);

			header("location: /weblogs/{$weblog['id']}/?updated=".$sig);
			exit;
		}
	}


	#
	# add a station?
	#

	if ($_POST['done_add'] ?? null){

		#
		# check the station exists and hasn't already been added
		#

		$id = intval($_POST['station'] ?? 0);
		$temp1 = db_single(db_fetch("SELECT * FROM tube_stations WHERE id=$id"));
		$temp2 = db_single(db_fetch("SELECT * FROM tube_weblog_stations WHERE weblog_id=$weblog[id] AND station_id=$id"));

		if (($temp1['id'] ?? null) && !($temp2['id'] ?? null)){

			db_insert('tube_weblog_stations', array(
				'weblog_id'	=> $weblog['id'],
				'station_id'	=> $id,
			));

			$smarty->assign('added_station', $id);
		}
	}


	#
	# remove a station?
	#

	if ($_GET['remove'] ?? null){

		$id = intval($_GET['remove']);

		db_write("DELETE FROM tube_weblog_stations WHERE weblog_id=$weblog[id] AND station_id=$id");
	}


	#
	# fetch current stations
	#

	$stations = array();
	$ret = db_fetch("SELECT * FROM tube_weblog_stations WHERE weblog_id=$weblog[id] ORDER BY id ASC");
	foreach ($ret['rows'] as $row){
		$stations[] = db_single(db_fetch("SELECT * FROM tube_stations WHERE id=$row[station_id]"));
	}
	$smarty->assign('stations', $stations);


	#
	# get a list of all stations for the 'add station' dropdown
	#

	$ret = db_fetch("SELECT id, name FROM tube_stations ORDER BY name ASC");
	$smarty->assign('all_stations', $ret['rows']);


	#
	# output
	#

	$smarty->display('page_weblog_edit.txt');
