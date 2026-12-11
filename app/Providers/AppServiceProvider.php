<?php

namespace App\Providers;

use App;
use App\Models\AcademicYear;
use App\Models\Bulletin;
use App\Models\Events;
use App\Models\Homework;
use App\Models\School;
use App\Models\Setting;
use App\Models\StandardLink;
use App\Models\Task;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Models\Userprofile;
use App\Observers\AcademicYearObserver;
use App\Observers\BulletinObserver;
use App\Observers\EventObserver;
use App\Observers\HomeworkObserver;
use App\Observers\SchoolObserver;
use App\Observers\StandardLinkObserver;
use App\Observers\TaskObserver;
use App\Observers\TeacherProfileObserver;
use App\Observers\UserObserver;
use App\Observers\UserPasswordObserver;
use App\Observers\UserprofileObserver;
use App\Services\Process\ProcessRunner;
use App\Services\Process\SymfonyProcessRunner;
use Config;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Dusk\DuskServiceProvider;
use Livewire\Livewire;
use Schema;

// Importing DuskServiceProvider class

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Livewire's /livewire/update requests don't re-run the page's route
        // middleware. Re-apply the portal/role gates so a component mounted
        // on a protected page can't be driven by a user who has since lost
        // (or never had) that role.
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\MustBeSiteAdmin::class,
            \App\Http\Middleware\MustBeSiteSubAdmin::class,
            \App\Http\Middleware\MustBeSchoolAdmin::class,
            \App\Http\Middleware\MustBeSchoolSubAdmin::class,
            \App\Http\Middleware\MustBeTeacher::class,
            \App\Http\Middleware\MustBeLibrarian::class,
            \App\Http\Middleware\MustBeStudent::class,
            \App\Http\Middleware\MustBeParent::class,
            \App\Http\Middleware\MustBeReceptionist::class,
            \App\Http\Middleware\MustBeAccountant::class,
            \App\Http\Middleware\MustBeStockKeeper::class,
            \App\Http\Middleware\MustBeNonTeaching::class,
            \App\Http\Middleware\MustBeAlumni::class,
            \Laratrust\Middleware\Role::class,
            \Laratrust\Middleware\Permission::class,
            \Laratrust\Middleware\Ability::class,
        ]);

        if (app()->environment('production') && ! app()->runningInConsole()) {
            $host = request()->getHost();
            if (! in_array($host, ['localhost', '127.0.0.1'])) {
                \URL::forceScheme('https');
            }
        }
        Validator::extend('check_logoutdevice_id', function ($attribute, $value, $parameters, $validator) {
            $inputs = $validator->getData();
            $email = $inputs['email'];
            $user = User::where('mobile_no', $email)->where('usergroup_id', 7)->first();

            if ($user != null) {
                if ($user->device_id == null) {

                    return true;
                }

                return false;
            }
        });

        Validator::extend('teacher_logoutdevice_id', function ($attribute, $value, $parameters, $validator) {
            $inputs = $validator->getData();
            $email = $inputs['email'];
            $user = User::where('mobile_no', $email)->where('usergroup_id', 5)->first();

            if ($user != null) {
                if ($user->device_id == null) {

                    return true;
                }

                return false;
            }
        });

        // Blocks "<" and ">" so free-text input (e.g. custom field values)
        // can't carry an HTML/script tag. Used by CustomFieldHelper's
        // default field-type rule, not tied to any one form.
        Validator::extend('no_html_tags', function ($attribute, $value, $parameters, $validator) {
            return ! is_string($value) || ! preg_match('/[<>]/', $value);
        }, 'The :attribute field must not contain < or > characters.');

        Events::observe(EventObserver::class);
        Bulletin::observe(BulletinObserver::class);
        Homework::observe(HomeworkObserver::class);
        Userprofile::observe(UserprofileObserver::class);
        TeacherProfile::observe(TeacherProfileObserver::class);
        School::observe(SchoolObserver::class);

        StandardLink::observe(StandardLinkObserver::class);
        User::observe(UserPasswordObserver::class);
        User::observe(UserObserver::class);
        Task::observe(TaskObserver::class);
        AcademicYear::observe(AcademicYearObserver::class); // new

        // hide to receive mail
        if (version_compare(PHP_VERSION, '7.2.0', '>=')) {
            // Ignores notices and reports all other kinds... and warnings
            error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
            // error_reporting( E_ALL ^ E_WARNING );
            // Maybe this is enough
        }
        //

        // Skip database operations if app is not installed yet
        if (! file_exists(storage_path('installed')) || ! file_exists(base_path('.env'))) {
            return;
        }

        if (! App::runningInConsole() && count(Schema::getColumnListing('settings'))) {

            $settings = Setting::all();

            foreach ($settings as $key => $setting) {
                Config::set('settings.'.$setting->key, $setting->value);
            }
        }

        Paginator::useBootstrap();
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(ProcessRunner::class, SymfonyProcessRunner::class);
    }
}
