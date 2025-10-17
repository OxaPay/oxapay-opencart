<?php

namespace Opencart\Admin\Model\Extension\OxaPay\Payment;

use Opencart\System\Engine\Model;

class OxaPay extends Model
{
    public function install()
    {
        try {
            $result = $this->db->query("
      CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "oxapay_order` (
        `oxapay_order_id` INT(11) NOT NULL AUTO_INCREMENT,
        `order_id` INT(11) NOT NULL,
        `oxapay_invoice_id` VARCHAR(40),
        `oxapay_payment_url` VARCHAR(120) DEFAULT '',
        `amount` VARCHAR(40) DEFAULT '',
        `currency` VARCHAR(10) DEFAULT '',
        `status` VARCHAR(10) DEFAULT 'new',
        `txs` TEXT DEFAULT NULL,
        PRIMARY KEY (`oxapay_order_id`)
      ) ENGINE=MyISAM DEFAULT COLLATE=utf8_general_ci;
    ");
        } catch (Exception $exception) {
            $this->log->write('OxaPay plugin install table failed: ' . $exception->getMessage());
        }

        $this->load->model('setting/setting');

        $defaults = array();

        $defaults['payment_oxapay_receive_currencies'] = '';
        $defaults['payment_oxapay_order_status_id'] = 1;
        $defaults['payment_oxapay_confirming_status_id'] = 1;
        $defaults['payment_oxapay_paid_status_id'] = 5;
        $defaults['payment_oxapay_expired_status_id'] = 14;
        $defaults['payment_oxapay_canceled_status_id'] = 7;
        $defaults['payment_oxapay_sort_order'] = 1;

        $this->model_setting_setting->editSetting('payment_oxapay', $defaults);
    }

    public function uninstall()
    {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "oxapay_order`;");
    }
}
