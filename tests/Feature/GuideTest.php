<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuideTest extends TestCase
{
    public function test_parent_guide_is_served_bilingual(): void
    {
        $this->get('/guide/parent')->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('تابع رحلة طفلك خطوة بخطوة', false)
            ->assertSee("Follow your child's journey, step by step", false);
    }

    public function test_teacher_guide_is_served(): void
    {
        $this->get('/guide/teacher')->assertOk()
            ->assertSee('Your workflow, start to finish')
            ->assertSee('خطوات العمل من البداية إلى النهاية', false);
    }

    public function test_guide_index_and_staff_alias_redirect(): void
    {
        $this->get('/guide')->assertRedirect('/guide/parent');
        $this->get('/guide/admin')->assertRedirect('/guide/teacher');
    }

    public function test_misspelled_guide_urls_redirect_to_the_canonical_page(): void
    {
        $this->get('/guides/teacher')->assertRedirect('/guide/teacher');
        $this->get('/Guide/Parent')->assertRedirect('/guide/parent');
        $this->get('/guide/parents')->assertRedirect('/guide/parent');
        $this->get('/guide/teachers')->assertRedirect('/guide/teacher');
        $this->get('/GUIDES')->assertRedirect('/guide/parent');
    }

    public function test_spa_still_serves_app_routes(): void
    {
        $this->get('/login')->assertOk()->assertSee('<div id="app"></div>', false);
    }
}
