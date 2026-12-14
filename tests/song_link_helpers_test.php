<?php
use PHPUnit\Framework\TestCase;

require_once 'php_functions/song_link_helpers.php';

class song_link_helpers_test extends TestCase
{
    public function testValidHttpsAndHttpUrlsReturnTrue(): void
    {
        $this->assertTrue(isHttpSongUrl('https://spotify.com'));
        $this->assertTrue(isHttpSongUrl('http://example.com'));
        $this->assertTrue(isHttpSongUrl('https://youtube.com'));
    }

    public function testDangerousSchemesReturnFalse(): void
    {
        $this->assertFalse(isHttpSongUrl('javascript:alert("XSS")'));
        $this->assertFalse(isHttpSongUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(isHttpSongUrl('file:///C:/Windows/System32/cmd.exe'));
        $this->assertFalse(isHttpSongUrl('ftp://files.example.com/song.mp3'));
    }

    public function testMalformedAndEmptyStringsReturnFalse(): void
    {
        $this->assertFalse(isHttpSongUrl(''));
        $this->assertFalse(isHttpSongUrl('   '));
        $this->assertFalse(isHttpSongUrl('spotify.com'));
        $this->assertFalse(isHttpSongUrl('http://'));
        $this->assertFalse(isHttpSongUrl('not a url at all'));
    }

    public function testNonStringInputsReturnFalse(): void
    {
        $this->assertFalse(isHttpSongUrl(null));
        $this->assertFalse(isHttpSongUrl(12345));
        $this->assertFalse(isHttpSongUrl(['https://example.com']));
        $this->assertFalse(isHttpSongUrl(false));
    }
}