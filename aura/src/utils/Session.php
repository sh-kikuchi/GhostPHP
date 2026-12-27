<?php
namespace ghostphp\aura\utils;

/**
 * Class Session
 *
 * Starts the PHP session and manages its expiry, ID regeneration,
 * old input values and CSRF tokens.
 */
class Session {
    /**
     * @var bool Whether the session has been started.
     */
    protected static $sessionStarted = false;

    /**
     * @var bool Whether the session ID has been regenerated.
     */
    protected static $sessionIdRegenerated = false;

    /**
     * Session constructor.
     *
     * Starts the session if needed. If it has expired, clears it and
     * regenerates the session ID, then extends the expiry time.
     */
    public function __construct(){
        // check session status
        $this->isSessionStarted();

        // Check the expiry before extending it; the reverse order would never expire
        if ($this->isSessionExpired()) {
            $this->clear();
            $this->regenerateId();
        }

        // extend the expiry time
        $this->setSessionExpiry();
    }

    /**
     * Clears all session data.
     *
     * @return void
     */
    public function clear(){
      $_SESSION = [];
    }

    /**
     * Check Session Status.
     */
    private function isSessionStarted() {
      self::start();
    }

    /**
     * Start the session with hardened cookie settings, if it is not started yet.
     *
     * - HttpOnly: JavaScript cannot read the session cookie (limits XSS damage)
     * - SameSite=Lax: the cookie is not sent with cross-site POSTs (limits CSRF)
     * - Secure: on HTTPS, the cookie is never sent over plain HTTP
     * - use_strict_mode: IDs the server never issued are rejected (prevents session fixation)
     *
     * Use this instead of calling session_start() directly.
     *
     * @return void
     */
    public static function start(): void {
      if (session_status() !== PHP_SESSION_NONE) {
        return;
      }

      // Settings can only change before any output; otherwise start with the php.ini values
      if (!headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
          'lifetime' => 0,
          'path'     => '/',
          'secure'   => self::isHttps(),
          'httponly' => true,
          'samesite' => 'Lax',
        ]);
      }

      session_start();
    }

    /**
     * Whether the current request came over HTTPS.
     *
     * @return bool
     */
    private static function isHttps(): bool {
      $https = $_SERVER['HTTPS'] ?? '';

      return ($https !== '' && strtolower($https) !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /**
     * Regenerates the session ID.
     */
    public function regenerateId() {
      session_regenerate_id(true);
    }

    /**
     * When returning to the screen on a validation error,
     * the value that was entered is also returned.
     *
     * Passwords, CSRF tokens and uploaded files are never kept: they would
     * otherwise sit in the session and be written back into the form.
     *
     * @param array $oldPostValue
     * @return void
     */
    public function oldPostValue(array $oldPostValue){
      foreach($oldPostValue as $key => $value){
          if (self::isSensitiveKey((string)$key)) {
              continue;
          }
          $_SESSION['old'][$key] = $value;
      }
    }

    /**
     * Whether an input key must not be stored as an old value.
     *
     * e.g. 'password', 'password_conf', 'new_password', 'csrf_token', '_files'
     *
     * @param string $key
     * @return bool
     */
    private static function isSensitiveKey(string $key): bool {
      return $key === 'csrf_token'
        || $key === '_files'
        || str_contains(strtolower($key), 'password');
    }

    /**
     * Generates a CSRF token and stores it in the session.
     *
     * Stored as the 'default' form of Controller::setToken(), so it no longer
     * overwrites the per-form tokens.
     *
     * @deprecated Use Controller::setToken() or csrf_token(). This method will be removed in v5.0.
     * @return string The generated CSRF token.
     */
    public function setToken() :string {
      $csrf_token = bin2hex(random_bytes(32));
      $_SESSION['csrf_token']['default'] = $csrf_token;

      return $csrf_token;
    }

    /**
     * Sets the session expiration time.
     */
    private function setSessionExpiry() {
      // False if the session has not started.
      if (!isset($_SESSION)) {
          return false;
      }

      //  Sets the session expiration time(ex. 1Hour)
      $_SESSION['expiry_time'] = time() + 3600;
    }

    /**
     * Checks if the session has expired.
     *
     * @return bool 
     */
    private function isSessionExpired() {
        //False if session has not started, true otherwise.
        if (!isset($_SESSION)) {
          return false;
        }

        //Check expiration of session.
        $expiryTime = isset($_SESSION['expiry_time']) ? $_SESSION['expiry_time'] : 0;
        $currentTime = time(); //get current timestamp

        //True if the session has expired, false otherwise.
        return $expiryTime !== 0 && $currentTime > $expiryTime;
    }
}