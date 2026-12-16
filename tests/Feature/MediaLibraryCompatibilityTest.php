<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Helpers\EnvironmentPathGenerator;
use App\Models\ClassRoomPageAttachment;
use App\Models\Post;
use App\Models\User;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;
use Tests\TestCase;

/**
 * Every class that integrates with spatie/laravel-medialibrary must use the
 * v11 API. Classes written against the old v7-v9 API (HasMediaTrait,
 * Spatie\MediaLibrary\Models\Media) fail to load and return HTTP 500 (#23).
 */
class MediaLibraryCompatibilityTest extends TestCase
{
    public function test_media_models_load_with_the_v11_api()
    {
        foreach ([ClassRoomPageAttachment::class, Post::class, User::class] as $model) {
            $this->assertInstanceOf(HasMedia::class, new $model, $model);
        }
    }

    public function test_custom_path_generator_implements_the_v11_interface()
    {
        $this->assertTrue(
            is_subclass_of(EnvironmentPathGenerator::class, PathGenerator::class),
            'EnvironmentPathGenerator must implement '.PathGenerator::class
        );
    }
}
