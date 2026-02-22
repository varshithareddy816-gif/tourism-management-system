<?php
session_start();

// Redirect if bookingid or amount is missing
if (!isset($_GET['bookingid']) || !isset($_GET['amount'])) {
    header('Location: index.php');
    exit();
}

// Assign session and GET values
$useremail = $_SESSION['login'] ?? 'guest_' . uniqid(); // fallback if login removed
$bookingid = $_GET['bookingid'];
$amount = $_GET['amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Card Payment</title>
  <style>
    html, body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: url('images/payment.jpg') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }

    .payment-form {
      background: rgba(255, 255, 255, 0.95);
      border: 2px solid #ccc;
      border-radius: 10px;
      padding: 40px;
      width: 700px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      color: #333;
    }

    .payment-form h2 {
      text-align: center;
      color: #2c7a7b;
      margin-bottom: 25px;
    }

    .payment-form label {
      display: block;
      margin-top: 15px;
      font-weight: bold;
    }

    .payment-form input[type="text"],
    .payment-form input[type="number"],
    .payment-form select {
      width: 100%;
      padding: 10px;
      margin-top: 5px;
      border-radius: 5px;
      border: 1px solid #ccc;
      box-sizing: border-box;
    }

    .payment-form input[type="submit"] {
      width: 100%;
      padding: 12px;
      background-color: #2c7a7b;
      color: white;
      font-weight: bold;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      margin-top: 25px;
    }

    .payment-form input[type="submit"]:hover {
      background-color: #1e5f5f;
    }
  </style>
</head>
<body>
  <div class="payment-form">
    <h2>Pay now to confirm your Booking</h2>
    <form action="process-payment.php" method="POST">
      <!-- Hidden Inputs -->
      <input type="hidden" name="useremail" value="<?php echo htmlspecialchars($useremail); ?>">
      <input type="hidden" name="bookingid" value="<?php echo htmlspecialchars($bookingid); ?>">
      <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">

      <!-- Cardholder Name -->
      <label for="cardholder_name">Cardholder Name</label>
      <input type="text" id="cardholder_name" name="cardholder_name" required>

      <!-- Card Number -->
      <label for="card_number">Card Number</label>
      <input type="text" id="card_number" name="card_number" pattern="\d{16}" maxlength="16" required>

      <!-- Expiry Date -->
      <label for="expiry_month">Expiry Date</label>
      <select id="expiry_month" name="expiry_month" required>
        <option value="">Month</option>
        <?php for ($m = 1; $m <= 12; $m++) {
          printf('<option value="%02d">%02d</option>', $m, $m);
        } ?>
      </select>
      <select id="expiry_year" name="expiry_year" required>
        <option value="">Year</option>
        <?php
        $currentYear = date('Y');
        for ($y = $currentYear; $y <= $currentYear + 5; $y++) {
          echo "<option value=\"$y\">$y</option>";
        }
        ?>
      </select>

      <!-- CVV -->
      <label for="cvv">CVV</label>
      <input type="text" id="cvv" name="cvv" pattern="\d{3,4}" maxlength="4" required>

      <!-- Amount Display -->
      <label for="amount_display">Amount (INR)</label>
      <input type="text" id="amount_display" value="<?php echo number_format($amount, 2); ?>" readonly>

      <!-- Submit Button -->
      <input type="submit" value="Pay Now">
    </form>
  </div>
</body>
</html>