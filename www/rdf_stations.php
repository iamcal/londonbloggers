<?php
	#
	# The RDF list of stations, from the first version of the site. Old links go to the
	# station's page, or the list of stations.
	# Its includes (and the old mysql_* functions) are gone, so it showed warnings with server
	# paths, then a fatal error. The original is in git (7135d3c).
	#

	$station = intval($_GET['station'] ?? 0);

	header('Location: '.($station > 0 ? "/stations/$station/" : '/stations/'), true, 301);
	exit;
