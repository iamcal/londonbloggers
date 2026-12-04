<?php
	#
	# The page shown after mailing out login details, in the first version of the site. Old
	# links go to /edit/, where logging in (and resetting a password) now happens.
	# Its includes are gone, so it showed warnings with server paths. The original is in git (7135d3c).
	#

	header('Location: /edit/', true, 301);
	exit;
