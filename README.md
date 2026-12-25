<div align="center">

<img src="assets/images/pawpal.png" alt="PawPal logo" width="96">

# PawPal

**A mobile app to adopt a pet, ask for help and donate**

<p>
  <a href="https://github.com/Jujulka26/pawpal/actions/workflows/ci.yml"><img alt="CI" src="https://img.shields.io/github/actions/workflow/status/Jujulka26/pawpal/ci.yml?branch=main&style=flat-square&label=CI"></a>
  <img alt="Flutter" src="https://img.shields.io/badge/Flutter-02569B?style=flat-square&logo=flutter&logoColor=white">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP%208.1%2B-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-003545?style=flat-square&logo=mariadb&logoColor=white">
  <img alt="Billplz payments" src="https://img.shields.io/badge/Billplz%20payments-2D5BFF?style=flat-square&logo=&logoColor=white">
</p>

<p>
  <a href="#features">Features</a> ·
  <a href="#how-it-works">How it works</a> ·
  <a href="#getting-started">Getting started</a> ·
  <a href="#security">Security</a> ·
  <a href="#api">API</a>
</p>

</div>


<p align="center">
  <img src="docs/listing.png" alt="Public pet listings" width="19%">
  <img src="docs/details.png" alt="Pet details" width="19%">
  <img src="docs/donate.png" alt="Donation form" width="19%">
  <img src="docs/history.png" alt="Donation history" width="19%">
  <img src="docs/login.png" alt="Login" width="19%">
</p>

## Features

- **Pets:** submit a pet with up to 3 photos and its location, for adoption, donations or rescue
- **Find:** public listing with search, type filter and pages, also as a guest
- **Adopt:** send a request with your motivation
- **Donate:** food, medical help or money, with a history of everything you gave
- **Pay online:** money donations go through Billplz
- **Profile:** register, log in, and change your details and photo

## How it works

```mermaid
flowchart LR
    app["Flutter app"] -- "HTTPS with login token" --> api["PHP API"]
    api --> db[("MariaDB")]
    api -- "create bill" --> pay["Billplz"]
    app -- "payment page" --> pay
    pay -- "signed confirmation" --> api
```

## Getting started

```bash
git clone https://github.com/Jujulka26/pawpal.git
```

### 1. Server and database

You need PHP 8.1 or newer and MariaDB. [XAMPP](https://www.apachefriends.org/) has both.

1. Copy the `server/pawpal` folder to your web server:
   - Windows (XAMPP): `C:\xampp\htdocs\pawpal`
   - Mac/Linux: `/var/www/html/pawpal`
2. Create a database named `pawpal` and import `database/pawpal.sql` (for example in phpMyAdmin).
   It has sample pets and two sample accounts, `owner@example.com` and `donor@example.com`,
   both with the password `demo1234`. Remove them on a public server.
3. In `pawpal/api`, copy `config.sample.php` to `config.php` and fill in your database login.
   Git ignores `config.php`, so your passwords stay on your server.
4. For money donations, also fill in the Billplz API key, collection ID and X Signature key, and the
   public `https` address of the `api` folder. In Billplz, turn on *X Signature Payment Completion*.

**Already running the first version?** Import `database/upgrade.sql` once, create `config.php`, then
upload the new `api` files. Keep your `uploads` and `profiles` folders. Everyone keeps their account
and password, but the old app does not work with the new server, so install the new app too.

### 2. Flutter app

```bash
flutter pub get
flutter run --dart-define=API_BASE=http://192.168.1.10
```

`API_BASE` is the address of your web server without `/pawpal`. Use your computer's IP address (see
`ipconfig` or `ifconfig`), because a phone or emulator cannot reach your `localhost`. Without it the app
uses the address in `lib/myconfig.dart`.

### 3. Tests

```bash
flutter test
php server/tests/api_test.php
```

The server test makes its own database and removes it afterwards. Set `DB_HOST`, `DB_PORT`, `DB_USER`
and `DB_PASSWORD` if yours differ from XAMPP's.

## Security

- Passwords are hashed with bcrypt. Accounts from the first version move over at their next login.
- After login the app keeps a token, never the password. The server takes the user from the token, so
  nobody can read or change another account.
- Every database query is a prepared statement, and uploads must be real photos.
- A money donation is saved only after Billplz's signature is checked, once per bill, with the amount
  of the bill itself.

## API

🔑 = needs the header `Authorization: Bearer <token>`, which `login_user.php` returns.

| API | Method | Purpose |
|-----|--------|---------|
| register_user.php | POST | Create an account |
| login_user.php | POST | Log in and get a token |
| logout_user.php 🔑 | POST | End the login |
| get_user_profile.php 🔑 | GET | Your profile |
| update_profile.php 🔑 | POST | Change your name, phone and photo |
| get_public_pets_listing.php | GET | All pets, with search, type filter and pages |
| get_my_pets.php 🔑 | GET | The pets you submitted |
| submit_pet.php 🔑 | POST | Submit a pet with up to 3 photos |
| submit_adoption.php 🔑 | POST | Ask to adopt a pet |
| submit_donation.php 🔑 | POST | Give food or medical help |
| get_my_donations.php 🔑 | GET | Your donations |
| payment.php 🔑 | POST | Create a Billplz bill and return its payment page |
| payment_update.php | GET | Receipt page after paying |
| payment_callback.php | POST | Billplz confirms a payment |

## Project structure

```
lib/screens/        The app's pages
lib/shared/         Server calls, helpers and the menu
lib/models/         User, pet and donation
server/pawpal/api/  PHP API
database/           Database with sample data, and the upgrade script
test/               App tests
server/tests/       API tests
```
