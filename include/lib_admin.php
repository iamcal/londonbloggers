<?php
	#
	# For the pages under /admin, which Apache keeps behind the admin login (AdminAuthProtected,
	# in site.conf). Each page calls admin_page() for the shared top navigation, which
	# inc_admin_head.txt draws.
	#

	function admin_page($current){

		list($open) = db_list(db_fetch("SELECT COUNT(*) FROM tube_weblog_reports WHERE status='open'"));

		$GLOBALS['smarty']->assign('admin_nav', $current);
		$GLOBALS['smarty']->assign('admin_open_reports', intval($open));
	}

	#########################################################################################

	#
	# For a page that changes things on a POST: only from this site, since the admin login is a
	# cookie, which a form on another site sends too.
	#

	function admin_check_origin(){

		$origin = $_SERVER['HTTP_ORIGIN'] ?? preg_replace('!^(https?://[^/]+).*$!s', '$1', $_SERVER['HTTP_REFERER'] ?? '');

		if ($origin !== 'https://'.parse_url($GLOBALS['cfg']['abs_root_url'], PHP_URL_HOST)) error_403();
	}
