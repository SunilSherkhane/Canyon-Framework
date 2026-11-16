<?php

namespace Canyon\Core;

/**
 * Canyon Framework - Response
 *
 * Clean response object with chainable methods for JSON, views, redirects.
 */
class Response
{

  /** @var string Response content */
  protected string $content;

  /** @var int HTTP status code */
  protected int $statusCode;

  /** @var array Response headers */
  protected array $headers;

  /** @var string Content type */
  protected string $contentType;

  /** @var array Cookies to set */
  protected array $cookies = [];

  /**
   * Constructor.
   */
  public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
  {
    $this->content = $content;
    $this->statusCode = $statusCode;
    $this->headers = $headers;
    $this->contentType = $headers['Content-Type'] ?? 'text/html; charset=UTF-8';
  }

  // -----------------------------------------------------------------------
  // Factory Methods
  // -----------------------------------------------------------------------

  public static function make(string $content = '', int $statusCode = 200, array $headers = []): self
  {
    return new self($content, $statusCode, $headers);
  }

  public static function json(array $data, int $statusCode = 200, array $headers = []): self
  {
    $headers['Content-Type'] = 'application/json; charset=utf-8';
    $content = json_encode(
      $data,
      JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($content === false) {
      // Fail closed: never emit a malformed JSON payload. Render the
      // encoder error as a 500 response instead of a half-serialised body.
      $headers['Content-Type'] = 'application/json; charset=utf-8';
      return new self(json_last_error_msg(), 500, $headers);
    }

    return new self($content, $statusCode, $headers);
  }

  public static function view(string $view, array $data = [], int $statusCode = 200, array $headers = []): self
  {
    // View::render() echoes and returns void; View::make() returns the
    // rendered output as a string, so this call never triggers a
    // TypeError (the old code passed a void() result into a string).
    $content = View::make($view, $data, true);
    $headers['Content-Type'] = 'text/html; charset=utf-8';
    return new self($content, $statusCode, $headers);
  }

  public static function redirect(string $url, int $statusCode = 302, array $headers = []): self
  {
    // Security: delegate to the central redirect sanitiser which rejects
    // protocol-relative URLs, absolute URLs to external domains, and
    // anything carrying a scheme or host.
    $sanitized = \Canyon\Core\Security::sanitizeRedirectUrl($url);
    $headers['Location'] = $sanitized ?? '/';
    return new self('', $statusCode, $headers);
  }

  public static function back(int $statusCode = 302): self
  {
    $referer = $_SERVER['HTTP_REFERER'] ?? '/';

    // Security: Validate referer to prevent open redirect
    // Only allow relative URLs or URLs to the same domain
    if (str_starts_with($referer, '//') || str_starts_with($referer, 'http://') || str_starts_with($referer, 'https://')) {
      // Check if it's the same origin
      $siteUrl = defined('CANYON_SITE_URL') ? CANYON_SITE_URL : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
      $siteUrl = rtrim($siteUrl, '/');
      if (!str_starts_with($referer, $siteUrl)) {
        $referer = '/';
      }
    }

    return self::redirect($referer, $statusCode);
  }

  public static function download(string $filePath, ?string $filename = null, array $headers = []): self
  {
    // Security: Prevent directory traversal and limit download size
    $realPath = realpath($filePath);
    if ($realPath === false || !file_exists($realPath)) {
      return self::json(['error' => 'File not found'], 404);
    }

    // Reject sibling-prefix reads: the file must be strictly inside the
    // application base path (e.g. /var/www/app/file.txt is allowed, but
    // /var/www/appx/file.txt or /var/www/app/../../etc/passwd must not be).
    $basePath = realpath(CANYON_BASE_PATH);
    if ($basePath !== false && !self::isWithinBase($realPath, $basePath)) {
      return self::json(['error' => 'Access denied'], 403);
    }

    $fileSize = filesize($realPath);
    if ($fileSize > 100 * 1024 * 1024) { // 100MB limit
      return self::json(['error' => 'File too large'], 413);
    }

    $filename = $filename !== null ? preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) : basename($realPath);
    $mimeType = mime_content_type($realPath);
    if ($mimeType === false) {
      $mimeType = 'application/octet-stream';
    }

    $headers['Content-Type'] = $mimeType;
    $headers['Content-Disposition'] = 'attachment; filename="' . $filename . '"';
    $headers['Cache-Control'] = 'no-cache, must-revalidate';
    $headers['Content-Length'] = (string) $fileSize;

    // Stream large files instead of loading into memory
    if ($fileSize > 2 * 1024 * 1024) {
      // Emit the headers and stream the body directly through the output
      // layer (fpassthru writes through without buffering the whole file),
      // so a >2MB download no longer arrives as an empty body.
      foreach ($headers as $name => $value) {
        header("$name: $value");
      }

      $stream = @fopen($realPath, 'rb');
      if ($stream === false) {
        return self::json(['error' => 'File unavailable'], 500);
      }

      if (fpassthru($stream) === false) {
        // Stream error; the file was delivered up to this point.
      }
      fclose($stream);

      return new self('', 200, $headers);
    }

    return new self(file_get_contents($realPath), 200, $headers);
  }

  public static function file(string $filePath, ?string $filename = null, array $headers = []): self
  {
    // Security: Prevent directory traversal
    $realPath = realpath($filePath);
    if ($realPath === false || !file_exists($realPath)) {
      return self::json(['error' => 'File not found'], 404);
    }

    // Reject sibling-prefix reads: the file must be strictly inside the
    // application base path.
    $basePath = realpath(CANYON_BASE_PATH);
    if ($basePath !== false && !self::isWithinBase($realPath, $basePath)) {
      return self::json(['error' => 'Access denied'], 403);
    }

    $filename = $filename !== null ? preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) : basename($realPath);
    $mimeType = mime_content_type($realPath);
    if ($mimeType === false) {
      $mimeType = 'application/octet-stream';
    }

    $headers['Content-Type'] = $mimeType;
    $headers['Content-Disposition'] = 'inline; filename="' . $filename . '"';
    $headers['Content-Length'] = (string) filesize($realPath);

    // Stream the file instead of file_get_contents(): large files can no
    // longer be loaded into PHP memory (memory DoS), and the method now
    // returns an empty-body Response whose headers are already set.
    $stream = @fopen($realPath, 'rb');
    if ($stream === false) {
      return self::json(['error' => 'File unavailable'], 500);
    }

    if (fpassthru($stream) === false) {
      // Stream error; the file was delivered up to this point.
    }
    fclose($stream);

    return new self('', 200, $headers);
  }

  public static function noContent(): self
  {
    return new self('', 204);
  }

  public static function error(int $statusCode, string $message = ''): self
  {
    $defaultMessages = [
      400 => 'Bad Request',
      401 => 'Unauthorized',
      403 => 'Forbidden',
      404 => 'Not Found',
      405 => 'Method Not Allowed',
      409 => 'Conflict',
      422 => 'Unprocessable Entity',
      429 => 'Too Many Requests',
      500 => 'Internal Server Error',
      502 => 'Bad Gateway',
      503 => 'Service Unavailable',
    ];

    $message = $message ?: ($defaultMessages[$statusCode] ?? 'Error');

    return self::json([
      'error' => [
        'code' => $statusCode,
        'message' => $message,
      ],
    ], $statusCode);
  }

  // -----------------------------------------------------------------------
  // Chainable Methods
  // -----------------------------------------------------------------------

  public function header(string $name, string $value): self
  {
    $this->headers[$name] = $value;
    return $this;
  }

  public function withHeaders(array $headers): self
  {
    $this->headers = array_merge($this->headers, $headers);
    return $this;
  }

  public function cookie(string $name, string $value, int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httpOnly = true, string $sameSite = 'Lax'): self
  {
    $this->cookies[] = compact('name', 'value', 'expires', 'path', 'domain', 'secure', 'httpOnly', 'sameSite');
    return $this;
  }

  public function withoutCookie(string $name, string $path = '/', string $domain = ''): self
  {
    return $this->cookie($name, '', time() - 3600, $path, $domain);
  }

  public function status(int $code): self
  {
    $this->statusCode = $code;
    return $this;
  }

  /**
   * Flash a session value that persists for the next request.
   * Useful for "success" messages after a redirect.
   */
  public function with(string $key, mixed $value): self
  {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      session_start();
    }
    $_SESSION['_flash_' . $key] = $value;
    return $this;
  }

  public function setContent(string $content): self
  {
    $this->content = $content;
    return $this;
  }

  // -----------------------------------------------------------------------
  // Getters
  // -----------------------------------------------------------------------

  public function getContent(): string
  {
    return $this->content;
  }

  public function getStatusCode(): int
  {
    return $this->statusCode;
  }

  public function getHeaders(): array
  {
    return $this->headers;
  }

  public function getCookies(): array
  {
    return $this->cookies;
  }

  // -----------------------------------------------------------------------
  // Send
  // -----------------------------------------------------------------------

  /**
   * Send the response to the client.
   */
  public function send(): void
  {
    // Send status code
    http_response_code($this->statusCode);

    // Send headers
    foreach ($this->headers as $name => $value) {
      if ($name === 'Content-Type') {
        header("Content-Type: $value");
      } else {
        header("$name: $value");
      }
    }

    // Send cookies
    foreach ($this->cookies as $cookie) {
      setcookie(
        $cookie['name'],
        $cookie['value'],
        [
          'expires' => $cookie['expires'],
          'path' => $cookie['path'],
          'domain' => $cookie['domain'],
          'secure' => $cookie['secure'],
          'httponly' => $cookie['httpOnly'],
          'samesite' => $cookie['sameSite'],
        ]
      );
    }

    // Send content
    echo $this->content;
  }

  // -----------------------------------------------------------------------
  // Internal Helpers
  // -----------------------------------------------------------------------

  /**
   * Strict containment check: $path must live inside $base.
   *
   * The old code used str_starts_with($realPath, $basePath), which is a
   * prefix test and lets sibling directories through
   * (e.g. /app/basex matches /app/base).  The boundary test below
   * requires the path to equal the base, or to be a descendant
   * (/$base/...).
   */
  private static function isWithinBase(string $path, string $base): bool
  {
    return $path === $base || str_starts_with($path . '/', $base . '/');
  }

}
