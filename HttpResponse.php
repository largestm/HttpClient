<?php

namespace App;

/**
 * HTTP 响应对象
 */
class HttpResponse
{
    /** @var int HTTP 状态码 */
    private $statusCode;

    /** @var array 响应头 */
    private $headers;

    /** @var string 响应体 */
    private $body;

    /** @var string|null 错误信息 */
    private $error;

    /**
     * @param int         $statusCode
     * @param array       $headers
     * @param string      $body
     * @param string|null $error
     */
    public function __construct($statusCode, array $headers, $body, $error = null)
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;
        $this->error = $error;
    }

    /**
     * 获取状态码
     *
     * @return int
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }

    /**
     * 获取响应体
     *
     * @return string
     */
    public function getBody()
    {
        return $this->body;
    }

    /**
     * 获取响应体并解析为 JSON
     *
     * @param bool $assoc 是否返回关联数组
     * @return array|object|null
     */
    public function json($assoc = true)
    {
        $data = json_decode($this->body, $assoc);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return $data;
    }

    /**
     * 获取所有响应头
     *
     * @return array
     */
    public function getHeaders()
    {
        return $this->headers;
    }

    /**
     * 获取指定响应头
     *
     * @param string      $name
     * @param string|null $default
     * @return string|null
     */
    public function getHeader($name, $default = null)
    {
        // 不区分大小写查找
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return $default;
    }

    /**
     * 请求是否成功 (2xx)
     *
     * @return bool
     */
    public function isOk()
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * 是否为重定向 (3xx)
     *
     * @return bool
     */
    public function isRedirect()
    {
        return $this->statusCode >= 300 && $this->statusCode < 400;
    }

    /**
     * 是否为客户端错误 (4xx)
     *
     * @return bool
     */
    public function isClientError()
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }

    /**
     * 是否为服务端错误 (5xx)
     *
     * @return bool
     */
    public function isServerError()
    {
        return $this->statusCode >= 500 && $this->statusCode < 600;
    }

    /**
     * 是否有错误（网络错误或HTTP错误）
     *
     * @return bool
     */
    public function hasError()
    {
        return $this->error !== null || $this->statusCode >= 400;
    }

    /**
     * 获取错误信息
     *
     * @return string|null
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * 转为数组
     *
     * @return array
     */
    public function toArray()
    {
        return [
            'status_code' => $this->statusCode,
            'headers' => $this->headers,
            'body' => $this->body,
            'error' => $this->error,
        ];
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return $this->body;
    }
}
