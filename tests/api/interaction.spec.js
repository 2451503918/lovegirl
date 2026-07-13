const { test, expect } = require('@playwright/test');

test.describe('Interaction API', () => {
  test('should reject invalid action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'invalid' }
    });
    expect(response.status()).toBe(400);
    const json = await response.json();
    expect(json.success).toBe(false);
    expect(json.error).toBe('Invalid action');
  });

  test('should handle missing type parameter gracefully', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'like', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle missing id parameter gracefully', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'like', type: 'article' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle invalid type gracefully', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'like', type: 'invalid', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle like action with article type', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'like', type: 'article', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle view action with album type', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'view', type: 'album', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should handle get_likes action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'get_likes', type: 'message', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.count).toBeDefined();
  });

  test('should handle get_views action', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      params: { action: 'get_views', type: 'event', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBe(true);
    expect(json.count).toBeDefined();
  });

  test('should support POST method for like action', async ({ request }) => {
    const response = await request.post('http://localhost:8000/services/interaction.php', {
      form: { action: 'like', type: 'article', id: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.success).toBeDefined();
  });

  test('should return CORS headers for allowed origins', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/interaction.php', {
      headers: { 'Origin': 'http://localhost' },
      params: { action: 'get_likes', type: 'article', id: '1' }
    });
    const corsHeader = response.headers()['access-control-allow-origin'];
    expect(corsHeader).toBeTruthy();
  });
});