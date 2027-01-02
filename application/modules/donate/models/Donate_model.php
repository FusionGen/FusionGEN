<?php

class Donate_model extends CI_Model
{
    public function getDonationLog($type = 'paypal')
    {
        switch ($type)
        {
            case 'paypal':
                // Subquery to get MAX(id) grouped by payment_id
                $subquery = $this->db->select('MAX(id)')
                                     ->from('paypal_logs')
                                     ->group_by('payment_id')
                                     ->get_compiled_select();

                // Main query retrieving rows matching those IDs
                $query = $this->db->select('*')
                                  ->from('paypal_logs')
                                  ->where("id IN ($subquery)", NULL, FALSE) // FALSE stops CI from protecting identifiers in the subquery string
                                  ->order_by('status', 'DESC')
                                  ->order_by('id', 'DESC')
                                  ->limit(10)
                                  ->get();
                break;
        }

        if ($query && $query->num_rows() > 0) {
            return $query->result_array();
        } else {
            return false;
        }
    }

    public function giveDp($user, $dp)
    {
        $this->db->query("UPDATE account_data SET dp = COALESCE(dp, 0) + ? WHERE id=?", [$dp, $user]);
    }

    public function findByEmail($type, $string)
    {
        $query = $this->db->query("SELECT * FROM " . $type . "_logs WHERE `payer_email` LIKE ?", ["%" . $string . "%"]);

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row;
        } else {
            return false;
        }
    }

    public function findByTxn($type, $string)
    {
        if ($type == "paypal") {
            $query = $this->db->query("SELECT * FROM " . $type . "_logs WHERE `payment_id` LIKE ?", ["%" . $string . "%"]);
        }

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row;
        } else {
            return false;
        }
    }

    public function findById($type, $string)
    {
        $query = $this->db->query("SELECT * FROM " . $type . "_logs WHERE `user_id` = ?", [$string]);

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row;
        } else {
            return false;
        }
    }

    public function getPayPalLog($id)
    {
        $query = $this->db->query("SELECT * FROM paypal_logs WHERE id=?", [$id]);

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row[0];
        } else {
            return false;
        }
    }

    public function getPayPalLogByPaymentId($payment_id)
    {
        $query = $this->db->query("SELECT * FROM paypal_logs WHERE payment_id=?", [$payment_id]);

        return $query && $query->num_rows() === 1 ? $query->row_array() : false;
    }

    public function findByMessageId($type, $string)
    {
        $query = $this->db->query("SELECT * FROM " . $type . "_logs WHERE `message_id`=?", [$string]);

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row;
        } else {
            return false;
        }
    }

    public function findByNumber($type, $string)
    {
        $query = $this->db->query("SELECT * FROM " . $type . "_logs WHERE `sender`=?", [$string]);

        if ($query->num_rows())
        {
            $row = $query->result_array();

            return $row;
        } else {
            return false;
        }
    }

    /**
     * Claim the recorded order before either credit. The ACP uses the same
     * conditional update so a manual and an automatic completion cannot race.
     */
    public function creditPayPal(array $log, array $receipt = []): bool
    {
        $userId = (int) $log['user_id'];
        $points = filter_var($log['points'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId <= 0 || !$points || !is_numeric($log['total']) || $log['total'] <= 0
            || !in_array((string) $log['status'], ['0', '3'], true)) {
            return false;
        }

        if (!$this->db->trans_begin()) {
            throw new RuntimeException('Cannot start donation transaction.');
        }

        try {
            $updated = $this->db->where([
                'id' => $log['id'],
                'payment_id' => $log['payment_id'],
                'user_id' => $userId,
                'status' => $log['status'],
                'total' => $log['total'],
                'currency' => $log['currency'],
                'points' => $log['points'],
            ])->update('paypal_logs', ['status' => 1] + $receipt);
            if (!$updated || $this->db->affected_rows() !== 1) {
                $this->db->trans_rollback();
                return false;
            }

            $this->giveDp($userId, $points);
            if ($this->db->affected_rows() !== 1) {
                throw new RuntimeException('Donation account not credited.');
            }
            $this->updateMonthlyIncome($log['total']);
            if (!$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Donation transaction failed.');
            }
            return true;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
    }

    /**
     * Update the monthly income log
     *
     * @param Int $payment_amount
     */
    public function updateMonthlyIncome($payment_amount)
    {
        $query = $this->db->query("SELECT COUNT(*) AS `total` FROM monthly_income WHERE month=?", [date("Y-m")]);

        $row = $query->result_array();

        if ($row[0]['total'])
        {
            $this->db->query("UPDATE monthly_income SET amount = amount + " . floor($payment_amount) . " WHERE month=?", [date("Y-m")]);
        } else {
            $this->db->query("INSERT INTO monthly_income(month, amount) VALUES(?, ?)", [date("Y-m"), floor($payment_amount)]);
        }
    }

    public function getAllValues()
    {
		$query = $this->db->get('paypal_donate');
		
		if ($query->num_rows() > 0)
        {
			return $query->result_array();
		}
		
		return false;
	}

    public function addValue($price, $points)
    {
        $data = [
            'price' => $price,
            'points' => $points
        ];

        $query = $this->db->insert('paypal_donate', $data);
        
        if ($query)
        {
			return true;
		}
		
		return false;
    }

    public function updateValue($id, $price, $points)
    {
        $data = [
            'price' => $price,
            'points' => $points
        ];

        $this->db->where('id', $id);
        $query = $this->db->update('paypal_donate', $data);
        
        if ($query)
        {
			return true;
		}
		
		return false;
    }

    public function deleteValue($id)
    {
        $this->db->where('id', $id);
        $this->db->delete('paypal_donate');
    }

    public function getLogs($offset = 0, $limit = 0)
    {
        $this->db->select('*');
        $this->db->order_by('create_time', 'DESC');
        if ($limit > 0 && $offset == 0)
        {
            $this->db->limit($limit);
        }

        if ($limit > 0 && $offset > 0)
        {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get('paypal_logs');

        if ($query->num_rows() > 0)
        {
            return $query->result_array();
        } else {
            return null;
        }
    }

    public function getLogCount()
    {
        $this->db->select("COUNT(id) 'count'");
        $query = $this->db->get('paypal_logs');

        if ($query->num_rows() > 0)
        {
            $result = $query->result_array();
            return $result[0]['count'];
        }
    }
}
