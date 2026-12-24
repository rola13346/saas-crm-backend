<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="referrer" content="no-referrer">
    <title>Confirm Email Address</title>
</head>
<body>

    <h2>Confirm your email address</h2>

    <p>
        Click the button below to verify your
        company email address.
    </p>

    <form method="POST" action="{{ $verificationUrl }}">
        <button type="submit">
            Confirm Email Address
        </button>
    </form>

</body>
</html>