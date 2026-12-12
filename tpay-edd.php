<?php
/*
Plugin Name: Easy Digital Downloads - Tpay Gateway
Description: Tpay gateway for Easy Digital Downloads
Version: 1.0
Author: Tpay
Author URI: http://21t.cc
*/

if (!defined('ABSPATH')) exit;

// registers the gateway
function tpay_register_gateway($gateways)
{
    $gateways['tpay'] = array(
        'admin_label'    => 'Tpay',
        'checkout_label' => __('Tpay', 'Tpay')
    );

    return $gateways;
}

add_filter('edd_payment_gateways', 'tpay_register_gateway');
add_action('admin_notices', 'tpay_admin_notices');

add_action('edd_tpay_cc_form', '__return_false');

function tpay_admin_notices()
{
    if (! is_plugin_active('easy-digital-downloads/easy-digital-downloads.php')) {
        $message = '<b>' . __('Easy Digital Downloads Payment Gateway by Tpay', 'edd-tpay-gateway') . '</b> ' . __('add-on requires', 'edd-tpay-gateway') . ' ' . '<a href="https://easydigitaldownloads.com" target="_new">' . __('Easy Digital Downloads', 'edd-tpay-gateway') . '</a>' . ' ' . __('plugin. Please install and activate it.', 'edd-tpay-gateway');
    }
    elseif (! function_exists('curl_init')) {
        $message = '<b>' . __('Easy Digital Downloads Payment Gateway by Tpay', 'edd-tpay-gateway') . '</b> ' . __('requires ', 'edd-tpay-gateway') . __('PHP CURL.', 'edd-tpay-gateway') . '</a>' . ' ' . __(' Please install/enable php_curl!', 'edd-tpay-gateway');
    }

    echo isset($message) ? '<div id="notice" class="error"><p>' . $message.  '</p></div>' : '';
}

function tpay_get_redirect_response()
{
    $redirect_response = $_POST;

    if (isset($redirect_response['gateway']) && $redirect_response['gateway'] === 'tpay_gateway' && isset($redirect_response['merchant_order_id']))
    {
        tpay_check_response($redirect_response, $redirect_response['merchant_order_id']);
    }
    else
    {
        return;
    }
}

add_action('init', 'tpay_get_redirect_response');

function tpay_check_response($response, $order_no)
{
    global $edd_options;

    $payment_gateways = EDD()->session->get('edd_purchase');

    $success = false;
    $error_message = 'Payment failed. Please try again.';

    if (!empty($response['tpay_payment_id']))
    {
        try
        {
            $url = 'https://api.21t.cc/api/v1/payments/' . rawurlencode($response['tpay_payment_id']) . '/capture';

            $amount = round((float) ($payment_gateways['price'] ?? 0), 2);
            $fields_string = http_build_query(array('amount' => $amount));

            $key_id = trim((string) ($edd_options['key_id'] ?? ''));
            $key_secret = trim((string) ($edd_options['key_secret'] ?? ''));
            //cURL Request
            $ch = curl_init();

            //set the url, number of POST vars, POST data
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

            //execute post
            $result = curl_exec($ch);
            $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);


            if ($result === false)
            {
                $success = false;
                $error = 'Curl error: ' . curl_error($ch);
            }
            else
            {
                $response_array = json_decode($result, true);
                //Check success response
                if ($http_status === 200 and isset($response_array['error']) === false)
                {
                    $success = true;
                }
                else
                {
                    $success = false;

                    if (!empty($response_array['error']['code']))
                    {
                        $error = $response_array['error']['code'].": ".$response_array['error']['description'];
                    }
                    else
                    {
                        $error = "TPAY_ERROR: Invalid Response <br/>".$result;
                    }
                }
            }
            //close connection
            curl_close($ch);
        }
        catch (Exception $e)
        {
            $success = false;
            $error ="EDD_ERROR: Request to Tpay Failed";
        }
    }

    if ($success === true)
    {
        $comments = __( 'Tpay Transaction ID: ', 'edd-tpay-gateway' ) . $response['tpay_payment_id'] . "\n";
        $response_text = 'publish';
        $comments .= $response_text;
        $comments = html_entity_decode( $comments, ENT_QUOTES, 'UTF-8' );

        $notes = array(
            'ID'            => $order_no,
            'post_excerpt'  => $comments
        );

        wp_update_post($notes);
        edd_update_payment_status($order_no, 'publish');

        edd_insert_payment_note($order_no, $comments);

        edd_empty_cart();

        edd_send_to_success_page();
    }
    else
    {
        $comments = '';

        if (isset($response['tpay_payment_id']))
        {
            $comments = __( 'Tpay Transaction ID: ', 'edd-tpay-gateway' ) . $response['tpay_payment_id'] . "\n";
        }

        $comments .= $response_text . ' ' . $error;
        $comments = html_entity_decode( $comments, ENT_QUOTES, 'UTF-8' );

        $notes = array(
            'ID'            => $order_no,
            'post_excerpt'  => $comments
        );

        wp_update_post($notes);
        edd_update_payment_status($order_no, 'failed' );

        edd_insert_payment_note($order_no, $comments);

        edd_set_error('server_direct_validation', __($error_message, 'edd-tpay-gateway'));

        edd_send_back_to_checkout();
    }
}

function tpay_get_customer_data($purchase_data)
{
    $language   = strtoupper(substr(get_bloginfo('language') , 0, 2));
    $firstname  = $purchase_data['user_info']['first_name'];
    $lastname   = $purchase_data['user_info']['last_name'];
    $email      = isset($purchase_data['user_email']) ? $purchase_data['user_email'] : $purchase_data['user_info']['email'];

    if (empty($firstname) || empty($lastname))
    {
        $name = $firstname.$lastname;
        list($firstname, $lastname) = preg_match('/\s/', $name) ? explode(' ', $name, 2) : array($name, $name);
    }

    $customer_data = array(
        'name'      => $firstname . ' '. $lastname,
        'email'     => $email,
        'currency'  => edd_get_currency(),
        'use_utf8'  => 1,
        'lang'      => $language
    );

    return $customer_data;
}

function tpay_process_payment($purchase_data)
{
    global $edd_options;

    $payment_code       = 'tpay';
    $customer_data      = tpay_get_customer_data($purchase_data);
    $purchase_summary   = edd_get_purchase_summary($purchase_data);

    // Config data
    $config_data = array(
        'return_url'            => get_permalink($edd_options['success_page']),
        'return_method'         => 'POST',
        'error_return_url'      => edd_get_checkout_uri() . '?payment-mode=' . $purchase_data['post_data']['edd-gateway'],
        'error_return_method'   => 'POST'
    );

    /**********************************
    * set up the payment details      *
    **********************************/

    $payment = array(
        'price'         => $purchase_data['price'],
        'date'          => $purchase_data['date'],
        'user_email'    => $purchase_data['user_email'],
        'purchase_key'  => $purchase_data['purchase_key'],
        'currency'      => $edd_options['currency'],
        'downloads'     => $purchase_data['downloads'],
        'cart_details'  => $purchase_data['cart_details'],
        'user_info'     => $purchase_data['user_info'],
        'status'        => 'pending'
    );

    $order_no = edd_insert_payment($payment);

    $purchase_data = array(
        'key_id'        => trim((string) ($edd_options['key_id'] ?? '')),
        'amount'        => (float) $payment['price'],
        'order_id'      => $order_no,
        'currency'      => strtoupper((string) ($payment['currency'] ?: edd_get_currency())),
        'email'         => $payment['user_info']['email'],
        'name'          => $customer_data['name'],
        'config'        => $config_data,
        'merchant_name' => (string) ($edd_options['override_merchant_name'] ?? get_bloginfo('name')),
    );

    $checkout_amount = ($purchase_data['currency'] === 'INR')
        ? number_format($purchase_data['amount'], 2, '.', '')
        : (int) round($purchase_data['amount'] * 100);

    $errors = edd_get_errors();

    if (!$errors)
    {
        $jsKey = wp_json_encode($purchase_data['key_id']);
        $jsAmount = wp_json_encode($checkout_amount);
        $jsOrderId = wp_json_encode('EDD_' . $purchase_data['order_id']);
        $jsMerchant = wp_json_encode($purchase_data['merchant_name']);
        $jsCurrency = wp_json_encode($purchase_data['currency']);
        $jsDesc = wp_json_encode($purchase_summary);
        $jsErrorUrl = wp_json_encode($config_data['error_return_url']);
        $jsPrefillName = wp_json_encode($purchase_data['name']);
        $jsPrefillEmail = wp_json_encode($purchase_data['email']);
        $jsEddOrderId = wp_json_encode((string) $purchase_data['order_id']);

        $html = '
        <!doctype html>
        <html>
          <head>
            <title>Tpay</title>
            <meta name="viewport" content="user-scalable=no,width=device-width,initial-scale=1,maximum-scale=1">
            <meta http-equiv="pragma" content="no-cache">
            <meta http-equiv="cache-control" content="no-cache">
            <meta http-equiv="expires" content="0">
            <style>
                img{max-width: 100%; height: auto;}
                body{font-family: ubuntu,helvetica,verdana,sans-serif; font-size: 14px; text-align: center; color: #414141; padding-top: 40px; line-height: 24px;background:#fff;}
                label{position: absolute; top: 0; left: 0; right: 0; height: 100%; line-height: 32px; padding-left: 30px;}
                input[type=button]{
                    font-family: inherit;
                    padding: 12px 20px;
                    text-decoration: none;
                    border-radius: 2px;
                    border: 0;
                    width: 124px;
                    background: none;
                    margin: 0 5px;
                    color: #fff;
                    cursor: pointer;
                    -webkit-appearance: none;
                }
                input[type=button]:hover{background-image: linear-gradient(transparent,rgba(0,0,0,.05) 40%,rgba(0,0,0,.1))}
                .grey{color: #777; margin-top: 20px; font-size: 12px; line-height: 18px;}
                .danger{background-color: #EF6050!important}
                .success{background-color: #61BC6D!important}
            </style>
            <script src="https://api.21t.cc/form/checkout.js"></script>
            <script>
                var options = {
                    "key": ' . $jsKey . ',
                    "amount": ' . $jsAmount . ',
                    "order_id": ' . $jsOrderId . ',
                    "name": ' . $jsMerchant . ',
                    "currency": ' . $jsCurrency . ',
                    "description": ' . $jsDesc . ',
                    "handler": function (response) {
                        document.getElementById("tpay_id").value = response.tpay_payment_id || "";
                        document.getElementById("tpay_sig").value = response.tpay_signature || "";
                        document.getElementById("tpay").submit();
                    },
                    "modal": {
                        "ondismiss": function() {
                            window.location.href = ' . $jsErrorUrl . ';
                        }
                    },
                    "prefill": {
                        "name": ' . $jsPrefillName . ',
                        "email": ' . $jsPrefillEmail . '
                    },
                    "notes": {
                        "edd_order_id": ' . $jsEddOrderId . '
                    }
                };
                var tpay = new Tpay(options);
                tpay.open();

                function openTpay()
                {
                    tpay.open();
                }

                function cancel(e)
                {
                    window.location.href = ' . $jsErrorUrl . ';
                }
            </script>
          </head>
          <body>
            <h3>Tpay Payment</h3>
            Please wait...<br>
            <p>
                <input type="button" value="Pay" onclick="openTpay(this)" class="success">
                <input type="button" value="Cancel" onclick="cancel(this)" class="danger">

                <form action="' . esc_url($config_data['return_url']) . '" method="' . esc_attr($config_data['return_method']) . '" id="tpay">
                    <input type="hidden" name="merchant_order_id" value="' . esc_attr($purchase_data['order_id']) . '">
                    <input type="hidden" name="tpay_payment_id" id="tpay_id">
                    <input type="hidden" name="tpay_signature" id="tpay_sig">
                    <input type="hidden" name="gateway" value="tpay_gateway">
                </form>
            </p>
          </body>
        </html>';

        echo $html;
        exit;
    }
}
add_action('edd_gateway_tpay', 'tpay_process_payment');

function tpay_add_settings($settings)
{
    $tpay_settings = array(
        array(
            'id'   => 'tpay_settings',
            'name' => '<strong>' . __('Tpay', 'tpay') . '</strong>',
            'desc' => __('Configure the Tpay settings', 'tpay'),
            'type' => 'header'
        ),
        array(
            'id'   => 'title',
            'name' => __('Title:', 'tpay'),
            'desc' => __('This controls the title which the user sees during checkout.', 'tpay'),
            'type' => 'text',
            'size' => 'regular'
        ),
        array(
            'id'   => 'description',
            'name' => __('Description', 'tpay'),
            'type' => 'textarea',
            'desc' => __('This controls the description which the user sees during checkout.', 'tpay'),
        ),
        array(
            'id'   => 'key_id',
            'name' => __('Key ID', 'tpay'),
            'desc' => __('The key Id and key secret can be generated from "API Keys" section of Tpay Dashboard. Use test or live for test or live mode.', 'tpay'),
            'type' => 'text',
            'size' => 'regular'
        ),
        array(
            'id'   => 'key_secret',
            'name' => __('Key Secret', 'tpay'),
            'desc' => __('The key Id and key secret can be generated from "API Keys" section of Tpay Dashboard. Use test or live for test or live mode.', 'tpay'),
            'type' => 'text',
            'size' => 'regular'
        ),
        array(
            'id'   => 'override_merchant_name',
            'name' => __('Merchant Name', 'tpay'),
            'desc' => __('Merchant name to be displayed on Tpay screen.', 'tpay'),
            'type' => 'text',
            'size' => 'regular'
        )
    );

    return array_merge($settings, $tpay_settings);
}

add_filter('edd_settings_gateways', 'tpay_add_settings');
