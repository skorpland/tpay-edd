<?php

namespace Tpay\Api;

use Requests;

class Payment extends Entity
{
    /**
     * @param $id Payment id
     */
    
    public function fetch($id)
    {
        $relativeUrl = $this->getEntityUrl() . $this->id.'/fetch';
        $attributes=array('id'=>$id);
        return   $this->DataPostToRemoteURL($relativeUrl, $attributes);
   
    }
       /**
     * @param $id Payment id
     */
    public function capture($attributes = array())
    {
        $relativeUrl = $this->getEntityUrl() . $this->id . '/fetch';
        $attributes=array();
        return   $this->DataPostToRemoteURL($relativeUrl, $attributes);
  
    }
 
    public function fetchPaymentMethods()
    {
        $relativeUrl = 'methods';

        return $this->request('GET', $relativeUrl);
    }
}
