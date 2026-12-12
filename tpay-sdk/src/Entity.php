<?php

namespace Tpay\Api;

use Tpay\Api\Errors;

class Entity extends Resource implements ArrayableInterface
{
    protected $attributes = array();
 /**
     * Create method 
     *
     * @param array $attributes 
     * 
     */
    public function DataPostToRemoteURL($URL, $ArrayPostParameters, $HTTPRequestType = 'POST', $HTTPAuth = false, $HTTPAuthUsername = '', $HTTPAuthPassword = '', $ConnectTimeOutSeconds = 60, $ReturnHeaders = false)
    {
    $PostParameters = implode('&', $ArrayPostParameters);
    $CurlHandler    = curl_init();
    curl_setopt($CurlHandler, CURLOPT_URL, $URL);
    if ($HTTPRequestType == 'GET')
        {
        curl_setopt($CurlHandler, CURLOPT_HTTPGET, true);
        }
    elseif ($HTTPRequestType == 'PUT')
        {
        curl_setopt($CurlHandler, CURLOPT_PUT, true);
        }
    elseif ($HTTPRequestType == 'DELETE')
        {
        curl_setopt($CurlHandler, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
    else
        {
        curl_setopt($CurlHandler, CURLOPT_POST, true);
        curl_setopt($CurlHandler, CURLOPT_POSTFIELDS, $PostParameters);
        }
    curl_setopt($CurlHandler, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($CurlHandler, CURLOPT_CONNECTTIMEOUT, $ConnectTimeOutSeconds);
    curl_setopt($CurlHandler, CURLOPT_TIMEOUT, $ConnectTimeOutSeconds);
    curl_setopt($CurlHandler, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows; U; Windows NT 5.1; en-US; rv:1.9.0.3) Gecko/2008092417 Firefox/3.0.3');
    curl_setopt($CurlHandler, CURLOPT_SSL_VERIFYPEER, false);
    @curl_setopt($CurlHandler, CURLOPT_FOLLOWLOCATION, true);
    @curl_setopt($CurlHandler, CURLOPT_MAXREDIRS, 5);
    if ($ReturnHeaders == true)
        {
        curl_setopt($CurlHandler, CURLOPT_HEADER, true);
        }
    else
        {
        curl_setopt($CurlHandler, CURLOPT_HEADER, false);
        }
    if ($HTTPAuth == true)
        {
        curl_setopt($CurlHandler, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($CurlHandler, CURLOPT_USERPWD, $HTTPAuthUsername . ':' . $HTTPAuthPassword);
        }
    $RemoteContent = curl_exec($CurlHandler);
    if (curl_error($CurlHandler) != '')
        {
        return array(
            false,
            curl_error($CurlHandler)
        );
        }
    curl_close($CurlHandler);
    return array(
        true,
        $RemoteContent
    );
    }

    protected function create($attributes = null) 
    {
        $entityUrl = $this->getEntityUrl();
        
        return $this->request('POST', $entityUrl, $attributes);
    }

    protected function fetch($id)
    {
        $entityUrl = $this->getEntityUrl();

        $this->validateIdPresence($id);

        $relativeUrl = $entityUrl . $id;
       
        return $this->request('GET', $relativeUrl);
    }

    protected function validateIdPresence($id)
    {
        if ($id !== null)
        {
            return;
        }

        $path = explode('\\', get_class($this));
        $class = strtolower(array_pop($path));

        $message = 'The ' . $class . ' id provided is null';

        $code = Errors\ErrorCode::BAD_REQUEST_ERROR;

        throw new Errors\BadRequestError($message, $code, 500);
    }

    protected function all($options = array())
    {
        $entityUrl = $this->getEntityUrl();
        
        return $this->request('GET', $entityUrl, $options);
    }

    protected function getEntityUrl()
    {
        $fullClassName = get_class($this);
        $pos = strrpos($fullClassName, '\\');
        $className = substr($fullClassName, $pos + 1);
        $className = $this->snakeCase($className);
        return $className.'s/';
    }

    protected function snakeCase($input)
    {
        $delimiter = '_';
        $output = preg_replace('/\s+/u', '', ucwords($input));
        $output = preg_replace('/(.)(?=[A-Z])/u', '$1'.$delimiter, $output);
        $output = strtolower($output);
        return $output;
    }

    /**
     * Makes a HTTP request using Request class and assuming the API returns
     * formatted entity or collection result, wraps the returned JSON as entity
     * and returns.
     *
     * @param string $method
     * @param string $relativeUrl
     * @param array  $data
     * @param array  $additionHeader
     *
     * @return Entity
     */
    protected function request($method, $relativeUrl, $data = null)
    {
        $request = new Request();

        $response = $request->request($method, $relativeUrl, $data);

        if ((isset($response['entity'])) and ($response['entity'] == $this->getEntity()))
        {
            $this->fill($response);

            return $this;
        }
        else
        {
            return static::buildEntity($response);
        }
    }
    
    /**
     * Given the JSON response of an API call, wraps it to corresponding entity
     * class or a collection and returns the same.
     *
     * @param array $data
     *
     * @return Entity
     */
    protected static function buildEntity($data)
    {
        $entities = static::getDefinedEntitiesArray();

        if (isset($data['entity']))
        {
            if (in_array($data['entity'], $entities))
            {
                $class = static::getEntityClass($data['entity']);
                $entity = new $class;
            }
            else
            {
                $entity = new static;
            }
        }
        else
        {
            $entity = new static;
        }

        $entity->fill($data);

        return $entity;
    }

    protected static function getDefinedEntitiesArray()
    {
        return array(
            'payment',
            'order',
            'invoice',
            'customer',
            'payment_link',
            'qr_code',
            'refund',
        );
    }

    protected static function getEntityClass($name)
    {
        $parts = explode('_', (string) $name);
        $pascal = implode('', array_map('ucfirst', $parts));
        return __NAMESPACE__ . '\\' . $pascal;
    }

    protected function getEntity()
    {
        $class = get_class($this);
        $pos = strrpos($class, '\\');
        $entity = strtolower($pos === false ? $class : substr($class, $pos + 1));

        return $entity;
    }

    public function fill($data)
    {
        $attributes = array();
        
     if(is_array($data))
     {   
        foreach ($data as $key => $value)
        {
            if (is_array($value))
            {
                if  (static::isAssocArray($value) === false)
                {
                    $collection = array();
                    foreach ($value as $v)
                    {
                        if (is_array($v))
                        {
                            $entity = static::buildEntity($v);
                            array_push($collection, $entity);
                        }
                        else
                        {
                            array_push($collection, $v);
                        }
                    }
                    $value = $collection;
                }
                else
                {
                    $value = static::buildEntity($value);
                }
            }

            $attributes[$key] = $value;
        }
      }
        $this->attributes = $attributes;
    }

    public static function isAssocArray($arr)
    {
        return array_keys($arr) !== range(0, count($arr) - 1);
    }

    public function toArray()
    {
        return $this->convertToArray($this->attributes);
    }

    protected function convertToArray($attributes)
    {
        $array = $attributes;

        foreach ($attributes as $key => $value)
        {
            if (is_object($value))
            {
                $array[$key] = $value->toArray();
            }
            else if (is_array($value) and self::isAssocArray($value) == false)
            {
                $array[$key] = $this->convertToArray($value);
            }
        }

        return $array;
    }
}
