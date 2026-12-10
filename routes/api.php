<?php

@include 'teacherapi.php';
use Illuminate\Support\Facades\Route;

Route::post('/parent/login', 'Api\TokenController@issueToken');

Route::post('/logout/devices', 'Api\LoginController@logoutDevices');

Route::get('/schools/list', 'Api\SchoolController@list');

Route::get('/apk/parent', 'Api\ApkController@parentApp');

Route::get('/apk/teacher', 'Api\ApkController@teacherApp');

// password reset

Route::post('/password/reset', 'Api\UserController@resetPassword');

Route::post('/password/store', 'Api\UserController@storePassword');

Route::post('/reset/check', 'Api\UserController@checkReset');

Route::post('/reset/change/password', 'Api\UserController@resetChangePassword');

Route::get('/school/info', 'Api\SchoolController@schooldetail');

Route::group([
    'prefix' => 'v2',
    'namespace' => 'Api',

    'middleware' => ['auth:sanctum', 'verify.child'],
], function () {

    // Logout

    Route::post('/logout', 'LoginController@logout');

    // me

    Route::get('/myinfo', 'MeController@myInfo');

    // update token

    Route::get('/updatetoken', 'UserController@updatetoken');

    // change password

    Route::post('/password/change', 'UserController@changePassword');

    // children

    Route::get('/my-children', 'ChildrenController@listChildren');

    Route::get('/my-children/count', 'ChildrenController@countChildren');

    Route::get('/my-children/{id}/details', 'ChildrenController@showChildren')->middleware('child:id');

    // school details

    Route::get('/school/details', 'SchoolController@index');

    // Holiday

    Route::get('/holiday/list', 'EventsController@holidaylist');

    // magazine

    Route::get('/my-school/magazine', 'BulletinsController@show');

    // Events

    Route::get('/my-school/list-events', 'EventsController@index');

    Route::get('/my-events/upcoming', 'EventsController@upcoming'); // upcoming events

    Route::get('/my-events/past', 'EventsController@showpast'); // past events

    Route::get('/my-events/school', 'EventsController@school'); // school events

    Route::get('/my-events/{student_id}/class', 'EventsController@class')->middleware('child'); // class events

    Route::get('/my-events/show/{id}', 'EventsController@show');

    Route::get('/my-events/gallery/show/{event_id}', 'EventGalleryController@showimage');

    // Leave

    Route::get('/leaves/{student_id}', 'LeaveController@index')->middleware('child');

    Route::get('/leave/list', 'LeaveController@create');

    Route::post('/leave/add/{student_id}', 'LeaveController@store')->middleware('child');

    Route::get('/leave/show/{id}', 'LeaveController@show');

    Route::post('/leave/edit/{id}', 'LeaveController@update');

    // GET kept for installed app versions; new app builds should use DELETE.
    Route::get('/leave/delete/{id}', 'LeaveController@destroy');
    Route::delete('/leave/delete/{id}', 'LeaveController@destroy');

    // messages

    Route::get('/messages', 'FeedbackController@sentMessages');

    Route::get('/notifications/{studentid}', 'FeedbackController@notifications'); // verify.child (group) allows the parent's own id and their children

    Route::post('/message/read/{id}', 'FeedbackController@readMessage');

    // feedbacks

    Route::get('/feedbacks', 'FeedbackController@index');

    Route::get('/feedback/category/list', 'FeedbackController@list');

    Route::post('/feedback/send/{student_id}', 'FeedbackController@store')->middleware('child');

    // Discipline

    Route::get('/disciplines/{student_id}', 'DisciplineController@index')->middleware('child');

    Route::get('/discipline/show/{id}', 'DisciplineController@show');

    Route::get('/performance/{student_id}', 'DisciplineController@performance')->middleware('child');

    // Homework

    Route::get('/homeworks/pending/{student_id}', 'HomeworkController@pending')->middleware('child');

    Route::get('/homeworks/finished/{student_id}', 'HomeworkController@finished')->middleware('child');

    Route::get('/homework/show/{student_id}/{id}', 'HomeworkController@show')->middleware('child');

    Route::post('/homework/submit/{homework_id}/{student_id}', 'HomeworkController@store')->middleware('child');

    Route::delete('/homework/delete/{id}/{student_id}', 'HomeworkController@destroy')->middleware('child');

    Route::post('/homework/reply/{homework_id}/{student_id}', 'HomeworkController@replycomment')->middleware('child');

    // LessonPlan

    Route::get('/lessonplan/{student_id}', 'LessonPlanController@index')->middleware('child');

    Route::get('/lessonplan/print/{id}', 'LessonPlanController@print');

    Route::get('/lessonplan/{student_id}/{subject_id}', 'LessonPlanController@subjectIndex')->middleware('child');

    // Notice

    Route::get('/my-school/notices', 'NoticeBoardController@indexSchool');

    Route::get('/my-school/notices/expired', 'NoticeBoardController@expiredSchool');

    Route::get('/notices/{student_id}', 'NoticeBoardController@indexClass')->middleware('child');

    Route::get('/notices/expired/{student_id}', 'NoticeBoardController@expiredClass')->middleware('child');

    Route::get('/notice/show/{id}', 'NoticeBoardController@show');

    // Attendance

    Route::get('/attendance/{student_id}', 'AttendanceController@index')->middleware('child');

    // Teacher

    Route::get('/teachers/{student_id}', 'TeacherController@index')->middleware('child');

    // Assignment

    Route::get('/assignments/{student_id}', 'AssignmentController@index')->middleware('child');

    Route::get('/assignments/completed/{student_id}', 'AssignmentController@completed')->middleware('child');

    Route::get('/assignment/show/{student_id}/{id}', 'AssignmentController@show')->middleware('child');

    Route::post('/assignment/submit/{assignment_id}/{student_id}', 'AssignmentController@store')->middleware('child');

    Route::delete('/assignment/delete/{id}/{student_id}', 'AssignmentController@destroy')->middleware('child');

    // task

    // index
    Route::get('/mytasks/active/{student_id}', 'TaskController@myActiveList')->middleware('child');
    Route::get('/mytasks/completed/{student_id}', 'TaskController@myCompletedList')->middleware('child');
    Route::get('/tasks/active/{student_id}', 'TaskController@activeList')->middleware('child');
    Route::get('/tasks/completed/{student_id}', 'TaskController@completedList')->middleware('child');

    // mark complete
    Route::post('/tasks/mark/complete', 'TaskController@changestatus');

    // add
    Route::get('/task/add/list', 'TaskController@create');
    Route::post('/task/add/{student_id}', 'TaskController@store')->middleware('child');

    // show
    Route::get('/task/show/{id}', 'TaskController@show');

    // edit
    Route::get('/task/edit/{id}', 'TaskController@edit');
    Route::post('/task/edit/{id}/{student_id}', 'TaskController@update')->middleware('child');

    // snooze
    Route::post('/task/snooze/{id}/{student_id}', 'TaskController@snooze')->middleware('child');

    // delete
    Route::get('/task/delete/{id}', 'TaskController@destroy');

    // viewers details

    Route::post('/student/modules', 'StudentHistoryController@update');

    Route::get('/addons', 'PurchaseHistoryController@index');

});

Route::get('/bloodGroup/list', 'Api\TestController@getBloodGroup');

Route::get('/get/country', 'Api\UserprofileController@country');

Route::get('/get/state/{id}', 'Api\UserprofileController@state');

Route::get('/get/city/{id}', 'Api\UserprofileController@city');

Route::get('/events/show/details/{id}', 'Api\EventsController@showdetails');

if (file_exists(base_path('routes/gfeeapi.php'))) {
    require base_path('routes/gfeeapi.php');
}

if (file_exists(base_path('routes/gtimetableteacherapi.php'))) {
    require base_path('routes/gtimetableteacherapi.php');
}

if (file_exists(base_path('routes/gfeeapi.php'))) {
    require base_path('routes/gfeeapi.php');
}

if (file_exists(base_path('routes/gexamteacherapi.php'))) {
    require base_path('routes/gexamteacherapi.php');
}

if (file_exists(base_path('routes/gtransportapi.php'))) {
    require base_path('routes/gtransportapi.php');
}
