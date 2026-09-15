---
name: comtrade-git
description: >-
  Git safety for the Comtrade connector — commit admin/api/skills after
  changes, keep runtime SQLite untracked, and push only when asked. Use when
  committing, pushing, restoring lost files, or when admin/API PHP is still
  untracked.
---

# Comtrade Git

## Zašto

Admin panel (`admin/`) i Cursor skill-ovi (`.cursor/skills/`) nisu bili u gitu i nestali su sa diska. Posle izmene tih fajlova **predloži commit**.

## Šta commituj

- `admin/` — login, logovi, izveštaj, templates, auth, db helpers
- `api/` — send_*, provera_statusa_*, request_logger
- `.cursor/skills/` i `.cursor/rules/`
- Test/helper PHP u korenu connectora samo ako je deo istog posla

## Šta ne commituj

- `data/*.sqlite` i ostali runtime logovi
- `.env`, `credentials.json`, nove plaintext lozinke
- `novo_slanje/` bez eksplicitnog zahteva korisnika
- Fajlove van `comtrade_connector/` osim ako korisnik kaže „sve izmene“

## Tok

1. `git status`, `git diff`, `git log -8 --oneline` (paralelno).
2. Ne menjaj `git config`. Ne koristi `--no-verify`, force push, hard reset.
3. Commit poruka: 1–2 rečenice, **zašto**, HEREDOC.
4. **Push samo ako korisnik eksplicitno traži push.**
5. Posle commita proveri `git status`.

Repo: `origin` = `git@github.com:ivanpanin/comtrade-konektor.git`. Git root može biti parent od `comtrade_connector/`.

## Posle većeg admin/API posla

Ako `git status` pokazuje `?? admin/` ili `?? .cursor/`, upozori da nisu sačuvani u gitu.
