"""Run against a disposable mutisite-ipqa-* Compose project with fixture.php loaded."""
import base64
from http.client import HTTPConnection
from http.cookies import SimpleCookie
import json
from pathlib import Path
import re
import subprocess
import sys
from urllib.parse import urlencode, urlsplit

ROOT = Path(__file__).resolve().parents[2]
ENV_FILE = Path(sys.argv[1]).resolve()
CONFIG = dict(line.split("=", 1) for line in ENV_FILE.read_text().splitlines() if "=" in line)
assert CONFIG["COMPOSE_PROJECT_NAME"].startswith("mutisite-ipqa-")
assert CONFIG["NETWORK_URL"] == "https://admin-ip-a.test"
PORT = int(CONFIG["HTTP_PORT"])
COMPOSE = ["docker", "compose", "--env-file", str(ENV_FILE), "--project-name", CONFIG["COMPOSE_PROJECT_NAME"]]
ALLOWED = "198.51.100.42"
OUTSIDE = "203.0.113.92"


def run(*command, fail=False):
    result = subprocess.run(command, cwd=ROOT, text=True, capture_output=True, timeout=90)
    if fail:
        assert result.returncode != 0, command
    elif result.returncode:
        raise RuntimeError(result.stderr)
    return result.stdout


def wp(*args, fail=False):
    return run(*COMPOSE, "--profile", "tools", "run", "--rm", "--no-deps", "-T", "wpcli", "wp", *args, fail=fail)


def check(label, result, status, text=None):
    assert result[0] == status, (label, status, result[0], result[1].get("location"))
    assert text is None or text in result[2], label
    print("PASS " + label, flush=True)


class Browser:
    def __init__(self, host="admin-ip-a.test", ip=OUTSIDE):
        self.host = host
        self.ip = ip
        self.cookies = {}

    def request(self, path, fields=None, headers=None):
        parts = urlsplit(path)
        assert parts.hostname in (None, self.host), path
        route = parts.path or "/"
        cookie = "; ".join(
            f"{name}={value}" for (name, cookie_path), value in self.cookies.items()
            if route.startswith(cookie_path)
        )
        request_headers = {"Host": self.host, "X-Forwarded-Proto": "https"}
        if self.ip:
            request_headers["X-Mutisite-Client-IP"] = self.ip
        if cookie:
            request_headers["Cookie"] = cookie
        if fields is not None:
            request_headers["Content-Type"] = "application/x-www-form-urlencoded"
        request_headers.update(headers or {})
        connection = HTTPConnection("127.0.0.1", PORT, timeout=30)
        connection.request("GET" if fields is None else "POST", route + ("?" + parts.query if parts.query else ""),
                           urlencode(fields) if fields is not None else None, request_headers)
        response = connection.getresponse()
        for name, value in response.getheaders():
            if name.lower() == "set-cookie":
                parsed = SimpleCookie()
                parsed.load(value)
                for key, morsel in parsed.items():
                    self.cookies[(key, morsel["path"] or "/")] = morsel.value
        output = response.status, {k.lower(): v for k, v in response.getheaders()}, response.read().decode(errors="replace")
        connection.close()
        return output


def form_nonce(body, field):
    match = re.search(r'<input[^>]+name="' + re.escape(field) + r'"[^>]+value="([^"]+)"', body)
    assert match is not None, field
    return match[1]


def basic(user, password):
    return {"Authorization": "Basic " + base64.b64encode(f"{user}:{password}".encode()).decode()}


def main():
    wp("eval", 'delete_network_option(get_current_network_id(), "mutisite_admin_ip_allowlist");')
    seed = json.loads(wp("admin-ip-qa", "seed"))
    guest = Browser()
    check("off mode leaves login available", guest.request("/wp-login.php"), 200)
    wp("admin-ip", "add", ALLOWED)
    wp("admin-ip", "add", "2001:db8:a:2::9/64")
    wp("admin-ip", "add", "0.0.0.0/0", fail=True)
    assert "2001:db8:a:2::/64" in wp("admin-ip", "status")
    wp("admin-ip", "observe")
    check("observe mode leaves login available", guest.request("/wp-login.php"), 200)
    assert "entry=login ip=" + OUTSIDE in run(*COMPOSE, "logs", "wordpress")
    wp("admin-ip", "enable")

    for host, prefix in [("admin-ip-a.test", ""), ("admin-ip-b.test", ""), ("admin-ip-a.test", "/sub")]:
        browser = Browser(host=host)
        result = browser.request(prefix + "/wp-login.php")
        check(host + prefix + " denies login", result, 403)
        assert "no-store" in result[1]["cache-control"]
        check(host + prefix + " denies admin", browser.request(prefix + "/wp-admin/"), 403)
        browser.ip = ALLOWED
        check(host + prefix + " allows WordPress login page", browser.request(prefix + "/wp-login.php"), 200)

    check("network admin denied", guest.request("/wp-admin/network/"), 403)
    check("POST to login denied", guest.request("/wp-login.php", {"log": "admin", "pwd": seed["admin_password"]}), 403)
    check("IPv6 CIDR permits a matching address", Browser(ip="2001:db8:a:2::dead").request("/wp-login.php"), 200)
    check("IPv6 outside the prefix is denied", Browser(ip="2001:db8:a:3::dead").request("/wp-login.php"), 403)
    check("missing trusted IP is denied despite forwarded headers",
          Browser(ip=None).request("/wp-login.php", headers={"X-Forwarded-For": ALLOWED, "CF-Connecting-IP": ALLOWED}), 403)
    status = run(*COMPOSE, "exec", "-T", "wordpress", "curl", "-sS", "-o", "/dev/null", "-w", "%{http_code}",
                 "-H", "Host: admin-ip-a.test", "-H", "X-Forwarded-Proto: https",
                 "-H", f"X-Mutisite-Client-IP: {ALLOWED}", "http://nginx/wp-login.php")
    assert status == "403", status
    print("PASS container rejects a forged IP header from an untrusted peer", flush=True)

    check("registered guest AJAX action", guest.request("/wp-admin/admin-ajax.php?action=ipqa_dual"), 200, "guest-ajax")
    check("registered guest admin-post action", guest.request("/wp-admin/admin-post.php?action=ipqa_public"), 200, "guest-post")
    check("guest cannot call page-cache management", guest.request("/wp-admin/admin-post.php?action=pcp_manage"), 403)
    check("guest Store API", guest.request("/wp-json/wc/store/v1/cart"), 200)
    check("WooCommerce callback keeps its existing signature handler", guest.request("/?wc-api=ipqa_gateway", {},
          {"X-IPQA-Signature": "test-signature"}), 200, "test-gateway")
    check("guest classic cart AJAX", guest.request("/?wc-ajax=add_to_cart", {"product_id": seed["product"], "quantity": 1}),
          200, "fragments")
    check("guest WordPress cart AJAX", guest.request("/wp-admin/admin-ajax.php?action=woocommerce_get_refreshed_fragments", {}),
          200, "QA shirt")
    check("cart page", guest.request("/cart/"), 200, "QA shirt")
    check("checkout page", guest.request("/checkout/"), 200, "woocommerce-checkout")
    cart = guest.request("/wp-json/wc/store/v1/cart")
    check("checkout Store API can load the current cart", cart, 200, "QA shirt")
    check("checkout Store API can initialize checkout", guest.request("/wp-json/wc/store/v1/checkout",
          headers={"Cart-Token": cart[1]["cart-token"]}), 200)
    check("public page can display its content password form",
          guest.request(seed["protected_page"]), 200, 'name="post_password"')
    check("GET postpass cannot access login", guest.request("/wp-login.php?action=postpass"), 403)
    check("native content password POST works outside the allowlist",
          guest.request("/wp-login.php?action=postpass", {
              "post_password": "ipqa-content-pass", "redirect_to": seed["protected_page"],
          }), 302)
    check("content password unlocks the page without WordPress login",
          guest.request(seed["protected_page"]), 200, "IPQA gated content.")

    customer = Browser()
    account = customer.request("/my-account/")
    check("WooCommerce customer login form", account, 200, "woocommerce-login-nonce")
    reset = customer.request("/my-account/lost-password/")
    check("WooCommerce lost-password form", reset, 200, "woocommerce-lost-password-nonce")
    check("WooCommerce password reset submission", customer.request("/my-account/lost-password/", {
        "woocommerce-lost-password-nonce": form_nonce(reset[2], "woocommerce-lost-password-nonce"),
        "user_login": seed["customer"], "wc_reset_password": 1,
    }), 302)
    check("non-allowlisted customer can sign in", customer.request("/my-account/", {
        "woocommerce-login-nonce": form_nonce(account[2], "woocommerce-login-nonce"),
        "login": "Log in", "username": seed["customer"], "password": seed["customer_password"],
    }), 302)
    customer_session = json.loads(customer.request("/?ipqa_session=1")[2])
    check("logged-in customer Store API", customer.request("/wp-json/wc/store/v1/cart",
          headers={"X-WP-Nonce": customer_session["rest"]}), 200)
    check("logged-in WooCommerce frontend AJAX",
          customer.request("/wp-admin/admin-ajax.php?action=woocommerce_get_refreshed_fragments", {}), 200, "fragments")
    check("audited logged-in frontend AJAX", customer.request("/wp-admin/admin-ajax.php?action=ipqa_customer"), 200, "customer-ajax")
    check("audited logged-in frontend admin-post", customer.request("/wp-admin/admin-post.php?action=ipqa_customer"), 200, "customer-post")
    check("guest action name cannot expose its logged-in callback", customer.request("/wp-admin/admin-ajax.php?action=ipqa_dual"), 403)

    logout = customer_session["logout"]
    check("logout without a nonce is denied", customer.request("/wp-login.php?action=logout"), 403)
    check("logout with an invalid nonce is denied", customer.request("/wp-login.php?action=logout&_wpnonce=fake"), 403)
    check("logout nonce without its session is denied", guest.request(logout), 403)
    check("a logout nonce cannot open password reset", customer.request(logout + "&key=invalid"), 403)
    old_cookies = customer.cookies.copy()
    result = customer.request(logout)
    check("real nonce allows logout outside the allowlist", result, 302)
    assert result[1]["location"] == "https://admin-ip-a.test/"
    check("logout redirect lands on public frontend", customer.request(result[1]["location"]), 200)
    customer.cookies = old_cookies
    check("old session cookie no longer authenticates", customer.request("/my-account/"), 200, "woocommerce-login-nonce")

    admin = Browser(ip=ALLOWED)
    check("WordPress admin login", admin.request("/wp-login.php"), 200)
    check("allowed admin credentials", admin.request("/wp-login.php", {
        "log": "admin", "pwd": seed["admin_password"], "testcookie": "1",
    }), 302)
    settings = admin.request("/wp-admin/network/settings.php?page=mutisite-admin-ip")
    check("network allowlist UI", settings, 200, "后台 IP 白名单")
    form = "/wp-admin/network/edit.php?action=mutisite_admin_ip_update"
    nonce = form_nonce(settings[2], "_wpnonce")
    check("super admin can add an address in network settings",
          admin.request(form, {"_wpnonce": nonce, "operation": "add", "entry": "192.0.2.70"}), 302)
    check("network settings prevent self-lockout",
          admin.request(form, {"_wpnonce": nonce, "operation": "remove", "entry": ALLOWED}), 400, "block your current connection")
    session = json.loads(admin.request("/?ipqa_session=1")[2])
    rest = {"X-WP-Nonce": session["rest"]}
    check("allowed admin cookie authenticates REST", admin.request("/wp-json/wp/v2/users/me?context=edit", headers=rest), 200)
    admin.ip = OUTSIDE
    check("valid admin cookies do not bypass IP restriction", admin.request("/wp-admin/"), 403)
    check("valid admin nonce does not bypass REST restriction", admin.request("/wp-json/wp/v2/users/me?context=edit", headers=rest),
          403, "mutisite_admin_ip_forbidden")
    check("rest_route alias cannot bypass IP restriction", admin.request("/?rest_route=/wp/v2/users/me&context=edit", headers=rest),
          403, "mutisite_admin_ip_forbidden")
    check("WC management REST rejects off-list browser cookie", admin.request("/wp-json/wc/v3/products", headers=rest),
          403, "mutisite_admin_ip_forbidden")
    check("documented WooCommerce API key works independently", guest.request("/wp-json/wc/v3/products",
          headers=basic(seed["key"], seed["secret"])), 200, "QA shirt")
    check("documented application password works for Media Manager", guest.request("/wp-json/media-manager/v1/folders",
          headers=basic("admin", seed["app"])), 200, "folders")
    check("documented application password works for core media", guest.request("/wp-json/wp/v2/media",
          headers=basic("admin", seed["app"])), 200)
    check("application password does not exempt other management routes",
          guest.request("/wp-json/wp/v2/users/me?context=edit", headers=basic("admin", seed["app"])),
          403, "mutisite_admin_ip_forbidden")

    wp("admin-ip", "add", OUTSIDE)
    check("SSH/WP-CLI adds a replacement IP without backend access", admin.request("/wp-admin/"), 200)


if __name__ == "__main__":
    main()
