<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting...</title>
    <script>
        // Redirect after 1-second delay
        setTimeout(() => {
            window.location.href = "{{ $url }}";
        }, 1000); // 1 second = 1000 milliseconds
    </script>
</head>
<body>
    <p>You will be redirected in 1 seconds...</p>
</body>
</html>
