<?php
	include('../include/init.php');


	#
	# get station target data
	#

	$click_boxes = array();
	$data = array();
	$box_size = 25;
	$half_box = $box_size / 2;

	$ret = db_fetch("SELECT * FROM tube_stations ORDER BY name ASC");
	foreach ($ret['rows'] as $row){

		$location = unserialize($row['location']);

		$xs = array();
		$ys = array();

		#
		# positions are pixels on the map image (images/t2/big.gif). a station with no label isn't
		# drawn on that map (it opened later, or is past the edge), so it gets a position for its
		# pin but nothing to click
		#

		$drawn = is_array($location['label'] ?? null);

		if (is_array($location['centers'] ?? null)){

			foreach ($location['centers'] as $center){

				$xs[] = $center[0];
				$ys[] = $center[1];

				if ($drawn){
					$x = $center[0] - $half_box;
					$y = $center[1] - $half_box;
					$click_boxes[] = array($x, $y, $x+$box_size, $y+$box_size, $row['id']);
				}
			}
		}

		if ($drawn){

			$l = $location['label'];
			$click_boxes[] = array($l['l'], $l['t'], $l['r'], $l['b'], $row['id']);
		}


		#
		# find center point
		#

		sort($xs);
		sort($ys);
		$x = (($xs[0] ?? 0) + array_pop($xs))/2;
		$y = (($ys[0] ?? 0) + array_pop($ys))/2;


		#
		# the row we need
		#

		$data[$row['id']] = array(
			'name'	=> $row['name'],
			'x'	=> $x,
			'y'	=> $y,
		);
	}


	#
	# output long cached data
	#

	header("Content-Type: text/plain; charset=utf-8");
	header("Expires: Fri, 10 Jan 2020 23:30:00 GMT");
	header("Cache-Control: max-age=315360000");

	echo "var g_stations = ".JSON_encode($data).";\n";
	echo "var g_click_boxes = ".JSON_encode($click_boxes).";\n";
