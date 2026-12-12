<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../php_functions/security_helpers.php';

class SecurityAndPlaylistTest extends TestCase
{
    // Testing CSRF
    public function testValidCsrfTokenMatches(): void
    {
        $token = bin2hex(random_bytes(32));
        $this->assertTrue(isValidCsrfToken($token, $token));
    }

    public function testMismatchedOrEmptyCsrfTokensFail(): void
    {
        $token = bin2hex(random_bytes(32));
        $this->assertFalse(isValidCsrfToken($token, 'wrong_token_value'));
        $this->assertFalse(isValidCsrfToken($token, ''));
        $this->assertFalse(isValidCsrfToken('', $token));
        $this->assertFalse(isValidCsrfToken(null, $token));
        $this->assertFalse(isValidCsrfToken($token, ['array_bypass'])); 
    }

    //Testing playlist names
    public function testValidPlaylistNames(): void
    {
        $this->assertTrue(isValidPlaylistName('Late Night Coding'));
        $this->assertTrue(isValidPlaylistName('  Chill Beats  '));
    }

    public function testInvalidPlaylistNames(): void
    {
        $this->assertFalse(isValidPlaylistName(''));
        $this->assertFalse(isValidPlaylistName('    '));
        $this->assertFalse(isValidPlaylistName(str_repeat('a', 101))); // Over 100 chars
        $this->assertFalse(isValidPlaylistName(null));
    }
}
?>