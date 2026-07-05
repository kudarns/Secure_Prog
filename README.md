# E-MedicVault — Secure Refactor (SECR4483/SCSR4483 Alternative Assessment)

Secure reimplementation of `search.php`, `auth.php`, and `crypto_vault.php` from the
MediChain Solutions Bhd case study, replacing:

| Flaw | Legacy | Secure Refactor |
|---|---|---|
| A | Raw SQL string concatenation | PDO prepared statements, bound parameters, `EMULATE_PREPARES=false` |
| B, C | Unescaped `echo` of user input | `htmlspecialchars(ENT_QUOTES\|ENT_HTML5, 'UTF-8')` on every output |
| D | `strlen()` byte-length bound | `mb_check_encoding()` + `mb_strlen()` character-length bound |
| E | Unsalted MD5 | `PASSWORD_ARGON2ID` via `password_hash()` / `password_verify()` |
| F | AES-128-ECB | AES-256-GCM (AEAD) |
| G | Hardcoded key in source | Key loaded from `.env` (git-ignored) |

## Project layout

```
secure_refactor/
├── src/
│   ├── Env.php            # minimal .env loader
│   ├── db_config.php      # PDO connection, least-privilege DB user
│   ├── CryptoVault.php    # AES-256-GCM encrypt/decrypt class
│   ├── search.php         # secure search endpoint
│   ├── auth.php           # secure auth endpoint
│   ├── crypto_vault.php   # secure encrypt endpoint
│   └── vault_decrypt.php  # companion decrypt endpoint (demonstrates AEAD failure path)
├── tests/
│   ├── CryptoVaultTest.php
│   └── CredentialHashTest.php
├── schema_secure.sql      # DB schema + Argon2id-seeded demo credentials + least-privilege GRANTs
├── .env.example           # copy to .env and fill in real values
├── .gitignore             # excludes .env, vendor/, phpunit cache
├── composer.json
└── phpunit.xml
```

## Setup

1. **Install dependencies**
   ```
   composer install
   ```

2. **Configure environment**
   ```
   cp .env.example .env
   ```
   Generate a real AES-256 key:
   ```
   php -r "require 'src/CryptoVault.php'; echo CryptoVault::generateKey(), PHP_EOL;"
   ```
   Paste the output into `CRYPTO_VAULT_KEY` in `.env`.

3. **Load the database**
   ```
   mysql -u root < schema_secure.sql
   ```
   This creates `medic_vault_db`, seeds demo data, and creates the least-privilege
   `app_medvault_reader` account referenced in `.env.example`. Change the seeded
   password in both the SQL file and your `.env` before any real deployment.

4. **Run the automated test suite**
   ```
   ./vendor/bin/phpunit
   ```
   Expected: `OK (9 tests, 15 assertions)`.

5. **Run the endpoints locally**
   ```
   php -S 127.0.0.1:8091 -t src
   ```
   Example requests:
   ```
   curl "http://127.0.0.1:8091/search.php?keyword=John"
   curl -X POST -d "username=dr_faizal&auth_key=testkey123" http://127.0.0.1:8091/auth.php
   curl -X POST -d "payload=some medical text" http://127.0.0.1:8091/crypto_vault.php
   ```

## Demo credentials (schema_secure.sql seed data)

| Username | Auth Key | Role |
|---|---|---|
| dr_faizal | testkey123 | Consultant Physician |
| dr_sharifah | doctorsecret | Chief Medical Officer |

These are for local grading/demo purposes only — never store plaintext credentials
or reuse these values in a real deployment.
