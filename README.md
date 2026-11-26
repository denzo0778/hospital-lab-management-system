# Hospital Laboratory Management System

A PHP website and Expo mobile app for managing laboratory patients, test
orders, samples, results, verification, invoices, and staff workflows. Both
clients use a shared MySQL database; the mobile app communicates with the PHP
API.

## Requirements  

- XAMPP with Apache, PHP, and MySQL/MariaDB
- Node.js and npm for the Expo mobile app
- A locally configured `hospital_lab_system` database

## Run locally

1. Start Apache and MySQL in XAMPP.
2. Configure the database connection in the PHP configuration files for your
   local environment.
3. Open `http://localhost/hospital_lab/` for the website.
4. In `mobile/`, run `npm install`, then `npx expo start --lan`.
5. To connect a physical device, keep it on the same network as the XAMPP
   computer. Set `EXPO_PUBLIC_API_URL` in a local `mobile/.env` file only if
   the API is hosted at a different address.

Database exports, local environment files, logs, installed dependencies, and
generated build output are intentionally excluded from this repository. Do not
commit real patient, staff, password, or token data. Use a sanitized database
export for demonstrations and follow the project's database setup instructions
before importing any SQL file.

## Project description

See [docs/PROJECT_DESCRIPTION.md](docs/PROJECT_DESCRIPTION.md) for the system
overview, roles, architecture, workflows, security considerations, and
limitations.
