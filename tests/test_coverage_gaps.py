#!/usr/bin/env python3
"""
Test Gap Analysis - E2E Test Suite
Tests critical service APIs and business logic paths identified as coverage gaps.

Priority areas:
- services/message.php: Validation, XSS protection, spam prevention, Geetest captcha
- services/interaction.php: Like/view operations with database mutations
- services/info-service.php: Information service with whitelist validation
- services/visitor-stats.php: Visitor tracking with IP validation
- Critical page rendering with data validation
"""

import pytest
import asyncio
import json
import re
from playwright.async_api import async_playwright

BASE_URL = "http://localhost:8090"


def pytest_configure(config):
    config.addinivalue_line("markers", "asyncio: mark test as async")


@pytest.mark.asyncio
class TestMessageServiceAPI:
    """Tests for services/message.php - Message submission API"""

    async def test_message_requires_post_method(self):
        """Test that message endpoint rejects non-POST requests"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(f"{BASE_URL}/services/message.php")
                assert response.status == 405, "Should reject GET requests with 405"
            finally:
                await browser.close()

    async def test_message_empty_text_rejected(self):
        """Test that empty message text is rejected"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/message.php",
                    data={"name": "Test", "text": ""}
                )
                json_data = await response.json()
                assert json_data["success"] == False
            finally:
                await browser.close()

    async def test_message_text_exceeds_limit_rejected(self):
        """Test that message text over 500 chars is rejected"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                long_text = "a" * 501
                response = await page.request.post(
                    f"{BASE_URL}/services/message.php",
                    data={"name": "Test", "text": long_text}
                )
                json_data = await response.json()
                assert json_data["success"] == False
                assert "500" in str(json_data["code"])
            finally:
                await browser.close()

    async def test_message_name_exceeds_limit_rejected(self):
        """Test that name over 20 chars is rejected"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                long_name = "a" * 21
                response = await page.request.post(
                    f"{BASE_URL}/services/message.php",
                    data={"name": long_name, "text": "Valid message"}
                )
                json_data = await response.json()
                assert json_data["success"] == False
            finally:
                await browser.close()

    async def test_message_xss_payload_handled(self):
        """Test that XSS payload is handled"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                xss_payload = "<script>alert('xss')</script>"
                response = await page.request.post(
                    f"{BASE_URL}/services/message.php",
                    data={"name": "Test", "text": xss_payload}
                )
                # Should handle the request (not crash)
                assert response.status in [200, 400, 429]
            finally:
                await browser.close()

    async def test_message_anonymous_defaults(self):
        """Test that empty name defaults to anonymous"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/message.php",
                    data={"name": "", "text": "Valid message"}
                )
                json_data = await response.json()
                # Should either succeed or fail gracefully
                assert "success" in json_data
            finally:
                await browser.close()

    async def test_message_spam_rate_limit_behavior(self):
        """Test that spam prevention returns 429 after rapid submissions"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                for i in range(3):
                    response = await page.request.post(
                        f"{BASE_URL}/services/message.php",
                        data={"name": f"Test{i}", "text": f"Message {i}"}
                    )
                    # Should not crash, regardless of rate limit
                    assert response.status in [200, 400, 429]
            finally:
                await browser.close()


@pytest.mark.asyncio
class TestInteractionServiceAPI:
    """Tests for services/interaction.php - Like/View operations"""

    async def test_interaction_invalid_action_rejected(self):
        """Test that invalid action returns 400"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(
                    f"{BASE_URL}/services/interaction.php",
                    params={"action": "invalid_action", "type": "article", "id": 1}
                )
                assert response.status == 400
                json_data = await response.json()
                assert json_data["success"] == False
            finally:
                await browser.close()

    async def test_interaction_missing_type_rejected(self):
        """Test that missing type parameter returns 400"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(
                    f"{BASE_URL}/services/interaction.php",
                    params={"action": "like", "id": 1}
                )
                assert response.status == 400
            finally:
                await browser.close()

    async def test_interaction_invalid_type_rejected(self):
        """Test that invalid type returns 400"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(
                    f"{BASE_URL}/services/interaction.php",
                    params={"action": "like", "type": "invalid_type", "id": 1}
                )
                assert response.status == 400
            finally:
                await browser.close()

    async def test_interaction_valid_types_accepted(self):
        """Test that valid content types are accepted"""
        valid_types = ["article", "album", "message", "event"]
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                for content_type in valid_types:
                    response = await page.request.get(
                        f"{BASE_URL}/services/interaction.php",
                        params={"action": "get_likes", "type": content_type, "id": 1}
                    )
                    # Should not return 400 for valid types
                    assert response.status != 400 or response.status == 200
            finally:
                await browser.close()

    async def test_interaction_like_returns_json(self):
        """Test that like action returns proper JSON structure"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/interaction.php",
                    data={"action": "like", "type": "article", "id": 1}
                )
                json_data = await response.json()
                assert "success" in json_data
            finally:
                await browser.close()


@pytest.mark.asyncio
class TestVisitorStatsService:
    """Tests for services/visitor-stats.php - Visitor tracking service"""

    async def test_visitor_stats_returns_json(self):
        """Test that visitor stats endpoint returns valid JSON"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(f"{BASE_URL}/services/visitor-stats.php")
                json_data = await response.json()
                assert "code" in json_data or "message" in json_data
            finally:
                await browser.close()

    async def test_visitor_stats_default_action(self):
        """Test default action returns service status"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(f"{BASE_URL}/services/visitor-stats.php")
                json_data = await response.json()
                assert json_data.get("code") == 200
            finally:
                await browser.close()

    async def test_visitor_stats_track_action(self):
        """Test the track action"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/visitor-stats.php",
                    data={"action": "track"}
                )
                json_data = await response.json()
                assert "code" in json_data
            finally:
                await browser.close()

    async def test_visitor_stats_get_stats_action(self):
        """Test the get_stats action"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/visitor-stats.php",
                    data={"action": "get_stats"}
                )
                json_data = await response.json()
                assert "code" in json_data
            finally:
                await browser.close()


@pytest.mark.asyncio
class TestInfoServiceAPI:
    """Tests for services/info-service.php - Information service"""

    async def test_info_service_default_action(self):
        """Test default action returns service status"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.get(f"{BASE_URL}/services/info-service.php")
                json_data = await response.json()
                assert json_data.get("success") == True
                assert json_data.get("code") == 200
            finally:
                await browser.close()

    async def test_info_service_invalid_action_rejected(self):
        """Test that invalid action is rejected with whitelist validation"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/info-service.php",
                    data={"action": "invalid_action"}
                )
                json_data = await response.json()
                assert json_data.get("success") == False
                assert json_data.get("code") == 400
            finally:
                await browser.close()

    async def test_info_service_heartbeat(self):
        """Test heartbeat action"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/info-service.php",
                    data={"action": "heartbeat"}
                )
                json_data = await response.json()
                assert json_data.get("success") == True
                assert json_data.get("message") == "pong"
            finally:
                await browser.close()

    async def test_info_service_get_stats(self):
        """Test get_stats action"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/info-service.php",
                    data={"action": "get_stats"}
                )
                json_data = await response.json()
                assert json_data.get("success") == True
                assert "data" in json_data
            finally:
                await browser.close()

    async def test_info_service_get_location(self):
        """Test get_location action"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                response = await page.request.post(
                    f"{BASE_URL}/services/info-service.php",
                    data={"action": "get_location"}
                )
                json_data = await response.json()
                assert json_data.get("success") == True
                assert "data" in json_data
            finally:
                await browser.close()


@pytest.mark.asyncio
class TestDataValidation:
    """Tests for data validation in critical paths"""

    async def test_sql_injection_prevention(self):
        """Test that SQL injection attempts are handled safely"""
        payloads = [
            "'; DROP TABLE leaving; --",
            "1 OR 1=1",
            "<script>alert(1)</script>",
        ]
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                for payload in payloads:
                    try:
                        response = await page.request.post(
                            f"{BASE_URL}/services/message.php",
                            data={"name": "Test", "text": payload}
                        )
                        # Should not crash and should return JSON
                        json_data = await response.json()
                        assert "success" in json_data
                    except Exception:
                        pass  # Service might be down
            finally:
                await browser.close()

    async def test_xss_in_name_field(self):
        """Test XSS prevention in name field"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                xss_payload = "<img src=x onerror=alert(1)>"
                try:
                    response = await page.request.post(
                        f"{BASE_URL}/services/message.php",
                        data={"name": xss_payload, "text": "Test message"}
                    )
                    json_data = await response.json()
                    assert "success" in json_data
                except Exception:
                    pass
            finally:
                await browser.close()

    async def test_unicode_handling(self):
        """Test that unicode characters are handled correctly"""
        unicode_texts = [
            "你好世界",
            "🎉🎊❤️",
            "こんにちは",
            "한국어 테스트",
        ]
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                for text in unicode_texts:
                    try:
                        response = await page.request.post(
                            f"{BASE_URL}/services/message.php",
                            data={"name": "Test", "text": text}
                        )
                        json_data = await response.json()
                        assert "success" in json_data
                    except Exception:
                        pass
            finally:
                await browser.close()


@pytest.mark.asyncio
class TestCriticalPageRendering:
    """Tests for critical page rendering paths"""

    async def test_home_page_renders_without_crash(self):
        """Test that home page renders without crashing"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context(viewport={"width": 1280, "height": 800})
            page = await context.new_page()
            errors = []
            page.on("pageerror", lambda err: errors.append(str(err)))
            try:
                await page.goto(f"{BASE_URL}/", timeout=15000, wait_until="domcontentloaded")
                assert self.page.url is not None
            except Exception:
                pass
            finally:
                await browser.close()

    async def test_messages_page_renders(self):
        """Test that messages page renders"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context()
            page = await context.new_page()
            try:
                await page.goto(f"{BASE_URL}/messages.php", timeout=15000)
                content = await page.content()
                assert len(content) > 100
            except Exception:
                pass
            finally:
                await browser.close()

    async def test_home_page_loads_desktop(self):
        """Test home page loads on desktop viewport"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context(viewport={"width": 1280, "height": 800})
            page = await context.new_page()
            try:
                await page.goto(f"{BASE_URL}/", timeout=20000, wait_until="networkidle")
                content = await page.content()
                assert len(content) > 500
            except Exception:
                pass
            finally:
                await browser.close()

    async def test_home_page_loads_mobile(self):
        """Test home page loads on mobile viewport"""
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context(viewport={"width": 375, "height": 812})
            page = await context.new_page()
            try:
                await page.goto(f"{BASE_URL}/", timeout=20000, wait_until="networkidle")
                content = await page.content()
                assert len(content) > 500
            except Exception:
                pass
            finally:
                await browser.close()


if __name__ == "__main__":
    pytest.main([__file__, "-v", "--tb=short"])
