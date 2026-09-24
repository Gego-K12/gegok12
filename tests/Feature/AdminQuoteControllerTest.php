<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use Gegok12\HelloTeacher\Models\MotivationalQuote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the AdminQuoteController in hello-teacher plugin v1.1.0
 *
 * Covers:
 * - List view with pagination
 * - Create form display
 * - Store new quotes with validation
 * - Edit form display
 * - Update quotes with validation
 * - Delete quotes
 */
class AdminQuoteControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a school admin user
        $this->admin = User::factory()->create([
            'usergroup_id' => User::SCHOOLADMIN_USERGROUP_ID,
        ]);
    }

    public function test_list_quotes_requires_authentication()
    {
        $this->get('/admin/quotes')
            ->assertRedirect('/login');
    }

    public function test_list_quotes_requires_admin_role()
    {
        $teacher = User::factory()->create([
            'usergroup_id' => User::TEACHER_USERGROUP_ID,
        ]);

        $this->actingAs($teacher)
            ->get('/admin/quotes')
            ->assertStatus(403);
    }

    public function test_admin_can_view_quotes_list()
    {
        MotivationalQuote::create([
            'quote' => 'Teaching is awesome',
            'author' => 'John Doe',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/quotes')
            ->assertStatus(200)
            ->assertSee('Manage Motivational Quotes')
            ->assertSee('Teaching is awesome');
    }

    public function test_quotes_list_is_paginated()
    {
        // Create 20 quotes (exceeds default pagination of 15)
        MotivationalQuote::factory(20)->create();

        $response = $this->actingAs($this->admin)
            ->get('/admin/quotes');

        $response->assertStatus(200);
        $this->assertCount(15, $response->viewData('quotes'));
    }

    public function test_create_quote_form_displays()
    {
        $this->actingAs($this->admin)
            ->get('/admin/quotes/create')
            ->assertStatus(200)
            ->assertSee('Add New Motivational Quote')
            ->assertSee('Teaching')
            ->assertSee('Inspiration')
            ->assertSee('Motivation')
            ->assertSee('Professional Growth');
    }

    public function test_can_store_new_quote()
    {
        $this->actingAs($this->admin)
            ->post('/admin/quotes', [
                'quote' => 'Success is the sum of small efforts made day in and day out',
                'author' => 'Robert Collier',
                'category' => 'inspiration',
                'is_active' => true,
            ])
            ->assertRedirect('/admin/quotes');

        $this->assertDatabaseHas('motivational_quotes', [
            'quote' => 'Success is the sum of small efforts made day in and day out',
            'author' => 'Robert Collier',
            'category' => 'inspiration',
            'is_active' => true,
        ]);
    }

    public function test_store_quote_validates_required_fields()
    {
        $this->actingAs($this->admin)
            ->post('/admin/quotes', [
                'quote' => '',
                'author' => '',
                'category' => '',
            ])
            ->assertSessionHasErrors(['quote', 'author', 'category']);
    }

    public function test_store_quote_validates_minimum_length()
    {
        $this->actingAs($this->admin)
            ->post('/admin/quotes', [
                'quote' => 'short',
                'author' => 'A',
                'category' => 'teaching',
            ])
            ->assertSessionHasErrors(['quote', 'author']);
    }

    public function test_store_quote_validates_category()
    {
        $this->actingAs($this->admin)
            ->post('/admin/quotes', [
                'quote' => 'This is a valid quote text',
                'author' => 'John Doe',
                'category' => 'invalid_category',
            ])
            ->assertSessionHasErrors(['category']);
    }

    public function test_edit_quote_form_displays()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Teaching is amazing',
            'author' => 'Jane Doe',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/quotes/{$quote->id}/edit")
            ->assertStatus(200)
            ->assertSee('Edit Motivational Quote')
            ->assertSee('Teaching is amazing')
            ->assertSee('Jane Doe');
    }

    public function test_can_update_quote()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Original quote',
            'author' => 'Original Author',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->put("/admin/quotes/{$quote->id}", [
                'quote' => 'Updated quote text here',
                'author' => 'Updated Author',
                'category' => 'inspiration',
                'is_active' => false,
            ])
            ->assertRedirect('/admin/quotes');

        $this->assertDatabaseHas('motivational_quotes', [
            'id' => $quote->id,
            'quote' => 'Updated quote text here',
            'author' => 'Updated Author',
            'category' => 'inspiration',
            'is_active' => false,
        ]);
    }

    public function test_update_quote_validates_required_fields()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Original quote',
            'author' => 'Original Author',
            'category' => 'teaching',
        ]);

        $this->actingAs($this->admin)
            ->put("/admin/quotes/{$quote->id}", [
                'quote' => '',
                'author' => '',
                'category' => '',
            ])
            ->assertSessionHasErrors(['quote', 'author', 'category']);
    }

    public function test_can_delete_quote()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Quote to delete',
            'author' => 'Someone',
            'category' => 'motivation',
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/quotes/{$quote->id}")
            ->assertRedirect('/admin/quotes');

        $this->assertDatabaseMissing('motivational_quotes', [
            'id' => $quote->id,
        ]);
    }

    public function test_active_toggle_controls_quote_visibility()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Test quote',
            'author' => 'Test Author',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        // Deactivate
        $this->actingAs($this->admin)
            ->put("/admin/quotes/{$quote->id}", [
                'quote' => 'Test quote',
                'author' => 'Test Author',
                'category' => 'teaching',
                'is_active' => false,
            ]);

        $quote->refresh();
        $this->assertFalse($quote->is_active);
    }

    public function test_inactive_quotes_do_not_appear_in_teacher_random_quote()
    {
        MotivationalQuote::create([
            'quote' => 'Active quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        MotivationalQuote::create([
            'quote' => 'Inactive quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => false,
        ]);

        $randomQuote = MotivationalQuote::getRandomQuote();

        $this->assertEquals('Active quote', $randomQuote->quote);
    }

    public function test_admin_sees_success_message_after_create()
    {
        $this->actingAs($this->admin)
            ->post('/admin/quotes', [
                'quote' => 'New quote to add here',
                'author' => 'Test Author',
                'category' => 'teaching',
            ])
            ->assertSessionHas('success');
    }

    public function test_admin_sees_success_message_after_update()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Original',
            'author' => 'Author',
            'category' => 'teaching',
        ]);

        $this->actingAs($this->admin)
            ->put("/admin/quotes/{$quote->id}", [
                'quote' => 'Updated quote text',
                'author' => 'Author',
                'category' => 'teaching',
            ])
            ->assertSessionHas('success');
    }

    public function test_admin_sees_success_message_after_delete()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'To delete',
            'author' => 'Author',
            'category' => 'teaching',
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/quotes/{$quote->id}")
            ->assertSessionHas('success');
    }
}
