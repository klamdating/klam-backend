<!DOCTYPE html>
<html>
<head>
    <title>Payment Status</title>
</head>
<body>
    <h1>Payment Status</h1>

    @if ($status === 'succeeded')
        <p style="color:green;">✅ Payment was successful!</p>
    @elseif ($status === 'processing')
        <p>🔄 Payment is processing. Please wait.</p>
    @elseif ($status === 'requires_payment_method')
        <p style="color:red;">❌ Payment failed. Please try again.</p>
    @elseif ($status === 'error')
        <p style="color:red;">⚠️ Error: {{ $error }}</p>
    @else
        <p>ℹ️ Unknown status: {{ $status }}</p>
    @endif
</body>
</html>
