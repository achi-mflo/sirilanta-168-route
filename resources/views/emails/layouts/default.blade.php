<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - Tigerline Travel</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #eaf4f7;
            font-family: 'TH Sarabun New', Arial, sans-serif;
        }

        .container {
            width: 100%;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .header {
            background: linear-gradient(135deg, #c51162, #f06292);
            color: white;
            text-align: center;
            padding: 25px 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
        }

        .hero {
            text-align: center;

            background-size: cover;

            padding: 40px 20px;
        }

        .hero h2 {
            font-size: 22px;
            margin: 0 0 10px;
        }

        .content {
            padding: 25px 20px;
            font-size: 16px;
            color: #333;
            line-height: 1.6;
        }

        .booking-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px 20px;
            margin: 15px 0;
        }

        .booking-box p {
            margin: 4px 0;
        }

        .btn {
            display: inline-block;
            background-color: #c51162;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            margin-top: 15px;
        }

        .footer {
            background: #f1f1f1;
            color: #777;
            text-align: center;
            padding: 15px;
            font-size: 13px;
        }

        @media (max-width: 480px) {
            .content {
                font-size: 15px;
                padding: 20px;
            }

            .header h1 {
                font-size: 22px;
            }
        }

    </style>
</head>
<body>
    <div class="container">

        @yield('content')

        <div class="footer">

        </div>
    </div>
</body>
</html>
