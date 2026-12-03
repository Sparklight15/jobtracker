<?php

namespace Tests\Feature\Master;

use Tests\TestCase;

class SessionExpiredScriptTest extends TestCase
{
    public function test_session_texts_exist_in_both_languages(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        foreach (['err_sess_title', 'err_sess_401', 'err_sess_419', 'err_sess_login', 'err_sess_reload'] as $key) {
            $this->assertSame(2, substr_count($js, "        {$key}: "), $key);
        }
    }

    public function test_api_helper_no_longer_redirects_silently(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringNotContainsString("res.status === 419) { window.location.assign('/login'); return null; }", $js);
        $this->assertStringContainsString('sakaSessionExpired(res.status)', $js);
    }
}
