<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
//use Fideloper\Proxy\TrustProxies as Middleware;
use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * The app runs behind the platform's ingress (Northflank), which terminates
     * TLS and forwards the original scheme/host/client IP. Without trusting it,
     * Laravel generates http:// URLs and secure cookies break behind HTTPS.
     *
     * @var string|array
     */
    protected $proxies = '*';

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
 Request::HEADER_X_FORWARDED_FOR |
 Request::HEADER_X_FORWARDED_HOST |
 Request::HEADER_X_FORWARDED_PORT |
 Request::HEADER_X_FORWARDED_PROTO |
 Request::HEADER_X_FORWARDED_AWS_ELB;
}
