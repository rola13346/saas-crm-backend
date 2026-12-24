<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Company Email</title>
</head>
<body>

    <h2>Welcome to our CRM!</h2>

    <p>Thank you for registering your company.</p>

    <p>
        Please verify your email address to continue
        setting up your company account.
    </p>

    <p>
        <a href="{{ $verificationUrl }}">
            Verify Email Address
        </a>
    </p>

    <p>
        This link expires 24 hours after registration.
    </p>

    <p>
        If you did not register a company,
        you can ignore this email.
    </p>

</body>
</html>