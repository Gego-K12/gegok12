window._ = require("lodash");
window.Popper = require("popper.js").default;

/**
 * We'll load jQuery and the Bootstrap jQuery plugin which provides support
 * for JavaScript based Bootstrap features such as modals and tabs. This
 * code may be modified to fit the specific needs of your application.
 */

try {
    window.$ = window.jQuery = require("jquery");

    require("bootstrap");
} catch (e) {}

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

// window.axios = require("axios");
window.axios = require("axios").default;


window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

/**
 * Next we will register the CSRF Token as a common header with Axios so that
 * all outgoing HTTP requests automatically have it attached. This is just
 * a simple convenience so we don't have to attach every token manually.
 */

let token = document.head.querySelector('meta[name="csrf-token"]');

if (token) {
    window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
} else {
    console.error(
        "CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token"
    );
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

import Echo from "laravel-echo";

// Stays a global: add-on views call `new Pusher(...)` directly.
window.Pusher = require("pusher-js");

// Mix fills MIX_PUSHER_APP_KEY in at build time from .env. pusher-js throws
// on a missing key, which stopped app.js before any Vue component mounted.
// Without a key, use Echo's no-op "null" broadcaster instead: window.Echo
// keeps its whole channel API for core and add-ons, and nothing connects to
// Pusher. Its interceptors stay off so requests carry no fake X-Socket-ID
// (the Pusher PHP SDK rejects one on ->toOthers() broadcasts). Live updates
// need assets built with the site's own key.
const pusherKey = process.env.MIX_PUSHER_APP_KEY;

window.Echo = new Echo(
    pusherKey
        ? {
              broadcaster: "pusher",
              key: pusherKey,
              cluster: process.env.MIX_PUSHER_APP_CLUSTER,
              forceTLS: true,
          }
        : { broadcaster: "null", withoutInterceptors: true }
);

// window.Echo = new Echo({
//     broadcaster: "pusher",
//     key: process.env.MIX_PUSHER_APP_KEY,
//     cluster: process.env.MIX_PUSHER_APP_CLUSTER,
//     wsHost: window.location.hostname,
//     wsPort: 6001,
//     encrypted: false,
//     disableStats: true,
//     forceTLS: false
// });
