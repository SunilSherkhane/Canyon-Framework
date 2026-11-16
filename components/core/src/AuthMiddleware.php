<?php

namespace Canyon\Core;

/**
 * Canyon Framework - Authentication Middleware
 *
 * Terminates the request with a redirect to /login when no authenticated
 * session exists. Applied to route groups, e.g.
 *
 *   Router::group(['prefix' => 'admin', 'middleware' => ['auth']], function () { ... });
 *
 * The middleware is a first line of defence; controllers should still gate
 * on roles themselves.
 */
class AuthMiddleware
{
 /**
  * Handle the request.
  *
  * @param Request|null $request
  * @param \Closure $next
  * @return string
  */
 public function handle(?Request $request, \Closure $next): string
 {
  $userId = $_SESSION['canyon_user_id'] ?? 0;

  if ((int) $userId <= 0) {
   Security::logEvent('auth.required', [
    'uri' => $_SERVER['REQUEST_URI'] ?? '/',
   ], 'warning');

   $login = Security::sanitizeRedirectUrl('/login') ?? '/login';
   http_response_code(302);
   header('Location: ' . $login);
   exit;
  }

  return $next();
 }
}
