---
name: comtrade-admin
description: >-
  Comtrade admin panel — MySQL users/permissions, Logovi search/pagination,
  Viber/SMS delivery status badges, MessageType 1702 template text, template
  sync, izvestaj matrix, slanje form. Use when editing admin/pages/logovi.php,
  izvestaj.php, templates.php, slanje.php, admin.php, auth, db, menu, or when
  the user mentions admin tabovi, login, Provera, Detalj, or Viber status.
---

# Comtrade Admin

## Stranice

| Key | Fajl | Ko vidi |
|-----|------|---------|
| templates | `pages/templates.php` | admin |
| admin | `pages/admin.php` | admin (`pregled.php` → ovde) |
| logovi | `pages/logovi.php` | admin + limited |
| izvestaj | `pages/izvestaj.php` | admin + limited |
| slanje | `pages/slanje.php` | admin |
| dashboard | `dashboard.php` | svi ulogovani |

Meni: `admin/includes/menu.php`. Svaka stranica: `adminRequirePage('key')`.

## Login i useri (MySQL `comtrade`)

- Konekcija: `admin/config/db.php` (`localhost` / `comtrade` / `xxx123`).
- Tabele: `users`, `templates` (kreiraju se u `adminDbInit`).
- Login: `admin/index.php` — username **ili** email + password (`password_verify`).
- Seed (ne overwrite-uj password postojećeg):
  - `admin` / `12345` — `role=admin`, svi tabovi
  - `vdjordjevic@3bank.rs` username `12345` / `12345` — `pages=logovi,izvestaj`
- Novi limited user: `adminEnsureUser($email, $username, $password, 'user', 'logovi,izvestaj')`.
- Sesija: `logged`, `role`, `pages` (niz). Stara sesija bez `role` tretira se kao admin.

## Dve baze

- SQLite logovi: `data/comtrade_connector.sqlite` preko `admin/config/logs_db.php`.
- MySQL: useri + Viber template body (`viber_template_id` = Comtrade `TemplateId`).

## Logovi (`logovi.php`)

- Filteri: datum, MSISDN, tekst, kanal, status. Query preko `logoviQuery()`.
- Paginacija: **100** po strani, `?page=N`. Pretraži/Reset na stranu 1.
- **Detalj** → `?#detalj` (skrol). **Provera** → `#provera`.
- Tekst kolona: `logoviResolveDisplayText()`.
  - `MessageType` **1702** + prazan/`null` `CustomTemplateParams` → `templates.body` po `TemplateId`.
  - 1702 + ima params → `hv1: ...` linije.
  - inače `message_text`.
- Provera statusa: čitaj `MessageStatus.Status` (ugnježden objekat, ne ceo array).
- Badge boje (Viber): 1 received + 2 pending žuto; 3 delivered + 4 seen zeleno; 5 undelivered + 6 expired crveno.
- Viber **Status 5** dopiši SubStatus — mapa u [reference.md](reference.md).
- SMS status: 5 pending, 10 delivered, 11 undelivered, 12 expired.

## Templates

Pri ulasku na `templates.php` (uspešan Comtrade `GetTemplates`) pozovi `adminSyncTemplates($templates)` — full replace MySQL `templates`.

## Slanje

Forma gradi JSON → lokalni `/api/send_*` (vpn/public × viber/sms). Ne diraj `novo_slanje/`.

## Izveštaj

Matrica Viber×SMS × VPN×PUBLIC samo za `send_*`. Klik na fajl → `?endpoint=...#poruke`. Klik na broj grešaka → `?status=error#poruke`.

## Provera UI

Admin je na `http://10.10.39.51:10001/admin/`. Login curl: `username=admin&password=12345`.

## Ne raditi

- Ne zamenjuj file logove SQLite-om.
- Ne širi tabove limited useru bez zahteva.
- Ne commituj `.env` / plaintext password izmene van postojećeg seed-a.
