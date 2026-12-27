<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\Response;

class ResponseTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_json_response_sends_status_and_body()
    {
        // Response opens an output buffer in its constructor
        $response = new Response();
        $response->status(201, 'Created')->json(['ok' => true])->send();
        $body = ob_get_clean();

        $this->assertSame('{"ok":true}', $body);
        $this->assertSame(201, http_response_code());
    }
}
