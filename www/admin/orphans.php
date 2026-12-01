<?php
	include('../../include/init.php');


	#
	# get blogs
	#

	$blogs = array();

	$ret = db_fetch("SELECT * FROM tube_weblogs");
	foreach ($ret['rows'] as $row){
		$row['stations'] = 0;
		$blogs[$row['id']] = $row;
	}


	#
	# get stations
	#

	$stations = array();

	$ret = db_fetch("SELECT * FROM tube_stations");
	foreach ($ret['rows'] as $row){
		$stations[$row['id']] = $row;
	}


	#
	# get links
	#

	$links_to_dead_weblogs = array();
	$links_to_dead_stations = array();

	$ret = db_fetch("SELECT * FROM tube_weblog_stations");
	foreach ($ret['rows'] as $row){

		if (!isset($blogs[$row['weblog_id']])){
			$links_to_dead_weblogs[] = $row['id'];
			continue;
		}

		if (!isset($stations[$row['station_id']])){
			$links_to_dead_stations[] = $row['id'];
			continue;
		}

		$blogs[$row['weblog_id']]['stations']++;
	}


	#
	# find orphaned blogs
	#

	$blogs_without_stations = array();

	foreach ($blogs as $row){
		if ($row['stations'] == 0){
			$blogs_without_stations[] = $row['id'];
		}
	}


	#
	# output
	#

	loadlib('admin');
	admin_page('orphans');

	$smarty->assign('blogs_without_stations', $blogs_without_stations);
	$smarty->assign('links_to_dead_weblogs', $links_to_dead_weblogs);
	$smarty->assign('links_to_dead_stations', $links_to_dead_stations);

	$smarty->display('page_admin_orphans.txt');

