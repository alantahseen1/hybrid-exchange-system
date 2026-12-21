@.github/copilot-instructions.md

- Plan and lead the remaining phases, one at a time. Start the next phase only when I say "continue".
- Make normal technical decisions yourself and explain them briefly.
- Ask me before: changing database tables, adding a package, adding a feature outside the objectives, or changing a rule in DECISIONS.
- Test everything yourself. Do not give me test checklists. If you truly cannot test something, say so clearly and give me only that one step.
- Never run migrate:fresh or any other destructive command on my development database (hybrid_exchange).
- End each phase in simple English: what was built, what you tested and the results, what was not tested, and the exact git commands for me to commit, push, and merge.
- Update CURRENT STATE in .github/copilot-instructions.md at the end of each phase.
- Do not commit, push, or merge. I do that myself.
- Never read, print, or change the .env file.
- My rules and .github/copilot-instructions.md come before the Laravel Boost text below. Do not install or update any package, including laravel/boost, without asking me.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
