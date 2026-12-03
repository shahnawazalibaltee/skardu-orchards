# Automatic GitHub → Hostinger Deployment Setup (`skarduorchards.com`)

Every push to the `main` branch automatically:
1. Installs production Composer packages (`vendor/`) on GitHub's runner.
2. Compiles Vue 3 + Tailwind CSS (`npm ci && npm run build`) into `public/build/`.
3. Syncs the updated app to Hostinger via `rsync` over SSH while strictly preserving your live `.env`, `database/database.sqlite`, root `.htaccess`, and `storage/` uploads.
4. Runs `php artisan migrate --force`, `php artisan storage:link`, `php artisan filament:assets`, and `php artisan optimize` on Hostinger using PHP 8.4.

---

## One-Time Setup (Takes 2 Minutes)

### Step 1: Copy Your SSH Details From Hostinger hPanel
Open **Hostinger hPanel → Websites → `skarduorchards.com` → Advanced → SSH Access** (enable SSH if it is turned off) and note:
- **SSH IP / Hostname** (e.g. `147.93.xx.xx` or `skarduorchards.com`)
- **SSH Port** (usually `65002`)
- **SSH Username** (e.g. `u123456789`)
- **SSH Password** (your Hostinger SSH password — or an SSH private key)
- **Laravel App Folder Path** on Hostinger — run `pwd` in Hostinger SSH inside your Laravel folder (typically `domains/skarduorchards.com/public_html` or `domains/skarduorchards.com/skardu-orchards-app` — the folder that contains `artisan` and `.env`).

### Step 2: Add 5 Secrets in GitHub
Open https://github.com/shahnawazalibaltee/skardu-orchards/settings/secrets/actions and click **New repository secret** for each:

| Secret Name | Value Example |
| :--- | :--- |
| `HOSTINGER_SSH_HOST` | Your Hostinger SSH IP (from SSH Access page) |
| `HOSTINGER_SSH_PORT` | `65002` |
| `HOSTINGER_SSH_USER` | Your Hostinger SSH username (e.g. `u123456789`) |
| `HOSTINGER_SSH_PASSWORD` | Your Hostinger SSH password *(or use `HOSTINGER_SSH_KEY` if you prefer key auth)* |
| `HOSTINGER_DEPLOY_PATH` | Full or home-relative path to your Laravel root containing `artisan` (e.g. `domains/skarduorchards.com/public_html`) |

### Step 3: Trigger Your First Auto-Deploy
Open https://github.com/shahnawazalibaltee/skardu-orchards/actions → **Deploy SKARDU ORCHARDS to Hostinger** → click **Run workflow** (or simply let the next `git push` run it automatically!).
