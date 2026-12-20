import { defineConfig } from '@playwright/test'

const php = process.env.PHP_BIN || 'php'

export default defineConfig({
  testDir: 'e2e',
  timeout: 30_000,
  use: { baseURL: 'http://127.0.0.1:8080' },
  webServer: {
    command: `node -e "require('fs').rmSync('backend/data/e2e.sqlite',{force:true})" && npm run build && ${php} ${process.env.PHP_ARGS || ''} -S 127.0.0.1:8080 backend/public/index.php`,
    url: 'http://127.0.0.1:8080/api/listings',
    env: { LLS_DB: 'backend/data/e2e.sqlite' },
    reuseExistingServer: false,
    timeout: 120_000,
    stderr: 'ignore',
  },
})
