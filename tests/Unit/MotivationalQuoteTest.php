<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Unit;

use Gegok12\HelloTeacher\Models\MotivationalQuote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the MotivationalQuote model
 *
 * Covers:
 * - Random quote retrieval
 * - Category-based filtering
 * - Active status filtering
 */
class MotivationalQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_has_required_attributes()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Be yourself; everyone else is already taken',
            'author' => 'Oscar Wilde',
            'category' => 'inspiration',
            'is_active' => true,
        ]);

        $this->assertEquals('Be yourself; everyone else is already taken', $quote->quote);
        $this->assertEquals('Oscar Wilde', $quote->author);
        $this->assertEquals('inspiration', $quote->category);
        $this->assertTrue($quote->is_active);
    }

    public function test_get_random_quote_returns_an_active_quote()
    {
        MotivationalQuote::factory(5)->create(['is_active' => true]);
        MotivationalQuote::factory(2)->create(['is_active' => false]);

        $quote = MotivationalQuote::getRandomQuote();

        $this->assertNotNull($quote);
        $this->assertTrue($quote->is_active);
        $this->assertInstanceOf(MotivationalQuote::class, $quote);
    }

    public function test_get_random_quote_ignores_inactive_quotes()
    {
        MotivationalQuote::create([
            'quote' => 'Inactive quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => false,
        ]);

        MotivationalQuote::create([
            'quote' => 'Active quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        $quote = MotivationalQuote::getRandomQuote();
        $this->assertEquals('Active quote', $quote->quote);
    }

    public function test_get_random_quote_returns_null_when_no_active_quotes()
    {
        MotivationalQuote::factory(3)->create(['is_active' => false]);

        $quote = MotivationalQuote::getRandomQuote();

        $this->assertNull($quote);
    }

    public function test_get_random_by_category_returns_quote_from_category()
    {
        MotivationalQuote::factory(3)->create(['category' => 'teaching', 'is_active' => true]);
        MotivationalQuote::factory(3)->create(['category' => 'inspiration', 'is_active' => true]);

        $quote = MotivationalQuote::getRandomByCategory('teaching');

        $this->assertEquals('teaching', $quote->category);
        $this->assertTrue($quote->is_active);
    }

    public function test_get_random_by_category_ignores_inactive_quotes()
    {
        MotivationalQuote::create([
            'quote' => 'Inactive teaching quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => false,
        ]);

        MotivationalQuote::create([
            'quote' => 'Active teaching quote',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => true,
        ]);

        $quote = MotivationalQuote::getRandomByCategory('teaching');
        $this->assertEquals('Active teaching quote', $quote->quote);
    }

    public function test_get_random_by_category_ignores_other_categories()
    {
        MotivationalQuote::factory(3)->create(['category' => 'teaching', 'is_active' => true]);
        MotivationalQuote::factory(3)->create(['category' => 'motivation', 'is_active' => true]);

        $quote = MotivationalQuote::getRandomByCategory('teaching');

        $this->assertEquals('teaching', $quote->category);
    }

    public function test_get_random_by_category_returns_null_when_no_matches()
    {
        MotivationalQuote::factory(3)->create(['category' => 'teaching', 'is_active' => true]);

        $quote = MotivationalQuote::getRandomByCategory('motivation');

        $this->assertNull($quote);
    }

    public function test_quote_fillable_allows_mass_assignment()
    {
        $data = [
            'quote' => 'Test quote',
            'author' => 'Test Author',
            'category' => 'teaching',
            'is_active' => true,
        ];

        $quote = MotivationalQuote::create($data);

        foreach ($data as $key => $value) {
            $this->assertEquals($value, $quote->{$key});
        }
    }

    public function test_is_active_casts_to_boolean()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Test',
            'author' => 'Author',
            'category' => 'teaching',
            'is_active' => 1,
        ]);

        $this->assertIsBool($quote->is_active);
        $this->assertTrue($quote->is_active);
    }

    public function test_quote_has_timestamps()
    {
        $quote = MotivationalQuote::create([
            'quote' => 'Test',
            'author' => 'Author',
            'category' => 'teaching',
        ]);

        $this->assertNotNull($quote->created_at);
        $this->assertNotNull($quote->updated_at);
    }

    public function test_multiple_calls_to_get_random_quote_return_different_results()
    {
        $quotes = MotivationalQuote::factory(5)->create([
            'is_active' => true,
        ])->pluck('id')->all();

        // Get 10 random quotes and check we get variety
        $selected = [];
        for ($i = 0; $i < 10; $i++) {
            $quote = MotivationalQuote::getRandomQuote();
            $selected[] = $quote->id;
        }

        // We should have at least 2 different quotes in 10 selections
        $unique = count(array_unique($selected));
        $this->assertGreaterThan(1, $unique);
    }

    public function test_all_valid_categories_can_retrieve_quotes()
    {
        $categories = ['teaching', 'inspiration', 'motivation', 'professional_growth'];

        foreach ($categories as $category) {
            MotivationalQuote::create([
                'quote' => "Quote for {$category}",
                'author' => 'Author',
                'category' => $category,
                'is_active' => true,
            ]);
        }

        foreach ($categories as $category) {
            $quote = MotivationalQuote::getRandomByCategory($category);
            $this->assertNotNull($quote, "Should find quote for category: {$category}");
            $this->assertEquals($category, $quote->category);
        }
    }
}
