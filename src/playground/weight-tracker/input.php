<?php

require __DIR__ . '/config.php';

// Return false on errors instead of throwing
mysqli_report(MYSQLI_REPORT_OFF);

// Read a form field as a trimmed string, ignoring anything that isn't one (e.g. pin[]=)
function post_value($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

$pin = post_value('pin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $secret_pin !== "" && hash_equals($secret_pin, $pin)) {

    // Retrieve and validate form values
    $date = post_value('date');
    $weight = post_value('weight');

    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    $validDate = $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
    $validWeight = preg_match('/^\d{1,4}(\.\d)?$/', $weight) === 1 && (float) $weight > 0;

    if (!$validDate || !$validWeight) {
        echo "Input data is #fail. Check the date and weight.";
    } else {
        // Connect to database
        $dbhandle = mysqli_connect($hostname, $username, $password, $database)
        or die("Unable to connect to MySQL");

        // Insert with a prepared statement so form values can't change the query
        $stmt = mysqli_prepare($dbhandle, "INSERT INTO weight_tracker (date, weight) VALUES (?, ?)");
        $result = $stmt
            && mysqli_stmt_bind_param($stmt, 'ss', $date, $weight)
            && mysqli_stmt_execute($stmt);

        if ($result) {
            echo "Input data is great success! "
                . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . " and "
                . htmlspecialchars($weight, ENT_QUOTES, 'UTF-8');
        } else {
            echo "Input data is #fail";
        }

        if ($stmt) {
            mysqli_stmt_close($stmt);
        }
        mysqli_close($dbhandle);
    }
} else {
    echo "No, no, no. That's all wrong. All wrong.";
}

?>

<script type="text/javascript" language="JavaScript">
    setTimeout(function () {
        location.href = './';
    }, 5000);
</script>
