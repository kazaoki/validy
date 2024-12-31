<?php

// error_log(print_r($_POST, true));

// fetchされてきたら
if ('application/json' === @$_SERVER['CONTENT_TYPE']) {

  $formdata = json_decode(file_get_contents('php://input'), true);
  
  error_log('rule = ' . @$_GET['rule']);
  error_log(print_r($formdata, true));


  // json返す
  header('Content-Type: application/json');
  echo json_encode($formdata);
  exit;
}


class VD
{
  private $rule;

  public function __construct($rule)
  {
    $this->rule = $rule;
  }

  public function checked($value)
  {
    return ' checked';
  }
  public function selected($value)
  {
    return ' selected';
  }
}
