<?php
	include("../../include/init.php");

	loadlib('admin');


	#
	# The admin landing page: what each tool is, with a few numbers
	#

	admin_page('index');

	list($weblogs, $unreviewed, $newest) = db_list(db_fetch("SELECT COUNT(*), SUM(approved=0), MAX(date_create) FROM tube_weblogs"));

	$smarty->assign('weblogs', intval($weblogs));
	$smarty->assign('unreviewed', intval($unreviewed));
	$smarty->assign('newest', intval($newest));

	$smarty->display('page_admin_index.txt');
