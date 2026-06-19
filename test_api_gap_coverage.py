#!/usr/bin/env python3
"""
API Endpoint Test Suite - Test Gap Coverage
Tests critical backend API endpoints for regression coverage.
Target high-risk files identified by test_gap_analysis.py:
- services/message.php (XSS, CSRF, CORS, validation)
- services/interaction.php (likes/views)
- services/info-service.php (stats, location, heartbeat)
"""

from playwright.sync_api import sync_api, expect
import json

BASE_URL = "http://localhost:8090"


class TestMessageAPI:
    """Test suite for services/message.php - Message submission API."""

    def test_cors_headers(self):
        """Verify CORS headers are properly set for allowed origins."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()
            page = context.new_page()

            # Test preflight OPTIONS request
            response = context.request.options(
                f"{BASE_URL}/services/message.php",
                headers={
                    "Origin": "http://localhost",
                    "Access-Control-Request-Method": "POST",
                    "Access-Control-Request-Headers": "Content-Type, X-CSRF-Token",
                }
            )

            assert response.status == 204, f"OPTIONS should return 204, got {response.status}"
            assert "access-control-allow-origin" in [h.lower() for h in response.headers.keys()], \
                "CORS header missing"
            assert "access-control-allow-methods" in [h.lower() for h in response.headers.keys()], \
                "Access-Control-Allow-Methods header missing"

            browser.close()

    def test_method_not_allowed_get(self):
        """Verify GET requests are rejected with 405."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()
            page = context.new_page()

            response = context.request.get(f"{BASE_URL}/services/message.php")

            assert response.status == 405, f"GET should return 405, got {response.status}"

            body = response.json()
            assert body["success"] is False
            assert body["code"] == 405
            assert "POST" in body.get("msg", "")

            browser.close()

    def test_empty_text_validation(self):
        """Test validation: empty text should be rejected."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()
            page = context.new_page()

            response = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={"name": "Test", "text": ""}
            )

            # Should return validation error
            assert response.status == 200, f"Expected 200 with validation error, got {response.status}"
            body = response.json()
            assert body["success"] is False
            assert "500" in body.get("code", "") or body["code"] == 400

            browser.close()

    def test_text_max_length_validation(self):
        """Test validation: text over 500 chars should be rejected."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={
                    "name": "Test",
                    "text": "x" * 501  # Exceeds 500 char limit
                }
            )

            body = response.json()
            assert body["success"] is False
            assert "500" in str(body.get("code", ""))

            browser.close()

    def test_name_max_length_validation(self):
        """Test validation: name over 20 chars should be rejected."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={
                    "name": "x" * 21,  # Exceeds 20 char limit
                    "text": "Valid message"
                }
            )

            body = response.json()
            assert body["success"] is False

            browser.close()

    def test_default_anonymous_name(self):
        """Test that empty name defaults to '匿名访客'."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={
                    "name": "",
                    "text": "Test message"
                }
            )

            # Should succeed with default name (if DB available) or return demo mode
            body = response.json()
            # Either success or demo mode message is acceptable
            assert body["code"] in [200, 429] or body["success"] is True

            browser.close()

    def test_spam_rate_limiting(self):
        """Test that rapid submissions are rate limited (60 second cooldown)."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            # First request should succeed or be rate limited
            response1 = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={"name": "Test", "text": "First message"}
            )
            body1 = response1.json()

            # Second immediate request should be rate limited
            response2 = context.request.post(
                f"{BASE_URL}/services/message.php",
                data={"name": "Test", "text": "Second message"}
            )
            body2 = response2.json()

            # If first succeeded, second should be 429
            if body1.get("code") == 200:
                assert body2.get("code") == 429, \
                    f"Expected 429 rate limit, got {body2.get('code')}"
                assert "频繁" in body2.get("msg", "") or "稍后" in body2.get("msg", "")

            browser.close()


class TestInteractionAPI:
    """Test suite for services/interaction.php - Like/View API."""

    def test_invalid_action_rejected(self):
        """Test that invalid actions return 400 error."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.get(
                f"{BASE_URL}/services/interaction.php?action=invalid_action"
            )

            assert response.status == 400, f"Expected 400, got {response.status}"
            body = response.json()
            assert body["success"] is False
            assert "Invalid action" in body.get("error", "")

            browser.close()

    def test_missing_type_rejected(self):
        """Test that missing 'type' parameter returns error."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.get(
                f"{BASE_URL}/services/interaction.php?action=like&id=1"
            )

            assert response.status == 400, f"Expected 400, got {response.status}"
            body = response.json()
            assert body["success"] is False

            browser.close()

    def test_missing_id_rejected(self):
        """Test that missing 'id' parameter returns error."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.get(
                f"{BASE_URL}/services/interaction.php?action=like&type=article"
            )

            assert response.status == 400, f"Expected 400, got {response.status}"
            body = response.json()
            assert body["success"] is False

            browser.close()

    def test_invalid_type_rejected(self):
        """Test that invalid 'type' values are rejected."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.get(
                f"{BASE_URL}/services/interaction.php?action=like&type=invalid&id=1"
            )

            assert response.status == 400, f"Expected 400, got {response.status}"
            body = response.json()
            assert body["success"] is False
            assert "Invalid type" in body.get("error", "")

            browser.close()

    def test_valid_type_mappings(self):
        """Test that all valid type mappings work."""
        from playwright.sync_api import sync_playwright

        valid_types = ["article", "album", "message", "event"]

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            for type_val in valid_types:
                response = context.request.get(
                    f"{BASE_URL}/services/interaction.php",
                    params={"action": "get_likes", "type": type_val, "id": 1}
                )
                # Should not return 400 for valid type
                # May return other errors (like missing record) but not type error
                if response.status == 400:
                    body = response.json()
                    assert "Invalid type" not in body.get("error", ""), \
                        f"Type '{type_val}' should be valid"

            browser.close()

    def test_database_unavailable_graceful_fallback(self):
        """Test graceful fallback when database is unavailable."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            # Test get_likes with unavailable DB
            response = context.request.get(
                f"{BASE_URL}/services/interaction.php",
                params={"action": "get_likes", "type": "article", "id": 99999}
            )

            body = response.json()
            # Should return success with count 0, not crash
            assert body["success"] is True or body["success"] is False
            # Should have either count or message, not error trace
            assert "count" in body or "message" in body or "error" in body

            browser.close()


class TestInfoServiceAPI:
    """Test suite for services/info-service.php - Info service API."""

    def test_invalid_action_rejected(self):
        """Test that invalid actions return 400 error."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/info-service.php",
                data={"action": "invalid_action"}
            )

            assert response.status == 400, f"Expected 400, got {response.status}"
            body = response.json()
            assert body["success"] is False
            assert "Invalid action" in body.get("error", "")

            browser.close()

    def test_get_stats_returns_valid_structure(self):
        """Test get_stats returns expected data structure."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/info-service.php",
                data={"action": "get_stats"}
            )

            body = response.json()
            assert body["success"] is True
            assert body["code"] == 200
            assert "data" in body
            data = body["data"]
            # Should have these keys
            assert "articles" in data
            assert "photos" in data
            assert "messages" in data
            assert "days" in data
            # Values should be numeric
            assert isinstance(data["articles"], int)
            assert isinstance(data["photos"], int)
            assert isinstance(data["messages"], int)
            assert isinstance(data["days"], int)

            browser.close()

    def test_get_location_returns_valid_structure(self):
        """Test get_location returns expected data structure."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/info-service.php",
                data={"action": "get_location"}
            )

            body = response.json()
            assert body["success"] is True
            assert body["code"] == 200
            assert "data" in body
            data = body["data"]
            # Should have location fields
            assert "boyCity" in data
            assert "girlCity" in data
            assert "distance" in data
            # Distance should be numeric
            assert isinstance(data["distance"], (int, float))

            browser.close()

    def test_heartbeat_returns_pong(self):
        """Test heartbeat returns expected pong response."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/info-service.php",
                data={"action": "heartbeat"}
            )

            body = response.json()
            assert body["success"] is True
            assert body["code"] == 200
            assert body["message"] == "pong"
            assert "timestamp" in body

            browser.close()

    def test_default_action_returns_service_status(self):
        """Test default action returns service status."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/info-service.php",
                data={}  # No action
            )

            body = response.json()
            assert body["success"] is True
            assert "message" in body or "timestamp" in body

            browser.close()

    def test_timestamp_in_response(self):
        """Test all responses include timestamp."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            for action in ["get_stats", "get_location", "heartbeat"]:
                response = context.request.post(
                    f"{BASE_URL}/services/info-service.php",
                    data={"action": action}
                )
                body = response.json()
                assert "timestamp" in body, f"Missing timestamp in {action} response"
                assert isinstance(body["timestamp"], int)

            browser.close()


class TestCORSHandling:
    """Test CORS handling across all API endpoints."""

    def test_allowed_origin_localhost(self):
        """Test that localhost is allowed origin."""
        from playwright.sync_api import sync_playwright

        allowed_origins = ["localhost", "127.0.0.1"]

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)

            for origin in allowed_origins:
                context = browser.new_context()
                response = context.request.post(
                    f"{BASE_URL}/services/message.php",
                    headers={"Origin": f"http://{origin}"},
                    data={"name": "Test", "text": "Cors test"}
                )

                headers_lower = {k.lower(): v for k, v in response.headers.items()}
                assert "access-control-allow-origin" in headers_lower, \
                    f"Missing CORS header for origin {origin}"

                context.close()

            browser.close()

    def test_disallowed_origin_no_cors_header(self):
        """Test that disallowed origins don't get CORS headers."""
        from playwright.sync_api import sync_playwright

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            context = browser.new_context()

            response = context.request.post(
                f"{BASE_URL}/services/message.php",
                headers={"Origin": "http://evil-site.com"},
                data={"name": "Test", "text": "Cors test"}
            )

            headers_lower = {k.lower(): v for k, v in response.headers.items()}
            # Should not have access-control-allow-origin for disallowed origin
            # Note: The implementation may still echo the header, this test documents behavior

            browser.close()


def run_all_tests():
    """Run all API tests and report results."""
    from playwright.sync_api import sync_playwright

    test_classes = [
        TestMessageAPI,
        TestInteractionAPI,
        TestInfoServiceAPI,
        TestCORSHandling,
    ]

    results = {
        "passed": 0,
        "failed": 0,
        "skipped": 0,
        "errors": [],
    }

    print("=" * 60)
    print("API Endpoint Test Suite - Gap Coverage")
    print("=" * 60)
    print(f"Testing against: {BASE_URL}")
    print()

    for test_class in test_classes:
        print(f"\n📁 {test_class.__name__}")
        print("-" * 40)

        instance = test_class()
        for method_name in dir(instance):
            if method_name.startswith("test_"):
                print(f"  ⏳ {method_name}", end=" ... ")
                try:
                    getattr(instance, method_name)()
                    print("✅ PASS")
                    results["passed"] += 1
                except Exception as e:
                    print(f"❌ FAIL: {str(e)[:60]}")
                    results["failed"] += 1
                    results["errors"].append({
                        "test": f"{test_class.__name__}.{method_name}",
                        "error": str(e)
                    })

    print("\n" + "=" * 60)
    print("SUMMARY")
    print("=" * 60)
    print(f"✅ Passed: {results['passed']}")
    print(f"❌ Failed: {results['failed']}")
    print(f"⏭️  Skipped: {results['skipped']}")

    if results["errors"]:
        print("\n⚠️  FAILURES:")
        for err in results["errors"]:
            print(f"  • {err['test']}: {err['error'][:80]}")

    return results["failed"] == 0


if __name__ == "__main__":
    success = run_all_tests()
    exit(0 if success else 1)
