"""Exercise shared media against the local Multisite Docker network only."""
import base64
import concurrent.futures
import hashlib
import html
import http.client
import json
import os
from pathlib import Path
import struct
import subprocess
import uuid
import re
from urllib.parse import urlencode, urlsplit
import zlib


ROOT = Path(__file__).resolve().parents[3]
SITE_A = "www.brandx.local"
SITE_B = "www.brandy.local"
ROUTE = "/wp-json/media-manager/v1/shared-media"
BATCH_ROUTE = ROUTE + "/lookup"
ADMIN_PAGE = "/wp-admin/network/settings.php?page=mmp-shared-media"
ADMIN_DELETE = "/wp-admin/network/edit.php?action=mmp_shared_delete"
auth = base64.b64encode(
    f"{os.environ['MMP_TEST_USER']}:{os.environ['MMP_TEST_APP_PASSWORD']}".encode()
).decode()


def request(host, method, path, body=None, *, public=False, content_type=None, cookie=None):
    headers = {"Host": host}
    if not public:
        headers["Authorization"] = f"Basic {auth}"
    if cookie:
        headers["Cookie"] = cookie
    if isinstance(body, dict):
        body = json.dumps(body).encode()
        content_type = "application/json"
    if content_type:
        headers["Content-Type"] = content_type
    with_connection = http.client.HTTPConnection("127.0.0.1", 8087, timeout=60)
    try:
        with_connection.request(method, path, body, headers)
        response = with_connection.getresponse()
        raw = response.read()
        if "application/json" in (response.getheader("Content-Type") or ""):
            raw = json.loads(raw)
        return response.status, raw
    finally:
        with_connection.close()


def fixture_png():
    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data))

    size = 640
    pixels = os.urandom(size * 3)
    return (
        b"\x89PNG\r\n\x1a\n"
        + chunk(b"IHDR", struct.pack(">2I5B", size, size, 8, 2, 0, 0, 0))
        + chunk(b"IDAT", zlib.compress((b"\0" + pixels) * size))
        + chunk(b"IEND", b"")
    )


def fixture_oriented_jpeg():
    generator = """
    $image = imagecreatetruecolor(480, 320);
    $color = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
    imagefill($image, 0, 0, $color);
    imagejpeg($image);
    """
    jpeg = subprocess.check_output(
        ["docker", "compose", "exec", "-T", "wordpress", "php", "-r", generator], cwd=ROOT,
    )
    orientation = struct.pack("<HHIHH", 0x112, 3, 1, 6, 0)
    exif = b"Exif\0\0II" + struct.pack("<HIH", 42, 8, 1) + orientation + struct.pack("<I", 0)
    return jpeg[:2] + b"\xff\xe1" + struct.pack(">H", len(exif) + 2) + exif + jpeg[2:]


def multipart(filename, image, folder_id):
    boundary = uuid.uuid4().hex
    fields = {"filename": filename, "media_folder": folder_id, "alt_text": "A 店示例"}
    body = b""
    for name, value in fields.items():
        body += f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode()
    mime = "image/jpeg" if filename.endswith(".jpg") else "image/png"
    body += (
        f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="{filename}"\r\n'
        f"Content-Type: {mime}\r\n\r\n"
    ).encode() + image + f"\r\n--{boundary}--\r\n".encode()
    return body, f"multipart/form-data; boundary={boundary}"


def expect(result, status):
    actual, data = result
    assert actual == status, (status, actual, data)
    return data


def image_url(record, host, filename):
    url = urlsplit(record["source_url"])
    assert url.hostname == host and url.path.endswith("/" + filename), url
    return url.path


def inode(*paths):
    def disk_path(path):
        return "/var/www/html" + path.replace("/media/", "/wp-content/uploads/", 1) if path.startswith("/media/") else "/var/www/html" + path

    return subprocess.check_output(
        ["docker", "compose", "exec", "-T", "wordpress", "stat", "-c", "%d:%i",
         *(disk_path(path) for path in paths)],
        cwd=ROOT, text=True,
    ).splitlines()


def admin_request(method, path, fields=None):
    return request(
        SITE_A, method, path, urlencode(fields).encode() if fields is not None else None,
        public=True, content_type="application/x-www-form-urlencoded", cookie=os.environ["MMP_TEST_ADMIN_COOKIE"],
    )


def check_inventory(digest, image):
    page = expect(admin_request("GET", ADMIN_PAGE + f"&s={digest}"), 200).decode()
    assert digest in page and "2 家" in page and SITE_A in page and SITE_B in page
    preview = html.unescape(re.search(r'<img src="([^"]*mmp_shared_preview[^"]*)"', page)[1])
    assert expect(admin_request("GET", urlsplit(preview).path + "?" + urlsplit(preview).query), 200) == image
    confirmation = expect(admin_request("GET", ADMIN_PAGE + f"&confirm={digest}"), 200).decode()
    assert "图片仍被以下店铺引用" in confirmation and 'name="sha256"' not in confirmation


def check_network_delete(digest, hidden, variant, filename, attachments):
    confirmation = expect(admin_request("GET", ADMIN_PAGE + f"&confirm={digest}"), 200).decode()
    nonce = re.search(r'name="_wpnonce" value="([^"]+)"', confirmation)[1]
    fields = {"sha256": digest, "_wpnonce": nonce}
    expect(admin_request("POST", ADMIN_DELETE, {"sha256": digest}), 403)
    recreated = expect(request(SITE_A, "POST", ROUTE, {"sha256": digest, "filename": filename}), 201)
    attachments[SITE_A] = recreated["id"]
    expect(admin_request("POST", ADMIN_DELETE, fields), 409)
    expect(request(SITE_A, "DELETE", f"/wp-json/wp/v2/media/{recreated['id']}?force=true"), 200)
    del attachments[SITE_A]
    expect(admin_request("POST", ADMIN_DELETE, fields), 302)
    for path in (hidden, variant):
        result = subprocess.run(
            ["docker", "compose", "exec", "-T", "wordpress", "test", "!", "-e", "/var/www/html" + path],
            cwd=ROOT, check=False,
        )
        assert result.returncode == 0, path
    result = expect(request(SITE_B, "GET", f"{ROUTE}?sha256={digest}"), 200)
    assert result["shared_original_exists"] is False
    page = expect(admin_request("GET", ADMIN_PAGE + f"&s={digest}"), 200).decode()
    assert "没有找到共享图片" in page


def check_product(host, attachment, path, gallery, products, tag):
    route = "/wp-json/wc/v3/products"
    product = expect(request(host, "POST", route, {
        "name": f"Shared media QA {tag}", "type": "variable", "status": "draft",
        "images": [{"id": attachment["id"]}, {"id": gallery["id"]}],
        "attributes": [{"name": "Size", "visible": True, "variation": True, "options": ["S"]}],
    }), 201)
    products[host] = product["id"]
    assert product["images"][0]["id"] == attachment["id"]
    assert urlsplit(product["images"][0]["src"]).path == path
    assert product["images"][1]["id"] == gallery["id"]
    assert product["images"][1]["src"] == gallery["source_url"]
    variation = expect(request(host, "POST", f"{route}/{product['id']}/variations", {
        "regular_price": "12.00", "image": {"id": attachment["id"]},
        "attributes": [{"name": "Size", "option": "S"}],
    }), 201)
    assert variation["image"]["id"] == attachment["id"]
    assert urlsplit(variation["image"]["src"]).path == path


def main():
    tag = uuid.uuid4().hex[:10]
    name_a, name_b = f"{tag}.png", f"{tag}x.png"
    image = fixture_png()
    digest = hashlib.sha256(image).hexdigest()
    lookup = f"{ROUTE}?sha256={digest}"
    attachments = {}
    galleries = {}
    products = {}
    folder = None
    try:
        expect(request(SITE_A, "POST", BATCH_ROUTE, {"sha256s": [digest]}, public=True), 401)
        expect(request(SITE_A, "POST", BATCH_ROUTE, {"sha256s": []}), 400)
        expect(request(SITE_A, "POST", BATCH_ROUTE, {"sha256s": [digest, "invalid"]}), 400)
        expect(request(SITE_A, "POST", BATCH_ROUTE, {"sha256s": [digest] * 201}), 400)
        expect(request(SITE_A, "GET", lookup, public=True), 401)
        expect(request(SITE_A, "GET", f"{ROUTE}?sha256=invalid"), 400)
        missing = expect(request(SITE_A, "GET", lookup), 200)
        assert missing["exists"] is False and missing["attachment"] is None
        assert missing["shared_original_exists"] is False
        expect(request(SITE_A, "POST", ROUTE, {"filename": name_a, "sha256": digest}, public=True), 401)
        expect(request(SITE_B, "POST", ROUTE, {"filename": "../bad.png", "sha256": digest}), 400)
        expect(request(SITE_B, "POST", ROUTE, {"filename": name_b, "sha256": digest}), 404)
        folder = expect(request(SITE_A, "POST", "/wp-json/media-manager/v1/folders", {
            "name": f"Shared QA {tag}",
        }), 201)["id"]
        body, content_type = multipart(name_a, image, folder)
        a = expect(request(SITE_A, "POST", ROUTE, body, content_type=content_type), 201)
        attachments[SITE_A] = a["id"]
        assert a["sha256"] == digest and a["folder_id"] == folder and a["created"]
        only_shared = expect(request(SITE_B, "GET", lookup), 200)
        assert only_shared["exists"] is False and only_shared["attachment"] is None
        assert only_shared["shared_original_exists"] is True
        expect(request(SITE_B, "POST", ROUTE, {"filename": f"{tag}.jpg", "sha256": digest}), 415)
        b_params = {"filename": name_b, "sha256": digest, "alt_text": "B 店示例"}
        with concurrent.futures.ThreadPoolExecutor(max_workers=2) as executor:
            attempts = list(executor.map(lambda _: request(SITE_B, "POST", ROUTE, b_params), range(2)))
        assert sorted(status for status, _ in attempts) == [200, 201], attempts
        b = attempts[0][1]
        attachments[SITE_B] = b["id"]
        assert attempts[1][1]["id"] == b["id"] and a["site_id"] != b["site_id"]
        expect(request(SITE_B, "POST", ROUTE, {"filename": f"{tag}-renamed.png", "sha256": digest}), 409)
        for host, attachment in [(SITE_A, a), (SITE_B, b)]:
            match = expect(request(host, "GET", lookup), 200)
            assert match["exists"] and match["shared_original_exists"]
            assert match["attachment"] == {key: value for key, value in attachment.items() if key != "created"}

        media_a = f"/wp-json/wp/v2/media/{a['id']}"
        expect(request(SITE_A, "PATCH", media_a, {"alt_text": "A 店更新后的示例", "media_folder": folder}), 200)
        changed = expect(request(SITE_A, "GET", lookup), 200)["attachment"]
        assert changed["alt_text"] == "A 店更新后的示例" and changed["source_url"] == a["source_url"]

        a_path, b_path = image_url(a, SITE_A, name_a), image_url(b, SITE_B, name_b)
        for host, path in [(SITE_A, a_path), (SITE_B, b_path)]:
            assert path.startswith("/media/")
            assert expect(request(host, "GET", path, public=True), 200) == image
            old_path = path.replace("/media/", "/wp-content/uploads/", 1)
            expect(request(host, "GET", old_path, public=True), 301)
            expect(request(host, "GET", "/media/woocommerce_uploads/test.png", public=True), 404)
        hidden = f"/wp-content/.mmp-shared-media/{digest[:2]}/original-{digest}"
        assert request(SITE_A, "GET", hidden, public=True)[0] in (403, 404)
        assert len(set(inode(a_path, b_path, hidden))) == 1

        thumbnails = []
        for host, attachment, expected_alt in [(SITE_A, a, "A 店更新后的示例"), (SITE_B, b, "B 店示例")]:
            media = expect(request(host, "GET", f"/wp-json/wp/v2/media/{attachment['id']}?context=edit"), 200)
            assert media["alt_text"] == expected_alt
            thumbnail = urlsplit(media["media_details"]["sizes"]["thumbnail"]["source_url"])
            assert thumbnail.hostname == host and thumbnail.path.startswith("/media/")
            expect(request(host, "GET", thumbnail.path, public=True), 200)
            thumbnails.append(thumbnail.path)
        assert len(set(inode(*thumbnails))) == 1
        if os.environ.get("MMP_TEST_ADMIN_COOKIE"):
            check_inventory(digest, image)
            variant_hash = hashlib.sha256(expect(request(SITE_B, "GET", thumbnails[1], public=True), 200)).hexdigest()
            variant_master = f"/wp-content/.mmp-shared-media/{variant_hash[:2]}/image-{variant_hash}"
            assert len(set(inode(variant_master, thumbnails[1]))) == 1
        jpeg = fixture_oriented_jpeg()
        body, content_type = multipart(f"{tag}.jpg", jpeg, 0)
        galleries[SITE_A] = expect(request(SITE_A, "POST", ROUTE, body, content_type=content_type), 201)
        gallery_hash = galleries[SITE_A]["sha256"]
        unknown = hashlib.sha256(os.urandom(32)).hexdigest()
        batch = expect(request(SITE_B, "POST", BATCH_ROUTE, {
            "sha256s": [unknown, digest, gallery_hash, digest],
        }), 200)
        misses, local, shared = batch["results"]
        assert batch["site_id"] == b["site_id"]
        assert [item["sha256"] for item in batch["results"]] == [unknown, digest, gallery_hash]
        assert misses["exists"] is False and misses["shared_original_exists"] is False
        assert local["exists"] and local["attachment"]["id"] == b["id"]
        assert shared["exists"] is False and shared["shared_original_exists"] is True
        maximum = [digest, gallery_hash] + [hashlib.sha256(os.urandom(32)).hexdigest() for _ in range(198)]
        large_batch = expect(request(SITE_A, "POST", BATCH_ROUTE, {"sha256s": maximum}), 200)["results"]
        assert [item["sha256"] for item in large_batch] == maximum
        assert large_batch[0]["attachment"] == changed
        assert large_batch[1]["attachment"]["id"] == galleries[SITE_A]["id"]
        galleries[SITE_B] = expect(request(SITE_B, "POST", ROUTE, {
            "filename": f"{tag}x.jpg", "sha256": galleries[SITE_A]["sha256"],
        }), 201)
        jpg_a = image_url(galleries[SITE_A], SITE_A, f"{tag}.jpg")
        jpg_b = image_url(galleries[SITE_B], SITE_B, f"{tag}x.jpg")
        assert len(set(inode(jpg_a, jpg_b))) == 1
        for host, path in [(SITE_A, jpg_a), (SITE_B, jpg_b)]:
            assert expect(request(host, "GET", path, public=True), 200) != jpeg

        check_product(SITE_A, a, a_path, galleries[SITE_A], products, tag)
        check_product(SITE_B, b, b_path, galleries[SITE_B], products, tag)

        expect(request(SITE_A, "DELETE", f"/wp-json/wp/v2/media/{a['id']}?force=true"), 200)
        del attachments[SITE_A]
        deleted = expect(request(SITE_A, "GET", lookup), 200)
        assert deleted["exists"] is False and deleted["shared_original_exists"] is True
        expect(request(SITE_A, "GET", a_path, public=True), 404)
        assert expect(request(SITE_B, "GET", b_path, public=True), 200) == image
        expect(request(SITE_B, "GET", thumbnails[1], public=True), 200)
        if os.environ.get("MMP_TEST_ADMIN_COOKIE"):
            for host, product_id in list(products.items()):
                expect(request(host, "DELETE", f"/wp-json/wc/v3/products/{product_id}?force=true"), 200)
                del products[host]
            expect(request(SITE_B, "DELETE", f"/wp-json/wp/v2/media/{b['id']}?force=true"), 200)
            del attachments[SITE_B]
            check_network_delete(digest, hidden, variant_master, name_a, attachments)
            print("PASS: network inventory, preview, reference counts, stale confirmation and original/thumbnail deletion.")
        print("PASS: 200-hash batch lookup, validation, retries, store URLs, alt text, hard links, WooCommerce images and deletion isolation.")
    finally:
        for host, product_id in products.items():
            expect(request(host, "DELETE", f"/wp-json/wc/v3/products/{product_id}?force=true"), 200)
        for host, gallery in galleries.items():
            expect(request(host, "DELETE", f"/wp-json/wp/v2/media/{gallery['id']}?force=true"), 200)
        for host, attachment_id in attachments.items():
            expect(request(host, "DELETE", f"/wp-json/wp/v2/media/{attachment_id}?force=true"), 200)
        if folder is not None:
            expect(request(SITE_A, "DELETE", f"/wp-json/media-manager/v1/folders/{folder}"), 200)


if __name__ == "__main__":
    main()
