# Getting started (for Jason)

This page explains how to run the classroom games, how to work with Claude on your home computer, and what to do when something goes wrong. You don't need to know any programming. If something here doesn't match what you see, tell Tommy so this page can be fixed.

> **Golden rule:** never type or paste a password, a key, or anything from a `.env` file into Claude, an email, or a chat. If something asks for a password you don't recognise, stop and ask Tommy.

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

## Putting changes on the live site (deploy)

Changes go to GitHub first (Claude can do that: "commit and push"). Then, in **PowerShell**:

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
