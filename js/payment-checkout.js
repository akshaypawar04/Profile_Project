(function () {
  'use strict';

  const dataNode = document.getElementById('ce-payment-data');
  const messageNode = document.getElementById('ce-payment-message');
  if (!dataNode || !messageNode) {
    return;
  }

  const options = JSON.parse(dataNode.textContent);
  const setMessage = function (message, busy = false) {
    messageNode.setAttribute('aria-busy', String(busy));
    messageNode.textContent = message;
  };
  const post = async function (url, values) {
    const body = new URLSearchParams();
    Object.keys(values).forEach(function (key) {
      body.append(key, values[key]);
    });
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: body
    });
    return response.json();
  };

  if (typeof window.Razorpay !== 'function') {
    setMessage('Razorpay Checkout could not be loaded. Return to the receipt and retry later.');
    return;
  }

  try {
    const checkout = new window.Razorpay({
      key: options.key,
      amount: options.amount,
      currency: options.currency,
      name: options.name,
      description: options.description,
      order_id: options.order_id,
      prefill: options.prefill,
      theme: options.theme,
      handler: async function (response) {
        setMessage('Verifying the payment with the server…', true);
        try {
          const result = await post(options.verifyUrl, {
            csrf_token: options.csrfToken,
            booking_id: options.bookingId,
            razorpay_order_id: response.razorpay_order_id,
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_signature: response.razorpay_signature
          });
          setMessage(result.message || 'Payment status is pending.');
          if (result.receipt) {
            window.location.assign(result.receipt);
          }
        } catch (error) {
          setMessage('Payment confirmation is pending. Check your receipt before trying again.');
        }
      },
      modal: {
        ondismiss: function () {
          window.location.assign(options.receiptUrl);
        }
      }
    });

    checkout.on('payment.failed', async function (response) {
      const error = response && response.error ? response.error : {};
      const metadata = error.metadata || {};
      const paymentId = metadata.payment_id;
      const orderId = metadata.order_id || options.order_id;
      if (!paymentId) {
        setMessage('Payment was not confirmed. Check your receipt before retrying.');
        return;
      }
      setMessage('Checking the payment result with Razorpay…', true);
      try {
        const result = await post(options.failureUrl, {
          csrf_token: options.csrfToken,
          booking_id: options.bookingId,
          razorpay_order_id: orderId,
          razorpay_payment_id: paymentId
        });
        setMessage(result.message || 'Payment status is pending.');
        if (result.receipt) {
          window.location.assign(result.receipt);
        }
      } catch (requestError) {
        setMessage('Payment status is not confirmed yet. Check your receipt shortly.');
      }
    });
    checkout.open();
    messageNode.setAttribute('aria-busy', 'false');
  } catch (error) {
    setMessage('Checkout could not open. Check your receipt before trying again.');
  }
}());
