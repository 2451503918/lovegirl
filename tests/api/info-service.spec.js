const { test, expect } = require('@playwright/test');

test.describe('Info Service API', () => {
  test('should reject invalid action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php', {
      params: { action: 'invalid' }
    });
    expect(response.status()).toBe(400);
    const json = await response.json();
    expect(json.success).toBe(false);
    expect(json.error).toBe('Invalid action parameter');
  });

  test('should handle heartbeat action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php', {
      params: { action: 'heartbeat' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.message).toBe('pong');
    expect(json.timestamp).toBeDefined();
  });

  test('should handle get_stats action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php', {
      params: { action: 'get_stats' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.data).toBeDefined();
    expect(json.data.articles).toBeDefined();
    expect(json.data.photos).toBeDefined();
    expect(json.data.messages).toBeDefined();
    expect(json.data.days).toBeDefined();
    expect(typeof json.data.articles).toBe('number');
    expect(typeof json.data.photos).toBe('number');
    expect(typeof json.data.messages).toBe('number');
    expect(typeof json.data.days).toBe('number');
  });

  test('should handle get_location action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php', {
      params: { action: 'get_location' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.data).toBeDefined();
    expect(json.data.boyCity).toBeDefined();
    expect(json.data.girlCity).toBeDefined();
    expect(json.data.boyLat).toBeDefined();
    expect(json.data.boyLng).toBeDefined();
    expect(json.data.girlLat).toBeDefined();
    expect(json.data.girlLng).toBeDefined();
    expect(json.data.distance).toBeDefined();
  });

  test('should return default response for no action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php');
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.message).toBe('LG-NewUi Service is running');
    expect(json.timestamp).toBeDefined();
  });

  test('should return CORS headers for allowed origins', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/info-service.php', {
      headers: { 'Origin': 'http://localhost' },
      params: { action: 'heartbeat' }
    });
    const corsHeader = response.headers()['access-control-allow-origin'];
    expect(corsHeader).toBeTruthy();
  });

  test('should support POST method', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/info-service.php', {
      form: { action: 'heartbeat' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.message).toBe('pong');
  });

  test('should include timestamp in all responses', async ({ request }) => {
    const actions = ['heartbeat', 'get_stats', 'get_location'];
    for (const action of actions) {
      const response = await request.get('http://localhost:8000/services/info-service.php', {
        params: { action }
      });
      const json = await response.json();
      expect(json.timestamp).toBeDefined();
      expect(typeof json.timestamp).toBe('number');
    }
  });
});