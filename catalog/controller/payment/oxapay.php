<?php
namespace Opencart\Catalog\Controller\Extension\OxaPay\Payment;

use Opencart\System\Engine\Controller;

class OxaPay extends Controller
{
    private $oxapay;

    public function index()
    {
        $this->load->language('extension/oxapay/payment/oxapay');
        $this->load->model('checkout/order');
        $data = [];
        if (!isset($data['button_confirm'])) {
            $data['button_confirm'] = $this->language->get('button_confirm');
        }
		$data['fail'] = $this->session->data['fail'] ?? false;
        $data['action'] = $this->url->link('extension/oxapay/payment/oxapay.confirm', '');

        return $this->load->view('extension/oxapay/payment/oxapay', $data);
    }

    public function confirm(): void
    {
        $this->load->model('checkout/order');
        $this->load->model('extension/oxapay/payment/oxapay');

        $this->log->write('OxaPay confirm started. order_id=' . ($this->session->data['order_id'] ?? 'null'));

        $order_data = [
            'invoice_prefix'       => $this->config->get('config_invoice_prefix'),
            'store_id'             => $this->config->get('config_store_id'),
            'store_name'           => $this->config->get('config_name'),
            'store_url'            => $this->config->get('config_url'),
            'customer_id'          => $this->customer->isLogged() ? $this->customer->getId() : 0,
            'customer_group_id'    => $this->customer->isLogged() ? $this->customer->getGroupId() : $this->config->get('config_customer_group_id'),

            'firstname'            => $this->session->data['payment_address']['firstname'] ?? ($this->session->data['guest']['firstname'] ?? ''),
            'lastname'             => $this->session->data['payment_address']['lastname'] ?? ($this->session->data['guest']['lastname'] ?? ''),
            'email'                => $this->session->data['payment_address']['email'] ?? ($this->session->data['guest']['email'] ?? ''),
            'telephone'            => $this->session->data['payment_address']['telephone'] ?? ($this->session->data['guest']['telephone'] ?? ''),
            'subscription_id'      => 0,
            'payment_address_id'   => $this->session->data['payment_address']['address_id'] ?? 0,
            'payment_address_format'=> $this->session->data['payment_address']['address_format'] ?? '',
            'payment_firstname'    => $this->session->data['payment_address']['firstname'] ?? '',
            'payment_lastname'     => $this->session->data['payment_address']['lastname'] ?? '',
            'payment_company'      => $this->session->data['payment_address']['company'] ?? '',
            'payment_address_1'    => $this->session->data['payment_address']['address_1'] ?? '',
            'payment_address_2'    => $this->session->data['payment_address']['address_2'] ?? '',
            'payment_city'         => $this->session->data['payment_address']['city'] ?? '',
            'payment_postcode'     => $this->session->data['payment_address']['postcode'] ?? '',
            'payment_zone'         => $this->session->data['payment_address']['zone'] ?? '',
            'payment_zone_id'      => $this->session->data['payment_address']['zone_id'] ?? 0,
            'payment_country'      => $this->session->data['payment_address']['country'] ?? '',
            'payment_country_id'   => $this->session->data['payment_address']['country_id'] ?? 0,
            'payment_method'       => $this->session->data['payment_method']['title'] ?? '',
            'payment_code'         => $this->session->data['payment_method']['code'] ?? '',

            'shipping_address_id'   => $this->session->data['shipping_address']['address_id'] ?? 0,
            'shipping_address_format'=> $this->session->data['shipping_address']['address_format'] ?? '',
            'shipping_firstname'    => $this->session->data['shipping_address']['firstname'] ?? '',
            'shipping_lastname'     => $this->session->data['shipping_address']['lastname'] ?? '',
            'shipping_company'      => $this->session->data['shipping_address']['company'] ?? '',
            'shipping_address_1'    => $this->session->data['shipping_address']['address_1'] ?? '',
            'shipping_address_2'    => $this->session->data['shipping_address']['address_2'] ?? '',
            'shipping_city'         => $this->session->data['shipping_address']['city'] ?? '',
            'shipping_postcode'     => $this->session->data['shipping_address']['postcode'] ?? '',
            'shipping_zone'         => $this->session->data['shipping_address']['zone'] ?? '',
            'shipping_zone_id'      => $this->session->data['shipping_address']['zone_id'] ?? 0,
            'shipping_country'      => $this->session->data['shipping_address']['country'] ?? '',
            'shipping_country_id'   => $this->session->data['shipping_address']['country_id'] ?? 0,
            'shipping_method'       => $this->session->data['shipping_method']['title'] ?? '',
            'shipping_code'         => $this->session->data['shipping_method']['code'] ?? '',

            'affiliate_id'          => $this->session->data['affiliate_id'] ?? 0,
            'commission'            => $this->session->data['commission'] ?? 0.00,
            'marketing_id'          => $this->session->data['marketing_id'] ?? 0,
            'tracking'              => $this->session->data['tracking'] ?? '',

            'language_id'           => $this->config->get('config_language_id') ?? 0,
            'language_code'         => $this->config->get('config_language') ?? 'en-gb',
            'currency_id'           => $this->currency->getId($this->session->data['currency'] ?? $this->config->get('config_currency')),
            'currency_code'         => $this->session->data['currency'] ?? $this->config->get('config_currency'),
            'currency_value'        => $this->currency->getValue($this->session->data['currency'] ?? $this->config->get('config_currency')),

            'ip'                     => $this->request->server['REMOTE_ADDR'] ?? '',
            'forwarded_ip'           => $this->request->server['HTTP_X_FORWARDED_FOR'] ?? '',
            'user_agent'             => $this->request->server['HTTP_USER_AGENT'] ?? '',
            'accept_language'        => $this->request->server['HTTP_ACCEPT_LANGUAGE'] ?? '',

            'master_id'             => 0,
            'products'              => [],
            'totals'                => $this->session->data['totals'] ?? [],
            'comment'               => $this->session->data['comment'] ?? '',
            'total'                 => $this->cart->getTotal(),
        ];

        foreach ($this->cart->getProducts() as $product) {
            $order_data['products'][] = [
                'product_id' => $product['product_id'],
                'master_id'  => 0,
                'name'       => $product['name'],
                'model'      => $product['model'],
                'quantity'   => $product['quantity'],
                'price'      => $product['price'],
                'total'      => $product['total'],
                'tax'        => $product['tax'] ?? 0,
                'reward'     => $product['reward'],
                'option'     => $product['option'] ?? []
            ];
        }

        $shipping_text = $this->session->data['shipping_method']['text'] ?? null;

        if ($shipping_text) {
            $shipping_cost = floatval(preg_replace('/[^\d.]/', '', $shipping_text));
        } else {
            $shipping_cost = 0.0;
        }

        $amount = ($order_data['total'] + $shipping_cost) * $this->currency->getValue($order_data['currency_code']);
        $order_data['total'] = $amount;

        $this->session->data['order_id'] = $this->model_checkout_order->addOrder($order_data);

        $orderId    = $this->session->data['order_id'];
        $order_info = $this->model_checkout_order->getOrder($orderId);

        $description = [];

        foreach ($this->cart->getProducts() as $product) {
            $description[] = $product['quantity'] . ' × ' . $product['name'];
        }
        
        $siteTitle = is_array($this->config->get('config_meta_title')) ? implode(',', $this->config->get('config_meta_title')) : $this->config->get('config_meta_title');
        $orderName = $siteTitle . ' Order #' . $order_info['order_id'];
        $MerchantKey = $this->config->get('payment_oxapay_merchant_api_key');

        $data = [
            'amount' => number_format($amount, 8, '.', ''),
            'currency' => $order_info['currency_code'],
            'order_id' => (string)$order_info['order_id'],
            'description' => implode(',', $description),
            'callback_url' => $this->url->link('extension/oxapay/payment/oxapay.callback', ''),
            'email' => $order_info['email'],
            'sandbox' => (int)$this->config->get('payment_oxapay_sandbox'),
        ];
    
        $body = json_encode($data, JSON_UNESCAPED_UNICODE);

        $url = "https://api.oxapay.com/v1/payment/invoice";

        $ch = curl_init();
        $headers = [
            'merchant_api_key: '.$MerchantKey,
            'Accept: application/json',
            'origin: oxa-opencart-plugin-v-1.0.0',
            'Content-Type: application/json;charset=UTF-8',
            'Content-Length: ' . strlen($body),
        ];

        curl_setopt_array(
            $ch,
            [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POST => 1,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => 1,
            ]
        );

        $request = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($request, true);

        if ($response && $response['status'] == 200) {
            $orderData = array(
                'order_id' => $order_info['order_id'],
                'oxapay_invoice_id' => $response['data']['track_id'],
                'oxapay_payment_url' => $response['data']['payment_url']
            );
            $orderData = array_merge($orderData, $response['data']);
            $this->model_extension_oxapay_payment_oxapay->addOrder($orderData);
            $this->model_checkout_order->addHistory($order_info['order_id'], $this->config->get('payment_oxapay_order_status_id'), '', true);
            $this->session->data['fail'] = false;
            $this->cart->clear();
            $this->response->redirect($this->url->link('extension/oxapay/payment/oxapay.invoice', ''));
        } else {
            $this->log->write("Order #" . $order_info['order_id'] . " is not valid. " . (isset($response['data']) && isset($response['data']['message'])) ? $response['data']['message'] : '');
			$this->session->data['fail'] = implode(',', json_decode($response['data']['message'], true));
            $this->response->redirect($this->url->link('checkout/checkout', ''));
        }
    }

    public function invoice()
    {
        $this->load->model('checkout/order');
        $this->load->language('extension/oxapay/payment/oxapay');
        $this->load->model('extension/oxapay/payment/oxapay');

        $orderId = isset($this->session->data['order_id']) ? $this->session->data['order_id'] : null;

        if (!$orderId){
            $this->response->redirect($this->url->link('common/home', ''));
        }
        
        $oxapayOrder = $this->model_extension_oxapay_payment_oxapay->getOrder($orderId);
        if (!$oxapayOrder){
            $this->response->redirect($this->url->link('common/home', ''));
        }

        $data = [];
        $data['oxapay_payment_url'] = $oxapayOrder['oxapay_payment_url'];

        $order_info = $this->model_checkout_order->getOrder($orderId);
        if (empty($order_info)) {
            $this->response->redirect($this->url->link('common/home', ''));
        }

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/home')
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_checkout'),
            'href' => $this->url->link('checkout/checkout', '')
        ];

        $data['footer'] = $this->load->controller('common/footer');
        $data['header'] = $this->load->controller('common/header');

        $this->response->setOutput($this->load->view('extension/oxapay/payment/oxapay_iframe', $data));
    }

    public function cancel()
    {
        $this->response->redirect($this->url->link('checkout/cart', ''));
    }

    public function success()
    {
        if (isset($this->session->data['order_id'])) {
            $this->load->model('checkout/order');
            $this->load->model('extension/oxapay/payment/oxapay');

            $order = $this->model_extension_oxapay_payment_oxapay->getOrder($this->session->data['order_id']);
        } else {
            $order = '';
        }

        if (empty($order)) {
            $this->response->redirect($this->url->link('common/home', ''));
        } else {
            $this->response->redirect($this->url->link('checkout/success', ''));
        }
    }

    public function callback()
    {
        $rawPost = file_get_contents('php://input');
        $post = json_decode($rawPost, true);
        $hmacHeader = $_SERVER['HTTP_HMAC'];
        $MerchantKey = $this->config->get('payment_oxapay_merchant_api_key');
        if ($post['type'] === 'invoice') {
            $apiSecretKey = $MerchantKey;
        }else {
            http_response_code(400);
            echo 'Invalid data.type';
            exit;
        }
        $calculatedHmac = hash_hmac('sha512', $rawPost, $apiSecretKey);
        if ($calculatedHmac == $hmacHeader) {
            $this->load->model('checkout/order');
            $this->load->model('extension/oxapay/payment/oxapay');
            
            $order_id = $post['order_id'];
            $order_info = $this->model_checkout_order->getOrder($order_id);

            if (!empty($order_info)) {
                $ext_order = $this->model_extension_oxapay_payment_oxapay->getOrder($order_id);
                $post['oxapay_invoice_id'] = $post['track_id'];
                $post['order_id'] = $order_id;
                $this->model_extension_oxapay_payment_oxapay->updateOrder($post);
                switch ($post['status']) {
                    case 'Paid':
                        $cg_order_status = 'payment_oxapay_paid_status_id';
                        break;
                    case 'Paying':
                        $cg_order_status = 'payment_oxapay_confirming_status_id';
                        break;
                    case 'Expired':
                        $cg_order_status = 'payment_oxapay_expired_status_id';
                        break;
                    case 'Failed':
                        $cg_order_status = 'payment_oxapay_failed_status_id';
                        break;
                    default:
                        $cg_order_status = NULL;
                }

                if (!is_null($cg_order_status)) {
                    $comment = json_encode($post['txs'], JSON_UNESCAPED_UNICODE);
                    $this->model_checkout_order->addHistory($order_id, $this->config->get($cg_order_status), $comment);
                }
            } else {
                $this->log->write('oxapay order with id '. $order_id . ' not found');
            }
            http_response_code(200);
            echo 'OK';
            $this->response->addHeader('OK');
        } else {
            $this->log->write('Invalid HMAC signature');
            http_response_code(400);
            echo 'Invalid HMAC signature';
            $this->response->addHeader('Invalid HMAC signature');
        }
    }

}
