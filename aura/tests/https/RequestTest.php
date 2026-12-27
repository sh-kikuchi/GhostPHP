<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

class RequestTest extends TestCase
{
    private function request(): Request
    {
        return new class extends Request {
            public string $title = '';
            protected string $role = 'user';

            public function role(): string
            {
                return $this->role;
            }

            protected function rules(Validator $validator): void {}
        };
    }

    public function test_fill_sets_public_properties()
    {
        $request = $this->request();
        $request->fill(['title' => 'hello']);

        $this->assertSame('hello', $request->title);
        $this->assertSame(['title' => 'hello'], $request->all());
    }

    public function test_fill_does_not_overwrite_internal_data()
    {
        $request = $this->request();
        $request->fill(['title' => 'hello', 'data' => 'overwritten']);

        $this->assertSame(['title' => 'hello', 'data' => 'overwritten'], $request->all());
    }

    public function test_fill_does_not_set_non_public_properties()
    {
        $request = $this->request();
        $request->fill(['role' => 'admin']);

        $this->assertSame('user', $request->role());
    }

    public function test_fill_skips_values_of_the_wrong_type()
    {
        $request = $this->request();
        $request->fill(['title' => ['not', 'a', 'string']]);

        $this->assertSame('', $request->title);
    }
}
