<?php

require_once __DIR__ . '/data_result.php';
require_once __DIR__ . '/db.php';

class Query{
    private $db;
    private $d;
    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function query($query, $params = []) {
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $this->d = new DataResult($stmt);
        return $this->d;
    }

    public function fetch() {
        return $this->d->fetch();
    }
    public function fetchall() {
        return $this->d->fetchall();
    }

    public function rows() {
        return $this->d->rows();
    }
}
