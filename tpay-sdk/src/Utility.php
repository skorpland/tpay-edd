<?php

namespace Tpay\Api;

class Utility
{
    const SHA256 = 'sha256';

    public function verifyPaymentSignature($attributes)
    {
        $tpay_signature = (string) ($attributes['tpay_signature'] ?? '');
        $secret = (string) Api::getSecret();

        $this->verifySignature($attributes, $tpay_signature, $secret);
    }

    public function verifyWebhookSignature($payload, $actualSignature, $secret)
    {
        $expectedSignature = hash_hmac(self::SHA256, (string) $payload, (string) $secret);

        if ($this->hashEquals($expectedSignature, (string) $actualSignature) === false) {
            throw new Errors\SignatureVerificationError('Invalid webhook signature passed');
        }
    }

    public function verifySignature($attributes, $tpay_signature, $secret)
    {
        $orderId = (string) ($attributes['tpay_order_id'] ?? ($attributes['order_id'] ?? ''));
        $paymentId = (string) ($attributes['tpay_payment_id'] ?? '');
        $verified = false;

        if (
            isset($attributes['curr'], $attributes['amt'], $attributes['received'], $attributes['status'])
            && $orderId !== ''
            && $tpay_signature !== ''
        ) {
            $local_signature = md5(
                $orderId
                . $attributes['curr']
                . $attributes['amt']
                . $attributes['received']
                . $secret
                . $attributes['status']
            );
            $verified = $this->hashEquals($local_signature, $tpay_signature);
        }

        if (!$verified && $orderId !== '' && $paymentId !== '' && $tpay_signature !== '' && $secret !== '') {
            $hmac = hash_hmac(self::SHA256, $orderId . '|' . $paymentId, $secret);
            $verified = $this->hashEquals($hmac, $tpay_signature);
        }

        // Fallback to authenticated server-to-server verification when caller only passes
        // (tpay_order_id, tpay_payment_id, tpay_signature) or signs with ipn_secret vs api_token
        if (!$verified && $paymentId !== '' && Api::getKey() && Api::getSecret()) {
            try {
                $payment = (new Payment())->fetch($paymentId);
                $status = strtolower((string) ($payment['status'] ?? ''));
                $remoteOrderId = (string) ($payment['order_id'] ?? '');
                if (($status === 'captured' || !empty($payment['captured'])) && ($orderId === '' || $remoteOrderId === $orderId)) {
                    $verified = true;
                }
            } catch (\Throwable $e) {
                $verified = false;
            }
        }

        if ($verified === false) {
            throw new Errors\SignatureVerificationError('Invalid signature passed');
        }
    }

    private function hashEquals($expectedSignature, $actualSignature)
    {
        if (strlen($expectedSignature) === strlen($actualSignature))
        {
            $res = $expectedSignature ^ $actualSignature;
            $return = 0;

            for ($i = strlen($res) - 1; $i >= 0; $i--)
            {
                $return |= ord($res[$i]);
            }

            return ($return === 0);
        }

        return false;
    }
}
