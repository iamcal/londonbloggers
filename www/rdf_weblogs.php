<?php
	#
	# The RDF list of weblogs, from the first version of the site. Old links go to the weblogs page.
	# Its includes (and the old mysql_* functions) are gone, so it showed warnings with server
	# paths, then a fatal error. The original is in git (7135d3c).
	#

	header('Location: /weblogs/', true, 301);
	exit;
