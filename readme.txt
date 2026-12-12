=== Tpay for Easy Digital Downloads ===
Contributors: tpay
Tags: tpay, payments, upi, easy digital downloads, edd
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Allows you to use Tpay payment gateway with the Easy Digital Downloads plugin.

== Description ==

This is the official Tpay payment gateway plugin for Easy Digital Downloads. It uses seamless Tpay Checkout (`https://api.21t.cc/form/checkout.js`) so customers can pay via UPI, QR, cards, netbanking, and wallets without leaving your Easy Digital Downloads store.

== Dependencies ==

1. WordPress v3.9.2 or later
2. Easy Digital Downloads plugin
3. PHP v5.6 or later with `php-curl` extension enabled

== Installation ==

1. Upload the `tpay-edd` (or `edd-tpay`) folder to your `/wp-content/plugins/` directory.
2. Activate **Tpay for Easy Digital Downloads** through the **Plugins** menu in WordPress.

== Get Your API Credentials ==

Obtain your **Key ID** and **Key Secret** from:
https://21t.cc/payment-gateway/apis/apikey

== Configuration ==

1. Go to **Downloads -> Settings -> Payment Gateways** in WordPress Admin.
2. Enable **Tpay** under Payment Gateways and click on the **Tpay** section.
3. Configure:
   - **Title** — Label displayed to customers at checkout.
   - **Description** — Checkout description shown to customers.
   - **Key ID** — Your Tpay Key ID from https://21t.cc/payment-gateway/apis/apikey (use your test key for test mode or live key for production).
   - **Key Secret** — Your Tpay Key Secret.
   - **Merchant Name** — Store/brand name displayed on the Tpay Checkout modal.
4. Click **Save Changes**.

== Support ==

Visit [https://support.21t.cc](https://support.21t.cc) or [https://21t.cc](https://21t.cc) for support requests.

== License ==

The Tpay Easy Digital Downloads plugin is released under the GPLv2 license, same as WordPress. See the LICENSE file for the complete LICENSE text.
