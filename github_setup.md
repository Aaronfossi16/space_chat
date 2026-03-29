# 🛰️ GitHub Setup Guide

Follow these steps to push your **Space Chat** code to GitHub for secure backups and collaborative development.

## 1. Initialize Git Locally
Open your terminal (PowerShell) in `C:\laragon\www\PHP\space_chat` and run:

```powershell
# Initialize the repository
git init

# Add all files (the script excludes large zip/pem files)
git add .

# Create the first commit
git commit -m "Initial launch: Futuristic Space Chat"
```

---

## 2. Connect to GitHub
1. Go to [GitHub.com](https://github.com) and create a **New Repository**.
2. Name it `space_chat`.
3. Do **NOT** initialize with README or License.
4. Copy the URL of your new repo (e.g., `https://github.com/YourName/space_chat.git`).
5. Run these commands:

```powershell
# Add your GitHub repo as the 'remote'
git remote add origin YOUR_GITHUB_URL_HERE

# Rename branch to main
git branch -M main

# PUSH your code!
git push -u origin main
```

---

## 3. Collaborative Modification
Now, whenever you make a change:
1. `git add .`
2. `git commit -m "Your description of what changed"`
3. `git push`

### 🚀 Pro Tip: Server Sync
After pushing to GitHub, remember to run your **`deploy.ps1`** script to push the same changes to your AWS Ubuntu server! 🌌💎
