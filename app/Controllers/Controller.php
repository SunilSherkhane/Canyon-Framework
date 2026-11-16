<?php

namespace Canyon\Controllers;

/**
 * Canyon Application Base Controller
 *
 * Thin extension of the framework's Canyon\Core\Controller so an application
 * can override shared behaviour in one place. All framework helpers (view,
 * json, redirect, CSRF, session, input) are inherited.
 */
class Controller extends \Canyon\Core\Controller
{
}
