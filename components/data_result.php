<?php

class DataResult{
    private $fetch;

    public function __construct($d) {
        $this->fetch = $d;
    }

    public function rows() {
        return $this->fetch->rowCount();
    }

    public function fetchall() {
        return $this->fetch->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetch() {
        return $this->fetch->fetch(PDO::FETCH_ASSOC);
    }
}
?>