<?php
	#
	# The demo of the weblog browser, in the first version of the site, which was replaced by
	# the widget (browser.php is rewritten to widget.php). Old links go to its demo.
	# Its includes are gone, so it showed warnings with server paths. The original is in git (7135d3c).
	#

	header('Location: /widget/demo/', true, 301);
	exit;
