<?php
/**
 * NoCSRF, an anti-CSRF token generation/checking class.
 *
 * This class provides a simple way to protect forms against Cross-Site Request
 * Forgery attacks by generating and validating unique tokens.
 *
 * Copyright (c) 2011 Thibaut Despoulain <http://bkcore.com/blog/code/nocsrf-php-class.html>
 * Licensed under the MIT license <http://www.opensource.org/licenses/mit-license.php>
 *
 * @author Thibaut Despoulain <http://bkcore.com>
 * @version 1.0
 */
class NoCSRF
{
    /**
     * A flag to indicate whether to perform origin checks.
     *
     * @var bool
     */
    protected static $doOriginCheck = false;

    /**
     * Checks if the CSRF token from the request matches the one in the session.
     *
     * @param string $key The key used to store the token in the session and the request.
     * @param array $origin The source of the token (e.g., $_POST).
     * @param bool $throwException Whether to throw an exception on failure.
     * @param int|null $timespan The maximum age of the token in seconds.
     * @param bool $multiple Whether the token can be used multiple times.
     * @return bool True if the token is valid, false otherwise.
     * @throws Exception If the CSRF check fails and `$throwException` is true.
     */
    public static function check($key, $origin, $throwException = true, $timespan = null, $multiple = true)
    {
        if (!isset($_SESSION['csrf_' . $key])) {
            if ($throwException) {
                throw new Exception('Missing CSRF session token.');
            }
            return false;
        }

        if (!isset($origin[$key])) {
            if ($throwException) {
                throw new Exception('Missing CSRF form token.');
            }
            return false;
        }

        // Get the token from the session
        $hash = $_SESSION['csrf_' . $key];

        // Invalidate the token for one-time use
        if (!$multiple) {
            $_SESSION['csrf_' . $key] = null;
        }

        // Perform origin check if enabled
        if (self::$doOriginCheck && sha1($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']) != substr(base64_decode($hash), 10, 40)) {
            if ($throwException) {
                throw new Exception('Form origin does not match token origin.');
            }
            return false;
        }

        // Check if the session token matches the form token
        if ($origin[$key] != $hash) {
            if ($throwException) {
                throw new Exception('Invalid CSRF token.');
            }
            return false;
        }

        // Check for token expiration
        if ($timespan != null && is_int($timespan) && intval(substr(base64_decode($hash), 0, 10)) + $timespan < time()) {
            if ($throwException) {
                throw new Exception('CSRF token has expired.');
            }
            return false;
        }

        return true;
    }

    /**
     * Enables origin checking for CSRF protection.
     *
     * This adds an extra layer of security by checking the user's IP address and
     * user agent against the values stored in the token.
     *
     * @return void
     */
    public static function enableOriginCheck()
    {
        self::$doOriginCheck = true;
    }

    /**
     * Generates a new CSRF token.
     *
     * @param string $key The key under which the token will be stored in the session.
     * @return string The generated, base64-encoded token.
     */
    public static function generate($key)
    {
        $extra = self::$doOriginCheck ? sha1($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']) : '';
        // Generate a random token with a timestamp for expiration
        $token = base64_encode(time() . $extra . self::randomString(32));
        // Store the token in the session
        $_SESSION['csrf_' . $key] = '1' . $token;
        return $token;
    }

    /**
     * Generates a random string of a specified length.
     *
     * @param int $length The desired length of the random string.
     * @return string The randomly generated string.
     */
    protected static function randomString($length)
    {
        $seed = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijqlmnopqrtsuvwxyz0123456789';
        $max = strlen($seed) - 1;
        $string = '';
        for ($i = 0; $i < $length; ++$i) {
            $string .= $seed[intval(mt_rand(0.0, $max))];
        }
        return $string;
    }
}
