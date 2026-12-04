<?php
	#
	# The edit-your-details page from the first version of the site, which was replaced by
	# /edit/ (edit.php). Old links go there.
	# Its includes (and the old mysql_* functions) are gone, so it showed warnings with server
	# paths, then a fatal error. The original is in git (7135d3c).
	#

	header('Location: /edit/', true, 301);
	exit;
