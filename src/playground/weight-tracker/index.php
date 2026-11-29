<?php

    require __DIR__ . '/config.php';

    // connect to database
    $dbhandle = mysqli_connect($hostname, $username, $password, $database)
    or die("Unable to connect to MySQL");

    $order = "SELECT id, date, weight FROM weight_tracker ORDER BY Date ASC";

    // execute query
    $result = mysqli_query($dbhandle, $order);

    // fetch data
    $entries = array();
    while ($row = mysqli_fetch_array($result)) {
        $entries[] = array($row['date'], (float) $row['weight']);
    }

    // close the connection
    mysqli_close($dbhandle);

    // summary stats
    $count = count($entries);
    $currentYear = date('Y');
    $ytdTotal = 0;
    $ytdCount = 0;
    foreach ($entries as $entry) {
        if (substr($entry[0], 0, 4) === $currentYear) {
            $ytdTotal += $entry[1];
            $ytdCount++;
        }
    }

    $latestWeight = '—';
    $latestDate = 'No entries yet';
    $years = 0;
    if ($count > 0) {
        $last = $entries[$count - 1];
        $latestWeight = number_format($last[1], 1);
        $latestDate = date('M j, Y', strtotime($last[0]));
        $years = (int) round((strtotime($last[0]) - strtotime($entries[0][0])) / (365.25 * 86400));
    }
    $ytdAverage = $ytdCount > 0 ? number_format($ytdTotal / $ytdCount, 1) : '—';

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Weight Tracker</title>
    <link rel="stylesheet" type="text/css" href="weight-tracker.css">
</head>
<body>

<a href="/playground" class="back-link">← Playground</a>

<h1>Weight Tracker</h1>

<div class="stats">
    <div class="card">
        <div class="stat-label">Latest</div>
        <div class="stat-value"><?php echo $latestWeight ?> <span class="stat-unit">lbs</span></div>
        <div class="stat-note"><?php echo $latestDate ?></div>
    </div>
    <div class="card">
        <div class="stat-label">Average</div>
        <div class="stat-value"><?php echo $ytdAverage ?> <span class="stat-unit">lbs</span></div>
        <div class="stat-note">Year to date</div>
    </div>
    <div class="card">
        <div class="stat-label">Entries</div>
        <div class="stat-value"><?php echo $count ?></div>
        <div class="stat-note">Across <?php echo $years ?> <?php echo $years === 1 ? 'year' : 'years' ?></div>
    </div>
</div>

<div class="card chart-card">
    <div id="chart_div"></div>
</div>

<form method="post" action="input.php" class="card entry-form">
    <h2>Add an entry</h2>
    <div class="form-row">
        <div class="form-field">
            <label for="date">Date</label>
            <input type="date" id="date" name="date" class="form-control" value="<?php echo date('Y-m-d') ?>" required/>
        </div>

        <div class="form-field">
            <label for="weight">Weight</label>
            <div class="input-group">
                <input type="number" id="weight" name="weight" class="form-control" step="0.1" min="0" inputmode="decimal" required/>
                <span class="input-group-text">lbs</span>
            </div>
        </div>

        <div class="form-field">
            <label for="pin">Secret</label>
            <input type="password" id="pin" name="pin" class="form-control" autocomplete="new-password" autocapitalize="off" required/>
            <span class="form-text">No hints here.</span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Save entry</button>
        </div>
    </div>
</form>

<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script type="text/javascript">
    google.charts.load("current", {packages:["corechart"]});
    google.charts.setOnLoadCallback(drawChart);
    function drawChart() {

		// Raw data
		const rawData = <?php echo json_encode($entries) ?>;

		if (rawData.length === 0) {
			return;
		}

		// Convert strings to Date objects
		const parsedData = rawData.map(([dateStr, weight]) => {
			const [year, month, day] = dateStr.split('-').map(Number);
			const date = new Date(year, month - 1, day);
			const tooltip = `${date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}: ${weight} lbs`;
			return [date, weight, tooltip];
		});

		// Sort by date
		parsedData.sort((a, b) => a[0] - b[0]);

		// Combine null months and real data
		const fullData = [['Date', 'Weight', { type: 'string', role: 'tooltip' }]];

		let lastYear = parsedData[0][0].getFullYear();
		let lastMonth = parsedData[0][0].getMonth();

		// Push the first real data point
		fullData.push(parsedData[0]);

		for (let i = 1; i < parsedData.length; i++) {
			const [date, weight, tooltip] = parsedData[i];
			const year = date.getFullYear();
			const month = date.getMonth();

			// Fill in any skipped months with null data
			while (lastYear < year || (lastYear === year && lastMonth < month - 1)) {
				lastMonth++;
				if (lastMonth > 11) {
					lastMonth = 0;
					lastYear++;
				}
				const missingDate = new Date(lastYear, lastMonth, 1);
				const missingTooltip = `${missingDate.toLocaleDateString('en-US', { year: 'numeric', month: 'short' })}: No data`;
				fullData.push([missingDate, null, missingTooltip]);
			}

			fullData.push([date, weight, tooltip]);
			lastYear = year;
			lastMonth = month;
		}

		const data = google.visualization.arrayToDataTable(fullData);

		// Horizontal gridlines every 10 lbs, spanning the data's range
		const weights = parsedData.map(([, weight]) => weight);
		const yMin = Math.floor(Math.min(...weights) / 10) * 10;
		const yMax = Math.ceil(Math.max(...weights) / 10) * 10;
		const yAxisTicks = [];
		for (let w = yMin; w <= yMax; w += 10) {
			yAxisTicks.push(w);
		}
		if (yAxisTicks.length === 1) {
			yAxisTicks.push(yMin + 10);
		}

		const axisText = {
			color: '#6c757d',
			fontSize: 13
		};

		const options = {
			fontName: 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
			colors: ['#0d98e3'],
			lineWidth: 2,
			chartArea: {
				left: 56,
				right: 16,
				top: 16,
				bottom: 40
			},
			hAxis: {
				textStyle: axisText,
				baselineColor: '#dee2e6',
				gridlines: {
					color: '#e9ecef'
				},
				minorGridlines: {
					color: 'none'
				}
			},
			vAxis: {
				textStyle: axisText,
				baselineColor: '#dee2e6',
				ticks: yAxisTicks,
				viewWindow: {
					min: yAxisTicks[0],
					max: yAxisTicks[yAxisTicks.length - 1]
				},
				gridlines: {
					color: '#e9ecef'
				},
				minorGridlines: {
					color: 'none'
				}
			},
			tooltip: {
				textStyle: {
					color: '#212529',
					fontSize: 14
				}
			},
			legend: {
				position: 'none'
			},
			interpolateNulls: false
		};

		// Pick x-axis ticks that fit the chart's width: one label per year,
		// or "MMM yyyy" every few months when there's room for it.
		const firstDate = parsedData[0][0];
		const lastDate = parsedData[parsedData.length - 1][0];
		const spanMonths = (lastDate.getFullYear() - firstDate.getFullYear()) * 12 + lastDate.getMonth() - firstDate.getMonth() + 1;

		function xAxisTicks(plotWidth) {
			const steps = [1, 2, 3, 6, 12, 24, 36, 60];
			let step = steps[steps.length - 1];
			for (const s of steps) {
				const labelWidth = s < 12 ? 90 : 50;
				if ((spanMonths / s) * labelWidth <= plotWidth) {
					step = s;
					break;
				}
			}

			// Every tick gets a vertical gridline; ticks with an empty label
			// keep a line on every year even when only some years are labelled.
			const ticks = [];
			if (step < 12) {
				const d = new Date(firstDate.getFullYear(), Math.ceil(firstDate.getMonth() / step) * step, 1);
				while (d <= lastDate) {
					ticks.push({ v: new Date(d), f: d.toLocaleDateString('en-US', { month: 'short', year: 'numeric' }) });
					d.setMonth(d.getMonth() + step);
				}
			} else {
				const years = step / 12;
				for (let y = firstDate.getFullYear() + 1; y <= lastDate.getFullYear(); y++) {
					ticks.push({ v: new Date(y, 0, 1), f: y % years === 0 ? String(y) : '' });
				}
			}
			return ticks;
		}

		const container = document.getElementById('chart_div');
		const chart = new google.visualization.LineChart(container);

		function render() {
			const plotWidth = container.clientWidth - options.chartArea.left - options.chartArea.right;
			options.hAxis.ticks = xAxisTicks(plotWidth);
			chart.draw(data, options);
		}

		render();

		// Redraw at the new width when the window is resized
		let resizeTimer;
		window.addEventListener('resize', () => {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(render, 150);
		});
    }
</script>

</body>
</html>
