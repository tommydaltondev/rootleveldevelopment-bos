# Deploying to bos.rootleveldevelopment.com

The server folder `~/public_html/rootleveldevelopment-bos` is a Git checkout of this repository.
Deploys pull from GitHub; nothing is uploaded by hand.

## Every deploy

On your computer:

```powershell
npm run build          # only if anything under resources/ changed
php artisan test
git add -A
git commit -m "..."
git push
```

On the server (SSH):

```bash
bash ~/public_html/rootleveldevelopment-bos/scripts/deploy.sh
```

The script refuses to run if tracked files were changed on the server, fast-forwards to
`origin/main`, runs `composer install --no-dev`, `php artisan migrate --force`, and rebuilds
Laravel's caches, with the site in maintenance mode while it works.

`public/build` is committed because the server cannot run Node. Always run `npm run build`
and commit the result after changing anything under `resources/js` or `resources/css`.

### Roll back

```bash
cd ~/public_html/rootleveldevelopment-bos
git log --oneline -5
git reset --hard <previous-commit>
bash scripts/deploy.sh --no-pull
```

The next normal deploy moves forward to the latest `origin/main` again. Migrations are not
rolled back automatically; if the bad deploy added one, run `php artisan migrate:rollback`
before the reset.

## One-time server setup

Run these over SSH. They do not touch `.env`, `vendor/`, or `storage/`, which Git ignores.

### 1. Check Git and back up

```bash
git --version
cd ~/public_html
tar -czf ~/bos-backup-$(date +%Y%m%d-%H%M).tar.gz --exclude=rootleveldevelopment-bos/vendor rootleveldevelopment-bos
```

### 2. Give the server read-only access to the GitHub repo (deploy key)

```bash
mkdir -p ~/.ssh && chmod 700 ~/.ssh
ssh-keygen -t ed25519 -f ~/.ssh/bos_deploy -N "" -C "bos-server-deploy"
cat ~/.ssh/bos_deploy.pub
```

On GitHub: repository **Settings > Deploy keys > Add deploy key**. Paste the public key,
title it `bos server`, and leave **Allow write access** unchecked.

Then add this to `~/.ssh/config` (create the file if needed, then `chmod 600 ~/.ssh/config`):

```
Host github-bos
    HostName github.com
    User git
    IdentityFile ~/.ssh/bos_deploy
    IdentitiesOnly yes
```

Test it:

```bash
ssh -T github-bos
```

You should see "Hi tommydaltondev/rootleveldevelopment-bos! You've successfully authenticated".
If the connection times out (some hosts block outgoing port 22), change the config block to
`HostName ssh.github.com` and add `Port 443`, then test again.

### 3. Turn the folder into a checkout

```bash
cd ~/public_html/rootleveldevelopment-bos
git init
git remote add origin git@github-bos:tommydaltondev/rootleveldevelopment-bos.git
git fetch origin
git checkout -f -B main origin/main
git branch --set-upstream-to=origin/main main
git status
```

`git status` should report a clean tree on `main`. Files Git ignores (`.env`, `vendor/`,
`storage/` contents, `cgi-bin/`, `cache/`) are left exactly as they were.

### 4. First deploy and checks

```bash
bash scripts/deploy.sh
```

Then check in a browser:

- `https://bos.rootleveldevelopment.com/` shows the game's home page.
- `https://bos.rootleveldevelopment.com/.git/HEAD` returns 404 (the root `.htaccess` sends every
  request into `public/`, so the repository folder is not reachable).

### 5. Stop uploading on save

Turn off `uploadOnSave` in `.vscode/sftp.json`. An SFTP upload changes tracked files on the
server, and the deploy script will then refuse to run until they are reverted.
