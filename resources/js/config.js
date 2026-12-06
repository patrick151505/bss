/**
 * Theme: Konrix - Responsive Tailwind Admin Dashboard
 * Author: coderthemes
 * Module/App: Theme Config Js
 */

(function () {

    // localStorage, not sessionStorage: the theme choice should survive closing
    // the tab and restarting the browser. Kept in sync with the pre-paint script
    // in layouts/vertical.blade.php and the writer in app.js.
    var savedConfig = localStorage.getItem("__CONFIG__");

    var defaultConfig = {
        direction: "ltr",
        theme: "dark",
        layout: {
            width: "default",  // Boxed width Only available at large resolutions > 1600px (xl)
            position: "fixed",
        },
        topbar: {
            color: "light",
        },
        menu: {
            color: "dark",   // the side menu is always dark, in light mode too
        },
        sidenav: {
            view: "default"
        },
    };

    const html = document.getElementsByTagName("html")[0];

    let config = Object.assign(JSON.parse(JSON.stringify(defaultConfig)), {});

    config.direction = html.getAttribute("dir") || defaultConfig.direction;
    config.theme = html.getAttribute("data-mode") || defaultConfig.theme;
    config.layout.width = html.getAttribute("data-layout-width") || defaultConfig.layout.width;
    config.layout.position = html.getAttribute("data-layout-position") || defaultConfig.layout.position;
    config.topbar.color = html.getAttribute("data-topbar-color") || defaultConfig.topbar.color;
    config.menu.color = html.getAttribute("data-menu-color") || defaultConfig.menu.color;
    // The pre-paint script may already have applied the remembered collapse; the
    // page's own view is then kept in data-sidenav-base.
    var baseView = html.getAttribute("data-sidenav-base") || html.getAttribute("data-sidenav-view");
    config.sidenav.view = baseView || defaultConfig.sidenav.view;

    window.defaultConfig = JSON.parse(JSON.stringify(config));

    if (savedConfig !== null) {
        config = JSON.parse(savedConfig);
        config.sidenav.view = baseView || defaultConfig.sidenav.view;
    }

    config.menu.color = "dark";   // ignore an older saved "light" menu choice
    window.config = config;


    if (config) {
        html.setAttribute("dir", config.direction);
        html.setAttribute("data-mode", config.theme);
        html.setAttribute("data-layout-width", config.layout.width);
        html.setAttribute("data-layout-position", config.layout.position);
        html.setAttribute("data-topbar-color", config.topbar.color);
        html.setAttribute("data-menu-color", config.menu.color);

        if (window.innerWidth <= 1140) {
            html.setAttribute("data-sidenav-view", "mobile");
        } else {
            var toggled = null;
            try { toggled = localStorage.getItem("__SIDENAV_TOGGLED__"); } catch (e) {}
            var views = ["default", "sm", "md", "hidden", "hover", "hover-active"];
            html.setAttribute("data-sidenav-view", views.indexOf(toggled) !== -1 ? toggled : config.sidenav.view);
        }
    }
})();
