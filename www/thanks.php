<?php
	#
	# The page shown after adding a weblog, in the first version of the site. Old links go to
	# the weblog's page, or the home page.
	# Its includes are gone, so it showed warnings with server paths. The original is in git (7135d3c).
	#

	$id = intval($_GET['id'] ?? 0);

	header('Location: '.($id > 0 ? "/weblogs/$id/" : '/'), true, 301);
	exit;
