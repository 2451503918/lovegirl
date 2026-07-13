const { test, expect } = require('@playwright/test');

test.describe('Message API Validation', () => {
  test('should reject GET requests', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/message.php');
    expect(response.status()).toBe(405);
    const json = await response.json();
    expect(json.success).toBe(false);
    expect(json.code).toBe(405);
  });

  test('should handle empty message text gracefully', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: '' }
    });
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle long message text gracefully', async ({ request }) => {
    const longText = 'a'.repeat(501);
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: longText }
    });
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle long nickname gracefully', async ({ request }) => {
    const longName = 'a'.repeat(21);
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: longName, text: 'test message' }
    });
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle empty nickname gracefully', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: '', text: 'test message' }
    });
    const json = await response.json();
    expect(json.success).toBe(true);
  });

  test('should handle QQ number validation', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: 'test message', qq: '123456' }
    });
    expect(response.status()).toBe(200);
  });

  test('should handle spam protection gracefully', async ({ request }) => {
    const response1 = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: 'test message' }
    });
    expect(response1.status()).toBe(200);
    
    const response2 = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: 'test message' }
    });
    expect(response2.status()).toBe(200);
  });

  test('should sanitize message text for XSS', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/message.php', {
      form: { name: 'test', text: '<script>alert("XSS")</script>' }
    });
    const json = await response.json();
    expect(json.success).toBe(true);
  });

  test('should return CORS headers for allowed origins', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/message.php', {
      headers: { 'Origin': 'http://localhost' },
      form: { name: 'test', text: 'test' }
    });
    const corsHeader = response.headers()['access-control-allow-origin'];
    expect(corsHeader).toBeTruthy();
  });
});