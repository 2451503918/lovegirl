const http = require('http');

class MockServer {
  constructor() {
    this.server = null;
    this.port = 0;
    this.routes = {};
  }

  get(url, handler) {
    this.routes[`GET ${url}`] = handler;
  }

  post(url, handler) {
    this.routes[`POST ${url}`] = handler;
  }

  start() {
    return new Promise((resolve) => {
      this.server = http.createServer((req, res) => {
        const key = `${req.method} ${req.url.split('?')[0]}`;
        const handler = this.routes[key];

        if (handler) {
          let body = '';
          req.on('data', (chunk) => {
            body += chunk.toString();
          });
          req.on('end', () => {
            try {
              const result = handler({
                method: req.method,
                url: req.url,
                body: body ? JSON.parse(body) : {},
                query: new URLSearchParams(req.url.split('?')[1] || ''),
                headers: req.headers,
              });
              res.writeHead(result.status || 200, { 'Content-Type': 'application/json' });
              res.end(JSON.stringify(result.body));
            } catch (error) {
              res.writeHead(500, { 'Content-Type': 'application/json' });
              res.end(JSON.stringify({ error: error.message }));
            }
          });
        } else {
          res.writeHead(404, { 'Content-Type': 'application/json' });
          res.end(JSON.stringify({ error: 'Not found' }));
        }
      });

      this.server.listen(0, () => {
        this.port = this.server.address().port;
        resolve(`http://localhost:${this.port}`);
      });
    });
  }

  stop() {
    return new Promise((resolve) => {
      if (this.server) {
        this.server.close(resolve);
      } else {
        resolve();
      }
    });
  }
}

module.exports = { MockServer };