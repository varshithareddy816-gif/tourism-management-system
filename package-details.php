<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['login'])) {
    header("Location: signin.php");
    exit;
}

$pkgid = isset($_GET['pkgid']) ? intval($_GET['pkgid']) : 0;
$useremail = $_SESSION['login'];
$package = null;

if ($pkgid > 0) {
    $stmt = $dbh->prepare("SELECT PackageName, PackagePrice FROM tbltourpackages WHERE PackageId = :pid");
    $stmt->bindParam(':pid', $pkgid, PDO::PARAM_INT);
    $stmt->execute();
    $package = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_POST['submit'])) {
    $fromdate = $_POST['fromdate'];
    $todate = $_POST['todate'];
    $comment = $_POST['comment'];

    if (strtotime($fromdate) > strtotime($todate)) {
        echo "<script>alert('From Date cannot be after To Date');</script>";
    } else {
        $sql = "INSERT INTO tblbooking (UserEmail, PackageId, FromDate, ToDate, Comment, status) 
                VALUES (:useremail, :pkgid, :fromdate, :todate, :comment, 0)";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':useremail', $useremail, PDO::PARAM_STR);
        $stmt->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
        $stmt->bindParam(':fromdate', $fromdate, PDO::PARAM_STR);
        $stmt->bindParam(':todate', $todate, PDO::PARAM_STR);
        $stmt->bindParam(':comment', $comment, PDO::PARAM_STR);
        $stmt->execute();

        $bookingId = $dbh->lastInsertId();
        $days = (strtotime($todate) - strtotime($fromdate)) / (60 * 60 * 24) + 1;
        $total = $days * $package['PackagePrice'];

        // Redirect to payment page
        header("Location: card-payment.php?bookingid=$bookingId&amount=$total");
        exit;
    }
}
?>

<!DOCTYPE HTML>
<html>
<head>
    <title>TMS | Book Your Package</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="css/bootstrap.css" rel="stylesheet" />
    <link href="css/style.css" rel="stylesheet" />
</head>
<body class="d-flex flex-column min-vh-100">
<?php include('includes/header.php'); ?>

<main class="flex-grow-1">
    <div class="container mt-4">
        <h2 class="text-center">Book Your Package</h2>
        <?php if ($package) { ?>
        <div class="row">
            <div class="col-md-6 offset-md-3">
                <form method="post">
                    <div class="form-group">
                        <label>Package Name:</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($package['PackageName']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>From Date:</label>
                        <input type="date" name="fromdate" id="fromdate" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>To Date:</label>
                        <input type="date" name="todate" id="todate" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Comment:</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Any special requests?"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Amount to Pay (INR):</label>
                        <input type="text" id="amount" class="form-control" readonly>
                    </div>

                    <button type="submit" name="submit" class="btn btn-primary btn-block mt-4 mb-5">
                        Click here to make Payment
                    </button>
                </form>
            </div>
        </div>
        <?php } else { ?>
            <p class="text-danger text-center">Invalid package ID. Please go back and try again.</p>
        <?php } ?>
    </div>
</main>

<?php include('includes/footer.php'); ?>

<script>
document.getElementById('fromdate').addEventListener('change', calculateAmount);
document.getElementById('todate').addEventListener('change', calculateAmount);

function calculateAmount() {
    const from = new Date(document.getElementById('fromdate').value);
    const to = new Date(document.getElementById('todate').value);
    const pricePerDay = <?php echo $package['PackagePrice']; ?>;

    if (from && to && to >= from) {
        const days = Math.ceil((to - from) / (1000 * 60 * 60 * 24)) + 1;
        const total = days * pricePerDay;
        document.getElementById('amount').value = total.toLocaleString('en-IN');
    } else {
        document.getElementById('amount').value = '';
    }
}
</script>
</body>
</html>