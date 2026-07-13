const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

test.describe('Weather API', () => {
  test('should return weather data for ip mode', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'ip' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.code).toBe(200);
    expect(json.data).toBeDefined();
    expect(json.data.city).toBe('本地');
    expect(json.data.temp).toBeDefined();
    expect(json.data.text).toBeDefined();
  });

  test('should return weather data for couple mode slot 1', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'couple', slot: '1' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.code).toBe(200);
    expect(json.data.city).toBe('深圳');
  });

  test('should return weather data for couple mode slot 2', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'couple', slot: '2' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.code).toBe(200);
    expect(json.data.city).toBe('广州');
  });

  test('should return default data for invalid mode', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'invalid' }
    });
    expect(response.status()).toBe(200);
    const json = await response.json();
    expect(json.code).toBe(200);
    expect(json.data.city).toBe('本地');
  });

  test('should handle caching mechanism', async ({ request }) => {
    const cacheKey = md5('ip1');
    const cacheFile = path.join(require('os').tmpdir(), `lg_weather_${cacheKey}.json`);
    
    if (fs.existsSync(cacheFile)) {
      fs.unlinkSync(cacheFile);
    }

    const response1 = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'ip' }
    });
    expect(response1.headers()['x-cache']).toBe('MISS');

    const response2 = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'ip' }
    });
    expect(response2.headers()['x-cache']).toBe('HIT');
  });

  test('should return correct weather fields', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'couple', slot: '1' }
    });
    const json = await response.json();
    expect(json.data).toHaveProperty('city');
    expect(json.data).toHaveProperty('temp');
    expect(json.data).toHaveProperty('text');
    expect(json.data).toHaveProperty('icon');
    expect(json.data).toHaveProperty('humidity');
    expect(json.data).toHaveProperty('vis');
    expect(json.data).toHaveProperty('feelsLike');
    expect(json.data).toHaveProperty('windDir');
    expect(json.data).toHaveProperty('windScale');
  });

  test('should include timestamp in response', async ({ request }) => {
    const response = await request.get('http://localhost:8000/services/weather.php', {
      params: { mode: 'ip' }
    });
    const json = await response.json();
    expect(json.timestamp).toBeDefined();
    expect(typeof json.timestamp).toBe('number');
    expect(json.timestamp).toBeGreaterThan(0);
  });
});

function md5(str) {
  const crypto = require('crypto');
  return crypto.createHash('md5').update(str).digest('hex');
}