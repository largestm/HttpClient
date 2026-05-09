<?php

namespace App;

/**
 * HTTP 请求客户端
 * 基于 cURL 封装，支持 GET/POST/PUT/PATCH/DELETE，兼容 PHP 7.3+
 */
class Http
{
    /** @var string 基础URL */
    private $baseUrl;

    /** @var array 默认请求头 */
    private $headers = [];

    /** @var int 超时时间（秒） */
    private $timeout = 30;

    /** @var int 连接超时（秒） */
    private $connectTimeout = 10;

    /** @var bool 是否验证SSL */
    private $verifySsl = true;

    /** @var array cURL 额外选项 */
    private $curlOptions = [];

    /**
     * @param string $baseUrl 基础URL（可选）
     */
    public function __construct($baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * 设置默认请求头
     *
     * @param array $headers
     * @return $this
     */
    public function withHeaders(array $headers)
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    /**
     * 设置 Bearer Token
     *
     * @param string $token
     * @return $this
     */
    public function withToken($token)
    {
        $this->headers['Authorization'] = 'Bearer ' . $token;
        return $this;
    }

    /**
     * 设置 Basic Auth
     *
     * @param string $username
     * @param string $password
     * @return $this
     */
    public function withBasicAuth($username, $password)
    {
        $this->headers['Authorization'] = 'Basic ' . base64_encode($username . ':' . $password);
        return $this;
    }

    /**
     * 设置超时
     *
     * @param int $timeout        请求超时（秒）
     * @param int $connectTimeout 连接超时（秒）
     * @return $this
     */
    public function withTimeout($timeout, $connectTimeout = 10)
    {
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
        return $this;
    }

    /**
     * 关闭 SSL 验证
     *
     * @return $this
     */
    public function withoutVerifying()
    {
        $this->verifySsl = false;
        return $this;
    }

    /**
     * 设置额外 cURL 选项
     *
     * @param array $options
     * @return $this
     */
    public function withCurlOptions(array $options)
    {
        $this->curlOptions = $options + $this->curlOptions;
        return $this;
    }

    /**
     * GET 请求
     *
     * @param string $url   请求路径或完整URL
     * @param array  $query 查询参数
     * @param array  $headers 额外请求头
     * @return HttpResponse
     */
    public function get($url, array $query = [], array $headers = [])
    {
        if (!empty($query)) {
            $separator = strpos($url, '?') === false ? '?' : '&';
            $url .= $separator . http_build_query($query);
        }

        return $this->request('GET', $url, null, $headers);
    }

    /**
     * POST 请求（JSON）
     *
     * @param string     $url
     * @param array|null $data
     * @param array      $headers
     * @return HttpResponse
     */
    public function post($url, $data = null, array $headers = [])
    {
        return $this->request('POST', $url, $data, $headers);
    }

    /**
     * POST 表单请求
     *
     * @param string $url
     * @param array  $data
     * @param array  $headers
     * @return HttpResponse
     */
    public function postForm($url, array $data, array $headers = [])
    {
        $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        return $this->request('POST', $url, http_build_query($data), $headers);
    }

    /**
     * POST 上传文件
     *
     * @param string $url
     * @param array  $data   表单字段
     * @param array  $files  文件字段 ['field' => '/path/to/file'] 或 ['field' => CURLFile]
     * @param array  $headers
     * @return HttpResponse
     */
    public function postMultipart($url, array $data = [], array $files = [], array $headers = [])
    {
        $postData = $data;

        foreach ($files as $field => $file) {
            if (is_string($file)) {
                if (!file_exists($file)) {
                    return new HttpResponse(0, [], '', '文件不存在: ' . $file);
                }
                $postData[$field] = new \CURLFile($file);
            } else {
                $postData[$field] = $file;
            }
        }

        $headers['Content-Type'] = 'multipart/form-data';
        return $this->request('POST', $url, $postData, $headers);
    }

    /**
     * PUT 请求
     *
     * @param string     $url
     * @param array|null $data
     * @param array      $headers
     * @return HttpResponse
     */
    public function put($url, $data = null, array $headers = [])
    {
        return $this->request('PUT', $url, $data, $headers);
    }

    /**
     * PATCH 请求
     *
     * @param string     $url
     * @param array|null $data
     * @param array      $headers
     * @return HttpResponse
     */
    public function patch($url, $data = null, array $headers = [])
    {
        return $this->request('PATCH', $url, $data, $headers);
    }

    /**
     * DELETE 请求
     *
     * @param string     $url
     * @param array|null $data
     * @param array      $headers
     * @return HttpResponse
     */
    public function delete($url, $data = null, array $headers = [])
    {
        return $this->request('DELETE', $url, $data, $headers);
    }

    /**
     * 发送请求
     *
     * @param string $method
     * @param string $url
     * @param mixed  $body
     * @param array  $headers
     * @return HttpResponse
     */
    public function request($method, $url, $body = null, array $headers = [])
    {
        // 拼接完整URL
        $fullUrl = $this->buildUrl($url);

        // 合并请求头
        $mergedHeaders = array_merge($this->headers, $headers);

        // 处理请求体
        $rawBody = null;
        if ($body !== null) {
            if (is_array($body)) {
                // 如果是 multipart 数据（包含 CURLFile），直接传数组
                $hasCurlFile = false;
                foreach ($body as $v) {
                    if ($v instanceof \CURLFile) {
                        $hasCurlFile = true;
                        break;
                    }
                }

                if ($hasCurlFile) {
                    $rawBody = $body;
                } else {
                    // 默认 JSON 编码
                    if (!isset($mergedHeaders['Content-Type'])) {
                        $mergedHeaders['Content-Type'] = 'application/json';
                    }
                    $rawBody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            } else {
                $rawBody = $body;
            }
        }

        // 格式化请求头为 cURL 格式
        $curlHeaders = [];
        foreach ($mergedHeaders as $name => $value) {
            $curlHeaders[] = $name . ': ' . $value;
        }

        // 初始化 cURL
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $fullUrl,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $curlHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
        ]);

        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        // 应用额外 cURL 选项
        if (!empty($this->curlOptions)) {
            curl_setopt_array($ch, $this->curlOptions);
        }

        // 执行请求
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        curl_close($ch);

        // 请求失败
        if ($response === false) {
            return new HttpResponse(0, [], '', "cURL错误[$errno]: $error");
        }

        // 分离响应头和响应体
        $responseHeaders = substr($response, 0, $headerSize);
        $responseBody = substr($response, $headerSize);

        // 解析响应头
        $parsedHeaders = $this->parseHeaders($responseHeaders);

        return new HttpResponse($statusCode, $parsedHeaders, $responseBody);
    }

    /**
     * 构建完整URL
     *
     * @param string $url
     * @return string
     */
    private function buildUrl($url)
    {
        // 如果已经是完整URL，直接返回
        if (preg_match('/^https?:\/\//', $url)) {
            return $url;
        }

        return $this->baseUrl . '/' . ltrim($url, '/');
    }

    /**
     * 解析响应头
     *
     * @param string $headerString
     * @return array
     */
    private function parseHeaders($headerString)
    {
        $headers = [];
        $lines = explode("\r\n", trim($headerString));

        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                list($name, $value) = explode(':', $line, 2);
                $headers[trim($name)] = trim($value);
            }
        }

        return $headers;
    }

    /**
     * 创建新实例（静态工厂）
     *
     * @param string $baseUrl
     * @return static
     */
    public static function create($baseUrl = '')
    {
        return new static($baseUrl);
    }
}
