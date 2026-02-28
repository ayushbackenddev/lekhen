<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payment Invoice</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            background-color: #ffffff;
            color: #333;
            padding: 40px;
            margin: 0;
        }

        .invoice-box {
            max-width: 600px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 22px;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .details-table td {
            padding: 6px 0;
            vertical-align: top;
        }

        .details-table .label {
            font-weight: bold;
            width: 150px;
            color: #000;
        }

        .amount-box {
            background: #f8f8f8;
            padding: 15px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #777;
            margin-top: 30px;
        }

        @media print {
            body {
                padding: 0;
            }

            .invoice-box {
                box-shadow: none;
                border: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <h2>Payment Invoice</h2>

        <table class="details-table">
            <tr>
                <td class="label">Order No:</td>
                <td>#{{ $order_no }}</td>
            </tr>
            <tr>
                <td class="label">Payment Method:</td>
                <td>{{ $payment_method }}</td>
            </tr>
            <tr>
                <td class="label">Sender Name:</td>
                <td>{{ $sender_name }}</td>
            </tr>
            <tr>
                <td class="label">Date:</td>
                <td>{{ $date }}</td>
            </tr>
        </table>

        <div class="amount-box">
            Total Amount: ${{ number_format($total_amount, 2, '.', '') }}
        </div>

        <div class="footer">
            Thank you for your payment.
        </div>
    </div>
</body>
</html>
