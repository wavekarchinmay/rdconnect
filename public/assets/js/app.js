(function () {
    "use strict";

    var RDC = window.RDC || (window.RDC = {});
    var TOAST_KEY = "rdc_toast";

    function baseUrl() {
        if (RDC.baseUrl) {
            return String(RDC.baseUrl).replace(/\/+$/, "");
        }
        if (typeof window.BASE_URL === "string") {
            return window.BASE_URL.replace(/\/+$/, "");
        }
        return "";
    }

    function csrfToken() {
        if (RDC.csrf) {
            return String(RDC.csrf);
        }
        if (typeof window.CSRF_TOKEN === "string") {
            return window.CSRF_TOKEN;
        }
        var input = document.querySelector('input[name="csrf_token"]');
        return input ? input.value : "";
    }

    function toastStack() {
        var stack = document.getElementById("rdc-toasts");
        if (!stack) {
            stack = document.createElement("div");
            stack.id = "rdc-toasts";
            stack.className = "rdc-toast-stack";
            stack.setAttribute("aria-live", "polite");
            stack.setAttribute("aria-atomic", "true");
            document.body.appendChild(stack);
        }
        return stack;
    }

    function iconFor(status) {
        if (status === "success") {
            return "bi-check-circle-fill";
        }
        if (status === "warning") {
            return "bi-exclamation-circle-fill";
        }
        return "bi-exclamation-triangle-fill";
    }

    function durationFor(status) {
        if (status === "success") {
            return 4200;
        }
        if (status === "warning") {
            return 6500;
        }
        return 8000;
    }

    function notify(status, message) {
        if (!message) {
            return;
        }
        status = status === "success" || status === "warning" ? status : "error";
        var el = document.createElement("div");
        el.className = "rdc-toast rdc-toast-" + status;
        el.setAttribute("role", "status");
        el.innerHTML =
            '<span class="rdc-toast-icon"><i class="bi ' + iconFor(status) + '"></i></span>' +
            '<div class="rdc-toast-body"></div>' +
            '<button type="button" class="rdc-toast-close" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>';
        el.querySelector(".rdc-toast-body").textContent = message;
        toastStack().appendChild(el);

        var hide = function () {
            if (el.dataset.closing) {
                return;
            }
            el.dataset.closing = "1";
            el.classList.add("is-out");
            setTimeout(function () {
                if (el.parentNode) {
                    el.parentNode.removeChild(el);
                }
            }, 220);
        };
        el.querySelector(".rdc-toast-close").addEventListener("click", hide);
        setTimeout(hide, durationFor(status));
    }

    RDC.notify = notify;

    function stashToast(status, message) {
        if (!message) {
            return;
        }
        try {
            sessionStorage.setItem(TOAST_KEY, JSON.stringify({
                status: status || "error",
                message: message,
                t: Date.now()
            }));
        } catch (e) {}
    }

    function consumeStashedToast() {
        try {
            var raw = sessionStorage.getItem(TOAST_KEY);
            if (!raw) {
                return;
            }
            sessionStorage.removeItem(TOAST_KEY);
            var data = JSON.parse(raw);
            if (data && data.message && data.t && (Date.now() - data.t) < 30000) {
                notify(data.status, data.message);
            }
        } catch (e) {}
    }

    function normalizePath(pathname) {
        var p = (pathname || "/").replace(/\/+$/, "") || "/";
        p = p.replace(/\/public(?=\/|$)/, "");
        return p || "/";
    }

    function samePath(url) {
        try {
            var target = new URL(url, window.location.href);
            return normalizePath(target.pathname) === normalizePath(window.location.pathname);
        } catch (e) {
            return false;
        }
    }

    function isAuthPage() {
        return /\/(login\/twofactor|login|setup)$/.test(normalizePath(window.location.pathname));
    }

    function isLoginUrl(url) {
        try {
            return /\/login$/.test(normalizePath(new URL(url, window.location.href).pathname));
        } catch (e) {
            return false;
        }
    }

    function setFormBusy(form, busy) {
        form.classList.toggle("rdc-form-busy", !!busy);
        var controls = form.querySelectorAll("button, input[type=submit]");
        for (var i = 0; i < controls.length; i++) {
            if (busy) {
                if (!controls[i].disabled) {
                    controls[i].dataset.rdcWasDisabled = "0";
                    controls[i].disabled = true;
                }
            } else if (controls[i].dataset.rdcWasDisabled === "0") {
                controls[i].disabled = false;
                delete controls[i].dataset.rdcWasDisabled;
            }
        }
    }

    function softReload() {
        return fetch(window.location.href, {
            method: "GET",
            credentials: "same-origin",
            headers: { Accept: "text/html" }
        })
            .then(function (res) {
                return res.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, "text/html");
                var nextMain = doc.querySelector("main.container-fluid, main");
                var curMain = document.querySelector("main.container-fluid, main");
                if (nextMain && curMain) {
                    var y = window.scrollY;
                    curMain.innerHTML = nextMain.innerHTML;
                    if (doc.title) {
                        document.title = doc.title;
                    }
                    window.scrollTo(0, y);
                    return;
                }
                window.location.reload();
            })
            .catch(function () {
                window.location.reload();
            });
    }

    function applyAjaxResult(data) {
        data = data || {};
        var status = data.status || (data.error ? "error" : "success");
        var message = data.message || data.error || "";
        var redirect = data.redirect || null;

        if (data.reload) {
            stashToast(status, message);
            window.location.href = redirect || window.location.href;
            return;
        }

        if (status === "error") {
            if (message) {
                notify("error", message);
            }
            if (redirect && !samePath(redirect) && isLoginUrl(redirect) && !isAuthPage()) {
                stashToast("error", message);
                window.location.href = redirect;
            }
            return;
        }

        if (redirect && !samePath(redirect)) {
            stashToast(status, message);
            window.location.href = redirect;
            return;
        }

        if (message) {
            notify(status, message);
        }
        if (redirect && samePath(redirect)) {
            softReload();
        }
    }

    function submitAjax(form) {
        var action = form.getAttribute("action") || window.location.href;
        var body = new FormData(form);
        body.append("_ajax", "1");
        var token = csrfToken();
        if (token && !body.has("csrf_token")) {
            body.append("csrf_token", token);
        }

        setFormBusy(form, true);
        fetch(action, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": token,
                Accept: "application/json"
            },
            body: body
        })
            .then(function (response) {
                var ct = response.headers.get("content-type") || "";
                if (ct.indexOf("application/json") !== -1) {
                    return response.json().then(function (data) {
                        return { data: data, response: response };
                    });
                }
                return response.text().then(function (text) {
                    return { html: text, response: response };
                });
            })
            .then(function (result) {
                setFormBusy(form, false);
                if (result.data) {
                    applyAjaxResult(result.data);
                    return;
                }
                if (result.response && result.response.ok && result.html) {
                    document.open();
                    document.write(result.html);
                    document.close();
                    return;
                }
                notify("error", "Unexpected response from the server. Please try again.");
            })
            .catch(function () {
                setFormBusy(form, false);
                notify("error", "Network error. Please check your connection and try again.");
            });
    }

    function shouldSkip(form) {
        if (!(form instanceof HTMLFormElement)) {
            return true;
        }
        if ((form.getAttribute("method") || "get").toLowerCase() !== "post") {
            return true;
        }
        if (form.hasAttribute("data-no-ajax")) {
            return true;
        }
        var enc = (form.getAttribute("enctype") || "").toLowerCase();
        if (enc === "multipart/form-data") {
            return true;
        }
        if (form.querySelector('input[type="file"]')) {
            return true;
        }
        return false;
    }

    document.addEventListener("submit", function (event) {
        if (event.defaultPrevented) {
            return;
        }
        var form = event.target;
        if (shouldSkip(form)) {
            return;
        }
        event.preventDefault();
        submitAjax(form);
    });

    document.addEventListener("DOMContentLoaded", function () {
        consumeStashedToast();
        if (RDC.flash && RDC.flash.message) {
            notify(RDC.flash.status, RDC.flash.message);
            RDC.flash = null;
        }
    });
})();
