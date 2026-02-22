<?php
session_start();
require_once 'includes/config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $booking_id = $_POST['bookingid'] ?? null;
    $useremail = $_SESSION['login'] ?? null;
    $cardholder_name = trim($_POST['cardholder_name'] ?? '');
    $card_number = trim($_POST['card_number'] ?? '');
    $expiry_month = $_POST['expiry_month'] ?? '';
    $expiry_year = $_POST['expiry_year'] ?? '';
    $cvv = trim($_POST['cvv'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $payment_status = 'Success';
    $transaction_id = 'TXN' . time() . rand(1000, 9999);

    // Basic validation
    if (
        empty($cardholder_name) || empty($card_number) ||
        empty($expiry_month) || empty($expiry_year) ||
        empty($cvv) || empty($amount)
    ) {
        die("All fields are required.");
    }

    if (!is_numeric($amount) || $amount <= 0) {
        die("Invalid amount.");
    }

    $amount = number_format((float)$amount, 2, '.', '');

    $current_year = (int)date('Y');
    $current_month = (int)date('m');
    $exp_year = (int)$expiry_year;
    $exp_month = (int)$expiry_month;

    if ($exp_year < $current_year || ($exp_year === $current_year && $exp_month < $current_month)) {
        die("Card has expired.");
    }

    try {
        // Insert payment record
        $sql = "INSERT INTO tblpayment 
                (BookingId, UserEmail, AmountPaid, TransactionId, PaymentStatus)
                VALUES (:bookingid, :useremail, :amount, :transactionid, :status)";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':bookingid', $booking_id, PDO::PARAM_INT);
        $stmt->bindParam(':useremail', $useremail, PDO::PARAM_STR);
        $stmt->bindParam(':amount', $amount, PDO::PARAM_STR);
        $stmt->bindParam(':transactionid', $transaction_id, PDO::PARAM_STR);
        $stmt->bindParam(':status', $payment_status, PDO::PARAM_STR);
        $stmt->execute();

        // Update booking status
        $updateBooking = $dbh->prepare("UPDATE tblbooking SET status = 1 WHERE BookingId = :bookingid");
        $updateBooking->bindParam(':bookingid', $booking_id, PDO::PARAM_INT);
        $updateBooking->execute();

        // Fetch place name and travel dates
        $place_stmt = $dbh->prepare("
            SELECT 
                p.PackageName,
                b.FromDate,
                b.ToDate
            FROM tblbooking b
            JOIN tbltourpackages p ON b.PackageId = p.PackageId
            WHERE b.BookingId = :bookingid
        ");
        $place_stmt->bindParam(':bookingid', $booking_id, PDO::PARAM_INT);
        $place_stmt->execute();
        $booking = $place_stmt->fetch(PDO::FETCH_ASSOC);

        $place_name = $booking['PackageName'] ?? 'Unknown';
        $from_date = date('d M Y', strtotime($booking['FromDate'] ?? ''));
        $to_date = date('d M Y', strtotime($booking['ToDate'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Payment Receipt</title>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background: url('images/Tourism.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .receipt-box {
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid #ccc;
            border-radius: 10px;
            padding: 40px;
            width: 700px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            color: #333;
        }
        .receipt-box h2 {
            text-align: center;
            color: #2c7a7b;
            margin-bottom: 25px;
        }
        .receipt-box p {
            font-size: 16px;
            margin: 8px 0;
        }
        .footer-note {
            text-align: center;
            font-style: italic;
            color: #444;
            margin-top: 20px;
            line-height: 1.6;
        }
        .btn-print {
            display: block;
            margin: 30px auto 0;
            padding: 10px 15px;
            background-color: #2c7a7b;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-print:hover {
            background-color: #1e5f5f;
        }
        @media print {
            @page {
                size: A4;
                margin: 20mm;
            }
            html, body {
                background: white !important;
                display: block;
                margin: 0;
                padding: 0;
            }
            .receipt-box {
                margin: 0 auto;
                box-shadow: none;
                border: none;
                width: 100%;
                max-width: 700px;
                page-break-inside: avoid;
            }
            .btn-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-box">
        <h2>Travel Payment Receipt</h2>
        <p><strong>Name:</strong> <?= htmlspecialchars($cardholder_name) ?></p>
        <p><strong>Transaction ID:</strong> <?= htmlspecialchars($transaction_id) ?></p>
        <p><strong>Amount Paid:</strong> ₹<?= htmlspecialchars($amount) ?></p>
        <p><strong>Booking ID:</strong> <?= htmlspecialchars($booking_id) ?></p>
        <p><strong>Place:</strong> <?= htmlspecialchars($place_name) ?></p>
        <p><strong>Travel Dates:</strong> <?= $from_date ?> to <?= $to_date ?></p>
        <p><strong>Payment Mode:</strong> Card</p>
        <p><strong>Date:</strong> <?= date('d M Y, h:i A') ?></p>
        <hr>
        <p class="footer-note">
            🌟 Thank you, <?= htmlspecialchars($cardholder_name) ?>!<br>
            Your booking is confirmed and your adventure begins now.<br>
            May your journey be filled with breathtaking views, joyful moments, and unforgettable stories.<br>
            Safe travels and happy exploring! 🌍✈️
        </p>
        <button onclick="window.print()" class="btn-print">🖨️ Print Receipt</button>
    </div>
</body>
</html>
<?php
    } catch (PDOException $e) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    }
} else {
    echo "Invalid request.";
}
?>