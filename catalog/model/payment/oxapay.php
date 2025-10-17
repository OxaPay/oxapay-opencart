<?php

namespace Opencart\Catalog\Model\Extension\OxaPay\Payment;

use Opencart\System\Engine\Model;

class OxaPay extends Model
{
    protected function validateRequiredData($data, $extra = [])
    {
        $required = array_merge(['order_id', 'oxapay_invoice_id' ,'oxapay_payment_url'], $extra);
        $invalid = [];
        foreach ($required as $item) {
            if (!isset($data[$item]) || empty($data[$item])) {
                $invalid[] = $item;
            }
        }
        return $invalid;
    }

    public function addOrder($data)
    {
        $invalid = $this->validateRequiredData($data);
        if (count($invalid) === 0) {
                $query = "INSERT INTO `" . DB_PREFIX . "oxapay_order` 
                    SET `order_id` = '" . (int)$data['order_id'] . "',
                        `oxapay_invoice_id` = '" . $this->db->escape($data['oxapay_invoice_id']) . "',
                        `oxapay_payment_url` = '" . $this->db->escape($data['oxapay_payment_url']) . "'";
                try {
                    $keys = ['amount','currency', 'status'];
                    $queryArr = [];
                    foreach ($keys as $key) {
                        if (isset($data[$key])) {
                            $queryArr[] = "`$key`='" . $this->db->escape($data[$key]) . "'";
                        }
                    }
                    if (!empty($queryArr)) {
                        $query .= ', ' . implode(', ', $queryArr);
                    }

                    return $this->db->query($query);
                } catch (Exception $e) {
                    $this->log->write('oxapay::addOrder exception: ' . $e->getMessage());
                }
        } else {
            $this->log->write('oxapay::addOrder ' . implode(', ', $invalid) . ' fields are missing');
        }
        return false;
    }

    public function updateOrder($data)
    {
        try {
            $keys = ['status', 'txs' , 'amount' , 'currency'];
            $queryArr = [];
            foreach ($keys as $key) {
                if (isset($data[$key])) {
                    if ($key == 'txs'){
                        $value = json_encode($data[$key], JSON_UNESCAPED_UNICODE);
                        $queryArr[] = "`$key` = '" . $this->db->escape($value) . "'";
                    }
                    else{
                        $queryArr[] = "`$key`='" . $this->db->escape($data[$key]) . "'";
                    }
                }
            }
            if (!empty($queryArr)) {
                $query = "UPDATE `" . DB_PREFIX . "oxapay_order` SET ";
                $query .= implode(', ', $queryArr);
                $query .= " WHERE `order_id` = '" . (int)$data['order_id'] . "' AND `oxapay_invoice_id` = '" . $this->db->escape($data['oxapay_invoice_id']) . "'";
                return $this->db->query($query);
            }

        } catch (Exception $e) {
            $this->log->write('oxapay::updateOrder exception: ' . $e->getMessage());
        }
    }

    public function getOrder($order_id)
    {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "oxapay_order` WHERE `order_id` = '" . (int)$order_id . "' LIMIT 1");

        return $query->row;
    }

    public function getMethods($address)
    {
        $this->load->language('extension/oxapay/payment/oxapay');

        $option_data['oxapay'] = [
            'code' => 'oxapay.oxapay',
            'name' => $this->language->get('text_title')
        ];

        return [
            'code' => 'oxapay',
            'name' => $this->language->get('text_title'),
            'option' => $option_data,
            'sort_order' => $this->config->get('payment_oxapay_sort_order')
        ];
    }
}
