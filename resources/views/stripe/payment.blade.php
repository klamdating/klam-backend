<!DOCTYPE html>
<html>
<head>
    <title>Stripe Payment</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        #card-element {
            border: 1px solid #ccc;
            padding: 10px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <h2>Pay with Card</h2>

    <form id="payment-form">
        <div id="card-element"></div>
        <button type="submit" id="submit" disabled>Pay</button>
        <div id="error-message" style="color:red;"></div>
    </form>

    <script>
        const stripe = Stripe("{{ config('services.stripe.key') }}");
        const elements = stripe.elements();
        const cardElement = elements.create('card');
        cardElement.mount('#card-element');

        const form = document.getElementById('payment-form');
        const submitButton = document.getElementById('submit');
        let clientSecret = null;

        fetch('/createPaymentIntent', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                user_email: "ritesh.yadav@octalsoftware.com",
                user_name: "Ritesh Yadav",
                coach_id: 8
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'ready') {
                clientSecret = data.client_secret;
                submitButton.disabled = false; // enable pay button
            } else {
                alert(data.message);
                if (data.onboarding_url) {
                    window.location.href = data.onboarding_url;
                }
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submitButton.disabled = true;

            if (!clientSecret) {
                document.getElementById('error-message').textContent = "Client secret not found.";
                return;
            }

            const { error, paymentIntent } = await stripe.confirmCardPayment(clientSecret, {
                payment_method: {
                    card: cardElement
                }
            });

            if (error) {
                document.getElementById('error-message').textContent = error.message;
                submitButton.disabled = false;
            } else {
                window.location.href = `/paymentComplete?payment_intent_client_secret=${clientSecret}`;
            }
        });
    </script>
</body>
</html>
