# Plugin Test Structure - Best Practices

**Date**: September 24, 2026  
**Issue Fixed**: Tests moved to plugin directory  
**Rationale**: Plugin tests should be IN the plugin, not in the main app

---

## ❌ Wrong: Tests in Main App

```
/tests/Feature/AdminQuoteControllerTest.php
/tests/Unit/MotivationalQuoteTest.php
```

**Problems**:
- Plugin models don't have factories in main app
- Plugin routes not registered in main app tests
- Plugin can't be distributed independently with tests
- Tight coupling between plugin and platform tests

---

## ✅ Correct: Tests IN the Plugin

```
custompackages/gegok12/hello-teacher/
├── tests/
│   ├── Feature/
│   │   └── AdminQuoteControllerTest.php
│   ├── Unit/
│   │   └── MotivationalQuoteTest.php
│   └── TestCase.php          ← Plugin's own TestCase
├── src/
├── resources/
├── routes/
└── composer.json
```

---

## 📋 Structure Explanation

### 1. Plugin TestCase (`tests/TestCase.php`)

```php
namespace Gegok12\HelloTeacher\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;

class TestCase extends BaseTestCase
{
    // Plugin service provider
    protected function getPackageProviders($app)
    {
        return [
            \Gegok12\HelloTeacher\HelloTeacherServiceProvider::class,
        ];
    }

    // Plugin migrations
    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    // Helper for tests
    protected function createQuote(array $attributes = [])
    {
        return MotivationalQuote::create([...]);
    }
}
```

**Why Orchestra Testbench?**
- Designed for Laravel package/plugin testing
- Handles service provider registration
- Manages test database and migrations
- Isolates plugin from platform tests

### 2. Unit Tests (`tests/Unit/MotivationalQuoteTest.php`)

```php
namespace Gegok12\HelloTeacher\Tests\Unit;

use Gegok12\HelloTeacher\Tests\TestCase;

class MotivationalQuoteTest extends TestCase
{
    public function test_get_random_quote()
    {
        $this->createQuote(['is_active' => true]);
        $quote = MotivationalQuote::getRandomQuote();
        $this->assertNotNull($quote);
    }
}
```

**Extends Plugin's TestCase**
- Has access to plugin helpers
- Plugin migrations loaded
- Plugin service provider registered
- Can test plugin models directly

### 3. Feature Tests (`tests/Feature/AdminQuoteControllerTest.php`)

```php
namespace Gegok12\HelloTeacher\Tests\Feature;

use Gegok12\HelloTeacher\Tests\TestCase;

class AdminQuoteControllerTest extends TestCase
{
    public function test_can_create_quote()
    {
        MotivationalQuote::create([...]);
        $this->assertDatabaseHas('motivational_quotes', [...]);
    }
}
```

**Tests Plugin Functionality**
- Database operations
- Controller logic
- Model relationships
- Plugin-specific features

---

## 🚀 Running Plugin Tests

### From Plugin Directory

```bash
cd custompackages/gegok12/hello-teacher
phpunit

# Or with specific test file
phpunit tests/Unit/MotivationalQuoteTest.php

# Or with specific test method
phpunit tests/Unit/MotivationalQuoteTest.php --filter test_get_random_quote
```

### From Main App (If Configured)

```bash
# Run only hello-teacher plugin tests
php artisan test --testsuit=hello-teacher

# Or manually
vendor/bin/phpunit custompackages/gegok12/hello-teacher
```

---

## 📦 Distribution

When distributing the plugin as ZIP or Git:

```
hello-teacher-1.1.0.zip
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── TestCase.php
├── src/
├── resources/
├── routes/
└── composer.json
```

**Benefits**:
- Plugin fully tested independently
- Consumers can run plugin tests
- No dependencies on platform tests
- Can be included in CI/CD

---

## 📝 phpunit.xml for Plugin (Optional)

Create `custompackages/gegok12/hello-teacher/phpunit.xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/9.5/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true">
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">tests/Feature</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

---

## ✅ Checklist: Plugin Tests Are Correct When...

- ✅ Tests are in `plugin/tests/` directory
- ✅ Unit tests extend plugin's TestCase
- ✅ Feature tests extend plugin's TestCase
- ✅ Plugin TestCase extends Orchestra Testbench
- ✅ Plugin migrations are loaded in TestCase
- ✅ Plugin service provider is registered
- ✅ Tests use `Gegok12\HelloTeacher\Tests\` namespace
- ✅ Can run tests from plugin directory
- ✅ Can distribute plugin with tests intact
- ✅ No dependencies on platform test structure

---

## 🔄 Migration from Old Structure

**Old (Wrong)**:
```
tests/Feature/AdminQuoteControllerTest.php  ← REMOVED
tests/Unit/MotivationalQuoteTest.php        ← REMOVED
```

**New (Correct)**:
```
custompackages/gegok12/hello-teacher/tests/
├── Feature/AdminQuoteControllerTest.php    ← ADDED
├── Unit/MotivationalQuoteTest.php          ← ADDED
└── TestCase.php                            ← ADDED
```

---

## 🎯 Benefits of Plugin Test Structure

### For Plugin Developers
- Write tests alongside plugin code
- Maintain plugin independently
- Test plugin in isolation
- Easy to debug plugin-specific issues

### For Plugin Users
- Can run plugin tests to verify
- Tests as documentation
- Confidence in plugin quality
- Can customize tests if needed

### For Distribution
- Plugin ships with tests
- CI/CD can run plugin tests
- No platform dependency
- Easier maintenance

---

## 📚 Related Documentation

- **Orchestra Testbench**: https://packages.tools/testbench
- **Laravel Package Development**: https://laravel.com/docs/packages
- **Plugin Architecture**: See `PLUGIN_STRUCTURE.md`

---

**Status**: ✅ **Plugin Tests Properly Structured**

All plugin-specific tests are now organized correctly within the plugin's own test directory, following best practices for Laravel plugin development.
