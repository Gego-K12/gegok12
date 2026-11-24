@php
$coreMenu = [
['label' => 'Dashboard', 'icon' => 'fa-solid fa-gauge', 'route' => 'admin/dashboard', 'match' => ['dashboard'], 'hoverClass' => ''],

['label' => 'Teaching Staffs', 'icon' => 'fa-solid fa-chalkboard-user', 'route' => '/admin/teachers', 'match' => ['teachers', 'teacher'], 'hoverClass' => ''],
['label' => 'Non-Teaching Staffs', 'icon' => 'fa-solid fa-user-gear', 'route' => '/admin/staffs', 'match' => ['staffs', 'staff'], 'hoverClass' => ''],
['label' => 'Students', 'icon' => 'fa-solid fa-user-graduate', 'route' => '/admin/students', 'match' => ['students', 'student'], 'hoverClass' => ''],
['label' => 'Parents', 'icon' => 'fa-solid fa-people-roof', 'route' => '/admin/parents', 'match' => ['parents', 'parent'], 'hoverClass' => ''],

['label' => 'Classes', 'icon' => 'fa-solid fa-chalkboard', 'route' => '/admin/standardlinks', 'match' => ['standardlinks', 'standardlink', 'standardLink'], 'hoverClass' => ''],

['label' => 'Groups', 'icon' => 'fa-solid fa-layer-group', 'route' => '/admin/groups', 'match' => ['groups'], 'hoverClass' => ''],

// Fee module is an optional add-on (installed via `php artisan module:install-fee`,
// which only wires composer/routes/JS -- it predates the Plugin registry's
// has_menu hook, so it never gets a sidebar entry on its own). Gated the
// same way Media Files gates its optional "Files" child, on whether the
// package is actually present.


(class_exists('Gegok12\Fee\Models\Fee') ? ['label' => 'Fee Records', 'icon' => 'fa-solid fa-money-bill-wave', 'route' => 'admin/fees', 'match' => ['fees', 'fee'], 'hoverClass' => '']
: []),

// Certificate module is an optional add-on (installed via `php artisan module:install-certificate`,
// same as Fee above -- it predates the Plugin registry's has_menu hook, so it
// never gets a sidebar entry on its own).
(class_exists('Gegok12\Certificate\Models\CertificateTemplate') ? ['label' => 'Certificates', 'icon' => 'fa-solid fa-certificate', 'route' => 'admin/certificate/index', 'match' => ['certificate'], 'hoverClass' => '']
: []),

// Alumni module is an optional add-on (installed via `php artisan module:install-alumni`,
// same as Fee/Certificate above -- it predates the Plugin registry's has_menu
// hook, so it never gets a sidebar entry on its own).
(class_exists('Gegok12\Alumni\Models\Alumniprofile') ? ['label' => 'Alumni', 'icon' => 'fa-solid fa-user-graduate', 'route' => 'admin/alumni', 'match' => ['alumni'], 'hoverClass' => '']
: []),

// Exam module is an optional add-on (installed via `php artisan module:install-exam`,
// same as Fee/Certificate/Alumni above -- it predates the Plugin registry's has_menu
// hook, so it never gets a sidebar entry on its own). Mirrors the old sidebar's
// config('gexam.enabled') gate, same convention as Inventory/Stocks above, plus the
// Exam Rules / Exam Grade pages the old sidebar linked separately.
['label' => 'Exams', 'icon' => 'fa-solid fa-file-pen', 'route' => '#', 'match' => ['exam', 'examrules', 'examschedule', 'exammarks', 'marks'], 'hoverClass' => '',
    'visible' => ['config' => 'gexam.enabled', 'classes' => ['Gegok12\Exam\Models\Exam']],
    'children' => [
        ['label' => 'Exam', 'icon' => 'fa-solid fa-file-pen', 'route' => 'admin/exam', 'match' => ['exam'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Exam Rules', 'icon' => 'fa-solid fa-list-check', 'route' => 'admin/examrules', 'match' => ['examrules'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Exam Grade', 'icon' => 'fa-solid fa-layer-group', 'route' => 'admin/exam/grade', 'match' => ['grade'], 'segment' => 3, 'hoverClass' => 'hover:font-semibold'],
    ],
],

// Chat module is an optional add-on (installed via `php artisan module:install-chat`,
// same as Fee/Certificate/Alumni/Exam above -- it predates the Plugin
// registry's has_menu hook, so it never gets a sidebar entry on its own).
(class_exists('Gegok12\Chat\Models\Room') ? ['label' => 'Chat', 'icon' => 'fa-solid fa-comments', 'route' => 'admin/chat', 'match' => ['chat', 'room', 'conversations'], 'hoverClass' => '']
: []),

// Income & Expense module is an optional add-on (installed via
// `php artisan module:install-income-expense`, same as Fee/Certificate/Alumni/Exam/Chat
// above -- it predates the Plugin registry's has_menu hook, so it never gets
// a sidebar entry on its own).
(class_exists('Gegok12\IncomeExpense\Models\IncomeExpenseTransaction') ? ['label' => 'Income & Expense', 'icon' => 'fa-solid fa-sack-dollar', 'route' => 'admin/income-expense', 'match' => ['income-expense'], 'hoverClass' => '']
: []),

// Inventory module is an optional add-on (installed via `php artisan module:install-inventory`,
// same as Fee/Certificate/Alumni/Exam/Chat/Income & Expense above -- it predates the Plugin
// registry's has_menu hook, so it never gets a sidebar entry on its own). Mirrors the old
// sidebar's inventory dropdown (config('ginventory.enabled') + Categories/Vendors/Locations/
// Products children), gated additionally on class_exists so a stale config flag with the
// package actually uninstalled doesn't leave a broken menu.
['label' => 'Inventory', 'icon' => 'fa-solid fa-boxes-stacked', 'route' => '#', 'match' => ['category', 'categoryvendor', 'vendor', 'location', 'product'], 'hoverClass' => '',
    'visible' => ['config' => 'ginventory.enabled', 'classes' => ['Gegok12\Inventory\Models\Product']],
    'children' => [
        ['label' => 'Categories', 'icon' => 'fa-solid fa-tags', 'route' => 'admin/category/show', 'match' => ['category', 'categoryvendor'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Vendors', 'icon' => 'fa-solid fa-truck-field', 'route' => 'admin/vendor/show', 'match' => ['vendor'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Locations', 'icon' => 'fa-solid fa-location-dot', 'route' => 'admin/location/show', 'match' => ['location'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Products', 'icon' => 'fa-solid fa-box', 'route' => 'admin/product/show', 'match' => ['product'], 'hoverClass' => 'hover:font-semibold'],
    ],
],

// Stocks is the Inventory module's other half of the old sidebar (same package,
// same gating) -- stock-side Products/Purchases/Sales/Returns, distinct from
// Inventory's Categories/Vendors/Locations/Products above.
['label' => 'Stocks', 'icon' => 'fa-solid fa-warehouse', 'route' => '#', 'match' => ['stockproduct', 'purchase', 'sales', 'returnorder'], 'hoverClass' => '',
    'visible' => ['config' => 'ginventory.enabled', 'classes' => ['Gegok12\Inventory\Models\Product']],
    'children' => [
        ['label' => 'Products', 'icon' => 'fa-solid fa-box', 'route' => 'admin/stockproduct/show', 'match' => ['stockproduct'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Purchases', 'icon' => 'fa-solid fa-cart-shopping', 'route' => 'admin/purchase/show', 'match' => ['purchase'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Sales', 'icon' => 'fa-solid fa-tags', 'route' => 'admin/sales/show', 'match' => ['sales'], 'hoverClass' => 'hover:font-semibold'],
        ['label' => 'Returns', 'icon' => 'fa-solid fa-rotate-left', 'route' => 'admin/returnorder/show', 'match' => ['returnorder'], 'hoverClass' => 'hover:font-semibold'],
    ],
],

// Transport module is an optional add-on (installed via `php artisan module:install-transport`,
// same as Fee/Certificate/Alumni/Exam/Chat/Income & Expense/Inventory above -- it predates the
// Plugin registry's has_menu hook, so it never gets a sidebar entry on its own).
(class_exists('Gegok12\Transport\Models\Vehicle') ? ['label' => 'Transport', 'icon' => 'fa-solid fa-bus', 'route' => 'admin/transport/vehicle', 'match' => ['transport'], 'hoverClass' => '']
: []),

// Transfer Certificate module is an optional add-on (installed via
// `php artisan module:install-transfer-certificate`, same as Fee/Certificate/Alumni/Exam/
// Chat/Income & Expense/Inventory/Transport above -- it predates the Plugin registry's
// has_menu hook, so it never gets a sidebar entry on its own).
(class_exists('Gegok12\TransferCertificate\Models\TransferCertificate') ? ['label' => 'Transfer Certificate', 'icon' => 'fa-solid fa-file-export', 'route' => 'admin/transfer-certificate', 'match' => ['transfer-certificate'], 'hoverClass' => '']
: []),

['label' => 'Calendar', 'icon' => 'fa-solid fa-calendar-days', 'route' => 'admin/events', 'match' => ['events', 'event'], 'hoverClass' => ''],

[
'label' => 'Messages', 'icon' => 'fa-solid fa-envelope', 'route' => '#',
'match' => ['sentmessages', 'feedbacks', 'feedback', 'emergency'], 'hoverClass' => '',
'children' => [
['label' => 'Sent Messages', 'icon' => 'fa-solid fa-paper-plane', 'route' => '/admin/sentmessages', 'match' => ['sentmessages'], 'hoverClass' => 'hover:font-semibold'],
['label' => 'Emergency Messages', 'icon' => 'fa-solid fa-triangle-exclamation', 'route' => '/admin/emergency', 'match' => ['emergency'], 'hoverClass' => 'hover:font-semibold'],
['label' => 'Feedbacks', 'icon' => 'fa-solid fa-comment-dots', 'route' => '/admin/feedbacks', 'match' => ['feedbacks', 'feedback'], 'hoverClass' => 'hover:font-semibold'],
],
],

[
'label' => 'Media Files', 'icon' => 'fa-solid fa-folder-open', 'route' => '#',
'match' => ['files', 'file', 'magazines', 'magazine', 'videos'], 'hoverClass' => '',
'children' => [
...(config('gvideoroom.enabled') && class_exists('Gegok12\Videoroom\Models\VideoConference') ? [
['label' => 'Files', 'icon' => 'fa-regular fa-file', 'route' => 'admin/files', 'match' => ['files', 'file'], 'hoverClass' => 'hover:font-semibold'],
] : []),
['label' => 'Magazine', 'icon' => 'fa-solid fa-book-open', 'route' => '/admin/magazines', 'match' => ['magazines', 'magazine'], 'hoverClass' => 'hover:font-semibold'],
],
],

[
'label' => 'Payroll', 'icon' => 'fa-solid fa-money-check', 'route' => '#',
'segment' => 3, 'match' => ['template', 'templates', 'payslip', 'payslips', 'salary', 'transaction'], 'hoverClass' => 'hover:bg-light-green-900',
'children' => [
['label' => 'Template', 'icon' => 'fa-regular fa-file-lines', 'route' => '/accountant/payroll/template', 'segment' => 3, 'match' => ['template', 'templates'], 'hoverClass' => 'hover:font-semibold'],
['label' => 'Salary', 'icon' => 'fa-solid fa-money-bill-wave', 'route' => '/accountant/payroll/salary', 'segment' => 3, 'match' => ['salary'], 'hoverClass' => 'hover:font-semibold'],
['label' => 'Payroll', 'icon' => 'fa-solid fa-file-invoice-dollar', 'route' => '/accountant/payroll/payslip', 'segment' => 3, 'match' => ['payslip'], 'hoverClass' => 'hover:font-semibold'],
['label' => 'Transaction', 'icon' => 'fa-solid fa-money-bill-transfer', 'route' => '/accountant/payroll/transaction', 'segment' => 3, 'match' => ['transaction'], 'hoverClass' => 'hover:font-semibold'],
],
],

// NOTE: "Tools" (with its nested withToolsMenuFor plugin hook) is hand-authored
// as raw Blade further below, after this array is rendered - it cannot be expressed
// in this plain-array schema because it needs to run a foreach hook inside its own <ul>.

    ['label' => 'Reports', 'icon' => 'fa-solid fa-chart-column', 'route' => '/admin/reports', 'match' => ['reports', 'report'], 'hoverClass' => ''],

    // Upgrades (Purchase Modules/Purchase History) moved to the siteadmin
    // portal -- see routes/siteadmin.php.

    // Activity Log and Settings are rendered after Tools, further below --
    // Activity Log moved into the Tools dropdown; Settings is kept as the
    // very last item in the sidebar.

    ];
    @endphp
    <ul class="list-reset text-sm">
        @foreach($coreMenu as $item)
        <x-menu-item :item="$item" />
        @endforeach

        {{-- Hand-authored exception: "Tools" cannot be expressed in the plain-array schema above
         because it needs to run the withToolsMenuFor plugin hook inside its own <ul>, nested
         one level in. Kept verbatim from the original layouts/admin/menu.blade.php. --}}
        @php
        $toolsClass='';
        $toolsArray=array('add','register');
        if(\Request()->segment('2') == 'attendance' && in_array(\Request()->segment('4'), $toolsArray))
        {
        $toolsClass='active';
        }
        @endphp
        <li class="relative py-3 px-3 hover:bg-light-green-900 {{$toolsClass}}">
            <a href="#" class="flex items-center">
                <svg class="w-5 h-5 fill-current text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z" />
                </svg>
                <span class="mx-3 whitespace-no-wrap flex items-center justify-between w-10/12">Tools <img src="{{url('images/right-arrow.svg')}}" class="w-2 h-2"> </span>
            </a>
            <ul class="list-reset sites-sidebar bottom-0" style="top: auto;">
                <li class="py-3 px-3 hover:font-semibold {{Request::segment ('4') == 'register' ? 'active':''}}">
                    <a href="{{url('/admin/attendance/staff/register')}}" class="flex items-center">
                        <svg class="w-5 h-5 fill-current text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z" />
                        </svg>
                        <span class="mx-3 whitespace-no-wrap">Staff Attendance Register</span>
                    </a>
                </li>
                <li class="py-3 px-3 hover:font-semibold {{Request::segment ('4') == 'register' ? 'active':''}}">
                    <a href="{{url('/admin/attendance/student/register')}}" class="flex items-center">
                        <svg class="w-5 h-5 fill-current text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z" />
                        </svg>
                        <span class="mx-3 whitespace-no-wrap">Student Attendance Register</span>
                    </a>
                </li>

                <x-menu-item :item="['label' => 'Notice Board', 'icon' => 'fa-solid fa-bullhorn', 'route' => '/admin/notices', 'match' => ['notices', 'notice'], 'hoverClass' => 'hover:font-semibold']" />
                <x-menu-item :item="['label' => 'Home Works', 'icon' => 'fa-solid fa-book', 'route' => '/admin/homeworks', 'match' => ['homeworks', 'homework'], 'hoverClass' => 'hover:font-semibold']" />
                <x-menu-item :item="['label' => 'Telephone Directory', 'icon' => 'fa-solid fa-address-book', 'route' => '/admin/phonenumbers', 'match' => ['phonenumbers'], 'hoverClass' => 'hover:font-semibold']" />
                <x-menu-item :item="['label' => 'Disciplinary Records', 'icon' => 'fa-solid fa-gavel', 'route' => '/admin/disciplines', 'match' => ['disciplines', 'discipline'], 'hoverClass' => 'hover:font-semibold']" />
                <x-menu-item :item="['label' => 'Activity Log', 'icon' => 'fa-solid fa-clock-rotate-left', 'route' => '/admin/activity', 'match' => ['activity'], 'hoverClass' => 'hover:font-semibold']" />

                {{-- Plugin Tools-menu hook: any installed plugin with has_tools_menu=true
             and portal including admin gets its resources/views/plugins/{slug}/tools-menu.blade.php
             included here automatically, so new plugins never require editing this file. --}}
                @foreach(\App\Models\Plugin::cachedHook('withToolsMenuFor', 'admin') as $installedPlugin)
                @includeIf($installedPlugin->toolsMenuViewName())
                @endforeach
            </ul>
        </li>

        {{-- Apps & Add-ons: every installed plugin's own menu.blade.php partial
         renders its own <x-menu-item> directly (has_menu=true, portal=admin),
         so this can't be expressed in the plain-array schema above. Unlike
         "Tools" above, this is an in-place accordion (click to expand
         downward, chevron rotates) rather than a hover flyout -- deliberately
         a different class than "sites-sidebar" (that one is the hover-flyout
         used by Tools/individual plugin dropdowns), toggled by
         public/js/custom.js. New plugins still never require editing this
         file. --}}
        <li class="relative py-3 px-3 hover:bg-light-green-900">
            <a href="#" class="flex items-center apps-addons-toggle">
                <i class="fa-solid fa-puzzle-piece text-lg w-5 text-center"></i>
                <span class="mx-3 whitespace-no-wrap flex items-center justify-between w-10/12">
                    Apps &amp; Add-ons
                    <i class="fa-solid fa-chevron-down text-xs apps-addons-chevron"></i>
                </span>
            </a>
            <ul class="list-reset apps-addons-menu hidden">
                @foreach(\App\Models\Plugin::cachedHook('withMenuFor', 'admin') as $installedPlugin)
                @includeIf($installedPlugin->menuViewName('admin'))
                @endforeach
            </ul>
        </li>

        {{-- Settings is rendered last, after Tools and every plugin menu hook,
         so it always stays the final item in the sidebar. Single flat link
         (not a dropdown) -- clicking it lands on a dedicated settings-layout
         page whose own sidebar (layouts/admin/settings-menu.blade.php)
         replaces this one for the whole Settings section (School Details,
         Academic Years, Admissions, Holidays, Promotions, Leave Master, SMS
         Templates, Countries/States/Cities, General/SEO/Maintenance
         Settings, Standards). --}}
        <x-menu-item :item="[
        'label' => 'Settings', 'icon' => 'fa-solid fa-gear', 'route' => '/admin/settings',
        'match' => ['schooldetails', 'academics', 'academic', 'promotion', 'leavetypes', 'leavetype', 'examrules', 'holidays', 'holiday', 'admissions', 'admission', 'admission-payment-codes', 'setting', 'settings'],
        'hoverClass' => '',
    ]" />
    </ul>