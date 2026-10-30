<?php

$rosa_request_host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:18089');
$rosa_request_parts = parse_url('http://' . $rosa_request_host);
$rosa_request_hostname = strtolower((string) ($rosa_request_parts['host'] ?? ''));
$rosa_request_port = (int) ($rosa_request_parts['port'] ?? 80);
$rosa_request_is_private_ipv4 = filter_var($rosa_request_hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
	&& ! filter_var($rosa_request_hostname, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
$rosa_request_is_local = in_array($rosa_request_hostname, ['localhost', '127.0.0.1'], true)
	|| $rosa_request_is_private_ipv4;

if (! $rosa_request_is_local || $rosa_request_port !== 18089) {
	$rosa_request_host = 'localhost:18089';
} else {
	$rosa_request_host = $rosa_request_hostname . ':18089';
}

define('WP_HOME', 'http://' . $rosa_request_host);
define('WP_SITEURL', 'http://' . $rosa_request_host);
