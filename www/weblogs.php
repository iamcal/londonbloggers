<?php
	include("../include/init.php");


	#
	# get years/months
	#

	$years = array();
	$counts = array();

	$ret = db_fetch("SELECT month_create, COUNT(*) AS num FROM tube_weblogs GROUP BY 1 ORDER BY 1 ASC");
	foreach ($ret['rows'] as $row){

		list($y, $m) = explode('-', $row['month_create']);

		$y = intval($y);
		$m = intval($m);

		$counts[sprintf('%04d-%02d', $y, $m)] = intval($row['num']);

		if (!isset($years[$y])){
			$years[$y] = array(
				'total' => 0,
				'months' => array(),
			);
		}

		$years[$y]['total'] += $row['num'];
		$years[$y]['months'][$m] = array(
			'label'	=> date('F', mktime(0,0,0,$m,1,2000)),
			'link'	=> sprintf('%04d-%02d', $y, $m),
			'num'	=> $row['num'],
		);
	}

	krsort($years);

	$smarty->assign('years', $years);


	#
	# a sparkline of weblogs added each month, drawn as SVG in the template. the first month
	# (June 2002, when the directory started, with most of its weblogs) is left out, as it
	# would flatten the rest. months with none are zero, so the months are evenly spaced
	#

	$first = array_key_first($counts);
	$first_num = $first ? $counts[$first] : 0;
	unset($counts[$first]);

	$months = array();

	if ($counts){

		list($y, $m) = array_map('intval', explode('-', array_key_first($counts)));
		list($y_end, $m_end) = array_map('intval', explode('-', array_key_last($counts)));

		while ($y < $y_end || ($y == $y_end && $m <= $m_end)){

			$key = sprintf('%04d-%02d', $y, $m);

			$months[] = array(
				'link'	=> $key,
				'year'	=> $y,
				'month'	=> $m,
				'label'	=> date('F Y', mktime(0,0,0,$m,1,$y)),
				'num'	=> $counts[$key] ?? 0,
			);

			if (++$m > 12){ $m = 1; $y++; }
		}
	}

	$spark_w = 768;
	$spark_h = 40;

	$n = count($months);
	$max = max(array_merge(array(1), array_column($months, 'num')));
	$step = $n > 1 ? $spark_w / ($n - 1) : $spark_w;

	$points = array();
	$ticks = array();

	foreach ($months as $i => $row){

		$x = round($i * $step, 1);
		$y = round($spark_h - 1 - ($row['num'] / $max) * ($spark_h - 3), 1);

		$points[] = "$x,$y";

		# the area you can hover or click for this month
		$lo = max(0, $x - $step / 2);
		$hi = min($spark_w, $x + $step / 2);
		$months[$i]['hit_x'] = round($lo, 1);
		$months[$i]['hit_w'] = round($hi - $lo, 1);

		# a mark each January, labelled every other year
		if ($row['month'] == 1){
			$ticks[] = array(
				'x'	=> $x,
				'year'	=> $row['year'] % 2 ? $row['year'] : '',
			);
		}
	}

	$spark_line = $points ? 'M'.implode(' L', $points) : '';
	$spark_area = $points ? $spark_line." L$spark_w,$spark_h L0,$spark_h Z" : '';

	$smarty->assign('spark_w', $spark_w);
	$smarty->assign('spark_h', $spark_h);
	$smarty->assign('spark_svg_h', $spark_h + 14);		# room for the year labels
	$smarty->assign('spark_label_y', $spark_h + 11);
	$smarty->assign('spark_from', $months ? $months[0]['label'] : '');
	$smarty->assign('spark_to', $months ? $months[count($months) - 1]['label'] : '');
	$smarty->assign('spark_line', $spark_line);
	$smarty->assign('spark_area', $spark_area);
	$smarty->assign('spark_months', $months);
	$smarty->assign('spark_ticks', $ticks);
	$smarty->assign('spark_first', $first ? date('F Y', strtotime("$first-01")) : '');
	$smarty->assign('spark_first_num', $first_num);


	#
	# output
	#

	$smarty->display('page_weblogs.txt');
