<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginNotificationTest extends TestCase
{
    public function test_login_page_asks_for_notification_permission_before_submitting(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('kanbanLoginNotify', false)
            ->assertSee('Notification.requestPermission()', false)
            ->assertSee('form.requestSubmit()', false);
    }
}
