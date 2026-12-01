<?php
	#
	# The add-a-weblog form from the first version of the site, which was replaced by
	# /stations/{id}/add/ (station_add.php). Old links go there, or to the station list.
	#

	$station = intval($_GET['station'] ?? 0);

	header('Location: '.($station > 0 ? "/stations/$station/add/" : '/stations/'), true, 301);
	exit;
