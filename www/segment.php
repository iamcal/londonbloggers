<?php
	#
	# One square of the map, in the first version of the site, which was replaced by the map on
	# the home page. Old links go there.
	# Its includes (and the old mysql_* functions) are gone, so it showed warnings with server
	# paths, then a fatal error. The original is in git (7135d3c).
	#

	header('Location: /', true, 301);
	exit;
