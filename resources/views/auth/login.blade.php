@extends('layouts.empty')

@section('content')
<div class="w-full min-h-screen flex flex-col mx-2  lg:mx-0 md:mx-0">
  <div class="flex-1 flex flex-col items-center justify-center">
    @include('layouts.partials.logo')
    <div class="w-full lg:w-1/3 p-8 mx-auto bg-white relative">
      @include('partials.message')
      <div class="justify-content-center">

        <div class="rounded-full"></div>
        <div class="card">
          <div class="card-header   text-center text-2xl font-semibold tracking-wide">{{ __('Login') }}</div>
          <div class="card-body">
            @if(\Config::get('settings.login_status', 1)==0)
            <div class="alert-box success">
              Login page under maintenance
            </div>
            @else
            <form method="POST" action="{{ route('login') }}" aria-label="{{ __('Login') }}">
              @csrf
              <div class="lg:px-5 md:px-5">
                <div class="form-group my-8">
                  <!-- <label for="email" class="col-sm-4 col-form-label text-md-right">{{ __('E-Mail Address') }}</label> -->
                  <div class="relative">
                    <div class="input-group flex  w-full border-b border-gray-400">
                      <span class="input-group-addon w-6 flex items-center justify-center" style="color: #aaa;">
                        <svg class="fill-current w-4 h-4" version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                          viewBox="0 0 512 512" style="enable-background:new 0 0 512 512;" xml:space="preserve">
                          <g>
                            <g>
                              <path d="M469.333,64H42.667C19.135,64,0,83.135,0,106.667v298.667C0,428.865,19.135,448,42.667,448h426.667
            C492.865,448,512,428.865,512,405.333V106.667C512,83.135,492.865,64,469.333,64z M42.667,85.333h426.667
            c1.572,0,2.957,0.573,4.432,0.897c-36.939,33.807-159.423,145.859-202.286,184.478c-3.354,3.021-8.76,6.625-15.479,6.625
            s-12.125-3.604-15.49-6.635C197.652,232.085,75.161,120.027,38.228,86.232C39.706,85.908,41.094,85.333,42.667,85.333z
             M21.333,405.333V106.667c0-2.09,0.63-3.986,1.194-5.896c28.272,25.876,113.736,104.06,169.152,154.453
            C136.443,302.671,50.957,383.719,22.46,410.893C21.957,409.079,21.333,407.305,21.333,405.333z M469.333,426.667H42.667
            c-1.704,0-3.219-0.594-4.81-0.974c29.447-28.072,115.477-109.586,169.742-156.009c7.074,6.417,13.536,12.268,18.63,16.858
            c8.792,7.938,19.083,12.125,29.771,12.125s20.979-4.188,29.76-12.115c5.096-4.592,11.563-10.448,18.641-16.868
            c54.268,46.418,140.286,127.926,169.742,156.009C472.552,426.073,471.039,426.667,469.333,426.667z M490.667,405.333
            c0,1.971-0.624,3.746-1.126,5.56c-28.508-27.188-113.984-108.227-169.219-155.668c55.418-50.393,140.869-128.57,169.151-154.456
            c0.564,1.91,1.194,3.807,1.194,5.897V405.333z" />
                            </g>
                          </g>
                        </svg>
                      </span>
                      <input id="email" type="text" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }} px-2 py-2 w-full text-sm focus:outline-none inputAnimation" placeholder="" name="email" value="{{ old('email') }}" required>
                      <label for="email" class="control-label text-sm">E-Mail Address/ Registration Number</label>
                    </div>

                  </div>
                  @if ($errors->has('email'))
                  <span class="invalid-feedback text-red-500 text-xs font-semibold" role="alert">
                    {{ $errors->first('email') }}
                  </span>
                  @endif
                </div>
                <div class="form-group mt-8 mb-3">
                  <!-- <label for="password" class="col-md-4 col-form-label text-md-right">{{ __('Password') }}</label> -->
                  <div class="relative">
                    <div class="input-group flex  w-full border-b border-gray-400">
                      <span class="input-group-addon w-6 flex items-center justify-center" style="color: #aaa;">

                        <svg class="fill-current w-4 h-4" version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                          viewBox="0 0 477.867 477.867" style="enable-background:new 0 0 477.867 477.867;" xml:space="preserve">
                          <g>
                            <g>
                              <path d="M409.6,170.667h-17.067V153.6C392.439,68.808,323.725,0.094,238.933,0c-84.792,0.094-153.506,68.808-153.6,153.6v17.067
            H68.267c-9.426,0-17.067,7.641-17.067,17.067V460.8c0,9.426,7.641,17.067,17.067,17.067H409.6c9.426,0,17.067-7.641,17.067-17.067
            V187.733C426.667,178.308,419.026,170.667,409.6,170.667z M119.467,153.6c0-65.98,53.487-119.467,119.467-119.467
            S358.4,87.62,358.4,153.6v17.067H119.467V153.6z M392.533,443.733h-307.2V204.8h307.2V443.733z" />
                            </g>
                          </g>
                          <g>
                            <g>
                              <path d="M287.209,290.111c-7.211-20.472-26.571-34.152-48.276-34.111c-28.211-0.053-51.124,22.773-51.177,50.984
            c-0.041,21.705,13.639,41.065,34.111,48.276v37.274c0,9.426,7.641,17.067,17.067,17.067S256,401.959,256,392.533V355.26
            C282.609,345.888,296.582,316.719,287.209,290.111z M238.933,324.267c-9.426,0-17.067-7.641-17.067-17.067
            s7.641-17.067,17.067-17.067S256,297.774,256,307.2S248.359,324.267,238.933,324.267z" />
                            </g>
                          </g>
                        </svg>

                      </span>
                      <input id="password" placeholder="" type="password" class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }} px-2 py-2 w-full  text-sm focus:outline-none inputAnimation" name="password" required>
                      <label for="password" class="control-label text-sm">Password</label>
                    </div>
                  </div>
                  @if ($errors->has('password'))
                  <span class="invalid-feedback text-red-500 text-xs" role="alert">
                    <strong>{{ $errors->first('password') }}</strong>
                  </span>
                  @endif
                </div>
                <div class="form-group pt-4">
                  <div class="flex justify-between">
                    <div class="form-check flex items-center">
                      <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                      <label class="form-check-label  text-sm mx-1" for="remember">
                        {{ __('Remember Me') }}
                      </label>
                    </div>
                    <!-- <div>
                      <a class="form-check-label text-xs" href="{{ route('password.request') }}">
                        {{ __('Forgot Your Password?') }}
                      </a>
                    </div> -->
                  </div>
                </div>
                <div class="form-group  py-8 flex justify-between">
                  <div class="w-full z-40">
                    <button type="submit" class="btn bg-red-600 text-white uppercase px-8 py-1 tracking-wider w-full z-40" id="login">
                      {{ __('Login') }}
                    </button>
                  </div>

                </div>
                <div>
                  <!-- <p class="form-check-label text-center tracking-wider">To Create an Account click <a href="{{ url('/register') }}" class="underline text-blue-500">Signup</a></p> -->
                </div>
              </div>
            </form>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="w-full lg:w-1/3 mx-auto border-2 border-gray-300 min-h-[4rem] mb-6"></div>
    <div class="w-full lg:w-1/2 mx-auto flex flex-wrap gap-1">
      <button type="button" onclick="document.getElementById('demoPasswordModal').classList.remove('hidden')" class="flex-1 min-w-[22%] bg-red-800 text-white text-xs font-bold uppercase tracking-wide px-2 py-3 border-2 border-yellow-700">
        {{ __('Demo Passwords') }}
      </button>
      <button type="button" onclick="document.getElementById('downloadAppModal').classList.remove('hidden')" class="flex-1 min-w-[22%] bg-red-800 text-white text-xs font-bold uppercase tracking-wide px-2 py-3 border-2 border-yellow-700">
        {{ __('Download Mobile App') }}
      </button>
      <button type="button" onclick="document.getElementById('howToUseModal').classList.remove('hidden')" class="flex-1 min-w-[22%] bg-red-800 text-white text-xs font-bold uppercase tracking-wide px-2 py-3 border-2 border-yellow-700">
        {{ __('How to Use Mobile App') }}
      </button>
      <button type="button" onclick="document.getElementById('contactSupportModal').classList.remove('hidden')" class="flex-1 min-w-[22%] bg-green-600 text-white text-xs font-bold uppercase tracking-wide px-2 py-3">
        {{ __('Contact Support') }}
      </button>
    </div>
  </div>

  <div id="demoPasswordModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 px-4" onclick="if(event.target===this){this.classList.add('hidden')}">
    <div class="bg-white rounded shadow-lg w-full max-w-md max-h-[85vh] overflow-y-auto p-6 relative">
      <button type="button" onclick="document.getElementById('demoPasswordModal').classList.add('hidden')" class="absolute top-2 right-3 text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
      <h3 class="text-lg font-bold mb-4 text-center">{{ __('Demo Login Details') }}</h3>
      @php
        $demoLogins = [
          ['role' => 'Admin', 'id_label' => 'Email', 'id_value' => 'demoschool@mailinator.com', 'password' => 'password'],
          ['role' => 'Accountant', 'id_label' => 'Email', 'id_value' => 'accountant1@mailinator.com', 'password' => 'password'],
          ['role' => 'Receptionist', 'id_label' => 'Email', 'id_value' => 'receptionist1@mailinator.com', 'password' => 'password'],
          ['role' => 'Teacher (Web Login)', 'id_label' => 'Email', 'id_value' => 'reeceaufderhar1833@mailinator.com', 'password' => 'password'],
          ['role' => 'Librarian', 'id_label' => 'Email', 'id_value' => 'librarian1@mailinator.com', 'password' => 'password'],
          ['role' => 'Parent App', 'id_label' => 'Mobile', 'id_value' => '2535713428', 'password' => 'password'],
          ['role' => 'Teacher App', 'id_label' => 'Phone Number', 'id_value' => '9927342926', 'password' => 'password'],
        ];
      @endphp
      <div class="divide-y divide-gray-200 text-sm">
        @foreach($demoLogins as $login)
        <div class="py-3">
          <div class="font-semibold text-red-700 uppercase text-xs mb-1">{{ $login['role'] }}</div>
          <div class="flex items-center gap-2">
            <span>{{ $login['id_label'] }}: {{ $login['id_value'] }}</span>
            <span class="flex items-center gap-1.5 flex-shrink-0">
              <span class="copied-label text-green-600 text-xs font-semibold hidden">{{ __('Copied!') }}</span>
              <button type="button" onclick="copyDemoText(this, '{{ $login['id_value'] }}')" class="copy-btn text-gray-400 hover:text-blue-600" title="{{ __('Copy') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"></path></svg>
              </button>
            </span>
          </div>
          <div class="flex items-center gap-2">
            <span>Password: {{ $login['password'] }}</span>
            <span class="flex items-center gap-1.5 flex-shrink-0">
              <span class="copied-label text-green-600 text-xs font-semibold hidden">{{ __('Copied!') }}</span>
              <button type="button" onclick="copyDemoText(this, '{{ $login['password'] }}')" class="copy-btn text-gray-400 hover:text-blue-600" title="{{ __('Copy') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"></path></svg>
              </button>
            </span>
          </div>
        </div>
        @endforeach
      </div>
    </div>
  </div>

  <script>
    function copyDemoText(btn, text) {
      const showCopied = () => {
        const wrapper = btn.closest('span.flex');
        const label = wrapper ? wrapper.querySelector('.copied-label') : null;
        const original = btn.innerHTML;
        btn.innerHTML = '<svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>';
        if (label) label.classList.remove('hidden');
        setTimeout(() => {
          btn.innerHTML = original;
          if (label) label.classList.add('hidden');
        }, 1200);
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(showCopied);
        return;
      }

      // Fallback for non-secure contexts (plain http on a non-localhost
      // domain), where navigator.clipboard is not exposed by the browser.
      const textarea = document.createElement('textarea');
      textarea.value = text;
      textarea.style.position = 'fixed';
      textarea.style.left = '-9999px';
      document.body.appendChild(textarea);
      textarea.focus();
      textarea.select();
      document.execCommand('copy');
      document.body.removeChild(textarea);
      showCopied();
    }
  </script>

  <div id="downloadAppModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 px-4" onclick="if(event.target===this){this.classList.add('hidden')}">
    <div class="bg-white rounded shadow-lg w-full max-w-md max-h-[85vh] overflow-y-auto p-6 relative">
      <button type="button" onclick="document.getElementById('downloadAppModal').classList.add('hidden')" class="absolute top-2 right-3 text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
      <h3 class="text-lg font-bold mb-4 text-center">{{ __('Download Mobile App') }}</h3>
      <div class="divide-y divide-gray-200 text-sm">
        <div class="py-4 flex items-center justify-between">
          <span class="font-semibold">GegoK12 Parent: School App</span>
          <a href="https://play.google.com/store/apps/details?id=com.gegok12.parent" target="_blank" rel="noopener" class="bg-red-800 text-white text-xs font-bold uppercase tracking-wide px-4 py-2 whitespace-nowrap">
            {{ __('Google Play') }}
          </a>
        </div>
        <div class="py-4 flex items-center justify-between">
          <span class="font-semibold">GegoK12 Teacher App</span>
          <a href="https://play.google.com/store/apps/details?id=com.gegok12.teacherapp" target="_blank" rel="noopener" class="bg-red-800 text-white text-xs font-bold uppercase tracking-wide px-4 py-2 whitespace-nowrap">
            {{ __('Google Play') }}
          </a>
        </div>
      </div>
    </div>
  </div>

  <div id="contactSupportModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 px-4" onclick="if(event.target===this){this.classList.add('hidden')}">
    <div class="bg-white rounded shadow-lg w-full max-w-md max-h-[85vh] overflow-y-auto p-6 relative">
      <button type="button" onclick="document.getElementById('contactSupportModal').classList.add('hidden')" class="absolute top-2 right-3 text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
      <h3 class="text-lg font-bold mb-1 text-center">{{ __('GegoSoft Technologies') }}</h3>
      <p class="text-xs text-center text-gray-500 mb-4">{{ __('Software Development Company in Madurai') }}</p>
      <div class="divide-y divide-gray-200 text-sm">

        <div class="py-3">
          <div class="font-semibold text-red-700 uppercase text-xs mb-1">{{ __('WhatsApp') }}</div>
          <div><a href="https://wa.me/919150518408" target="_blank" rel="noopener" class="text-blue-600 hover:underline">+91 9150518408</a></div>
        </div>
        <div class="py-3">
          <div class="font-semibold text-red-700 uppercase text-xs mb-1">{{ __('Sales Support') }}</div>
          <div>Mr. J Earnest</div>
          <div><a href="tel:+919843033406" class="text-blue-600 hover:underline">+91 984 303 3406</a></div>
          <div><a href="mailto:hello@gegok12.com" class="text-blue-600 hover:underline">hello@gegok12.com</a></div>
        </div>
        <div class="py-3">
          <div class="font-semibold text-red-700 uppercase text-xs mb-1">Contact Us</div>
          <div class="py-3"><a href="https://gegok12.com/contact-us/" target="_blank" rel="noopener" class="text-blue-600 hover:underline">https://gegok12.com/contact-us/</a></div>
        </div>
      </div>
    </div>
  </div>

  <div id="howToUseModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 px-4" onclick="if(event.target===this){this.classList.add('hidden')}">
    <div class="bg-white rounded shadow-lg w-full max-w-md max-h-[85vh] overflow-y-auto p-6 relative">
      <button type="button" onclick="document.getElementById('howToUseModal').classList.add('hidden')" class="absolute top-2 right-3 text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
      <h3 class="text-lg font-bold mb-4 text-center">{{ __('How to Use the Mobile App') }}</h3>

      <div class="flex flex-col items-center text-center mb-5">
        <div class="p-3 bg-white border-2 border-dashed border-indigo-200 rounded-xl">
          {!! QrCode::size(150)->generate(json_encode(['domain_name' => request()->getHost()])) !!}
        </div>
        <p class="text-xs text-gray-400 mt-2 flex items-center justify-center gap-1">
          <svg class="w-3.5 h-3.5 fill-current text-gray-400" viewBox="0 0 24 24">
            <path d="M7 2C5.9 2 5 2.9 5 4v16c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2H7zm5 18c-.83 0-1.5-.67-1.5-1.5S11.17 17 12 17s1.5.67 1.5 1.5S12.83 20 12 20zM17 16H7V5h10v11z" />
          </svg>
          {{ __('Scan with the GegoK12 Mobile App') }}
        </p>
      </div>

      <p class="text-sm font-semibold text-gray-700 mb-3">{{ __('How to scan your School QR Code') }}</p>

      <div class="relative pl-9">
        <span class="absolute left-3.5 top-1 bottom-1 border-l-2 border-dashed border-indigo-100"></span>

        <div class="relative flex items-start gap-3 pb-4">
          <span class="absolute text-black text-md font-bold" style="left:-35px">1)</span>
          <p class="text-sm text-gray-600">Open the GegoK12 mobile app on your phone</p>
        </div>

        <div class="relative flex items-start gap-3 pb-4">
          <span class="absolute text-black text-md font-bold" style="left:-35px">2)</span>
          <p class="text-sm text-gray-600">Tap the <span class="font-semibold text-gray-800">QR Scanner</span> icon on the home screen</p>
        </div>

        <div class="relative flex items-start gap-3 pb-4">
          <span class="absolute text-black text-md font-bold" style="left:-35px">3)</span>
          <p class="text-sm text-gray-600">Point your camera at your School QR Code, shown on your dashboard once you've logged in on the web at least once</p>
        </div>

        <div class="relative flex items-start gap-3">
          <span class="absolute flex items-center justify-center w-5 h-5 rounded-full bg-green-500 text-white" style="left:-35px">
            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
              <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z" />
            </svg>
          </span>
          <p class="text-sm text-gray-600">You're all set! You'll be signed in to your school instantly</p>
        </div>
      </div>
    </div>
  </div>
  @endsection