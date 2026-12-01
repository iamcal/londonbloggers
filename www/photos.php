<?php
	include('../include/init.php');


	#
	# get data
	#

	#$tag_enc = AddSlashes($_GET['tag']);
	#$tag_row = db_single(db_fetch("SELECT * FROM tube_photocache WHERE tag='$tag_enc'"));

	$refresh = 1;
	$cache_age = 60 * 60; # 1 hour in seconds

	if ($tag_row['id'] ?? null){
		if ($tag_row['date_update'] + $cache_age > time()){
			$refresh = 0;
		}
	}


	#
	# refresh data from flickr is necessary
	#

	if ($refresh){

		# the station page waits for this script, so don't wait long for flickr
		$url = "https://www.flickr.com/services/feeds/photos_public.gne?tags=".urlencode($_GET['tag'] ?? '')."&format=rss_200";
		$feed = @file_get_contents($url, false, stream_context_create(array('http' => array('timeout' => 5))));
		if ($feed === false) $feed = '';

		if ($tag_row['id'] ?? null){
		#	db_update('tube_photocache', array(
		#		'date_update'	=> time(),
		#		'data'		=> AddSlashes($feed),
		#	), "tag='$tag_enc'");
		}else{
		#	db_insert('tube_photocache', array(
		#		'tag'		=> $tag_enc,
		#		'date_update'	=> time(),
		#		'data'		=> AddSlashes($feed),
		#	));
		}
	}else{
		$feed = $tag_row['data'];
	}


	#
	# parse data
	#

	preg_match_all('!<item>.*?</item>!si', $feed, $matches);

	$photos = array();

	foreach ($matches[0] as $match){

		$link = '';
		$title = '';
		$src = '';

		# the feed's XML escaping comes off here, as the template escapes for HTML
		if (preg_match('!<link>(.*?)</link>!', $match, $m)){
			$link = html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
		}

		if (preg_match('!<title>(.*?)</title>!', $match, $m)){
			$title = html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
		}

		# the 75x75 square. Images used to be on farmN.static.flickr.com, which this looked
		# for, so once flickr moved them (to live.staticflickr.com) every image was blank
		if (preg_match('!<media:thumbnail url="(https://[^"]+_s\.jpg)"!', $match, $m)){
			$src = $m[1];
		}

		if (!strlen($src)) continue;

		$photos[] = array(
			"title"	=> $title,
			"link"	=> $link,
			"src"	=> $src,
		);

	}

	$smarty->assign('photos', $photos);
	$smarty->assign('tag', $_GET['tag'] ?? '');


	#
	# format=html returns just the html, which the station page fetches once it has
	# loaded (test=1 too, for seeing the raw html)
	#

	if (($_GET['format'] ?? null) === 'html' || ($_GET['test'] ?? null)){
		$smarty->display('inc_photos_html.txt');
		exit;
	}


	#
	# output
	#

	$smarty->display('js_photos.txt');
