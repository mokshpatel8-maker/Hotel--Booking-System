<?php
if (!defined('PASSWORD_BCRYPT')) {
    define('PASSWORD_BCRYPT', 1);
}
if (!defined('PASSWORD_DEFAULT')) {
    define('PASSWORD_DEFAULT', 1);
}

if (!function_exists('password_hash')) {
    function password_hash($password, $algo = PASSWORD_DEFAULT, array $options = array()) {
        $cost = isset($options['cost']) ? (int) $options['cost'] : 10;
        if ($cost < 4 || $cost > 31) {
            $cost = 10;
        }

        $chars = './ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $salt = '';
        for ($i = 0; $i < 22; $i++) {
            $salt .= $chars[mt_rand(0, 63)];
        }

        return crypt($password, sprintf('$2y$%02d$%s$', $cost, $salt));
    }
}

if (!function_exists('password_verify')) {
    function password_verify($password, $hash) {
        if ($password === '' || $hash === '' || $password === null || $hash === null) {
            return false;
        }

        // Try crypt match (bcrypt $2y$, $2a$, etc.)
        if (strpos($hash, '$2y$') === 0 || strpos($hash, '$2a$') === 0 || strpos($hash, '$1$') === 0) {
            if (crypt($password, $hash) === $hash) {
                return true;
            }
        }

        // Support md5, sha1, or plain text fallback (for test data or manual DB inputs)
        if ($hash === md5($password) || $hash === sha1($password) || $hash === $password) {
            return true;
        }

        // Final attempt with crypt
        return crypt($password, $hash) === $hash;
    }
}
