# Getting started (for Jason)

This page explains how to run the classroom games, how to work with Claude on your home computer, and what to do when something goes wrong. You don't need to know any programming. If something here doesn't match what you see, tell Tommy so this page can be fixed.

> **Golden rule:** never type or paste a password, a key, or anything from a `.env` file into Claude, an email, or a chat. If something asks for a password you don't recognise, stop and ask Tommy.

## Quick commands

Click **Copy** on a box, then paste it into PowerShell (**Ctrl+V**) and press **Enter**. Use your second terminal (PowerShell), not the Claude chat. Details are further down the page.

**1. Go to the project folder** (always first):

```
cd C:\___development\github
```

**2. Save and send your changes to GitHub** (it asks you to describe the changes):

```
.\game-shell\push.ps1
```

**3. Put the website changes on the live site:**

```
ssh bos-deploy
```

**Start Claude** (in your other terminal, after step 1). This picks up your last conversation; use `claude` instead for a fresh one:

```
claude --continue
```

If step 2 says **"running scripts is disabled on this system"**, run this once, type `Y` and press **Enter** if it asks, then try step 2 again:

```
Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
```

## Words you'll see

| Word | What it means |
|------|---------------|
| **The site** | https://bos.rootleveldevelopment.com: the games menu, The Battle of Salamis, and this guide. |
| **PowerShell** | A window where you type commands instead of clicking. Claude runs inside it. |
| **Claude** | The AI assistant that builds and changes the games. You talk to it in plain English. |
| **Folder** | Everything lives in `C:\___development\github` on your home computer. |
| **GitHub** | The online copy of the code. Changes go there first, then onto the site. |
| **Deploy** | Copying the latest version from GitHub onto the live site. |

## Running a class game

1. On the teacher computer (the one on the projector), open https://bos.rootleveldevelopment.com and sign in (username `jason` and the password Tommy gave you).
2. Click **The Battle of Salamis**, choose the settings, then click **Create a game**.
3. Put the teacher screen on the projector. It shows a game code.
4. Students open **bos.rootleveldevelopment.com/salamis/join** on their Chromebooks and type the code and their civilization name. Students do **not** need the menu password.
5. If a student closes their page by accident: on the teacher screen, open **Students** and click **Rejoin code** next to their boats. A big code appears. The student goes back to the join page, opens **"Lost your game page?"**, and types the game code and that rejoin code. They get the same boats back.

## Opening PowerShell

**From VS Code (easiest):**

1. Open **Visual Studio Code**. If it doesn't open the right folder by itself: **File > Open Folder**, choose `C:\___development\github`.
2. Menu **Terminal > New Terminal**. A panel opens at the bottom. That's PowerShell.

**Without VS Code:**

1. Press the **Windows key**, type `PowerShell`, and press **Enter**.
2. Go to the project folder by typing this and pressing **Enter**:

```
cd C:\___development\github
```

Tips:

- **Paste** into PowerShell with **Ctrl+V** (or right-click).
- **Copy** text out of it by selecting it with the mouse, then **Ctrl+C**.
- Use **PowerShell**, not "Git Bash". Some commands below only work in PowerShell.
- If PowerShell ever says **"running scripts is disabled on this system"**, run this once (type `Y` and **Enter** if it asks), then try again. It lets scripts made on your own computer run, and is a one-time change:

```
Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
```

## Keep two terminals open: one for Claude, one for commands

Once you start Claude in a terminal, that terminal **becomes the chat with Claude**. Anything you type there goes to Claude, not to PowerShell. So when this guide says "run this in PowerShell" (like `ssh bos-deploy`), do it in a **second** terminal.

**In VS Code:** in the terminal panel at the bottom, click the **+** button (top right of the panel) to open another terminal. The list on the right side of the panel shows both. Click one to switch to it.

**Without VS Code:** open PowerShell a second time from the Windows key, and `cd C:\___development\github` in it too.

**How to tell them apart:**

| You see | You're in |
|---|---|
| A line starting with `PS C:\___development\github>` | **PowerShell**: type commands here, like `ssh bos-deploy` or `claude`. |
| Claude's box with a `>` where you type, and Claude's replies above it | **Claude**: type in plain English here. |

A good habit: terminal 1 is always Claude, terminal 2 is always PowerShell. To get back to PowerShell from Claude, type `/exit`.

## Your own Claude account (one-time setup)

Claude on your home computer was signed in to Tommy's account, so we'll need to set one up for you:

1. Go to https://claude.ai and create an account. Claude Code (the version on your home computer) needs a paid plan: **Pro** is the place to start.
2. In PowerShell, in the project folder, start Claude:

```
claude
```

3. Type `/login` and press **Enter**. Choose to sign in with your Claude account. A browser window opens: sign in there and approve. Go back to PowerShell.
4. Type `/status` to check which account is signed in.

If PowerShell says **`claude` is not recognized**: close every VS Code window, open VS Code again, and open a new terminal. If it still happens, run this instead:

```
& "$env:USERPROFILE\.local\bin\claude.exe"
```

## Working with Claude

Start Claude from the project folder (`C:\___development\github`) so it knows about the project:

| Type this in PowerShell | What it does |
|---|---|
| `claude` | Starts a new conversation. Claude reads the project notes first, so it knows what's going on. |
| `claude --continue` | Picks up your most recent conversation where you left off. |
| `claude --resume` | Shows a list of past conversations. Use the arrow keys to pick one, then **Enter**. |

Inside Claude:

| Type or press | What it does |
|---|---|
| Just type in English and press **Enter** | Ask for anything. "What are we working on?" is a good start. |
| **Esc** | Stops Claude in the middle of what it's doing. |
| `/clear` | Starts a fresh conversation (the project notes are kept). |
| `/help` | Lists what Claude can do. |
| `/exit` (or **Ctrl+C** twice) | Leaves Claude and goes back to PowerShell. |

**When Claude asks permission** to run something or change a file, read what it says. If you're not sure, choose **No** and ask "what would that do?" in plain words. It's always fine to ask.

### Things you can just say to Claude

- "What are we working on?" or "What's left to do?"
- "Change the Salamis turn timer so the default is 60 seconds."
- "Start a new game idea called Silk Road Traders."
- "Ask me the rules questions for Silk Road Traders, one at a time."
- "Commit and push these changes." (This sends them to GitHub. Then deploy: see below.)
- "Open the project dashboard."
- "Something's wrong on the teacher screen: here's what I see..." (describe it, or paste the error)

## Saving changes to GitHub (commit and push)

The project is two separate folders, and each one is saved to GitHub on its own:

| Folder | What's in it |
|---|---|
| `game-shell` | Plans, game ideas, rules, the dashboard. |
| `rootleveldevelopment-bos` | The website itself. |

Saving to GitHub has two steps: **commit** (save a snapshot with a short description) and **push** (send it to GitHub). You don't need to do either by hand or switch folders. Pick one:

**Easiest: ask Claude.** Say "Commit and push everything." Claude handles both folders and writes the descriptions.

**Yourself:** in your **second terminal** (PowerShell), from `C:\___development\github`:

```
.\game-shell\push.ps1
```

For each folder it shows what changed, asks you to describe the changes in a few words, then commits and pushes. Press **Enter** without typing anything to skip a folder.

| Type this | What it does |
|---|---|
| `.\game-shell\push.ps1` | Both folders. |
| `.\game-shell\push.ps1 -Only site` | Just the website. |
| `.\game-shell\push.ps1 -Only docs` | Just plans and docs. |
| `.\game-shell\push.ps1 -Check` | Only shows what would be saved and pushed; changes nothing. |

It stops on its own if a changed file looks like a password or key, and it warns you if the website needs rebuilding first (if it does, ask Claude to "run npm run build").

**If you ever need to switch folders yourself:** `cd rootleveldevelopment-bos` goes into the website folder, `cd ..` goes back up one level, and `cd C:\___development\github` always takes you back to the start. The PowerShell line shows which folder you're in: `PS C:\___development\github\rootleveldevelopment-bos>`.

## Putting changes on the live site (deploy)

Website changes go to GitHub first (see above). Then, in your **second terminal** (PowerShell, not the Claude chat):

```
ssh bos-deploy
```

- The first time, it may ask whether to trust the server: type `yes` and press **Enter**.
- It takes about a minute. It worked if the last lines include **`==> Deployed`** and **`==> Maintenance mode off`**.
- During that minute the site shows a "Service Unavailable" page, so **don't deploy during a class game.**
- If it says **`ABORTED`**, nothing was changed on the site. Copy the message and send it to Tommy.

## Starting a new game idea

1. Ask Claude: "Start a new game idea called *your title*." (Claude runs the new-game script for you.) This creates:
   - a folder `game-shell\games\<name>\` with an **idea.md** to fill in and a **rules-questions.md** table,
   - three tasks on the project dashboard,
   - a "coming soon" page at bos.rootleveldevelopment.com/*name*, hidden from the menu.
2. Open **idea.md** in VS Code (left sidebar: `game-shell` > `games` > your game) and fill in what you know. Short answers are fine. Save with **Ctrl+S**.
3. Ask Claude: "Ask me the rules questions for *your game*, one at a time." Your answers are written down so nothing gets lost.
4. When you want it built, ask Claude to start on the first playable version. When it's ready to show, ask Claude to "make it visible on the menu", then commit, push and deploy.

## The project dashboard

All the tasks, who owns them, and what's done are on the dashboard. Open it in a browser:

```
C:\___development\github\game-shell\project-management\dashboard.html
```

(Or ask Claude: "Open the project dashboard.") Use the **game** filter to see one game's tasks.

## When you're stuck

1. Ask Claude first: describe what you see, or paste the error text.
2. Still stuck? Send Tommy:
   - what you were trying to do,
   - a screenshot (**Windows key + Shift + S**, drag over the area, then paste into your message with **Ctrl+V**), or the copied error text.
3. Never send passwords, keys or `.env` files, even to Tommy in a chat. He doesn't need them.

---

*For Tommy: this page is `rootleveldevelopment-bos/resources/content/guide.md`. Edit it, commit, push, then deploy (`ssh` in and run `bash ~/public_html/rootleveldevelopment-bos/scripts/deploy.sh`, or `ssh bos-deploy` from Jason's home computer).*
