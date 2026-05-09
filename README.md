# PHP HTTP Client

轻量级 PHP HTTP 客户端，基于 cURL 封装，无第三方依赖，兼容 PHP 7.3+。

## 特性

- 支持 GET / POST / PUT / PATCH / DELETE
- JSON 请求/响应自动处理
- 表单提交、文件上传
- Bearer Token / Basic Auth
- 链式调用
- 自定义请求头、超时、cURL 选项
- 响应对象封装，状态判断便捷

## 安装

```bash
composer require your-vendor/php-http
```

## 快速开始

```php
<?php

use App\Http;

$http = new Http('https://api.example.com');

// GET 请求
$response = $http->get('/users', ['page' => 1]);

if ($response->isOk()) {
    $data = $response->json();
    print_r($data);
}

// POST JSON
$response = $http->post('/users', [
    'name' => '张三',
    'email' => 'zhangsan@example.com',
]);
```

## API

### 创建实例

```php
// 带基础URL
$http = new Http('https://api.example.com');

// 不带基础URL
$http = new Http();

// 静态工厂
$http = Http::create('https://api.example.com');
```

### 配置（链式调用）

```php
$http = Http::create('https://api.example.com')
    ->withToken('your-jwt-token')
    ->withHeaders(['X-Custom' => 'value'])
    ->withTimeout(30, 10);
```

| 方法 | 说明 |
|------|------|
| `withHeaders(array $headers)` | 设置默认请求头 |
| `withToken($token)` | 设置 Bearer Token |
| `withBasicAuth($user, $pass)` | 设置 Basic Auth |
| `withTimeout($timeout, $connectTimeout)` | 设置超时（秒） |
| `withoutVerifying()` | 关闭 SSL 验证 |
| `withCurlOptions(array $options)` | 设置额外 cURL 选项 |

### 请求方法

| 方法 | 说明 |
|------|------|
| `get($url, $query, $headers)` | GET 请求 |
| `post($url, $data, $headers)` | POST JSON |
| `postForm($url, $data, $headers)` | POST 表单 |
| `postMultipart($url, $data, $files, $headers)` | POST 文件上传 |
| `put($url, $data, $headers)` | PUT 请求 |
| `patch($url, $data, $headers)` | PATCH 请求 |
| `delete($url, $data, $headers)` | DELETE 请求 |
| `request($method, $url, $body, $headers)` | 通用请求 |

### 响应对象 `HttpResponse`

| 方法 | 说明 |
|------|------|
| `getStatusCode()` | HTTP 状态码 |
| `getBody()` | 原始响应体 |
| `json($assoc = true)` | 解析 JSON |
| `getHeaders()` | 所有响应头 |
| `getHeader($name, $default)` | 获取指定响应头（不区分大小写） |
| `isOk()` | 是否 2xx |
| `isRedirect()` | 是否 3xx |
| `isClientError()` | 是否 4xx |
| `isServerError()` | 是否 5xx |
| `hasError()` | 是否有错误 |
| `getError()` | 获取错误信息 |
| `toArray()` | 转为数组 |

## 使用示例

### GET 带查询参数

```php
$response = $http->get('/search', [
    'q' => 'php',
    'page' => 1,
    'limit' => 20,
]);
```

### POST JSON

```php
$response = $http->post('/articles', [
    'title' => '文章标题',
    'content' => '文章内容',
    'tags' => ['php', 'http'],
]);
```

### POST 表单

```php
$response = $http->postForm('/login', [
    'username' => 'admin',
    'password' => '123456',
]);
```

### 文件上传

```php
$response = $http->postMultipart('/upload', [
    'description' => '头像',
], [
    'avatar' => '/path/to/image.jpg',
]);
```

### 带认证

```php
$http = Http::create('https://api.example.com')
    ->withToken('eyJhbGciOiJIUzI1NiJ9...');

$response = $http->get('/me');
```

### 错误处理

```php
$response = $http->get('/api/data');

if ($response->hasError()) {
    if ($response->getError()) {
        // 网络层错误（连接失败、超时等）
        echo '网络错误: ' . $response->getError();
    } else {
        // HTTP 错误（4xx、5xx）
        echo 'HTTP错误: ' . $response->getStatusCode();
        echo $response->getBody();
    }
}
```

### 使用完整URL（忽略 baseUrl）

```php
$http = new Http('https://api.example.com');

// 这个会请求 https://other-api.com/data，忽略 baseUrl
$response = $http->get('https://other-api.com/data');
```

## 项目结构

```
├── src/
│   ├── Http.php           # HTTP 客户端
│   └── HttpResponse.php   # 响应对象
├── composer.json
├── .gitignore
├── LICENSE
└── README.md
```

## 环境要求

- PHP >= 7.3
- ext-curl
- ext-json

## License

MIT
